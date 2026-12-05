<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Telegram
{
    public function call(string $method, array $payload = []): array
    {
        $token = config('services.telegram.token');
        if (! $token) {
            Log::warning('TELEGRAM_BOT_TOKEN belum diisi.');

            return ['ok' => false, 'description' => 'TELEGRAM_BOT_TOKEN kosong'];
        }

        $res = Http::timeout(15)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $payload);

        if (! $res->successful()) {
            Log::warning('Telegram API error', ['method' => $method, 'body' => $res->body()]);
        }

        return $res->json() ?? ['ok' => false];
    }

    public function send(int|string $chatId, string $text, ?array $keyboard = null): array
    {
        $payload = ['chat_id' => $chatId, 'text' => $text];
        if ($keyboard) {
            $payload['reply_markup'] = ['inline_keyboard' => $keyboard];
        }

        return $this->call('sendMessage', $payload);
    }

    public function edit(int|string $chatId, int $messageId, string $text, ?array $keyboard = null): array
    {
        $payload = ['chat_id' => $chatId, 'message_id' => $messageId, 'text' => $text];
        if ($keyboard !== null) {
            $payload['reply_markup'] = ['inline_keyboard' => $keyboard];
        }

        return $this->call('editMessageText', $payload);
    }

    public function answerCallback(string $id, ?string $text = null): void
    {
        $this->call('answerCallbackQuery', array_filter(['callback_query_id' => $id, 'text' => $text]));
    }
}
