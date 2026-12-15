<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class MeterCalculator
{
    public function consumption(int $stand, int $previous, int $digits): int
    {
        if ($digits < 1 || $digits > 9 || $stand < $previous || $stand < 0 || $stand >= 10 ** $digits) {
            throw ValidationException::withMessages(['stand' => 'Angka harus sesuai kapasitas meter dan tidak lebih kecil dari angka sebelumnya. Hubungi petugas untuk pergantian atau putaran meter.']);
        }

        return $stand - $previous;
    }

    public function estimate(int $consumption, ?array $tariff): ?int
    {
        if ($tariff === null) {
            return null;
        }

        $cost = $tariff['fixed_fee'];
        $previousLimit = 0;
        foreach ($tariff['blocks'] as $block) {
            $limit = $block['up_to'] ?? PHP_INT_MAX;
            $used = max(0, min($consumption, $limit) - $previousLimit);
            $cost += $used * $block['price'];
            $previousLimit = $limit;
        }

        return $cost;
    }

    public function flags(int $consumption, array $history): array
    {
        if (count($history) < 3) {
            return ['analysis' => 'unavailable', 'reasons' => []];
        }

        $recent = array_slice($history, 0, 3);
        sort($recent);
        $median = $recent[1];
        if ($median === 0) {
            return ['analysis' => 'unavailable', 'reasons' => []];
        }

        $high = $consumption > $median * config('swacam.anomaly_multiplier')
            && $consumption - $median >= config('swacam.anomaly_increase');

        return [
            'analysis' => $high ? 'high' : 'normal',
            'baseline' => $median,
            'reasons' => $high ? ["Pemakaian lebih dari 2× median tiga periode sebelumnya ({$median} m³), naik minimal 10 m³. Ini bukan diagnosis kebocoran."] : [],
        ];
    }
}
