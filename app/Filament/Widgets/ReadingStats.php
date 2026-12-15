<?php

namespace App\Filament\Widgets;

use App\Models\Reading;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReadingStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Menunggu verifikasi', Reading::where('status', 'submitted')->count())->description('Laporan pelanggan belum diputuskan'),
            Stat::make('Disetujui', Reading::where('status', 'approved')->where('seeded', false)->count())->description('Tidak termasuk histori seed demo'),
            Stat::make('Prioritas pemeriksaan', Reading::where('status', 'submitted')->where('flags->analysis', 'high')->count())->description('Indikasi pemakaian tinggi, bukan diagnosis'),
        ];
    }
}
