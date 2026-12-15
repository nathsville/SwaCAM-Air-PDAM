<?php

namespace App\Jobs;

use App\Models\MeterPhoto;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PruneMeterPhotos implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(): void
    {
        MeterPhoto::where('created_at', '<', now()->subDays(config('swacam.photo_retention_days')))
            ->where('extraction_status', '!=', 'expired')->chunkById(100, function ($photos) {
                foreach ($photos as $photo) {
                    DB::transaction(function () use ($photo) {
                        $photo = MeterPhoto::lockForUpdate()->findOrFail($photo->id);
                        if (Storage::disk('local')->exists($photo->path) && ! Storage::disk('local')->delete($photo->path)) {
                            throw new RuntimeException('Penghapusan foto gagal; job akan diulang.');
                        }
                        $photo->update(['extraction_status' => 'expired']);
                    });
                }
            });
    }
}
