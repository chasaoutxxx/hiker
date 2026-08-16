<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Domain\Settings\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use App\Domain\Notification\Models\Notification;
use App\Domain\Notification\Observers\NotificationObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        if (app()->environment('production') && config('app.debug')) {
            config(['app.debug' => false]);
        }

        // Register Observers
        Notification::observe(NotificationObserver::class);

        if ($this->app->runningInConsole() && !app()->runningUnitTests() && !str_contains(request()->server('argv')[1] ?? '', 'queue')) {
            // Only skip for non-queue console commands (like migrate, clear cache)
            // But let queue workers (which run in console) load the settings!
            return;
        }

        try {
            if (Schema::hasTable('settings')) {
                // Mail config override from DB
                $mailHost  = Setting::getValue('mail_host', env('MAIL_HOST', '127.0.0.1'));
                $mailPort  = Setting::getValue('mail_port', env('MAIL_PORT', '587'));
                $mailUser  = Setting::getValue('mail_username', env('MAIL_USERNAME'));
                $mailPass  = Setting::getValue('mail_password', env('MAIL_PASSWORD'));
                $mailEnc   = Setting::getValue('mail_encryption', env('MAIL_ENCRYPTION', 'tls'));
                $mailFrom  = Setting::getValue('mail_from_address', env('MAIL_FROM_ADDRESS', 'hello@example.com'));
                $mailName  = Setting::getValue('mail_from_name', env('MAIL_FROM_NAME', 'Example'));

                config([
                    'mail.mailers.smtp.host'       => $mailHost,
                    'mail.mailers.smtp.port'       => $mailPort,
                    'mail.mailers.smtp.username'   => $mailUser,
                    'mail.mailers.smtp.password'   => $mailPass,
                    'mail.mailers.smtp.encryption' => $mailEnc,
                    'mail.from.address'            => $mailFrom,
                    'mail.from.name'               => $mailName,
                ]);

                $pusherActive  = Setting::getValue('pusher_active', '0');
                $pusherKey     = Setting::getValue('pusher_app_key', env('PUSHER_APP_KEY'));
                $pusherSecret  = Setting::getValue('pusher_app_secret', env('PUSHER_APP_SECRET'));
                $pusherAppId   = Setting::getValue('pusher_app_id', env('PUSHER_APP_ID'));
                $pusherCluster = Setting::getValue('pusher_app_cluster', env('PUSHER_APP_CLUSTER', 'ap1'));

                // Hanya aktifkan pusher JIKA diaktifkan di setting DAN semua key tidak kosong
                $shouldEnablePusher = ($pusherActive === '1') 
                    && !empty($pusherKey) 
                    && !empty($pusherSecret) 
                    && !empty($pusherAppId);

                if ($shouldEnablePusher) {
                    config([
                        'broadcasting.default'                             => 'pusher',
                        'broadcasting.connections.pusher.app_id'          => $pusherAppId,
                        'broadcasting.connections.pusher.key'             => $pusherKey,
                        'broadcasting.connections.pusher.secret'          => $pusherSecret,
                        'broadcasting.connections.pusher.options.cluster' => $pusherCluster,
                        'broadcasting.connections.pusher.options.useTLS'  => true,
                    ]);
                } else {
                    config(['broadcasting.default' => 'log']);
                }
            } else {
                $this->fallbackToEnvPusher();
            }
        } catch (\Exception $e) {
            // Fallback jika database belum ada atau bermasalah
            $this->fallbackToEnvPusher();
        }
    }

    private function fallbackToEnvPusher(): void
    {
        $key = env('PUSHER_APP_KEY');
        $secret = env('PUSHER_APP_SECRET');
        $appId = env('PUSHER_APP_ID');

        if (!empty($key) && !empty($secret) && !empty($appId)) {
            config([
                'broadcasting.default'                             => 'pusher',
                'broadcasting.connections.pusher.key'             => $key,
                'broadcasting.connections.pusher.secret'          => $secret,
                'broadcasting.connections.pusher.app_id'         => $appId,
                'broadcasting.connections.pusher.options.cluster' => env('PUSHER_APP_CLUSTER', 'ap1'),
                'broadcasting.connections.pusher.options.useTLS'  => true,
            ]);
        } else {
            config(['broadcasting.default' => 'log']);
        }
    }
}

