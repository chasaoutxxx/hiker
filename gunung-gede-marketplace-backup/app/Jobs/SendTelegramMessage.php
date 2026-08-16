<?php

namespace App\Jobs;

use App\Domain\Settings\Models\Setting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendTelegramMessage implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 5;
    public int $backoff = 10;

    public string $message;

    public function __construct(string $message)
    {
        $this->message = $message;
    }

    public function handle(): void
    {
        $botToken = trim(Setting::getValue('telegram_bot_token') ?? '');
        $chatId = trim(Setting::getValue('telegram_chat_id') ?? '');

        if (!$botToken || !$chatId) {
            return;
        }

        $cleanMsg = strip_tags($this->message);
        $response = Http::timeout(10)->get("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $cleanMsg,
        ]);

        if (!$response->successful()) {
            $err = $response->json()['description'] ?? $response->status();
            throw new \RuntimeException("Telegram API returned non-success status: {$err}");
        }
    }
}
