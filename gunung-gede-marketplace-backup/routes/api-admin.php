<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin & Basecamp Partner API Routes
|--------------------------------------------------------------------------
|
| Role-restricted endpoints for the basecamp mobile app and super admin.
| Loaded separately so the hiker app (api.php) stays light & focused.
|
*/

Route::prefix('v1')->middleware('throttle:api')->group(function () {

    Route::middleware('auth:sanctum')->group(function () {

        // Admin & Basecamp Partner Mobile API Endpoints
        Route::middleware('role:super_admin,admin_basecamp,basecamp_operator,operator,admin_rental')->prefix('basecamp')->group(function () {
            Route::get('/dashboard', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'index']);
            Route::get('/revenue-report', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'revenueReport']);
            Route::get('/contacts', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'contacts']);
            Route::get('/bookings', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'bookings']);
            Route::get('/bookings/{uuid}', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'bookingDetails']);
            Route::post('/bookings/{uuid}/confirm', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'confirmBooking']);
            Route::post('/bookings/{uuid}/reject', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'rejectBooking']);
            Route::post('/bookings/{uuid}/send-invoice', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'sendInvoiceToBooking']);
            Route::post('/bookings/{uuid}/send-ticket', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'sendTicketToBooking']);
            Route::post('/bookings/{uuid}/check-in-group', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'checkInGroup']);
            Route::post('/ticket/check-in', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'checkInTicket']);

            Route::get('/quota', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'quota']);
            Route::post('/quota/update', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'updateQuota']);

            Route::get('/packages', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'packages']);
            Route::post('/packages/store', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'storePackage']);
            Route::post('/packages/{id}/toggle-active', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'toggleActivePackage']);
            Route::post('/packages/{id}/update-price', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'updatePackagePrice']);
            Route::post('/packages/{id}/update', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'updatePackage']);
            Route::post('/packages/{id}/delete', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'deletePackage']);

            Route::post('/profile/update', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'updateProfile']);
            Route::post('/profile/gallery/{id}/delete', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'deleteGalleryPhoto']);

            // Reschedule Requests API
            Route::get('/reschedule-requests', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'rescheduleRequests']);
            Route::post('/reschedule-requests/{uuid}/approve', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'approveReschedule']);
            Route::post('/reschedule-requests/{uuid}/reject', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'rejectReschedule']);

            // Reviews API
            Route::get('/reviews', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'reviews']);
            Route::post('/reviews/{id}/reply', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'replyReview']);

            // Owner toggle own basecamp active/inactive
            Route::post('/toggle-active', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'toggleOwnBasecamp']);
        });

        // Notifications API (accessible by operational admins)
        Route::middleware('role:super_admin,admin_basecamp,basecamp_operator,operator,admin_rental')->prefix('basecamp')->group(function () {
            Route::get('/notifications', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'notifications']);
            Route::post('/notifications/mark-read', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'markNotificationsRead']);
        });

        // Rental items API (accessible by admin_rental too)
        Route::middleware('role:super_admin,admin_basecamp,basecamp_operator,operator,admin_rental')->prefix('basecamp')->group(function () {
            Route::get('/rental-items', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'rentalItems']);
            Route::post('/rental-items/store', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'rentalItemsStore']);
            Route::post('/rental-items/{id}/update', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'rentalItemsUpdate']);
            Route::post('/rental-items/{id}/update-stock', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'updateRentalStock']);
            Route::post('/rental-items/{id}/delete', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'rentalItemsDelete']);
        });

        // Super Admin Platform Management API Endpoints
        Route::middleware('role:super_admin')->prefix('admin')->group(function () {
            Route::get('/basecamps', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'adminBasecamps']);
            Route::post('/basecamps/{id}/toggle-active', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'toggleBasecampActive']);

            Route::get('/trails', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'adminTrails']);
            Route::post('/trails/{id}/toggle-active', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'toggleTrailActive']);

            Route::get('/users', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'adminUsers']);
            Route::post('/users/{id}/update-role', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'updateUserRole']);

            // Referral Settings (Super Admin only)
            Route::get('/settings/referral', [\App\Http\Controllers\Api\ReferralController::class, 'getAdminSettings']);
            Route::post('/settings/referral', [\App\Http\Controllers\Api\ReferralController::class, 'updateAdminSettings']);

            // Broadcast Announcement
            Route::post('/broadcast-announcement', [\App\Http\Controllers\Api\BasecampDashboardController::class, 'broadcastAnnouncement']);
        });
    });
});
