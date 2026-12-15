<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Connection;
use App\Models\MeterPhoto;
use App\Models\Period;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReadingService
{
    public function __construct(private MeterCalculator $calculator) {}

    public function baseline(Connection $connection, Period $period): array
    {
        $reading = $connection->readings()->where('status', 'approved')
            ->whereHas('period', fn ($q) => $q->where('month', '<', $period->month))
            ->join('periods', 'periods.id', '=', 'readings.period_id')
            ->orderByDesc('periods.month')->select('readings.*')->first();

        return ['id' => $reading?->id, 'stand' => $reading?->approved_stand ?? $connection->initial_stand];
    }

    public function preview(Connection $connection, Period $period, int $stand, ?array $snapshot = null): array
    {
        $baseline = $this->baseline($connection, $period);
        $consumption = $this->calculator->consumption($stand, $baseline['stand'], $connection->digits);
        $tariff = $connection->tariff;
        $date = now()->toDateString();
        if ($snapshot === null && $tariff && $tariff->effective_from <= $date && (! $tariff->effective_until || $tariff->effective_until >= $date)) {
            $snapshot = $tariff->only(['version', 'group', 'blocks', 'fixed_fee', 'simulation']);
        }

        $history = $connection->readings()->where('status', 'approved')
            ->whereHas('period', fn ($q) => $q->whereBetween('month', [date('Y-m', strtotime($period->month.'-01 -3 months')), date('Y-m', strtotime($period->month.'-01 -1 month'))]))
            ->join('periods', 'periods.id', '=', 'readings.period_id')->orderByDesc('periods.month')->limit(3)->pluck('consumption')->all();

        return [
            'baseline_id' => $baseline['id'], 'previous_stand' => $baseline['stand'],
            'consumption' => $consumption, 'estimate' => $this->calculator->estimate($consumption, $snapshot),
            'tariff_snapshot' => $snapshot, 'flags' => $this->calculator->flags($consumption, $history),
        ];
    }

    public function submit(User $user, array $data): Reading
    {
        abort_unless($user->active && ! $user->isOperator(), 403);

        return DB::transaction(function () use ($user, $data) {
            $connection = Connection::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $hash = hash('sha256', json_encode([$data['period_id'], $data['photo_id'], $data['stand'], $data['baseline_id']]));
            $existing = Reading::where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless($existing->connection_id === $connection->id && hash_equals($existing->request_hash, $hash), 409, 'Kunci pengiriman sudah digunakan untuk data berbeda.');

                return $existing;
            }

            $period = Period::findOrFail($data['period_id']);
            if (! $period->isOpen()) {
                throw ValidationException::withMessages(['period' => 'Periode pencatatan sudah ditutup atau belum dibuka.']);
            }
            $photo = MeterPhoto::where('user_id', $user->id)->lockForUpdate()->findOrFail($data['photo_id']);
            abort_unless(in_array($photo->extraction_status, ['readable', 'unreadable'], true), 422, 'Foto belum selesai diproses atau sudah kedaluwarsa. Ambil foto baru.');
            abort_if(Reading::where('meter_photo_id', $photo->id)->exists(), 409, 'Foto sudah digunakan. Ambil foto baru.');
            abort_if($connection->readings()->where('period_id', $period->id)->whereIn('status', ['submitted', 'approved'])->exists(), 409, 'Laporan periode ini sudah dikirim.');
            $preview = $this->preview($connection, $period, $data['stand']);
            abort_unless($preview['baseline_id'] === $data['baseline_id'], 409, 'Angka sebelumnya telah berubah. Muat ulang dan periksa kembali.');
            $source = $photo->ai_stand === null ? 'manual' : ($photo->ai_stand === $data['stand'] ? 'ai' : 'corrected');
            $replaced = $connection->readings()->where('period_id', $period->id)->where('status', 'rejected')->latest('id')->first();
            $reading = Reading::create([
                ...$preview, 'connection_id' => $connection->id, 'period_id' => $period->id,
                'meter_photo_id' => $photo->id, 'request_key' => $data['request_key'], 'request_hash' => $hash,
                'customer_stand' => $data['stand'], 'original_consumption' => $preview['consumption'],
                'original_estimate' => $preview['estimate'], 'original_flags' => $preview['flags'],
                'source' => $source, 'status' => 'submitted', 'replaces_id' => $replaced?->id,
            ]);
            $this->audit($user, $reading, 'submitted', null, null);

            return $reading;
        }, 3);
    }

    public function decide(User $user, Reading $record, array $data): Reading
    {
        Gate::forUser($user)->authorize('update', $record);

        return DB::transaction(function () use ($user, $record, $data) {
            $connection = Connection::lockForUpdate()->findOrFail($record->connection_id);
            $reading = Reading::lockForUpdate()->findOrFail($record->id);
            abort_unless($reading->version === $data['version'] && $reading->status === 'submitted', 409, 'Laporan telah diproses. Muat ulang sebelum mengambil keputusan.');
            $before = $reading->only(['status', 'customer_stand', 'approved_stand', 'consumption', 'estimate', 'version']);
            $reason = trim($data['reason'] ?? '');
            $approved = $data['stand'] ?? $reading->customer_stand;
            if (($data['status'] === 'rejected' || $approved !== $reading->customer_stand) && $reason === '') {
                throw ValidationException::withMessages(['reason' => 'Alasan wajib diisi untuk koreksi atau penolakan.']);
            }
            if ($data['status'] === 'approved') {
                $baseline = $this->baseline($connection, $reading->period);
                abort_unless($baseline['id'] === $reading->baseline_id, 409, 'Baseline berubah; tolak laporan dan minta pencatatan ulang.');
                abort_if($connection->readings()->where('status', 'approved')->whereHas('period', fn ($q) => $q->where('month', '>', $reading->period->month))->exists(), 409, 'Periode lebih baru telah disetujui.');
                $consumption = $this->calculator->consumption($approved, $reading->previous_stand, $connection->digits);
                $reading->approved_stand = $approved;
                $reading->consumption = $consumption;
                $reading->estimate = $this->calculator->estimate($consumption, $reading->tariff_snapshot);
                $reading->flags = $this->preview($connection, $reading->period, $approved, $reading->tariff_snapshot)['flags'];
            }
            $reading->fill([
                'status' => $data['status'], 'reason' => $reason ?: null, 'operator_id' => $user->id,
                'version' => $reading->version + 1, 'decided_at' => now(),
            ])->save();
            $this->audit($user, $reading, $data['status'], $before, $reason ?: null);

            return $reading;
        }, 3);
    }

    private function audit(User $user, Reading $reading, string $action, ?array $before, ?string $reason): void
    {
        AuditEvent::create([
            'user_id' => $user->id, 'reading_id' => $reading->id, 'action' => $action, 'before' => $before,
            'after' => $reading->only(['status', 'customer_stand', 'approved_stand', 'consumption', 'estimate', 'version']),
            'reason' => $reason, 'created_at' => now(),
        ]);
    }
}
