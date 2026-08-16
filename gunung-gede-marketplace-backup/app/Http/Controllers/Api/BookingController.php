<?php

namespace App\Http\Controllers\Api;

use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingMember;
use App\Domain\Booking\Models\RefundRequest;
use App\Domain\Package\Models\Package;
use App\Domain\Quota\Models\Quota;
use App\Domain\Payment\Models\Payment;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Coupon\Models\Coupon;
use App\Domain\Settings\Models\Setting;
use App\Helpers\NotificationHelper;
use App\Helpers\ImageHelper;
use App\Http\Resources\Api\BookingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class BookingController extends ApiController
{
    #[OA\Post(
        path: '/api/v1/bookings',
        summary: 'Create a new booking with optional members',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(properties: [
                    new OA\Property(property: 'basecamp_id', type: 'integer'),
                    new OA\Property(property: 'package_id', type: 'integer'),
                    new OA\Property(property: 'check_in_date', type: 'string', format: 'date'),
                    new OA\Property(property: 'notes', type: 'string', nullable: true),
                    new OA\Property(property: 'members[0][name]', type: 'string'),
                    new OA\Property(property: 'members[0][nik]', type: 'string'),
                    new OA\Property(property: 'members[0][phone]', type: 'string'),
                    new OA\Property(property: 'members[0][gender]', type: 'string'),
                    new OA\Property(property: 'members[0][address]', type: 'string'),
                    new OA\Property(property: 'members[0][emergency_contact_name]', type: 'string'),
                    new OA\Property(property: 'members[0][emergency_contact_phone]', type: 'string'),
                    new OA\Property(property: 'members[0][emergency_contact_relation]', type: 'string'),
                    new OA\Property(property: 'members.0.ktp', type: 'string', format: 'binary'),
                ])
            )
        ),
        tags: ['Bookings'],
        responses: [
            new OA\Response(response: 201, description: 'Booking created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'basecamp_id' => ['sometimes', 'nullable', 'exists:basecamps,id'],
            'is_basecamp_locked' => ['nullable', 'boolean'],
            'package_id' => ['required', 'exists:packages,id'],
            'group_size' => ['nullable', 'integer', 'min:1', 'max:50'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addDays((int) \App\Domain\Settings\Models\Setting::getValue('max_booking_days_ahead', 30))->toDateString()],
            'notes' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'use_cashback' => ['nullable', 'boolean'],
            'members' => ['nullable', 'array', 'min:1'],
            'members.*.name' => ['required_with:members', 'string', 'max:255'],
            'members.*.nik' => ['nullable', 'string', 'max:20'],
            'members.*.phone' => ['nullable', 'string', 'max:20'],
            'members.*.gender' => ['nullable', 'string', 'in:male,female,L,P'],
            'members.*.address' => ['nullable', 'string', 'max:500'],
            'members.*.emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'members.*.emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'members.*.emergency_contact_relation' => ['nullable', 'string', 'max:100'],
            'members.*.ktp' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'members.*.health_certificate' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'rentals' => ['nullable', 'array'],
            'rentals.*.rental_item_id' => ['required_with:rentals', 'integer', 'exists:rental_items,id'],
            'rentals.*.quantity' => ['required_with:rentals', 'integer', 'min:1'],
        ]);

        $hasKtpUpload = $request->hasFile('ktp') || $request->hasFile('members.0.ktp');
        $userHasKtp = !empty($request->user()?->ktp_path);
        if (!$hasKtpUpload && !$userHasKtp) {
            return $this->errorResponse('Foto KTP ketua kelompok wajib diunggah.', 422);
        }

        $package = Package::findOrFail($validated['package_id']);

        // Auto-assign basecamp if not provided: pick package's basecamp (temporary)
        if (empty($validated['basecamp_id'])) {
            $validated['basecamp_id'] = $package->basecamp_id;
        }

        // Resolve package for selected basecamp if basecamp_id belongs to same trail & category
        if ((int) $package->basecamp_id !== (int) $validated['basecamp_id']) {
            $matchingPackage = Package::where('basecamp_id', $validated['basecamp_id'])
                ->where('type', $package->type)
                ->where('is_active', true)
                ->first();

            if ($matchingPackage) {
                $package = $matchingPackage;
                $validated['package_id'] = $matchingPackage->id;
            } else {
                return $this->errorResponse('Paket tidak tersedia untuk basecamp yang dipilih', 422);
            }
        }

        $mountainStatus = \App\Domain\Settings\Models\Setting::getValue('mountain_status', 'open');
        if ($mountainStatus !== 'open') {
            return $this->errorResponse('Pemesanan gagal. Gunung Gede saat ini sedang ditutup/ditangguhkan oleh pengelola.', 422);
        }

        $dailyBookingLimit = max(1, (int) \App\Domain\Settings\Models\Setting::getValue('booking_daily_limit', 5));
        $todayCount = Booking::where('user_id', $request->user()->id)
            ->whereDate('created_at', today())
            ->count();
        if ($todayCount >= $dailyBookingLimit) {
            return $this->errorResponse('Anda sudah mencapai batas booking hari ini. Silakan coba lagi besok.', 429);
        }

        $memberCount = !empty($validated['members']) ? count($validated['members']) : max(1, (int) ($validated['group_size'] ?? 1));

        $minParticipants = (int) ($package->min_participants ?? 1);
        if ($minParticipants > 1 && $memberCount < $minParticipants) {
            return $this->errorResponse("Paket {$package->name} memerlukan minimal {$minParticipants} pendaki. Rombongan Anda saat ini hanya {$memberCount} orang.", 422);
        }

        $pricePerPerson = $package->discount_price > 0 ? $package->discount_price : $package->price;
        $packageSubtotal = $pricePerPerson * $memberCount;

        // Calculate rental subtotal (matches web BookingController::processCheckout)
        $durationDays = $package->duration_days ?? 1;
        $rentalSubtotal = 0;
        $rentalItems = [];
        if (!empty($validated['rentals'])) {
            foreach ($validated['rentals'] as $rentalData) {
                $quantity = (int) ($rentalData['quantity'] ?? 0);
                if ($quantity <= 0) continue;
                $rentalItem = \App\Domain\Basecamp\Models\RentalItem::find($rentalData['rental_item_id']);
                if (!$rentalItem) continue;
                $sub = $quantity * $rentalItem->price_per_day * $durationDays;
                $rentalSubtotal += $sub;
                $rentalItems[] = [
                    'item' => $rentalItem,
                    'quantity' => $quantity,
                    'subtotal' => $sub,
                ];
            }
        }

        $subtotal = $packageSubtotal + $rentalSubtotal;

        $taxPercent = \App\Domain\Settings\Models\Setting::getValue('tax_percent', 1);
        $ppnActive = \App\Domain\Settings\Models\Setting::getValue('ppn_active', 0);
        $ppnPercent = (int) \App\Domain\Settings\Models\Setting::getValue('ppn_percent', 11);

        // Create booking, payment, and members inside a single transaction
        try {
        $booking = DB::transaction(function () use ($request, $validated, $package, $subtotal, $taxPercent, $ppnActive, $ppnPercent, $rentalItems, $durationDays, $pricePerPerson, $memberCount) {
            $quota = Quota::getOrCreateForDateLocked($validated['basecamp_id'], $validated['check_in_date']);

            if (!$quota || !$quota->is_active || $quota->available_quota < $memberCount) {
                throw new \Exception('Kuota tidak tersedia untuk tanggal yang dipilih');
            }

            // Coupon discount applied BEFORE tax/PPN, validated & locked inside transaction (matches web)
            $discount = 0;
            $coupon = null;
            if (!empty($validated['coupon_code'])) {
                $coupon = Coupon::where('code', strtoupper(trim($validated['coupon_code'])))->lockForUpdate()->first();
                if ($coupon && $coupon->isValid()) {
                    $validBasecamp = !$coupon->basecamp_id || $package->basecamp_id == $coupon->basecamp_id;
                    $validTrail = !$coupon->trail_id || $package->basecamp->trail_id == $coupon->trail_id;
                    $validMinOrder = !$coupon->min_order || $subtotal >= $coupon->min_order;
                    if ($validBasecamp && $validTrail && $validMinOrder) {
                        $discount = $coupon->applyDiscount($subtotal);
                    } else {
                        throw new \Exception("Kupon '{$validated['coupon_code']}' tidak berlaku untuk pesanan ini (syarat basecamp/jalur/min. transaksi tidak terpenuhi).");
                    }
                } else {
                    throw new \Exception("Kupon '{$validated['coupon_code']}' tidak valid atau sudah kedaluwarsa.");
                }
            }

            $discountedSubtotal = max(0, $subtotal - $discount);

            $tax = $discountedSubtotal * ($taxPercent / 100);
            $ppnAmount = 0;
            if ($ppnActive) {
                $ppnAmount = $discountedSubtotal * ($ppnPercent / 100);
            }
            $totalAmount = $discountedSubtotal + $tax + $ppnAmount;

            $booking = Booking::create([
                'user_id' => $request->user()->id,
                'source' => 'mobile',
                'basecamp_id' => $validated['basecamp_id'],
                'is_basecamp_locked' => $validated['is_basecamp_locked'] ?? false,
                'package_id' => $validated['package_id'],
                'group_size' => $validated['group_size'] ?? $memberCount,
                'check_in_date' => $validated['check_in_date'],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'ppn_amount' => $ppnAmount,
                'total_amount' => $totalAmount,
                'unit_cost' => $package->original_price ?? 0,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $quota->increment('quota_used', $memberCount);

            if (!empty($validated['members'])) {
                $leaderSet = false;
                foreach ($validated['members'] as $index => $memberData) {
                    $ktpPath = null;
                    $ktpFile = $index === 0
                        ? ($request->file('ktp') ?? $request->file("members.{$index}.ktp"))
                        : $request->file("members.{$index}.ktp");
                    if ($ktpFile) {
                        try {
                            $ktpPath = ImageHelper::uploadWebp($ktpFile, 'ktp', disk: 'public');
                        } catch (\Exception $e) {
                            \Log::error('KTP upload error: ' . $e->getMessage());
                        }
                    } elseif ($index === 0 && !empty($request->user()?->ktp_path)) {
                        $ktpPath = $request->user()->ktp_path;
                    }

                    $healthPath = null;
                    $healthFile = $request->file("members.{$index}.health_certificate");
                    if ($healthFile) {
                        try {
                            $healthPath = ImageHelper::uploadWebp($healthFile, 'health_certs', disk: 'public');
                        } catch (\Exception $e) {
                            \Log::error('Health certificate upload error: ' . $e->getMessage());
                        }
                    }

                    $gender = $memberData['gender'] ?? null;
                    if ($gender === 'L') {
                        $gender = 'male';
                    } elseif ($gender === 'P') {
                        $gender = 'female';
                    }

                    $member = new BookingMember([
                        'booking_id' => $booking->id,
                        'name' => $memberData['name'],
                        'nik' => $memberData['nik'] ?? null,
                        'phone' => $memberData['phone'] ?? null,
                        'gender' => $gender,
                        'ktp_path' => $ktpPath,
                        'health_certificate_path' => $healthPath,
                        'address' => $memberData['address'] ?? null,
                        'emergency_contact_name' => $memberData['emergency_contact_name'] ?? null,
                        'emergency_contact_phone' => $memberData['emergency_contact_phone'] ?? null,
                        'emergency_contact_relation' => $memberData['emergency_contact_relation'] ?? null,
                        'is_leader' => $index === 0 && !$leaderSet,
                    ]);
                    $member->save();

                    // Auto-save/update missing profile fields back to User model
                    if ($index === 0 && !$leaderSet) {
                        $user = $request->user();
                        if ($user) {
                            $userUpdate = [];
                            if (empty($user->nik) && !empty($memberData['nik'])) {
                                $nikExists = \App\Domain\Auth\Models\User::where('nik', $memberData['nik'])->where('id', '!=', $user->id)->exists();
                                if (!$nikExists) {
                                    $userUpdate['nik'] = $memberData['nik'];
                                }
                            }
                            if (empty($user->phone) && !empty($memberData['phone'])) $userUpdate['phone'] = $memberData['phone'];
                            if (empty($user->gender) && !empty($gender)) $userUpdate['gender'] = $gender;
                            if (empty($user->address) && !empty($memberData['address'])) $userUpdate['address'] = $memberData['address'];
                            if (empty($user->emergency_contact_name) && !empty($memberData['emergency_contact_name'])) $userUpdate['emergency_contact_name'] = $memberData['emergency_contact_name'];
                            if (empty($user->emergency_contact_phone) && !empty($memberData['emergency_contact_phone'])) $userUpdate['emergency_contact_phone'] = $memberData['emergency_contact_phone'];
                            if (empty($user->emergency_contact_relation) && !empty($memberData['emergency_contact_relation'])) $userUpdate['emergency_contact_relation'] = $memberData['emergency_contact_relation'];
                            if (!empty($userUpdate)) {
                                try {
                                    $user->update($userUpdate);
                                } catch (\Throwable $e) {
                                    \Log::warning("Failed to auto-update profile for user {$user->id}: " . $e->getMessage());
                                }
                            }
                        }
                    }

                    if (!$leaderSet) $leaderSet = true;
                }
            }

            // Create coupon connection and increment used count
            if ($coupon && $discount > 0) {
                $booking->coupons()->create([
                    'coupon_id' => $coupon->id,
                    'discount_amount' => $discount,
                ]);
                $coupon->increment('used_count');
            }

            // Apply cashback if opted in (rows locked to prevent double-spend)
            $cashbackUsed = 0;
            if (!empty($validated['use_cashback']) && \App\Domain\Settings\Models\Setting::getValue('cashback_active', '0') === '1') {
                $cashbackRows = \App\Domain\Cashback\Models\UserCashback::where('user_id', $request->user()->id)
                    ->where(function ($q) {
                        $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })
                    ->lockForUpdate()
                    ->get(['amount', 'type']);
                $balance = (int) $cashbackRows->reduce(function ($carry, $row) {
                    return $carry + ($row->type === 'earn' ? (int) $row->amount : -(int) $row->amount);
                }, 0);
                $balance = max(0, $balance);
                if ($balance > 0) {
                    $cashbackUsed = min($balance, max(0, (int) $totalAmount));
                    $totalAmount -= $cashbackUsed;
                    \App\Domain\Cashback\Models\UserCashback::create([
                        'user_id' => $request->user()->id,
                        'amount' => $cashbackUsed,
                        'type' => 'use',
                        'description' => 'Cashback dipakai untuk booking',
                        'booking_id' => $booking->id,
                    ]);
                }
            }

            // Save rental items & decrement stock (matches web BookingController::processCheckout)
            if (!empty($rentalItems)) {
                foreach ($rentalItems as $r) {
                    $booking->rentals()->create([
                        'rental_item_id' => $r['item']->id,
                        'quantity' => $r['quantity'],
                        'price_per_day' => $r['item']->price_per_day,
                        'duration_days' => $durationDays,
                        'subtotal' => $r['subtotal'],
                    ]);
                    $r['item']->decrement('stock', $r['quantity']);
                }
            }

            $booking->update([
                'subtotal' => $subtotal,
                'tax' => $tax,
                'ppn_amount' => $ppnAmount,
                'discount' => $discount,
                'cashback_used' => $cashbackUsed,
                'total_amount' => $totalAmount,
            ]);

            Payment::create([
                'booking_id' => $booking->id,
                'transaction_id' => Setting::getValue('prefix_transaction', 'TRX-') . strtoupper(\Illuminate\Support\Str::random(10)),
                'payment_method' => $totalAmount <= 0 ? 'cashback' : 'bank_transfer',
                'payment_gateway' => 'manual_transfer',
                'amount' => $totalAmount,
                'status' => $totalAmount <= 0 ? 'paid' : 'pending',
                'paid_at' => $totalAmount <= 0 ? now() : null,
                'created_by' => $request->user()->id,
            ]);

            if ($totalAmount <= 0) {
                $booking->update([
                    'status' => 'lunas',
                    'confirmed_by' => $request->user()->id,
                    'confirmed_at' => now(),
                ]);

                foreach ($booking->members as $member) {
                    Ticket::create([
                        'booking_id' => $booking->id,
                        'booking_member_id' => $member->id,
                        'status' => 'active',
                        'created_by' => $request->user()->id,
                    ]);
                }

                if (!\App\Domain\Finance\Models\BasecampRevenue::where('booking_id', $booking->id)->exists()) {
                    \App\Domain\Finance\Models\BasecampRevenue::create([
                        'basecamp_id' => $booking->basecamp_id,
                        'booking_id' => $booking->id,
                        'amount' => \App\Helpers\BookingHelper::basecampRevenueAmount($booking),
                        'recorded_at' => now(),
                    ]);
                }
            }

            return $booking;
        });
        } catch (\Exception $e) {
            \Log::error('Booking creation failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'user_id' => $request->user()?->id,
                'package_id' => $validated['package_id'] ?? null,
            ]);
            $knownMessages = ['Kuota tidak tersedia'];
            $isKnown = \Illuminate\Support\Str::contains($e->getMessage(), $knownMessages);
            return $this->errorResponse($isKnown ? $e->getMessage() : 'Terjadi kesalahan saat membuat booking. Silakan coba lagi.', 422);
        }

        try {
            if ($booking->status === 'lunas') {
                \App\Helpers\NotificationHelper::paymentConfirmed($booking);
            } else {
                \App\Jobs\SendNotificationJob::dispatchAfterResponse('booking_created', $booking);
            }
        } catch (\Exception $e) {
            \Log::error("Failed to dispatch booking notification: " . $e->getMessage());
        }

        $booking->load(['basecamp', 'package', 'members', 'payments', 'coupons.coupon']);

        return $this->successResponse($booking, 'Booking created', 201);
    }

    public function reschedule(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->where(function ($q) use ($uuid) {
                $q->where('uuid', $uuid)
                  ->orWhere('booking_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        if (!in_array($booking->status, ['confirmed', 'lunas'])) {
            return $this->errorResponse('Only confirmed or lunas bookings can be rescheduled', 400);
        }

        if ($booking->reschedule_status === 'pending') {
            return $this->errorResponse('A reschedule request is already pending', 400);
        }

        $validated = $request->validate([
            'new_date' => ['required', 'date', 'after:today'],
        ]);

        $newDate = $validated['new_date'];

        $quota = Quota::getOrCreateForDateLocked($booking->basecamp_id, $newDate);

        if (!$quota || !$quota->is_active) {
            return $this->errorResponse('No active quota for the selected date', 400);
        }

        $memberCount = $booking->members()->count();
        if ($quota->available_quota < $memberCount) {
            return $this->errorResponse('Insufficient quota for the selected date', 400);
        }

        $booking->update([
            'reschedule_requested_to' => $newDate,
            'reschedule_status' => 'pending',
        ]);

        NotificationHelper::rescheduleRequested($booking);

        return $this->successResponse($booking->load(['basecamp', 'package', 'members']), 'Reschedule request submitted');
    }

    public function cancelReschedule(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        if ($booking->reschedule_status !== 'pending') {
            return $this->errorResponse('No pending reschedule request to cancel', 400);
        }

        $booking->update([
            'reschedule_requested_to' => null,
            'reschedule_status' => null,
            'rescheduled_at' => null,
        ]);

        return $this->successResponse($booking->load(['basecamp', 'package', 'members']), 'Reschedule request cancelled');
    }

    public function refundRequest(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->where(function ($q) use ($uuid) {
                $q->where('uuid', $uuid)
                  ->orWhere('booking_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        if (!$booking->refund_request_allowed) {
            return $this->errorResponse('Pengajuan refund belum diaktifkan oleh admin untuk booking ini. Silakan hubungi CS terlebih dahulu.', 400);
        }

        if (!in_array($booking->status, ['confirmed', 'lunas'])) {
            return $this->errorResponse('Refund hanya dapat diajukan untuk booking berstatus confirmed atau lunas.', 400);
        }

        if ($booking->refundRequests()->where('status', 'pending')->exists()) {
            return $this->errorResponse('Pengajuan refund untuk booking ini masih menunggu proses admin.', 400);
        }

        if ($booking->refund_amount > 0 || $booking->refunded_at !== null) {
            return $this->errorResponse('Refund untuk booking ini sudah pernah diproses.', 400);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $refundRequest = RefundRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $request->user()->id,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        NotificationHelper::refundRequestSubmitted($booking, $refundRequest);

        return $this->resourceResponse(
            new BookingResource($booking->load(['refundRequests', 'basecamp', 'package', 'members'])),
            'Pengajuan refund berhasil dikirim. Admin akan memprosesnya.'
        );
    }

    public function invoice(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->where(function ($q) use ($uuid) {
                $q->where('uuid', $uuid)
                  ->orWhere('booking_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->with(['basecamp', 'package', 'payments', 'members', 'user'])
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        // For a settled booking, prefer the actually-paid payment over any later
        // expired/cancelled gateway attempt, so the invoice never shows "BATAL".
        $paidPayments = $booking->payments()->whereIn('status', ['paid', 'success'])->latest()->get();
        $payment = $paidPayments->first();

        // Booking is settled (lunas) but no payment row is marked paid (anomalous
        // gateway cleanup) — synthesize a paid payment so the invoice shows LUNAS.
        if (!$payment && in_array($booking->status, ['confirmed', 'lunas', 'checked_in', 'completed'])) {
            $latestPayment = $booking->payments()->latest()->first();
            $payment = new \App\Domain\Payment\Models\Payment();
            $payment->setRawAttributes([
                'id' => null,
                'transaction_id' => null,
                'payment_method' => $latestPayment?->payment_method ?: 'bank_transfer',
                'payment_gateway' => $latestPayment?->payment_gateway,
                'status' => 'paid',
                'amount' => (float) $booking->total_amount,
                'proof_of_transfer' => null,
                'paid_at' => $booking->updated_at,
                'created_at' => $booking->created_at,
            ]);
        } else {
            $payment = $payment ?? $booking->payments()->latest()->first();
        }

        return $this->successResponse([
            'booking' => $booking,
            'payment' => $payment,
            'invoice_number' => Setting::getValue('prefix_invoice', 'INV-') . $booking->booking_code,
            'generated_at' => now()->toDateTimeString(),
        ], 'Invoice retrieved');
    }

    #[OA\Get(
        path: '/api/v1/bookings',
        summary: 'List authenticated user bookings',
        security: [['bearerAuth' => []]],
        tags: ['Bookings'],
        responses: [
            new OA\Response(response: 200, description: 'List of bookings'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        \App\Helpers\BookingHelper::checkAndExpireOverdueBookings();

        $bookings = Booking::where('user_id', $request->user()->id)
            ->with(['basecamp', 'package', 'payments', 'tickets', 'refundRequests'])
            ->withCount('members')
            ->orderByDesc('created_at')
            ->get();

        return $this->resourceResponse(BookingResource::collection($bookings), 'Bookings retrieved');
    }

    #[OA\Get(
        path: '/api/v1/bookings/{uuid}',
        summary: 'Get booking details',
        security: [['bearerAuth' => []]],
        tags: ['Bookings'],
        responses: [
            new OA\Response(response: 200, description: 'Booking details'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Booking not found'),
        ],
    )]
    public function show(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Booking::query();

        if ($user->hasRole('admin_basecamp')) {
            if (!$user->basecamp_id) {
                return $this->errorResponse('Akun admin basecamp belum memiliki basecamp.', 403);
            }
            $query->where('basecamp_id', $user->basecamp_id);
        } elseif (!$user->hasRole('super_admin')) {
            $query->where('user_id', $user->id);
        }

        $booking = $query->where(function ($q) use ($uuid) {
                $q->where('uuid', $uuid)
                  ->orWhere('booking_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->with(['basecamp', 'package', 'members', 'payments', 'tickets', 'review', 'rentals'])
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        $deadlineHours = (int) \App\Domain\Settings\Models\Setting::getValue('payment_deadline_hours', 1);
        if ($booking->status === 'pending' && $booking->created_at->addHours($deadlineHours)->isPast()) {
            \App\Helpers\BookingHelper::expireBooking($booking);
            $booking->refresh();
        }

        return $this->resourceResponse(new BookingResource($booking), 'Booking retrieved');
    }

    #[OA\Post(
        path: '/api/v1/bookings/{uuid}/cancel',
        summary: 'Cancel a booking',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'reason', type: 'string', nullable: true),
            ]),
        ),
        tags: ['Bookings'],
        responses: [
            new OA\Response(response: 200, description: 'Booking cancelled'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Booking not found'),
        ],
    )]
    public function cancel(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        if (!$booking->can_cancel) {
            return $this->errorResponse('Booking ini tidak dapat dibatalkan.', 400);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($booking, $request) {
            \App\Helpers\BookingHelper::restoreQuotaAndRentals($booking);
            \App\Helpers\BookingHelper::restoreCashbackUse($booking);

            // Close any pending payment & void active tickets (matches web expiry/reject behaviour)
            $booking->payments()->where('status', 'pending')->update([
                'status' => 'cancelled',
            ]);

            \App\Domain\Ticket\Models\Ticket::where('booking_id', $booking->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $request->user()->id,
                'cancellation_reason' => $request->input('reason'),
            ]);
        });

        return $this->successResponse($booking, 'Booking cancelled');
    }

    #[OA\Get(
        path: '/api/v1/coupons',
        summary: 'Get available coupons for a specific package',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'package_id', in: 'query', required: true, description: 'ID of the package', schema: new OA\Schema(type: 'integer'))
        ],
        tags: ['Coupons'],
        responses: [
            new OA\Response(response: 200, description: 'Available coupons'),
        ],
    )]
    public function availableCoupons(Request $request): JsonResponse
    {
        $packageId = $request->query('package_id');
        $basecampId = $request->query('basecamp_id');
        $trailId = $request->query('trail_id');
        $basecamp = null;
        
        if ($packageId) {
            $package = \App\Domain\Package\Models\Package::with('basecamp')->find($packageId);
            if ($package) {
                $basecamp = $package->basecamp;
            }
        } elseif ($basecampId) {
            $basecamp = \App\Domain\Basecamp\Models\Basecamp::find($basecampId);
        } elseif ($trailId) {
            $basecamp = null;
        }
        
        $query = Coupon::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });
            
        if ($basecamp) {
            $query->where(function ($q) use ($basecamp) {
                $q->whereNull('basecamp_id')->orWhere('basecamp_id', $basecamp->id);
            })->where(function ($q) use ($basecamp) {
                $q->whereNull('trail_id')->orWhere('trail_id', $basecamp->trail_id);
            });
        } elseif ($trailId) {
            $query->where(function ($q) use ($trailId) {
                $q->whereNull('trail_id')->orWhere('trail_id', (int) $trailId);
            });
        }
        
        $coupons = $query->get()->map(function($coupon) {
            return [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'name' => $coupon->name,
                'description' => $coupon->description,
                'type' => $coupon->type,
                'value' => $coupon->value,
                'min_order' => $coupon->min_order ? (float) $coupon->min_order : null,
                'expires_at' => $coupon->expires_at ? $coupon->expires_at->toIso8601String() : null,
            ];
        });

        return $this->successResponse(['coupons' => $coupons], 'Available coupons');
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'subtotal' => 'required|numeric|min:0',
            'package_id' => 'required|exists:packages,id',
        ]);

        $code = strtoupper(trim($validated['code']));
        $subtotal = (float) $validated['subtotal'];

        $coupon = Coupon::where('code', $code)->first();

        if (!$coupon) {
            return $this->errorResponse('Kode kupon promo tidak ditemukan.', 404);
        }

        if (!$coupon->isValid()) {
            return $this->errorResponse('Kupon promo sudah tidak berlaku atau kuota pemakaian habis.', 400);
        }

        $package = \App\Domain\Package\Models\Package::with('basecamp')->find($validated['package_id']);

        if ($coupon->basecamp_id && $package->basecamp_id != $coupon->basecamp_id) {
            return $this->errorResponse('Kupon ini hanya berlaku untuk ' . ($coupon->basecamp->name ?? 'Basecamp tertentu'), 400);
        }

        if ($coupon->trail_id && $package->basecamp->trail_id != $coupon->trail_id) {
            return $this->errorResponse('Kupon ini hanya berlaku untuk Jalur ' . ($coupon->trail->name ?? 'tertentu'), 400);
        }

        $minOrder = $coupon->min_order ? (float) $coupon->min_order : null;
        if ($minOrder && $minOrder > 0 && $subtotal < $minOrder) {
            return $this->errorResponse('Minimal pemesanan untuk menggunakan kupon ini adalah Rp ' . number_format($minOrder, 0, ',', '.'), 400);
        }

        $discount = $coupon->applyDiscount($subtotal);

        return $this->successResponse([
            'code' => $coupon->code,
            'discount' => $discount,
            'discount_type' => $coupon->type,
            'discount_value' => $coupon->value,
        ], 'Kupon berhasil diterapkan.');
    }

    public function availableBasecamps(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->where(function ($q) use ($uuid) {
                $q->where('uuid', $uuid)->orWhere('booking_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        if ($booking->is_basecamp_locked) {
            return $this->errorResponse('Basecamp sudah dikunci dan tidak dapat diubah lagi.', 400);
        }

        if ($booking->status !== 'pending' && $booking->status !== 'menunggu_konfirmasi') {
            return $this->errorResponse('Basecamp sudah tidak dapat diubah. Status pemesanan sudah diproses.', 400);
        }

        $trailId = $booking->basecamp?->trail_id ?? $booking->package?->basecamp?->trail_id;
        if (!$trailId) {
            return $this->errorResponse('Trail not found for this booking', 404);
        }

        $packageType = $booking->package?->type ?? 'reguler';

        $basecamps = \App\Domain\Basecamp\Models\Basecamp::with('facilities')
            ->where('trail_id', $trailId)
            ->where('is_active', true)
            ->whereHas('packages', function ($q) use ($packageType) {
                $q->where('type', $packageType)->where('is_active', true);
            })
            ->get();

        $memberCount = $booking->members()->count();
        $result = [];

        foreach ($basecamps as $bc) {
            $quota = Quota::getOrCreateForDate($bc->id, $booking->check_in_date);

            $available = $quota && $quota->is_active ? $quota->available_quota : 0;

            $result[] = [
                'id' => $bc->id,
                'name' => $bc->name,
                'location' => $bc->location,
                'available_quota' => $available,
                'is_sufficient' => $available >= $memberCount,
                'is_current' => $bc->id === $booking->basecamp_id,
                'facilities' => $bc->facilities,
            ];
        }

        usort($result, fn($a, $b) => $b['available_quota'] <=> $a['available_quota']);

        return $this->successResponse([
            'basecamps' => $result,
            'member_count' => $memberCount,
            'current_basecamp_id' => $booking->basecamp_id,
        ], 'Available basecamps retrieved');
    }

    public function pickBasecamp(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->where(function ($q) use ($uuid) {
                $q->where('uuid', $uuid)->orWhere('booking_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        if ($booking->is_basecamp_locked) {
            return $this->errorResponse('Basecamp sudah dikunci dan tidak dapat diubah lagi.', 400);
        }

        if ($booking->status !== 'pending' && $booking->status !== 'menunggu_konfirmasi') {
            return $this->errorResponse('Basecamp sudah tidak dapat diubah. Status pemesanan sudah diproses.', 400);
        }

        if ($booking->tickets()->exists()) {
            return $this->errorResponse('E-Tiket sudah diterbitkan. Basecamp tidak dapat diubah lagi.', 400);
        }

        $validated = $request->validate([
            'basecamp_id' => ['required', 'exists:basecamps,id'],
        ]);

        $newBasecampId = (int) $validated['basecamp_id'];
        $currentTrailId = $booking->basecamp?->trail_id;

        // Check & transfer quota inside a transaction with lock
        try {
            DB::transaction(function () use ($booking, $newBasecampId, $currentTrailId, &$newBasecamp, &$oldBasecampId) {
                // Verify basecamp
                $newBasecamp = \App\Domain\Basecamp\Models\Basecamp::find($newBasecampId);
                if (!$newBasecamp || $newBasecamp->trail_id !== $currentTrailId) {
                    throw new \Exception('Basecamp tidak valid untuk jalur ini');
                }

                // Lock and check new quota
                $memberCount = $booking->members()->count();
                $quota = Quota::getOrCreateForDateLocked($newBasecampId, $booking->check_in_date);

                if (!$quota || !$quota->is_active || $quota->available_quota < $memberCount) {
                    throw new \Exception('Kuota tidak mencukupi di basecamp yang dipilih');
                }

                // Release old quota
                $dateStart = \Carbon\Carbon::parse($booking->check_in_date?->toDateString())->startOfDay();
                $oldQuota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->whereBetween('date', [$dateStart, $dateStart->copy()->endOfDay()])
                    ->lockForUpdate()
                    ->first();
                if ($oldQuota) {
                    $oldQuota->decrement('quota_used', $memberCount);
                }

                // Claim new quota
                $quota->increment('quota_used', $memberCount);

                $oldBasecampId = $booking->basecamp_id;
                $booking->update(['basecamp_id' => $newBasecampId]);

                foreach ($booking->members as $member) {
                    \App\Domain\Ticket\Models\Ticket::firstOrCreate(
                        ['booking_id' => $booking->id, 'booking_member_id' => $member->id],
                        [
                            'uuid' => (string) \Illuminate\Support\Str::uuid(),
                            'ticket_code' => Setting::getValue('prefix_ticket', 'TKT-') . strtoupper(\Illuminate\Support\Str::random(8)),
                            'status' => 'valid',
                            'qr_code_path' => 'qrcodes/default.png',
                        ]
                    );
                }
            });
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        try {
            \App\Helpers\NotificationHelper::bookingReassigned($booking, $newBasecamp->name);
        } catch (\Exception $e) {
            \Log::error('Failed to send reassign notification: ' . $e->getMessage());
        }

        \Log::info("Basecamp reassigned for booking {$booking->booking_code}: from {$oldBasecampId} to {$newBasecampId}");

        return $this->successResponse(
            $booking->fresh()->load(['basecamp', 'package', 'members', 'payments']),
            'Basecamp berhasil dipilih'
        );
    }
}
