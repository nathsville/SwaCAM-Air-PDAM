<?php

namespace Database\Seeders;

use App\Models\Connection;
use App\Models\Period;
use App\Models\Reading;
use App\Models\Tariff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('swacam.demo') || ! config('swacam.demo_password')) {
            throw new RuntimeException('Set SWACAM_DEMO=true dan SWACAM_DEMO_PASSWORD sebelum menjalankan seed demo.');
        }
        $tariff = Tariff::firstOrCreate(['version' => 'SIM-5000-v1'], [
            'group' => 'Rumah tangga — simulasi', 'blocks' => [['up_to' => null, 'price' => 5000]],
            'fixed_fee' => 0, 'effective_from' => '2020-01-01', 'simulation' => true,
        ]);
        $month = CarbonImmutable::now('Asia/Makassar')->startOfMonth();
        foreach ([['Aisyah Rahma', 'pelanggan1@example.test'], ['Andi Firman', 'pelanggan2@example.test'], ['Operator Demo', 'operator@example.test']] as $i => [$name, $email]) {
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'password' => config('swacam.demo_password'), 'email_verified_at' => now(),
            ]);
            if (! $user->wasRecentlyCreated) {
                continue;
            }
            $user->forceFill(['role' => $i === 2 ? 'operator' : 'customer'])->save();
            if ($i === 2) {
                continue;
            }
            $connection = Connection::create([
                'user_id' => $user->id, 'tariff_id' => $tariff->id,
                'customer_number' => '0001234'.($i + 5), 'address' => 'Jl. Contoh No. '.($i + 12).' (alamat simulasi)',
                'area' => 'Makassar — wilayah demo', 'digits' => 6, 'initial_stand' => 1100,
            ]);
            $stand = 1100;
            $baselineId = null;
            foreach ([25, 24, 26, 23, 27, 25] as $offset => $consumption) {
                $date = $month->subMonths(6 - $offset);
                $period = Period::firstOrCreate(['month' => $date->format('Y-m')], ['opens_at' => $date, 'closes_at' => $date->endOfMonth()]);
                $reading = Reading::create([
                    'connection_id' => $connection->id, 'period_id' => $period->id, 'baseline_id' => $baselineId,
                    'request_key' => Str::uuid(), 'request_hash' => hash('sha256', 'demo-'.$connection->id.'-'.$period->id),
                    'previous_stand' => $stand, 'customer_stand' => $stand + $consumption, 'approved_stand' => $stand + $consumption,
                    'consumption' => $consumption, 'original_consumption' => $consumption,
                    'estimate' => $consumption * 5000, 'original_estimate' => $consumption * 5000,
                    'flags' => ['analysis' => 'unavailable', 'reasons' => []], 'original_flags' => ['analysis' => 'unavailable', 'reasons' => []],
                    'tariff_snapshot' => $tariff->only(['version', 'group', 'blocks', 'fixed_fee', 'simulation']),
                    'source' => 'seed', 'status' => 'approved', 'seeded' => true,
                    'decided_at' => $date->endOfMonth(),
                ]);
                $baselineId = $reading->id;
                $stand += $consumption;
            }
        }
        Period::firstOrCreate(['month' => $month->format('Y-m')], ['opens_at' => $month, 'closes_at' => $month->endOfMonth()]);
    }
}
