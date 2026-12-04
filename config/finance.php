<?php

return [
    // Kunci rahasia untuk membuka dashboard: https://domainanda.com/masuk/{FINANCE_ACCESS_KEY}
    'access_key' => env('FINANCE_ACCESS_KEY'),

    // Jam pengiriman ringkasan harian ke Telegram (zona waktu APP_TIMEZONE).
    'daily_summary_at' => env('FINANCE_DAILY_SUMMARY_AT', '21:00'),
];
