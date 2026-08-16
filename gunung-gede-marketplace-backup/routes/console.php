<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('bookings:cancel-expired')->everyFiveMinutes();
// Prune old bookings (soft-deleted) monthly. Default retention from config/cleanup.php
// Schedule prune monthly but respect admin settings: booking_prune_schedule_enabled and booking_prune_schedule_mode
Schedule::call(function () {
    $enabled = (\App\Domain\Settings\Models\Setting::getValue('booking_prune_schedule_enabled', '0') === '1');
    if (!$enabled) return;
    $mode = \App\Domain\Settings\Models\Setting::getValue('booking_prune_schedule_mode', 'dry-run');
    $months = (int) (\App\Domain\Settings\Models\Setting::getValue('booking_prune_months', config('cleanup.booking_retention_months', 12)));

    $args = ['--months' => $months, '--cascade' => true];
    if ($mode === 'dry-run') $args['--dry-run'] = true;
    \Artisan::call('bookings:prune', $args);
})->monthly();

Schedule::call(function () {
    (new \App\Services\WeatherService())->getForecastData();
})->hourly();

// Prune old notifications weekly. Default retention: 6 months
Schedule::call(function () {
    $enabled = (\App\Domain\Settings\Models\Setting::getValue('notification_prune_schedule_enabled', '0') === '1');
    if (!$enabled) return;
    $months = (int) (\App\Domain\Settings\Models\Setting::getValue('notification_retention_months', '6'));
    \Artisan::call('notifications:prune', ['--months' => $months, '--force' => true]);
})->weekly();

// Clear expired OTP tokens every hour
Schedule::command('otp:cleanup', ['--hours' => 1])->hourly();

// Automatically generate default quotas daily
Schedule::command('quotas:generate-defaults')->daily();

