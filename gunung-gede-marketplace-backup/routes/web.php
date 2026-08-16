<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Payment\PaymentController;
use App\Http\Controllers\Dashboard\UserDashboardController;
use App\Http\Controllers\Basecamp\BasecampDashboardController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\Basecamp\BasecampController as AdminBasecampController;
use App\Http\Controllers\Admin\Trail\TrailController as AdminTrailController;

use App\Http\Controllers\Admin\Booking\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\Facility\FacilityController as AdminFacilityController;
use App\Http\Controllers\Admin\Faq\FaqController as AdminFaqController;

use App\Http\Controllers\Admin\WhyUs\WhyUsController as AdminWhyUsController;
use App\Http\Controllers\Admin\Coupon\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\User\UserController as AdminUserController;
use App\Http\Controllers\Admin\Expense\ExpenseController as AdminExpenseController;
use App\Http\Controllers\Admin\Review\ReviewController as AdminReviewController;

use App\Http\Controllers\Admin\Setting\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\Setting\ActivityController as AdminActivityController;
use App\Http\Controllers\Wishlist\WishlistController;

// Sitemap & Robots
Route::get('/robots.txt', function () {
    $sitemapUrl = rtrim(config('app.url'), '/') . '/sitemap.xml';
    $content = "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /dashboard/\nDisallow: /basecamp/dashboard/\nDisallow: /api/\nDisallow: /booking/\nDisallow: /payment/\n\nSitemap: $sitemapUrl";
    return response($content, 200)->header('Content-Type', 'text/plain');
});
Route::get('/sitemap.xml', function () {
    $basecamps = \App\Domain\Basecamp\Models\Basecamp::where('status', 'active')
        ->where('slug', 'not like', 'dummy%')
        ->where('slug', 'not like', '%dummy%')
        ->where('slug', 'not like', 'test%')
        ->where('slug', 'not like', '%test%')
        ->get(['slug', 'updated_at']);

    $trails = \App\Domain\Trail\Models\Trail::where('is_active', true)
        ->where('slug', 'not like', 'dummy%')
        ->where('slug', 'not like', '%dummy%')
        ->where('slug', 'not like', 'test%')
        ->where('slug', 'not like', '%test%')
        ->get(['slug', 'updated_at']);

    return response()->view('seo.sitemap', compact('basecamps', 'trails'))->header('Content-Type', 'text/xml');
});

// Public / Guest Routes
Route::get('/', function (Request $request) {
    return app(HomeController::class)->index($request);
})->name('home');

Route::get('/trails', [HomeController::class, 'trails'])->name('public.trails.index');
Route::get('/trail/{slug}', [HomeController::class, 'trail'])->name('trail.show');
Route::get('/basecamps', [HomeController::class, 'basecamps'])->name('public.basecamps.index');
Route::get('/faq', [HomeController::class, 'faq'])->name('faq');
Route::get('/testimonials', [HomeController::class, 'testimonials'])->name('public.testimonials');
Route::get('/regulasi-pendakian', [HomeController::class, 'regulasi'])->name('regulasi');
Route::get('/img-thumb/{w}/{h}/{path}', [\App\Http\Controllers\Public\ImageController::class, 'thumbnail'])->name('image.thumbnail')->where('path', '.*');

// Public Certificate Verification & Download
Route::get('/certificates/verify/{hash}', [\App\Http\Controllers\Public\CertificateController::class, 'verify'])->name('certificate.verify');
Route::get('/certificates/download/{hash}', [\App\Http\Controllers\Public\CertificateController::class, 'download'])->name('certificate.download');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle.custom:register');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle.custom:login');
    
    // Forgot / Reset Password Routes
    Route::get('/forgot-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLink'])->name('password.email')->middleware('throttle.custom:forgot-password');
    Route::get('/reset-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'resetPassword'])->name('password.update');
    
    // Google OAuth Routes
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

// Phone Verification Routes (guest — user not yet logged in after registration)
Route::get('/verify-phone', [AuthController::class, 'showPhoneVerification'])->name('verify.phone');
Route::post('/verify-phone', [AuthController::class, 'verifyPhone'])->name('verify.phone.submit');
Route::post('/verify-phone/resend', [AuthController::class, 'resendPhoneOtp'])->name('verify.phone.resend');

// Email Verification Routes
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [AuthController::class, 'showVerificationNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->name('verification.send');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Booking Checkout
    Route::get('/booking/checkout/{package_slug}', [BookingController::class, 'checkoutForm'])->name('booking.checkout');
    Route::post('/booking/checkout', [BookingController::class, 'processCheckout'])->name('booking.process')->middleware('throttle.custom:checkout');
    Route::post('/booking/checkout/apply-coupon', [BookingController::class, 'applyCoupon'])->name('booking.apply-coupon')->middleware('throttle.custom:checkout');
    Route::get('/booking/success/{uuid}', [BookingController::class, 'success'])->name('booking.success');

    // Payment Flow
    Route::get('/payment/{uuid}', [PaymentController::class, 'paymentPage'])->name('payment.show');
    Route::post('/payment/upload-proof/{uuid}', [PaymentController::class, 'uploadProof'])->name('payment.upload-proof')->middleware('idempotency');

    // iPaymu Payment Gateway
    Route::post('/payment/ipaymu/checkout/{uuid}', [App\Http\Controllers\Payment\IpaymuController::class, 'checkout'])->name('payment.ipaymu.checkout')->middleware('idempotency');

// Private file serving
Route::get('/private-file/{path}', [\App\Http\Controllers\Public\PrivateFileController::class, 'show'])
    ->name('private.file')
    ->where('path', '.*');


// Download Form Pendaki (accessible by all authenticated users)
    Route::get('/download-form', [BasecampDashboardController::class, 'downloadForm'])->name('download-form');

    // User / Pendaki Dashboard
    Route::prefix('dashboard')->name('user.')->middleware('no-store')->group(function () {
        Route::get('/', [UserDashboardController::class, 'index'])->name('index');
        Route::get('/profile', [UserDashboardController::class, 'profile'])->name('profile');
        Route::post('/profile/update', [UserDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::get('/notifications', [UserDashboardController::class, 'notifications'])->name('notifications');
        Route::get('/notifications/unread-count', [UserDashboardController::class, 'unreadCount'])->name('notifications.unread');
        Route::get('/booking/{uuid}', [UserDashboardController::class, 'bookingDetail'])->name('booking.detail');
        Route::get('/ticket/{uuid}', [UserDashboardController::class, 'ticket'])->name('ticket');
        Route::get('/ticket/{uuid}/pdf', [UserDashboardController::class, 'downloadTicket'])->name('ticket.pdf');
        Route::get('/invoice/{uuid}', [UserDashboardController::class, 'invoice'])->name('invoice');
        Route::post('/booking/{uuid}/review', [UserDashboardController::class, 'storeReview'])->name('booking.review.store');
        Route::get('/booking/{uuid}/reschedule', [UserDashboardController::class, 'showRescheduleForm'])->name('booking.reschedule');
        Route::post('/booking/{uuid}/reschedule', [UserDashboardController::class, 'processReschedule'])->name('booking.reschedule.process');
        Route::get('/booking/{uuid}/available-basecamps', [UserDashboardController::class, 'availableBasecamps'])->name('booking.available-basecamps');
        Route::post('/booking/{uuid}/pick-basecamp', [UserDashboardController::class, 'pickBasecamp'])->name('booking.pick-basecamp.store');
        Route::post('/booking/{uuid}/refund-request', [UserDashboardController::class, 'storeRefundRequest'])->name('booking.refund-request.store');

        // Wishlist
        Route::get('/wishlists', [WishlistController::class, 'index'])->name('wishlists');

        // Cashback
        Route::post('/cashback/request-otp', [UserDashboardController::class, 'requestCashbackOtp'])->name('cashback.request-otp');
        Route::post('/cashback/withdraw', [UserDashboardController::class, 'cashbackWithdraw'])->name('cashback.withdraw');

        // Referral
        Route::get('/referral', [UserDashboardController::class, 'referral'])->name('referral');
    });

    // Wishlist Toggle (AJAX)
    Route::post('/wishlist/toggle/{basecampId}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

    // Basecamp Operational Management
    Route::prefix('basecamp')->name('basecamp.')->group(function () {
        Route::middleware('role:super_admin,admin_basecamp')->group(function () {
            Route::get('/dashboard', [BasecampDashboardController::class, 'index'])->name('dashboard')->middleware('no-store');
            Route::get('/bookings', [BasecampDashboardController::class, 'bookings'])->name('bookings');
            Route::get('/booking/{id}', [BasecampDashboardController::class, 'bookingDetails'])->name('booking.show');
            Route::post('/ticket/check-in', [BasecampDashboardController::class, 'checkInTicket'])->name('ticket.checkin');



            // Reviews Management
            Route::get('/reviews', [BasecampDashboardController::class, 'reviews'])->name('reviews');
            Route::post('/reviews/{id}/reply', [BasecampDashboardController::class, 'replyReview'])->name('reviews.reply');

            // Kontak Basecamp Directory
            Route::get('/kontak', [BasecampDashboardController::class, 'kontak'])->name('kontak');

            // Basecamp Settings
            Route::get('/settings', [BasecampDashboardController::class, 'settings'])->name('settings');
            Route::post('/settings/update', [BasecampDashboardController::class, 'updateSettings'])->name('settings.update');
            Route::get('/settings/photo/{id}/delete', [BasecampDashboardController::class, 'deleteGalleryPhoto'])->name('settings.photo.delete');
            // Send Ticket Info & Invoice
            Route::post('/booking/{id}/send-ticket-info', [BasecampDashboardController::class, 'sendTicketInfo'])->name('booking.send-ticket-info');
            Route::post('/booking/{id}/send-invoice', [BasecampDashboardController::class, 'sendInvoice'])->name('booking.send-invoice');

            // Packages & Quota Management
            Route::get('/packages', [BasecampDashboardController::class, 'packages'])->name('packages');
            Route::get('/packages/create', [BasecampDashboardController::class, 'createPackage'])->name('packages.create');
            Route::post('/packages/store', [BasecampDashboardController::class, 'storePackage'])->name('packages.store');
            Route::get('/packages/{id}/edit', [BasecampDashboardController::class, 'editPackage'])->name('packages.edit');
            Route::post('/packages/{id}/update', [BasecampDashboardController::class, 'updatePackage'])->name('packages.update');
            Route::post('/packages/{id}/delete', [BasecampDashboardController::class, 'deletePackage'])->name('packages.delete');
            Route::post('/packages/{id}/toggle-active', [BasecampDashboardController::class, 'toggleActivePackage'])->name('packages.toggle-active');

            // Rental item management owned by each basecamp
            Route::get('/rental-items', [BasecampDashboardController::class, 'rentalItemsIndex'])->name('rental-items.index');
            Route::get('/rental-items/create', [BasecampDashboardController::class, 'rentalItemsCreate'])->name('rental-items.create');
            Route::post('/rental-items/store', [BasecampDashboardController::class, 'rentalItemsStore'])->name('rental-items.store');
            Route::get('/rental-items/{id}/edit', [BasecampDashboardController::class, 'rentalItemsEdit'])->name('rental-items.edit');
            Route::post('/rental-items/{id}/update', [BasecampDashboardController::class, 'rentalItemsUpdate'])->name('rental-items.update');
            Route::post('/rental-items/{id}/delete', [BasecampDashboardController::class, 'rentalItemsDelete'])->name('rental-items.delete');

            Route::get('/quota', [BasecampDashboardController::class, 'quota'])->name('quota');
            Route::post('/quota/update', [BasecampDashboardController::class, 'updateQuota'])->name('quota.update');
            Route::get('/reschedule-requests', [BasecampDashboardController::class, 'rescheduleRequests'])->name('booking.reschedule-requests');
            Route::post('/booking/{uuid}/reschedule/approve', [BasecampDashboardController::class, 'approveReschedule'])->name('booking.reschedule.approve');
            Route::post('/booking/{uuid}/reschedule/reject', [BasecampDashboardController::class, 'rejectReschedule'])->name('booking.reschedule.reject');
        });

        // Notifications for operational admins
        Route::middleware('role:super_admin,admin_basecamp')->group(function () {
            Route::get('/notifications', [BasecampDashboardController::class, 'notifications'])->name('notifications');
            Route::get('/notifications/unread-count', [BasecampDashboardController::class, 'unreadCount'])->name('notifications.unread');
        });

        // Super Admin only: Confirm/Reject Payments, Password Reset
        Route::middleware('role:super_admin')->group(function () {
            Route::post('/booking/{uuid}/confirm', [PaymentController::class, 'confirmPayment'])->name('booking.confirm');
            Route::post('/booking/{uuid}/reject', [PaymentController::class, 'rejectPayment'])->name('booking.reject');
            Route::post('/booking/{uuid}/refund', [PaymentController::class, 'processRefund'])->name('booking.refund');
            Route::post('/booking/{uuid}/refund-request/toggle', [PaymentController::class, 'toggleRefundRequest'])->name('booking.refund-request.toggle');
            Route::get('/refund-requests', [PaymentController::class, 'refundRequests'])->name('refund-requests');
            Route::post('/refund-request/{id}/approve', [PaymentController::class, 'approveRefundRequest'])->name('refund-request.approve');
            Route::post('/refund-request/{id}/reject', [PaymentController::class, 'rejectRefundRequest'])->name('refund-request.reject');
            Route::post('/kontak/{id}/reset-password', [BasecampDashboardController::class, 'resetPassword'])->name('kontak.reset-password');
        });
    });

    // Switch Basecamp Route for Super Admin
    Route::post('/admin/switch-basecamp', function(\Illuminate\Http\Request $request) {
        session(['active_basecamp_id' => $request->basecamp_id]);
        if ($request->filled('redirect_to')) {
            return redirect()->route($request->redirect_to)->with('success', 'Basecamp operasional berhasil dialihkan.');
        }
        return back()->with('success', 'Basecamp operasional berhasil dialihkan.');
    })->name('admin.switch-basecamp')->middleware(['auth', 'role:super_admin']);

    // Admin Dashboard
    Route::middleware(['role:super_admin', 'verified', 'admin.ip'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard')->middleware('no-store');
        Route::get('/tracking/live-data', [AdminDashboardController::class, 'liveTrackingData'])->name('tracking.live');
        Route::post('/tracking/toggle', [AdminDashboardController::class, 'toggleTracking'])->name('tracking.toggle');
        
        // Basecamp CRUD
        Route::get('/basecamps', [AdminBasecampController::class, 'basecamps'])->name('basecamps');
        Route::get('/basecamps/create', [AdminBasecampController::class, 'createBasecamp'])->name('basecamps.create');
        Route::post('/basecamps/store', [AdminBasecampController::class, 'storeBasecamp'])->name('basecamps.store');
        Route::get('/basecamps/{id}/edit', [AdminBasecampController::class, 'editBasecamp'])->name('basecamps.edit');
        Route::post('/basecamps/{id}/update', [AdminBasecampController::class, 'updateBasecamp'])->name('basecamps.update');
        Route::post('/basecamps/{id}/delete', [AdminBasecampController::class, 'deleteBasecamp'])->name('basecamps.delete');
        Route::post('/basecamps/photos/{id}/delete', [AdminBasecampController::class, 'deleteBasecampPhoto'])->name('basecamps.photos.delete');
        
        Route::post('/basecamp/approve/{id}', [AdminBasecampController::class, 'approveBasecamp'])->name('basecamp.approve');
        Route::post('/basecamp/reject/{id}', [AdminBasecampController::class, 'rejectBasecamp'])->name('basecamp.reject');
        
        // Trails CRUD
        Route::get('/trails', [AdminTrailController::class, 'trails'])->name('trails');
        Route::get('/trails/create', [AdminTrailController::class, 'createTrail'])->name('trails.create');
        Route::post('/trails/store', [AdminTrailController::class, 'storeTrail'])->name('trails.store');
        Route::get('/trails/{id}/edit', [AdminTrailController::class, 'editTrail'])->name('trails.edit');
        Route::post('/trails/{id}/update', [AdminTrailController::class, 'updateTrail'])->name('trails.update');
        Route::post('/trails/{id}/delete', [AdminTrailController::class, 'deleteTrail'])->name('trails.delete');

        Route::get('/settings', [AdminSettingController::class, 'settings'])->name('settings');
        Route::get('/settings/google', fn() => redirect('/admin/settings#tab-oauth'))->name('settings.google');
        Route::get('/settings/pusher', fn() => redirect('/admin/settings#tab-pusher'))->name('settings.pusher');
        Route::get('/settings/kontak', fn() => redirect('/admin/settings#tab-kontak-admin'))->name('settings.kontak');
        Route::get('/settings/pemeliharaan', fn() => redirect('/admin/settings#tab-maintenance'))->name('settings.pemeliharaan');
        Route::get('/settings/sosial', fn() => redirect('/admin/settings#tab-sosial'))->name('settings.sosial');
        Route::post('/settings/update', [AdminSettingController::class, 'updateSettings'])->name('settings.update');

        Route::get('/referral-settings', [AdminSettingController::class, 'referralSettings'])->name('referral-settings.index');
        Route::get('/referral-settings/user/{user}', [AdminSettingController::class, 'referralUserDetail'])->name('referral-settings.user-detail');
        Route::post('/referral-settings/update', [AdminSettingController::class, 'updateReferralSettings'])->name('referral-settings.update');
        Route::post('/settings/test-telegram', [AdminSettingController::class, 'testTelegram'])->name('settings.test-telegram');
        Route::post('/settings/test-whatsapp', [AdminSettingController::class, 'testWhatsApp'])->name('settings.test-whatsapp');
        Route::post('/settings/admin-contacts', [AdminSettingController::class, 'storeAdminContact'])->name('settings.admin-contacts.store');
        Route::post('/settings/admin-contacts/{id}/update', [AdminSettingController::class, 'updateAdminContact'])->name('settings.admin-contacts.update');
        Route::post('/settings/admin-contacts/{id}/toggle', [AdminSettingController::class, 'toggleAdminContact'])->name('settings.admin-contacts.toggle');
        Route::post('/settings/admin-contacts/{id}/delete', [AdminSettingController::class, 'destroyAdminContact'])->name('settings.admin-contacts.delete');
        Route::post('/settings/test-email', [AdminSettingController::class, 'testEmail'])->name('settings.test-email');
        Route::post('/settings/run-prune', [AdminSettingController::class, 'runPrune'])->name('settings.run-prune');
        Route::post('/settings/clear-cache', [AdminSettingController::class, 'clearCache'])->name('settings.clear-cache');

        // Dedicated Maintenance & Prune Page
        Route::get('/maintenance', [AdminSettingController::class, 'maintenance'])->name('maintenance');
        Route::post('/maintenance/run-prune', [AdminSettingController::class, 'runPrune'])->name('maintenance.run-prune');
        Route::post('/maintenance/clear-cache', [AdminSettingController::class, 'clearCache'])->name('maintenance.clear-cache');
        Route::post('/maintenance/update-schedule', [AdminSettingController::class, 'updateMaintenanceSchedule'])->name('maintenance.update-schedule');

        // Information & Legal Center
        Route::get('/info-center', [AdminSettingController::class, 'infoCenter'])->name('info-center');
        Route::post('/info-center/update', [AdminSettingController::class, 'updateInfoCenter'])->name('info-center.update');

        // Facilities CRUD
        Route::get('/facilities', [AdminFacilityController::class, 'facilities'])->name('facilities');
        Route::get('/facilities/create', [AdminFacilityController::class, 'createFacility'])->name('facilities.create');
        Route::post('/facilities/store', [AdminFacilityController::class, 'storeFacility'])->name('facilities.store');
        Route::get('/facilities/{id}/edit', [AdminFacilityController::class, 'editFacility'])->name('facilities.edit');
        Route::post('/facilities/{id}/update', [AdminFacilityController::class, 'updateFacility'])->name('facilities.update');
        Route::post('/facilities/{id}/delete', [AdminFacilityController::class, 'deleteFacility'])->name('facilities.delete');

        // FAQ CRUD
        Route::get('/faqs', [AdminFaqController::class, 'faqs'])->name('faqs');
        Route::get('/faqs/create', [AdminFaqController::class, 'createFaq'])->name('faqs.create');
        Route::post('/faqs/store', [AdminFaqController::class, 'storeFaq'])->name('faqs.store');
        Route::get('/faqs/{id}/edit', [AdminFaqController::class, 'editFaq'])->name('faqs.edit');
        Route::post('/faqs/{id}/update', [AdminFaqController::class, 'updateFaq'])->name('faqs.update');
        Route::post('/faqs/{id}/delete', [AdminFaqController::class, 'deleteFaq'])->name('faqs.delete');
        // Booking Management
        Route::get('/bookings', [AdminBookingController::class, 'allBookings'])->name('bookings.all');
        Route::get('/bookings/pending', [AdminBookingController::class, 'pendingBookings'])->name('bookings.pending');
        Route::get('/bookings/{uuid}', [AdminBookingController::class, 'bookingDetail'])->name('bookings.show');
        Route::post('/booking/{uuid}/confirm', [PaymentController::class, 'confirmPayment'])->name('booking.confirm');
        Route::post('/booking/{uuid}/reject', [PaymentController::class, 'rejectPayment'])->name('booking.reject');

        // Admin reassign basecamp
        Route::post('/booking/{uuid}/reassign-basecamp', [AdminBookingController::class, 'reassignBasecamp'])->name('booking.reassign-basecamp');

        // Send Hiker Invoice
        Route::post('/bookings/{uuid}/send-invoice', [AdminBookingController::class, 'sendInvoice'])->name('send-invoice');
        Route::post('/bookings/{uuid}/send-ticket-info', [AdminBookingController::class, 'sendTicketInfo'])->name('send-ticket-info');
        Route::post('/booking/{id}/check-in', [AdminBookingController::class, 'checkInTicket'])->name('booking.checkin');
        Route::get('/booking/{uuid}/reschedule', [AdminBookingController::class, 'showRescheduleForm'])->name('booking.reschedule');
        Route::post('/booking/{uuid}/reschedule', [AdminBookingController::class, 'processReschedule'])->name('booking.reschedule.process');
        Route::get('/reschedule-requests', [AdminBookingController::class, 'rescheduleRequests'])->name('booking.reschedule-requests');
        Route::post('/booking/{uuid}/reschedule/approve', [AdminBookingController::class, 'approveReschedule'])->name('booking.reschedule.approve');
        Route::post('/booking/{uuid}/reschedule/reject', [AdminBookingController::class, 'rejectReschedule'])->name('booking.reschedule.reject');

        // Reviews Moderation
        Route::get('/reviews', [AdminReviewController::class, 'reviews'])->name('reviews');
        Route::post('/reviews/{id}/toggle-publish', [AdminReviewController::class, 'togglePublishReview'])->name('reviews.toggle-publish');
        Route::post('/reviews/{id}/delete', [AdminReviewController::class, 'deleteReview'])->name('reviews.delete');



        // User Management
        Route::get('/users', [AdminUserController::class, 'users'])->name('users');
        Route::get('/users/create', [AdminUserController::class, 'createUser'])->name('users.create');
        Route::post('/users/store', [AdminUserController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{id}/edit', [AdminUserController::class, 'editUser'])->name('users.edit');
        Route::post('/users/{id}/update', [AdminUserController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{id}/toggle-active', [AdminUserController::class, 'toggleActiveUser'])->name('users.toggle-active');
        Route::post('/users/{id}/delete', [AdminUserController::class, 'deleteUser'])->name('users.delete');

        // Expense Management (Operational Costs)
        Route::get('/expenses', [AdminExpenseController::class, 'expenses'])->name('expenses');
        Route::get('/expenses/create', [AdminExpenseController::class, 'createExpense'])->name('expenses.create');
        Route::post('/expenses/store', [AdminExpenseController::class, 'storeExpense'])->name('expenses.store');
        Route::get('/expenses/{id}/edit', [AdminExpenseController::class, 'editExpense'])->name('expenses.edit');
        Route::post('/expenses/{id}/update', [AdminExpenseController::class, 'updateExpense'])->name('expenses.update');
        Route::post('/expenses/{id}/delete', [AdminExpenseController::class, 'deleteExpense'])->name('expenses.delete');
        Route::get('/expenses/report', [AdminExpenseController::class, 'printExpenses'])->name('expenses.report');

        // Why Us CRUD
        Route::get('/why-us', [AdminWhyUsController::class, 'whyUs'])->name('why-us');
        Route::get('/why-us/create', [AdminWhyUsController::class, 'createWhyUs'])->name('why-us.create');
        Route::post('/why-us/store', [AdminWhyUsController::class, 'storeWhyUs'])->name('why-us.store');
        Route::get('/why-us/{id}/edit', [AdminWhyUsController::class, 'editWhyUs'])->name('why-us.edit');
        Route::post('/why-us/{id}/update', [AdminWhyUsController::class, 'updateWhyUs'])->name('why-us.update');
        Route::post('/why-us/{id}/delete', [AdminWhyUsController::class, 'deleteWhyUs'])->name('why-us.delete');

        // Coupon CRUD
        Route::get('/coupons', [AdminCouponController::class, 'coupons'])->name('coupons');
        Route::get('/coupons/create', [AdminCouponController::class, 'createCoupon'])->name('coupons.create');
        Route::post('/coupons/store', [AdminCouponController::class, 'storeCoupon'])->name('coupons.store');
        Route::get('/coupons/{id}/edit', [AdminCouponController::class, 'editCoupon'])->name('coupons.edit');
        Route::post('/coupons/{id}/update', [AdminCouponController::class, 'updateCoupon'])->name('coupons.update');
        Route::post('/coupons/{id}/delete', [AdminCouponController::class, 'deleteCoupon'])->name('coupons.delete');

        // Cashback Withdrawals Management
        Route::get('/cashback-withdrawals', [\App\Http\Controllers\Admin\AdminCashbackWithdrawalController::class, 'index'])->name('cashback-withdrawals.index');
        Route::post('/cashback-withdrawals/{id}/approve', [\App\Http\Controllers\Admin\AdminCashbackWithdrawalController::class, 'approve'])->name('cashback-withdrawals.approve');
        Route::post('/cashback-withdrawals/{id}/reject', [\App\Http\Controllers\Admin\AdminCashbackWithdrawalController::class, 'reject'])->name('cashback-withdrawals.reject');

        // Activity Logs
        Route::get('/activity-logs', [AdminActivityController::class, 'activityLogs'])->name('activity-logs');
        Route::get('/visitor-stats', [AdminActivityController::class, 'visitorStats'])->name('visitor-stats');

        // Admin Profile (self-edit)
        Route::get('/profile', [AdminDashboardController::class, 'showProfile'])->name('profile');
        Route::post('/profile/update', [AdminDashboardController::class, 'updateProfile'])->name('profile.update');

        Route::get('/reports/bookings', [\App\Http\Controllers\Admin\ReportController::class, 'exportBookings'])->name('reports.bookings');
        Route::get('/reports/revenue', [\App\Http\Controllers\Admin\ReportController::class, 'exportRevenue'])->name('reports.revenue');
        Route::get('/reports/expenses', [\App\Http\Controllers\Admin\ReportController::class, 'exportExpenses'])->name('reports.expenses');
        Route::get('/reports/profit', [\App\Http\Controllers\Admin\ReportController::class, 'exportProfit'])->name('reports.profit');

        // Daily Revenue Report
        Route::get('/reports/daily-revenue', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'dailyRevenue'])->name('reports.daily-revenue');
    });
});

// Webhooks (Must be outside auth middleware)
Route::post('/payment/ipaymu/webhook', [App\Http\Controllers\Payment\IpaymuController::class, 'webhook'])->name('payment.ipaymu.webhook')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::get('/payment/ipaymu/return', [App\Http\Controllers\Payment\IpaymuController::class, 'returnUrl'])->name('payment.ipaymu.return');
Route::get('/payment/ipaymu/cancel', [App\Http\Controllers\Payment\IpaymuController::class, 'cancelUrl'])->name('payment.ipaymu.cancel');

// Public basecamp detail — placed AFTER auth group so partner routes match first
Route::get('/basecamp/{slug}', [HomeController::class, 'basecamp'])->name('public.basecamp.show');

// Referral link — redirect to register with referral code
Route::get('/ref/{code}', function ($code) {
    return redirect()->route('register', ['referral_code' => $code]);
})->name('referral.link');

// Wildcard routes placed at the bottom to avoid clashing with static sub-routes
use App\Http\Controllers\Public\StaticPageController;

Route::get('/syarat-ketentuan', [StaticPageController::class, 'terms'])->name('terms');
Route::get('/kebijakan-privasi', [StaticPageController::class, 'privacy'])->name('privacy');
Route::get('/tentang-kami', [StaticPageController::class, 'about'])->name('about');
