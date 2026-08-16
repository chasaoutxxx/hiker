<?php

namespace App\Console\Commands;

use App\Domain\Settings\Models\Setting;
use Illuminate\Console\Command;

class EncryptSettingTokens extends Command
{
    protected $signature = 'settings:encrypt-tokens';
    protected $description = 'Encrypt existing plaintext token values in settings table';

    public function handle()
    {
        $keys = ['whatsapp_api_token', 'telegram_bot_token'];

        foreach ($keys as $key) {
            $settings = Setting::where('key', $key)->get();
            foreach ($settings as $setting) {
                $raw = $setting->getRawOriginal('value');
                if ($raw !== null && !str_starts_with($raw, 'eyJ')) {
                    $setting->value = $raw;
                    $setting->save();
                    $this->info("Encrypted: {$key}");
                } else {
                    $this->warn("Already encrypted or empty: {$key}");
                }
            }
        }

        $this->info('Done.');
    }
}