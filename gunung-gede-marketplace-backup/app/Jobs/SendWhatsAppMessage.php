<?php

namespace App\Jobs;

use App\Domain\Settings\Models\Setting;
use App\Services\TeknorilisWaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 5;
    public int $backoff = 10;

    public ?string $phone;
    public string $message;
    public ?string $mediaUrl;
    public ?string $filename;
    public string $mediaType;

    public function __construct(?string $phone, string $message, ?string $mediaUrl = null, ?string $filename = null, string $mediaType = 'document')
    {
        $this->phone = $phone;
        $this->message = $message;
        $this->mediaUrl = $mediaUrl;
        $this->filename = $filename;
        $this->mediaType = $mediaType;
    }

    public function handle(): void
    {
        $apiUrl = trim(Setting::getValue('whatsapp_api_url') ?? '');
        $apiToken = trim(Setting::getValue('whatsapp_api_token') ?? '');
        $provider = trim(Setting::getValue('whatsapp_provider', '') ?? '');

        if (empty($provider)) {
            $provider = str_contains($apiUrl, 'teknorilis') ? 'teknorilis' : 'fonnte';
        }

        if (!$apiToken) {
            return;
        }

        $targets = [];

        if ($this->phone) {
            $targets[] = $this->normalizePhone($this->phone);
        } else {
            $targets = \App\Domain\Settings\Models\AdminContact::where('type', 'whatsapp')
                ->whereNull('basecamp_id')
                ->where('is_active', true)
                ->pluck('value')
                ->map(fn($p) => $this->normalizePhone($p))
                ->toArray();

            if (empty($targets)) {
                $legacy = Setting::getValue('whatsapp_admin_number');
                if ($legacy) {
                    $targets[] = $this->normalizePhone($legacy);
                }
            }
        }

        $cleanMsg = \App\Helpers\NotificationHelper::sanitizeForWhatsApp($this->message);

        foreach ($targets as $target) {
            if ($provider === 'teknorilis') {
                $service = app(TeknorilisWaService::class);
                if (!empty($this->mediaUrl)) {
                    $service->sendMedia($target, $this->mediaUrl, $cleanMsg, $this->filename, $this->mediaType);
                } else {
                    $idempotencyKey = 'wa-' . (string)Str::uuid();
                    $service->sendText($target, $cleanMsg, $idempotencyKey);
                }
            } else {
                $payload = [
                    'target'  => $target,
                    'message' => $cleanMsg,
                ];

                if (!empty($this->mediaUrl)) {
                    $payload['url'] = $this->mediaUrl;
                    if (!empty($this->filename)) {
                        $payload['filename'] = $this->filename;
                    }
                }

                $response = Http::timeout(15)->withHeaders([
                    'Authorization' => $apiToken,
                ])->post($apiUrl ?: 'https://api.fonnte.com/send', $payload);

                if (!$response->successful()) {
                    $err = $response->json()['description'] ?? $response->json()['reason'] ?? $response->status();
                    throw new \RuntimeException("WhatsApp API returned non-success status for {$target}: {$err}");
                }
            }
        }
    }

    private static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }
        if (str_starts_with($phone, '+62')) {
            $phone = substr($phone, 1);
        }
        return $phone;
    }
}
