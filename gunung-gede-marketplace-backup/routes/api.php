<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BasecampController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\TrailPointController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\TrailController;
use App\Http\Controllers\Api\WeatherController;
use App\Http\Controllers\Api\WishlistController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\CashbackController;
use App\Http\Controllers\Api\FaqController;


Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('/home', [\App\Http\Controllers\Api\HomeController::class, 'index']);
    Route::get('/settings', [\App\Http\Controllers\Api\HomeController::class, 'settings']);
    Route::get('/trails', [TrailController::class, 'index']);
    Route::get('/trails/{slug}', [TrailController::class, 'show']);
    Route::get('/trails/difficulty/{level}', [TrailController::class, 'byDifficulty']);
    Route::get('/basecamps', [BasecampController::class, 'index']);
    Route::get('/basecamps/by-package-type/{type}', [BasecampController::class, 'byPackageType']);
    Route::get('/basecamps/by-trail/{trailId}', [BasecampController::class, 'byTrail']);
    Route::get('/basecamps/{slug}', [BasecampController::class, 'show']);
    Route::get('/basecamps/{slug}/quota', [BasecampController::class, 'quota']);
    Route::get('/tnggp-quota', [\App\Http\Controllers\Api\TnggpQuotaController::class, 'index']);
    Route::get('/articles', [ArticleController::class, 'index']);
    Route::get('/articles/{slug}', [ArticleController::class, 'show']);
    Route::get('/basecamps/{basecampId}/reviews', [ReviewController::class, 'byBasecamp']);
    Route::get('/weather', [WeatherController::class, 'index']);
    Route::get('/trails/{slug}/points', [TrailPointController::class, 'points']);
    Route::get('/trails/{slug}/route', [TrailPointController::class, 'route']);
    Route::get('/faqs', [FaqController::class, 'index']);
    Route::get('/packages', [\App\Http\Controllers\Api\PackageController::class, 'index']);
    Route::get('/payment-settings', [PaymentController::class, 'settings']);
    Route::get('/activity-ticker', [App\Http\Controllers\Api\ActivityTickerController::class, 'index']);
    Route::get('/contacts', [\App\Http\Controllers\Api\ContactController::class, 'index']);
    Route::post('/webhook/fonnte', [\App\Http\Controllers\Api\FonnteWebhookController::class, 'handle']);
    Route::post('/whatsapp/teknorilis/webhook', [\App\Http\Controllers\Api\TeknorilisWebhookController::class, 'handle']);

    Route::get('/tickets/{uuid}/download-pdf', [\App\Http\Controllers\Api\TicketController::class, 'downloadPdf'])->name('api.tickets.download-pdf');

    // Auth API
    Route::get('/auth/settings', [AuthController::class, 'authSettings']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/google-login', [AuthController::class, 'googleLogin']);
    Route::post('/verify-phone', [AuthController::class, 'verifyPhone'])->name('api.verify.phone');
    Route::post('/verify-phone/resend', [AuthController::class, 'resendPhoneOtp'])->name('api.verify.phone.resend');

    // Forgot / Reset Password
    Route::post('/forgot-password', [App\Http\Controllers\Api\ForgotPasswordController::class, 'forgotPassword'])->name('api.forgot-password');
    Route::post('/verify-reset-otp', [App\Http\Controllers\Api\ForgotPasswordController::class, 'verifyResetOtp'])->name('api.verify-reset-otp');
    Route::post('/reset-password', [App\Http\Controllers\Api\ForgotPasswordController::class, 'resetPassword'])->name('api.reset-password');
    Route::post('/forgot-password/resend', [App\Http\Controllers\Api\ForgotPasswordController::class, 'resendResetOtp'])->name('api.forgot-password.resend');

    // Logistics & Certificate Verification (Public)
    Route::get('/logistics/calculate', [\App\Http\Controllers\Api\LogisticsController::class, 'calculate']);
    Route::get('/certificates/verify/{hash}', [\App\Http\Controllers\Api\CertificateController::class, 'verify']);

    // Protected API
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/private-file/{path}', [\App\Http\Controllers\Public\PrivateFileController::class, 'show'])->where('path', '.*');

        // Profile & Auth
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::post('/profile/update', [AuthController::class, 'updateProfile']);
        Route::post('/profile/password', [AuthController::class, 'updatePassword']);

        Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
            try {
                $socketId = $request->input('socket_id');
                $channelName = $request->input('channel_name');

                $key = \App\Domain\Settings\Models\Setting::getValue('pusher_app_key', env('PUSHER_APP_KEY', 'gedebooking_key'));
                $secret = \App\Domain\Settings\Models\Setting::getValue('pusher_app_secret', env('PUSHER_APP_SECRET', 'gedebooking_secret'));

                if ($socketId && $channelName) {
                    $stringToSign = $socketId . ':' . $channelName;
                    $signature = hash_hmac('sha256', $stringToSign, $secret);
                    return response()->json([
                        'auth' => $key . ':' . $signature
                    ]);
                }

                return response()->json(['error' => 'Invalid parameters'], 400);
            } catch (\Throwable $e) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
        });
        Route::post('/bookings', [BookingController::class, 'store'])->middleware('idempotency');
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/{uuid}', [BookingController::class, 'show']);
        Route::post('/bookings/{uuid}/cancel', [BookingController::class, 'cancel'])->middleware('throttle:10,1');
        Route::get('/payments/{uuid}', [PaymentController::class, 'show']);
        Route::post('/payments/{uuid}/upload-proof', [PaymentController::class, 'uploadProof'])->middleware('idempotency');
        Route::post('/payments/{uuid}/simulate', [PaymentController::class, 'simulate'])->middleware('role:super_admin');
        Route::post('/payments/{uuid}/ipaymu/checkout', [PaymentController::class, 'ipaymuCheckout'])->middleware('idempotency');
        Route::post('/reviews', [ReviewController::class, 'store']);
        Route::get('/tickets/{uuid}', [TicketController::class, 'show']);
        Route::get('/tickets/{uuid}/pdf', [TicketController::class, 'pdf']);

        // Rentals
        Route::post('/rentals/checkout', [\App\Http\Controllers\Api\RentalApiController::class, 'checkout']);
        Route::post('/rentals/{uuid}/upload-proof', [\App\Http\Controllers\Api\RentalApiController::class, 'uploadProof']);

        // Coupons
        Route::get('/coupons', [BookingController::class, 'availableCoupons']);
        Route::post('/coupons/apply', [BookingController::class, 'applyCoupon']);

        // Hiker reschedule & invoice
        Route::post('/bookings/{uuid}/reschedule', [BookingController::class, 'reschedule']);
        Route::delete('/bookings/{uuid}/reschedule', [BookingController::class, 'cancelReschedule']);
        Route::post('/bookings/{uuid}/refund-request', [BookingController::class, 'refundRequest'])->middleware('idempotency');
        Route::get('/bookings/{uuid}/invoice', [BookingController::class, 'invoice']);
        Route::get('/bookings/{uuid}/available-basecamps', [BookingController::class, 'availableBasecamps']);
        Route::post('/bookings/{uuid}/pick-basecamp', [BookingController::class, 'pickBasecamp']);

        // Hiker notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/mark-read', [NotificationController::class, 'markRead']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);

        // Hiker wishlist
        Route::get('/wishlists', [WishlistController::class, 'index']);
        Route::post('/wishlists/toggle/{basecampId}', [WishlistController::class, 'toggle']);

        // Cashback
        Route::get('/cashback', [CashbackController::class, 'index']);
        Route::post('/cashback/apply', [CashbackController::class, 'apply']);
        Route::post('/cashback/request-otp', [CashbackController::class, 'requestWithdrawalOtp']);
        Route::post('/cashback/withdraw', [CashbackController::class, 'withdraw']);

        // Devices/FCM tokens registration
        Route::post('/devices/register-token', [DeviceTokenController::class, 'register']);

        // Hiker Trips & Cloud Sync
        Route::get('/trips', [\App\Http\Controllers\Api\TripApiController::class, 'index']);
        Route::post('/trips/sync', [\App\Http\Controllers\Api\TripApiController::class, 'sync']);

        // Live GPS Tracking
        Route::post('/tracking', [\App\Http\Controllers\Api\TrackingController::class, 'store']);
        Route::post('/tracking/batch', [\App\Http\Controllers\Api\TrackingController::class, 'storeBatch']);
        Route::get('/tracking/{bookingUuid}', [\App\Http\Controllers\Api\TrackingController::class, 'show']);
        Route::get('/basecamp/tracking', [\App\Http\Controllers\Api\TrackingController::class, 'basecampTracking']);

        // Digital Certificate API
        Route::get('/bookings/{uuid}/certificate', [\App\Http\Controllers\Api\CertificateController::class, 'show']);
        Route::get('/bookings/{uuid}/certificate/pdf', [\App\Http\Controllers\Api\CertificateController::class, 'downloadPdf']);

        // Hiker Referral API
        Route::get('/referrals/me', [\App\Http\Controllers\Api\ReferralController::class, 'myReferral']);
    });
});
