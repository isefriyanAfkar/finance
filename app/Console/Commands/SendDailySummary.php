<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use App\Services\Telegram;
use Illuminate\Console\Command;

class SendDailySummary extends Command
{
    protected $signature = 'finance:ringkasan {period=hari : hari|minggu|bulan}';

    protected $description = 'Kirim ringkasan keuangan ke Telegram pemilik';

    public function handle(Telegram $tg, ReportService $reports): int
    {
        $owner = config('services.telegram.owner_id');
        if (! $owner) {
            $this->warn('TELEGRAM_OWNER_ID belum diisi.');

            return self::SUCCESS;
        }

        $period = $this->argument('period');
        if (! in_array($period, ['hari', 'minggu', 'bulan'], true)) {
            $this->error('Periode harus hari, minggu, atau bulan.');

            return self::FAILURE;
        }

        $tg->send($owner, $reports->text($period));

        return self::SUCCESS;
    }
}
