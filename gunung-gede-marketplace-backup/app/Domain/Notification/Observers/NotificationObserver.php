<?php

namespace App\Domain\Notification\Observers;

use App\Domain\Notification\Models\Notification;
use Illuminate\Support\Facades\Log;

class NotificationObserver
{
    /**
     * Handle the Notification "created" event.
     */
    public function created(Notification $notification): void
    {
        if (!config('firebase.credentials.file') || !file_exists(config('firebase.credentials.file'))) {
            return;
        }

        try {
            $tokens = $notification->user->devices()->pluck('fcm_token')->toArray();

            if (empty($tokens)) {
                return;
            }

            $messaging = app('firebase.messaging');
            $message = \Kreait\Firebase\Messaging\CloudMessage::new()
                ->withNotification(\Kreait\Firebase\Messaging\Notification::create(
                    $notification->title,
                    $notification->message
                ))
                ->withData([
                    'type' => $notification->type ?? '',
                    'reference_type' => $notification->reference_type ?? '',
                    'reference_id' => (string) ($notification->reference_id ?? ''),
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]);

            $report = $messaging->sendMulticast($message, $tokens);
            Log::info("FCM sent for user {$notification->user_id}. Success: {$report->successes()->count()}, Failures: {$report->failures()->count()}");

        } catch (\Exception $e) {
            Log::warning('FCM skipped: ' . $e->getMessage());
        }
    }
}
