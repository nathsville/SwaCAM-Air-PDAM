<?php

use App\Http\Controllers\MeterPhotoController;
use App\Http\Controllers\ReadingController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [ReadingController::class, 'dashboard'])->name('dashboard');
    Route::get('readings/create', [ReadingController::class, 'create'])->name('readings.create');
    Route::get('readings', [ReadingController::class, 'index'])->name('readings.index');
    Route::post('readings/preview', [ReadingController::class, 'preview'])->name('readings.preview');
    Route::post('readings', [ReadingController::class, 'store'])->name('readings.store');
    Route::get('readings/{reading}', [ReadingController::class, 'show'])->name('readings.show');
    Route::post('operator/readings/{reading}/decision', [ReadingController::class, 'decision'])->name('readings.decision');
    Route::post('meter-photos', [MeterPhotoController::class, 'store'])->middleware('throttle:meter-upload')->name('photos.store');
    Route::post('meter-photos/{photo}/extract', [MeterPhotoController::class, 'extract'])->middleware('throttle:meter-ai')->name('photos.extract');
    Route::get('meter-photos/{photo}', [MeterPhotoController::class, 'show'])->name('photos.show');
});

require __DIR__.'/settings.php';
