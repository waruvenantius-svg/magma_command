<?php

namespace App\Console;

use App\Console\Commands\SendPushNotification;
use App\Console\Commands\SyncMagmaData;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        SyncMagmaData::class,
        SendPushNotification::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('magma:sync --all')
            ->everyFifteenMinutes()
            ->withoutOverlapping();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
