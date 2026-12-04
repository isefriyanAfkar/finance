<?php

namespace App\Http\Controllers;

use App\Services\TelegramBot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramBot $bot)
    {
        $secret = (string) config('services.telegram.webhook_secret');
        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            abort(404);
        }

        $update = $request->json()->all();

        // Telegram bisa mengirim ulang update yang sama; proses sekali saja.
        if (isset($update['update_id']) && ! Cache::add('tg_upd_'.$update['update_id'], 1, now()->addHours(6))) {
            return response()->json(['ok' => true]);
        }

        try {
            $bot->handle($update);
        } catch (\Throwable $e) {
            // Selalu jawab 200 agar Telegram tidak mengulang terus.
            Log::error('Telegram webhook gagal', ['error' => $e->getMessage(), 'update' => $update]);
        }

        return response()->json(['ok' => true]);
    }
}
