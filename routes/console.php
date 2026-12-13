<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Penjadwalan Konsol
|--------------------------------------------------------------------------
| Laravel 11+ mendefinisikan jadwal di berkas ini (app/Console/Kernel.php
| tidak lagi dipakai). Sinkronisasi berjalan setiap 15 menit agar tetap
| menghormati batas polling API (minimal 60 detik, login maksimal 1x/jam).
*/

Schedule::command('magma:sync --all')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/magma-sync.log'));
