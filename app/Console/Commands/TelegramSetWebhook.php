<?php

namespace App\Console\Commands;

use App\Services\Telegram;
use Illuminate\Console\Command;

class TelegramSetWebhook extends Command
{
    protected $signature = 'telegram:webhook {--info : Hanya tampilkan status webhook}';

    protected $description = 'Daftarkan webhook bot Telegram ke APP_URL/telegram/webhook';

    public function handle(Telegram $tg): int
    {
        if ($this->option('info')) {
            $this->line(json_encode($tg->call('getWebhookInfo'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        if (! config('services.telegram.token')) {
            $this->error('TELEGRAM_BOT_TOKEN kosong. Cek .env (pastikan tidak ada baris ganda yang kosong), lalu php artisan config:cache.');

            return self::FAILURE;
        }

        $url = rtrim((string) config('app.url'), '/');
        $secret = (string) config('services.telegram.webhook_secret');

        if (! str_starts_with($url, 'https://')) {
            $this->error('APP_URL harus diawali https:// (syarat Telegram).');

            return self::FAILURE;
        }
        if ($secret === '' || ! preg_match('/^[A-Za-z0-9_-]{1,256}$/', $secret)) {
            $this->error('TELEGRAM_WEBHOOK_SECRET kosong atau berisi karakter tidak valid (hanya A-Z a-z 0-9 _ -).');

            return self::FAILURE;
        }

        $res = $tg->call('setWebhook', [
            'url' => $url.'/telegram/webhook',
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query'],
            'drop_pending_updates' => true,
        ]);

        $tg->call('setMyCommands', ['commands' => [
            ['command' => 'menu', 'description' => 'Menu & bantuan'],
            ['command' => 'hari', 'description' => 'Ringkasan hari ini'],
            ['command' => 'minggu', 'description' => 'Ringkasan minggu ini'],
            ['command' => 'bulan', 'description' => 'Ringkasan bulan ini'],
            ['command' => 'kategori', 'description' => 'Kategori & anggaran'],
            ['command' => 'tambah', 'description' => 'Tambah kategori'],
            ['command' => 'anggaran', 'description' => 'Atur anggaran kategori'],
            ['command' => 'hapus', 'description' => 'Hapus kategori'],
            ['command' => 'batal', 'description' => 'Batalkan transaksi terakhir'],
        ]]);

        if (! ($res['ok'] ?? false)) {
            $this->error('Gagal: '.json_encode($res));

            return self::FAILURE;
        }

        $this->info("Webhook aktif: {$url}/telegram/webhook");

        return self::SUCCESS;
    }
}
