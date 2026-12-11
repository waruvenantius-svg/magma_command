<?php

namespace App\Providers;

use App\Console\Commands\SendPushNotification;
use App\Console\Commands\SyncMagmaData;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\MagmaService::class, function ($app) {
            return new \App\Services\MagmaService();
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncMagmaData::class,
                SendPushNotification::class,
            ]);
        }
    }
}
