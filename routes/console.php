<?php

use Illuminate\Support\Facades\Schedule;

// Ringkasan otomatis ke Telegram. Butuh cron: * * * * * php artisan schedule:run
Schedule::command('finance:ringkasan hari')->dailyAt(config('finance.daily_summary_at', '21:00'));
Schedule::command('finance:ringkasan minggu')->weeklyOn(0, '20:00');   // Minggu malam
Schedule::command('finance:ringkasan bulan')->lastDayOfMonth('20:30');
