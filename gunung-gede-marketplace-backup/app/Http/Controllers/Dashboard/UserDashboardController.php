<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Domain\Booking\Models\Booking;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Quota\Models\Quota;
use App\Helpers\NotificationHelper;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\BookingHelper;

class UserDashboardController extends Controller
{
    private function findAccessibleBookingByUuid(string $uuid, array $relations = [])
    {
        $user = Auth::user();

        $query = Booking::where('uuid', $uuid)->with($relations);

        if ($user->hasRole('super_admin')) {
            return $query->firstOrFail();
        }

        if ($user->hasRole('admin_basecamp')) {
            return $query->where('basecamp_id', $user->basecamp_id)->firstOrFail();
        }

        return $query->where('user_id', $user->id)->firstOrFail();
    }

    public function index(Request $request)
    {
        BookingHelper::checkAndExpireOverdueBookings();

        $query = Booking::where('user_id', Auth::id())
            ->with(['basecamp', 'package', 'payments']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by basecamp
        if ($request->filled('basecamp')) {
            $query->where('basecamp_id', $request->basecamp);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('check_in_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('check_in_date', '<=', $request->date_to);
        }

        // Search by booking code
        if ($request->filled('search')) {
            $query->where('booking_code', 'like', '%' . $request->search . '%');
        }

        // Paginate for booking list, so Blade pagination helpers work correctly.
        $bookings = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // Stats — single grouped query instead of 5 separate count queries
        $statusCounts = Booking::where('user_id', Auth::id())
            ->selectRaw("COUNT(*) as total")
            ->selectRaw("SUM(CASE WHEN status = 'confirmed' OR status = 'lunas' THEN 1 ELSE 0 END) as confirmed")
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed")
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status = 'menunggu_konfirmasi' THEN 1 ELSE 0 END) as menunggu_konfirmasi")
            ->first();

        $totalBookings = (int) ($statusCounts->total ?? 0);
        $confirmedBookings = (int) ($statusCounts->confirmed ?? 0);
        $completedBookings = (int) ($statusCounts->completed ?? 0);
        $pendingBookings = (int) ($statusCounts->pending ?? 0);
        $menungguKonfirmasi = (int) ($statusCounts->menunggu_konfirmasi ?? 0);

        $basecamps = Basecamp::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        $cashbackActive = \App\Domain\Settings\Models\Setting::getValue('cashback_active', '0') === '1';
        $cashbackBalance = 0;
        $cashbackPercent = (int) \App\Domain\Settings\Models\Setting::getValue('cashback_percent', '2');
        $minWithdrawal = (int) \App\Domain\Settings\Models\Setting::getValue('min_cashback_withdrawal', '50000');
        $cashbackHistory = collect();
        if ($cashbackActive) {
            $cashbackBalance = (int) \App\Domain\Cashback\Models\UserCashback::availableBalance(Auth::id());
            $cashbackHistory = \App\Domain\Cashback\Models\UserCashback::where('user_id', Auth::id())
                ->latest()
                ->take(10)
                ->get();
        }

        return view('dashboard.user.index', compact(
            'bookings', 'totalBookings', 'confirmedBookings', 'completedBookings', 'pendingBookings', 'menungguKonfirmasi', 'basecamps',
            'cashbackActive', 'cashbackBalance', 'cashbackPercent', 'cashbackHistory', 'minWithdrawal'
        ));
    }

    public function profile()
    {
        $user = Auth::user();
        return view('dashboard.user.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'nik' => 'nullable|string|regex:/^[0-9]{16}$/|unique:users,nik,' . $user->id,
            'address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'emergency_contact_relation' => 'nullable|string|max:100',
            'password' => 'nullable|confirmed|min:8',
            'instagram' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:100',
            'bank_account' => 'nullable|string|max:50',
            'bank_holder' => 'nullable|string|max:255',
            'notif_in_app' => 'nullable|boolean',
            'notif_email' => 'nullable|boolean',
            'notif_whatsapp' => 'nullable|boolean',
        ];

        // Only require current_password when changing password
        if ($request->filled('password')) {
            $rules['current_password'] = 'required|current_password';
        }

        $request->validate($rules);

        $data = $request->only([
            'name', 'email', 'phone', 'nik', 'address', 'date_of_birth', 'gender',
            'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation',
            'instagram', 'bank_name', 'bank_account', 'bank_holder',
        ]);

        $data['notif_in_app'] = $request->boolean('notif_in_app');
        $data['notif_email'] = $request->boolean('notif_email');
        $data['notif_whatsapp'] = $request->boolean('notif_whatsapp');

        if ($request->hasFile('avatar')) {
            $data['avatar'] = ImageHelper::uploadWebp($request->file('avatar'), 'uploads/avatars');
        }

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Profil berhasil diperbarui.']);
        }

        return redirect()->route('user.profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function bookingDetail($uuid)
    {
        $booking = Booking::where('uuid', $uuid)
            ->where('user_id', Auth::id())
            ->with(['basecamp.trail', 'package', 'members.ticket', 'tickets', 'payments', 'review', 'rentals.rentalItem', 'refundRequests'])
            ->firstOrFail();

        $deadlineHours = (int) \App\Domain\Settings\Models\Setting::getValue('payment_deadline_hours', 1);
        if ($booking->status === 'pending' && $booking->created_at->addHours($deadlineHours)->isPast()) {
            \App\Helpers\BookingHelper::expireBooking($booking);
            return redirect()->route('user.booking.detail', $uuid)->with('error', "Booking telah dibatalkan otomatis karena melewati batas waktu pembayaran {$deadlineHours} jam.");
        }

        return view('dashboard.user.booking-detail', compact('booking'));
    }

    public function storeRefundRequest(string $uuid, Request $request)
    {
        $booking = Booking::where('user_id', Auth::id())
            ->where('uuid', $uuid)
            ->firstOrFail();

        if (!$booking->refund_request_allowed) {
            return back()->with('error', 'Pengajuan refund belum diaktifkan oleh admin untuk booking ini. Silakan hubungi CS terlebih dahulu.');
        }

        if (!in_array($booking->status, ['confirmed', 'lunas'])) {
            return back()->with('error', 'Refund hanya dapat diajukan untuk booking berstatus confirmed atau lunas.');
        }

        if ($booking->refundRequests()->where('status', 'pending')->exists()) {
            return back()->with('error', 'Pengajuan refund untuk booking ini masih menunggu proses admin.');
        }

        if ($booking->refund_amount > 0 || $booking->refunded_at !== null) {
            return back()->with('error', 'Refund untuk booking ini sudah pernah diproses.');
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $refundRequest = \App\Domain\Booking\Models\RefundRequest::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        NotificationHelper::refundRequestSubmitted($booking, $refundRequest);

        return back()->with('success', 'Pengajuan refund berhasil dikirim. Admin akan meninjau pengajuan Anda.');
    }

    public function ticket($uuid)
    {
        $booking = $this->findAccessibleBookingByUuid($uuid, ['basecamp.trail', 'package', 'members.ticket', 'tickets', 'payments']);

        if ($booking->status === 'menunggu_konfirmasi') {
            return redirect()->route('user.booking.detail', $booking->uuid)->with('info', 'Pembayaran Anda sedang dalam proses verifikasi oleh admin/basecamp. E-tiket akan terbit setelah dikonfirmasi.');
        }

        if ($booking->status === 'pending') {
            return redirect()->route('payment.show', $booking->uuid)->with('warning', 'Silakan selesaikan pembayaran terlebih dahulu untuk menerbitkan e-tiket.');
        }

        if ($booking->status !== 'confirmed' && $booking->status !== 'lunas' && $booking->status !== 'completed') {
            return redirect()->route('user.index')->with('error', 'Tiket belum diterbitkan atau pemesanan dibatalkan.');
        }

        return view('dashboard.user.ticket', compact('booking'));
    }

    public function downloadTicket($uuid)
    {
        $booking = $this->findAccessibleBookingByUuid($uuid, ['basecamp.trail', 'package', 'members.ticket', 'tickets', 'payments']);

        if ($booking->status !== 'confirmed' && $booking->status !== 'lunas' && $booking->status !== 'completed') {
            return redirect()->route('user.index')->with('error', 'Tiket belum diterbitkan.');
        }

        $pdf = Pdf::loadView('dashboard.user.ticket-pdf', compact('booking'));
        return $pdf->download('e-tiket-' . $booking->booking_code . '.pdf');
    }

    public function invoice($uuid)
    {
        $booking = $this->findAccessibleBookingByUuid($uuid, ['basecamp.trail', 'package', 'members', 'payments', 'user', 'rentals.rentalItem']);

        return view('dashboard.user.invoice', compact('booking'));
    }

    public function storeReview(Request $request, $uuid)
    {
        $booking = Booking::where('uuid', $uuid)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($booking->status !== 'completed') {
            return back()->with('error', 'Anda hanya dapat memberikan ulasan untuk pesanan yang telah selesai.');
        }

        if ($booking->review) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk pesanan ini.');
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        \App\Domain\Review\Models\Review::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'basecamp_id' => $booking->basecamp_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'is_published' => true,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Terima kasih atas ulasan Anda!'
            ]);
        }

        return redirect()->route('user.index')->with('success', 'Terima kasih atas ulasan Anda!');
    }

    public function showRescheduleForm($uuid)
    {
        $booking = Booking::where('uuid', $uuid)
            ->where('user_id', Auth::id())
            ->with(['basecamp', 'package', 'members'])
            ->firstOrFail();

        if (!in_array($booking->status, ['confirmed', 'lunas'])) {
            return redirect()->route('user.booking.detail', $uuid)->with('error', 'Hanya booking dengan status Lunas yang dapat mengubah jadwal.');
        }

        // Pre-ensure quotas exist for the next 14 days
        for ($i = 0; $i < 14; $i++) {
            Quota::getOrCreateForDate($booking->basecamp_id, now()->addDays($i));
        }

        $quotas = Quota::where('basecamp_id', $booking->basecamp_id)
            ->where('date', '>=', now()->toDateString())
            ->where('is_active', true)
            ->orderBy('date')
            ->get()
            ->map(function ($q) {
                $q->available = $q->quota_limit - $q->quota_used;
                return $q;
            });

        return view('dashboard.user.reschedule', compact('booking', 'quotas'));
    }

    public function processReschedule($uuid, Request $request)
    {
        $booking = Booking::where('uuid', $uuid)
            ->where('user_id', Auth::id())
            ->with(['basecamp', 'members'])
            ->firstOrFail();

        if (!in_array($booking->status, ['confirmed', 'lunas'])) {
            return redirect()->route('user.booking.detail', $uuid)->with('error', 'Hanya booking dengan status Lunas yang dapat mengubah jadwal.');
        }

        $request->validate([
            'new_date' => 'required|date|after_or_equal:today',
        ]);

        $newDate = $request->date('new_date');

        $quota = Quota::getOrCreateForDate($booking->basecamp_id, $newDate);

        if (!$quota || !$quota->is_active) {
            return back()->withErrors(['new_date' => 'Tanggal yang dipilih tidak tersedia.'])->withInput();
        }

        $participantCount = $booking->members->count();
        $available = $quota->quota_limit - $quota->quota_used;

        if ($participantCount > $available) {
            return back()->withErrors(['new_date' => "Kuota tidak mencukupi. Sisa kuota: {$available}, dibutuhkan: {$participantCount}."])->withInput();
        }

        // Save as reschedule request (pending approval)
        $booking->update([
            'reschedule_requested_to' => $newDate,
            'reschedule_status' => 'pending',
            'rescheduled_at' => now(),
        ]);

        \App\Helpers\NotificationHelper::rescheduleRequested($booking);

        $successMsg = 'Permintaan perubahan jadwal telah dikirim. Menunggu konfirmasi admin.';
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg
            ]);
        }

        return redirect()->route('user.booking.detail', $uuid)->with('success', $successMsg);
    }

    public function availableBasecamps($uuid)
    {
        $booking = Booking::where('uuid', $uuid)
            ->where('user_id', Auth::id())
            ->with(['basecamp.trail', 'package.basecamp.trail', 'rentals.rentalItem'])
            ->firstOrFail();

        if (!in_array($booking->status, ['lunas', 'confirmed', 'completed'])) {
            return redirect()->route('user.booking.detail', $uuid)
                ->with('error', 'Selesaikan pembayaran terlebih dahulu untuk memilih basecamp.');
        }

        $trailId = $booking->basecamp?->trail_id ?? $booking->package?->basecamp?->trail_id;
        if (!$trailId) {
            return redirect()->route('user.booking.detail', $uuid)->with('error', 'Jalur tidak ditemukan untuk booking ini.');
        }

        $packageType = $booking->package?->type ?? 'reguler';

        $basecamps = Basecamp::with('facilities')
            ->where('trail_id', $trailId)
            ->where('status', 'active')
            ->where('is_active', true)
            ->whereHas('packages', function ($q) use ($packageType) {
                $q->where('type', $packageType)->where('is_active', true);
            })
            ->get();

        $memberCount = $booking->members()->count();
        $result = [];

        foreach ($basecamps as $bc) {
            $quota = Quota::getOrCreateForDate($bc->id, $booking->check_in_date);

            $available = $quota && $quota->is_active ? ($quota->quota_limit - $quota->quota_used) : 0;

            $result[] = (object) [
                'id' => $bc->id,
                'name' => $bc->name,
                'location' => $bc->location,
                'available_quota' => max(0, $available),
                'is_sufficient' => $available >= $memberCount,
                'is_current' => $bc->id === $booking->basecamp_id,
                'facilities' => $bc->facilities,
            ];
        }

        usort($result, fn($a, $b) => $b->available_quota <=> $a->available_quota);

        return view('dashboard.user.pick-basecamp', compact(
            'booking', 'result', 'memberCount'
        ));
    }

    public function pickBasecamp($uuid, Request $request)
    {
        $booking = Booking::where('uuid', $uuid)
            ->where('user_id', Auth::id())
            ->with(['basecamp.trail', 'package.basecamp.trail'])
            ->firstOrFail();

        if (!in_array($booking->status, ['lunas', 'confirmed', 'completed'])) {
            return redirect()->route('user.booking.detail', $uuid)
                ->with('error', 'Selesaikan pembayaran terlebih dahulu untuk memilih basecamp.');
        }

        if ($booking->tickets()->exists()) {
            return redirect()->route('user.booking.detail', $uuid)
                ->with('error', 'E-Tiket sudah diterbitkan. Basecamp tidak dapat diubah lagi.');
        }

        $request->validate([
            'basecamp_id' => ['required', 'exists:basecamps,id'],
        ]);

        $newBasecampId = (int) $request->basecamp_id;
        $currentTrailId = $booking->basecamp?->trail_id ?? $booking->package?->basecamp?->trail_id;
        $newBasecamp = Basecamp::find($newBasecampId);

        if (!$newBasecamp || $newBasecamp->trail_id !== $currentTrailId) {
            return back()->with('error', 'Basecamp tidak valid untuk jalur ini.');
        }

        $memberCount = $booking->members()->count();
        $quota = Quota::getOrCreateForDate($newBasecampId, $booking->check_in_date);

        if (!$quota || !$quota->is_active || ($quota->quota_limit - $quota->quota_used) < $memberCount) {
            return back()->with('error', 'Kuota tidak mencukupi di basecamp yang dipilih.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($booking, $newBasecampId, $memberCount) {
            $dateStart = \Carbon\Carbon::parse($booking->check_in_date?->toDateString())->startOfDay();
            $dateEnd = $dateStart->copy()->endOfDay();

            $oldQuota = Quota::where('basecamp_id', $booking->basecamp_id)
                ->whereBetween('date', [$dateStart, $dateEnd])
                ->first();
            if ($oldQuota) {
                $oldQuota->decrement('quota_used', $memberCount);
            }

            $quota = Quota::where('basecamp_id', $newBasecampId)
                ->whereBetween('date', [$dateStart, $dateEnd])
                ->first();
            if ($quota) {
                $quota->increment('quota_used', $memberCount);
            }

            $booking->update(['basecamp_id' => $newBasecampId]);

            foreach ($booking->members as $member) {
                \App\Domain\Ticket\Models\Ticket::firstOrCreate(
                    [
                        'booking_id' => $booking->id,
                        'booking_member_id' => $member->id,
                    ],
                    [
                        'uuid' => (string) \Illuminate\Support\Str::uuid(),
                        'ticket_code' => 'TKT-' . strtoupper(\Illuminate\Support\Str::random(8)),
                        'status' => 'valid',
                        'qr_code_path' => 'qrcodes/default.png',
                    ]
                );
            }
        });

        try {
            NotificationHelper::bookingReassigned($booking, $newBasecamp->name ?? '');
        } catch (\Exception $e) {
            \Log::error('Failed to send reassign notification: ' . $e->getMessage());
        }

        return redirect()->route('user.booking.detail', $uuid)
            ->with('success', 'Basecamp berhasil dipilih: ' . ($newBasecamp->name ?? ''));
    }

    public function referral()
    {
        $user = Auth::user();

        // Generate referral code if not exists
        if (!$user->referral_code) {
            $user->update(['referral_code' => 'REF-' . strtoupper(substr($user->name, 0, 4)) . rand(100, 999)]);
        }

        // Referred friends
        $downlines = \App\Domain\Auth\Models\User::where('referred_by_id', $user->id)
            ->latest()
            ->paginate(20);

        // Earnings from referral
        $totalEarned = \App\Domain\Cashback\Models\UserCashback::where('user_id', $user->id)
            ->where('type', 'earn')
            ->where('description', 'like', '%Bonus Referral%')
            ->sum('amount');

        $referralUrl = config('app.url') . '/register?ref=' . $user->referral_code;

        return view('dashboard.user.referral', compact('user', 'downlines', 'totalEarned', 'referralUrl'));
    }

    public function notifications()
    {
        $notifications = Auth::user()->notifications()->orderBy('created_at', 'desc')->paginate(10);

        // Mark only the current page's notifications as read
        $notificationIds = $notifications->where('is_read', false)->pluck('id');
        if ($notificationIds->isNotEmpty()) {
            Auth::user()->notifications()->whereIn('id', $notificationIds)->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return view('dashboard.user.notifications', compact('notifications'));
    }

    public function unreadCount()
    {
        $count = Auth::user()->notifications()->unread()->count();
        return response()->json(['count' => $count]);
    }

    public function requestCashbackOtp(Request $request)
    {
        $active = \App\Domain\Settings\Models\Setting::getValue('cashback_active', '0') === '1';
        if (!$active) {
            return response()->json(['success' => false, 'message' => 'Fitur cashback sedang nonaktif'], 400);
        }

        $minWithdrawal = (int) \App\Domain\Settings\Models\Setting::getValue('min_cashback_withdrawal', '50000');

        $request->validate([
            'amount' => 'required|numeric|min:' . $minWithdrawal,
        ]);

        $user = Auth::user();
        $balance = \App\Domain\Cashback\Models\UserCashback::availableBalance($user->id);
        $balance = max(0, (int) $balance);
        $amountToWithdraw = (int) $request->amount;

        if ($amountToWithdraw > $balance) {
            return response()->json([
                'success' => false,
                'message' => "Saldo cashback Anda (Rp " . number_format($balance, 0, ',', '.') . ") tidak mencukupi untuk pencairan Rp " . number_format($amountToWithdraw, 0, ',', '.')
            ], 400);
        }

        // Generate 6-digit OTP & cache for 10 minutes
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        \Illuminate\Support\Facades\Cache::put("cashback_otp_{$user->id}", \Illuminate\Support\Facades\Hash::make($otp), 600);

        $otpActive = \App\Domain\Settings\Models\Setting::getValue('otp_whatsapp_active', '0') === '1';
        $via = 'email';

        if ($otpActive && $user->phone) {
            \App\Helpers\NotificationHelper::sendOTP($user, $otp, 'cashback_withdraw');
            $via = 'whatsapp';
        } else {
            try {
                $user->notify(new \App\Notifications\ResetPasswordNotification($otp, $user->email));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('UserDashboard email notify failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'via' => $via,
            'expires_in_seconds' => 600,
            'message' => "Kode OTP pencairan telah dikirim ke {$via} Anda."
        ]);
    }

    public function cashbackWithdraw(Request $request)
    {
        $active = \App\Domain\Settings\Models\Setting::getValue('cashback_active', '0') === '1';
        if (!$active) {
            return response()->json(['success' => false, 'message' => 'Fitur cashback sedang nonaktif'], 400);
        }

        $minWithdrawal = (int) \App\Domain\Settings\Models\Setting::getValue('min_cashback_withdrawal', '50000');

        $request->validate([
            'amount' => 'required|numeric|min:' . $minWithdrawal,
            'bank_name' => 'required|string|max:50',
            'account_number' => 'required|string|max:50',
            'account_name' => 'required|string|max:100',
            'otp' => 'required|string|size:6',
        ]);

        $userId = Auth::id();

        // Verify OTP from cache
        $cachedOtp = \Illuminate\Support\Facades\Cache::get("cashback_otp_{$userId}");
        if (!$cachedOtp || !\Illuminate\Support\Facades\Hash::check($request->otp, $cachedOtp)) {
            return response()->json(['success' => false, 'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'], 422);
        }

        $balance = \App\Domain\Cashback\Models\UserCashback::availableBalance($userId);
        $balance = max(0, (int) $balance);
        $amountToWithdraw = (int) $request->amount;

        if ($amountToWithdraw > $balance) {
            return response()->json([
                'success' => false,
                'message' => "Saldo cashback Anda (Rp " . number_format($balance, 0, ',', '.') . ") tidak mencukupi untuk pencairan Rp " . number_format($amountToWithdraw, 0, ',', '.')
            ], 400);
        }

        // Forget OTP cache after successful verification
        \Illuminate\Support\Facades\Cache::forget("cashback_otp_{$userId}");

        $withdrawal = \App\Domain\Cashback\Models\CashbackWithdrawal::create([
            'user_id' => $userId,
            'amount' => $amountToWithdraw,
            'bank_name' => strtoupper($request->bank_name),
            'account_number' => $request->account_number,
            'account_name' => $request->account_name,
            'status' => 'pending',
        ]);

        // Record a pending withdrawal deduction in UserCashback so balance is locked while pending
        \App\Domain\Cashback\Models\UserCashback::create([
            'user_id' => $userId,
            'amount' => $amountToWithdraw,
            'type' => 'use',
            'description' => "Pengajuan Pencairan ke {$request->bank_name} ({$request->account_number})",
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan pencairan cashback berhasil dikirim dan sedang diproses oleh admin.',
            'withdrawal' => [
                'id' => $withdrawal->id,
                'uuid' => $withdrawal->uuid,
                'amount' => (int) $withdrawal->amount,
                'bank_name' => $withdrawal->bank_name,
                'account_number' => $withdrawal->account_number,
                'account_name' => $withdrawal->account_name,
                'status' => $withdrawal->status,
                'created_at' => $withdrawal->created_at->toIso8601String(),
            ]
        ]);
    }
}
