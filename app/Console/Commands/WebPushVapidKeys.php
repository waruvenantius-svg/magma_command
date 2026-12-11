<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class WebPushVapidKeys extends Command
{
    protected $signature = 'web-push:vapid-keys';
    protected $description = 'Generate VAPID public/private key pair untuk Web Push Notification';

    public function handle(): int
    {
        $vapid = VAPID::createVapidKeys();

        $publicKey = $vapid['publicKey'];
        $privateKey = $vapid['privateKey'];

        $this->info('=== VAPID Keys berhasil dihasilkan ===');
        $this->line('');
        $this->line('VAPID_PUBLIC_KEY=' . $publicKey);
        $this->line('VAPID_PRIVATE_KEY=' . $privateKey);
        $this->line('');
        $this->line('Tambahkan baris berikut ke berkas .env:');
        $this->comment('VAPID_PUBLIC_KEY=' . $publicKey);
        $this->comment('VAPID_PRIVATE_KEY=' . $privateKey);
        $this->comment('VAPID_SUBJECT=mailto:admin@example.com');
        $this->line('');
        $this->line('Lalu jalankan: php artisan config:clear');

        return 0;
    }
}
