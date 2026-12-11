<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MagmaController;

Route::get('/', [MagmaController::class, 'index'])->name('magma.index');
Route::get('/gunung/{kodeGunung}', [MagmaController::class, 'detail'])->name('magma.detail');

Route::prefix('api')->group(function () {
    Route::post('/push/subscribe', [MagmaController::class, 'push'])->name('api.push.subscribe');
    Route::post('/push/update-lokasi', [MagmaController::class, 'updateLokasi'])->name('api.push.update-lokasi');
});
