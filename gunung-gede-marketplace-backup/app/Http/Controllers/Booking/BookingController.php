<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Domain\Package\Models\Package;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingMember;
use App\Domain\Quota\Models\Quota;
use App\Domain\Settings\Models\Setting;
use App\Domain\Coupon\Models\Coupon;
use App\Domain\Coupon\Models\BookingCoupon;
use App\Domain\Cashback\Models\UserCashback;
use App\Http\Requests\Booking\CheckoutRequest;
use App\Helpers\ImageHelper;
use App\Helpers\NotificationHelper;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Payment\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function checkoutForm(Request $request, $package_slug)
    {
        $mountainStatus = Setting::getValue('mountain_status', 'open');
        if ($mountainStatus !== 'open') {
            return redirect()->route('home')->with('error', 'Pemesanan/booking tiket pendakian ditutup sementara oleh pengelola.');
        }

        $package = Package::where('slug', $package_slug)->where('is_active', true)->with('basecamp.trail')->firstOrFail();
        $basecamp = $package->basecamp;

        // Check if booking started directly from a basecamp page
        $isBasecampFixed = $request->boolean('from_basecamp') || $request->filled('basecamp_id');

        // Strictly filter ALL basecamps on the same trail that offer packages of the EXACT SAME CATEGORY (type)
        $packageType = $package->type;
        $availableBasecamps = Basecamp::where('trail_id', $basecamp->trail_id)
            ->where('status', 'active')
            ->where('is_active', true)
            ->whereHas('packages', function ($q) use ($packageType) {
                $q->where('is_active', true)
                  ->where('type', $packageType);
            })
            ->with(['packages' => function ($q) use ($packageType) {
                $q->where('is_active', true)
                  ->where('type', $packageType);
            }, 'rentalItems' => function ($q) {
                $q->where('is_active', true);
            }])
            ->get();

        // Fallback to the package's owning basecamp if none found
        if ($availableBasecamps->isEmpty()) {
            $availableBasecamps = collect([$basecamp]);
        }

        // If only 1 basecamp offers packages in this category, automatically fix the basecamp choice
        if ($availableBasecamps->count() <= 1) {
            $isBasecampFixed = true;
        }

        // Get quotas for next 14 days for primary basecamp
        $quotas = Quota::where('basecamp_id', $basecamp->id)
            ->where('date', '>=', now()->startOfDay())
            ->where('is_active', true)
            ->orderBy('date')
            ->get();

        // Pre-fetch quotas for ALL available basecamps for the next 14 days (1 query) for instant client-side quota lookup
        $prefilledQuotaCache = [];
        $defaultLimit = (int) Setting::getValue('default_daily_quota', 15);

        $allQuotas = Quota::whereIn('basecamp_id', $availableBasecamps->pluck('id'))
            ->whereBetween('date', [now()->startOfDay(), now()->addDays(14)->endOfDay()])
            ->get()
            ->groupBy(function ($q) {
                return \Carbon\Carbon::parse($q->date)->toDateString();
            });

        for ($i = 0; $i <= 14; $i++) {
            $dStr = now()->addDays($i)->toDateString();
            $dayQuotas = $allQuotas->get($dStr, collect())->keyBy('basecamp_id');

            $prefilledQuotaCache[$dStr] = $availableBasecamps->map(function ($bc) use ($dStr, $dayQuotas, $defaultLimit) {
                $q = $dayQuotas->get($bc->id);
                return [
                    'id' => $bc->id,
                    'name' => $bc->name,
                    'slug' => $bc->slug,
                    'trail_id' => $bc->trail_id,
                    'packages' => $bc->packages->values()->toArray(),
                    'quota' => $q ? [
                        'date' => $dStr,
                        'quota_limit' => (int) $q->quota_limit,
                        'quota_used' => (int) $q->quota_used,
                        'available' => $q->available_quota,
                        'has_quota' => (bool) $q->is_active,
                    ] : [
                        'date' => $dStr,
                        'quota_limit' => $defaultLimit,
                        'quota_used' => 0,
                        'available' => $defaultLimit,
                        'has_quota' => true,
                    ],
                ];
            })->values()->toArray();
        }

        $taxPercent = Setting::getValue('tax_percent', 1);
        $cashbackActive = Setting::getValue('cashback_active', '0') === '1';
        $cashbackBalance = 0;
        if ($cashbackActive && Auth::check()) {
            $cashbackBalance = (int) UserCashback::availableBalance(Auth::id());
            $cashbackBalance = max(0, $cashbackBalance);
        }

        $rentalItems = $basecamp->rentalItems()->where('is_active', true)->get();

        $basecampRentalsMap = $availableBasecamps->mapWithKeys(function ($bc) {
            return [$bc->id => $bc->rentalItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'price_per_day' => (float) $item->price_per_day,
                    'stock' => (int) $item->stock,
                    'cover_image' => $item->cover_image ? asset('storage/' . $item->cover_image) : null,
                ];
            })->values()->toArray()];
        })->toArray();

        $activeCoupons = Coupon::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->where(function ($q) use ($basecamp) {
                $q->whereNull('basecamp_id')->orWhere('basecamp_id', $basecamp->id);
            })
            ->where(function ($q) use ($basecamp) {
                $q->whereNull('trail_id')->orWhere('trail_id', $basecamp->trail_id);
            })
            ->get();

        return view('booking.checkout', compact('package', 'basecamp', 'availableBasecamps', 'isBasecampFixed', 'quotas', 'taxPercent', 'cashbackActive', 'cashbackBalance', 'rentalItems', 'activeCoupons', 'basecampRentalsMap', 'prefilledQuotaCache'));
    }

    public function applyCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'subtotal' => 'required|numeric|min:0',
            'package_id' => 'required|exists:packages,id',
        ]);

        $code = strtoupper(trim($request->code));
        $subtotal = (float) $request->subtotal;

        $coupon = Coupon::where('code', $code)->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'message' => 'Kode kupon promo tidak ditemukan.',
            ]);
        }

        if (!$coupon->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'Kupon promo sudah tidak berlaku atau kuota pemakaian habis.',
            ]);
        }
        
        $package = \App\Domain\Package\Models\Package::with('basecamp')->find($request->package_id);

        if ($coupon->basecamp_id && $package->basecamp_id != $coupon->basecamp_id) {
            return response()->json([
                'success' => false,
                'message' => 'Kupon ini hanya berlaku untuk ' . ($coupon->basecamp->name ?? 'Basecamp tertentu'),
            ]);
        }

        if ($coupon->trail_id && $package->basecamp->trail_id != $coupon->trail_id) {
            return response()->json([
                'success' => false,
                'message' => 'Kupon ini hanya berlaku untuk Jalur ' . ($coupon->trail->name ?? 'tertentu'),
            ]);
        }

        $minOrder = $coupon->min_order ? (float) $coupon->min_order : null;
        if ($minOrder && $minOrder > 0 && $subtotal < $minOrder) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal pembelian untuk menggunakan kupon ini adalah Rp ' . number_format($minOrder, 0, ',', '.'),
            ]);
        }

        $discount = $coupon->applyDiscount($subtotal);

        return response()->json([
            'success' => true,
            'code' => $coupon->code,
            'discount' => $discount,
            'message' => 'Kupon promo "' . $coupon->name . '" berhasil diterapkan!',
        ]);
    }

    public function processCheckout(CheckoutRequest $request)
    {
        // Validation already handled by CheckoutRequest
        $mountainStatus = Setting::getValue('mountain_status', 'open');
        if ($mountainStatus !== 'open') {
            return back()->withErrors(['checkout_error' => 'Pemesanan gagal. Gunung Gede saat ini sedang ditutup/ditangguhkan oleh pengelola.'])->withInput();
        }

        $dailyBookingLimit = max(1, (int) Setting::getValue('booking_daily_limit', 5));
        $todayCount = Booking::where('user_id', auth()->id())
            ->whereDate('created_at', today())
            ->count();
        if ($todayCount >= $dailyBookingLimit) {
            return back()->withErrors(['checkout_error' => 'Anda sudah mencapai batas booking hari ini. Silakan coba lagi besok.'])->withInput();
        }

        $package = Package::where('id', $request->package_id)->where('is_active', true)->firstOrFail();
        $requestedBasecampId = $request->input('basecamp_id', $package->basecamp_id);
        $basecamp = Basecamp::where('id', $requestedBasecampId)->where('status', 'active')->first() ?? $package->basecamp;

        // Ensure package matches the selected basecamp if basecamp was switched to an alternative
        if ($package->basecamp_id != $basecamp->id) {
            $altPackage = Package::where('basecamp_id', $basecamp->id)
                ->where('type', $package->type)
                ->where('is_active', true)
                ->first() ?? Package::where('basecamp_id', $basecamp->id)->where('is_active', true)->first();
            if ($altPackage) {
                $package = $altPackage;
            }
        }
        $checkInDate = $request->check_in_date;
        $memberCount = (int) $request->group_size;

        // Validate package limits
        if ($memberCount < $package->min_participants) {
            return back()->withErrors(['members' => "Minimal pendaki untuk paket ini adalah {$package->min_participants} orang."])->withInput();
        }
        if ($package->max_participants && $memberCount > $package->max_participants) {
            return back()->withErrors(['members' => "Maksimal pendaki untuk paket ini adalah {$package->max_participants} orang."])->withInput();
        }

        // 1. File Uploads (Outside DB Transaction to prevent locking bottlenecks)
        $leaderData = $request->members[0];
        $uploadedPaths = [];
        $ktpPath = null;
        if ($request->hasFile("members.0.ktp")) {
            try {
                $ktpPath = ImageHelper::uploadWebp($request->file("members.0.ktp"), 'ktp', disk: 'local');
                $uploadedPaths[] = $ktpPath;
            } catch (\Exception $e) {
                return back()->withErrors(['checkout_error' => "Gagal upload KTP: " . $e->getMessage()])->withInput();
            }
        }

        $healthPath = null;
        if ($request->hasFile("members.0.health_certificate")) {
            try {
                $healthPath = ImageHelper::uploadWebp($request->file("members.0.health_certificate"), 'health_certs', disk: 'local');
                $uploadedPaths[] = $healthPath;
            } catch (\Exception $e) {
                // Clean up previous uploads
                foreach ($uploadedPaths as $p) {
                    ImageHelper::deleteOld($p, disk: 'local');
                }
                return back()->withErrors(['checkout_error' => "Gagal upload surat keterangan sehat: " . $e->getMessage()])->withInput();
            }
        }

        // 2. DB Transaction for ticket creation and quota locking
        try {
            $booking = DB::transaction(function () use ($request, $package, $basecamp, $checkInDate, $memberCount, $leaderData, $ktpPath, $healthPath) {
                // Lock and check quota (generates on the fly if missing)
                $quota = Quota::getOrCreateForDateLocked($basecamp->id, $checkInDate);
                
                if (!$quota) {
                    throw new \Exception("Gagal menginisiasi kuota pendakian untuk tanggal " . date('d-m-Y', strtotime($checkInDate)));
                }

                $availableQuota = $quota->quota_limit - $quota->quota_used;
                if ($availableQuota < $memberCount) {
                    throw new \Exception("Kuota tidak mencukupi. Kuota tersisa hanya {$availableQuota} slot.");
                }

                // Increment quota used
                $quota->increment('quota_used', $memberCount);

                // Calculate pricing
                $pricePerPerson = $package->discount_price > 0 ? $package->discount_price : $package->price;
                $packageSubtotal = $pricePerPerson * $memberCount;

                // Calculate rental subtotals
                $durationDays = $package->duration_days ?? 1;
                $rentalSubtotal = 0;
                $rentalItems = [];
                if ($request->has('rentals')) {
                    foreach ($request->rentals as $rentalData) {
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

                // Coupon Discount validation & application
                $discount = 0;
                $coupon = null;
                if ($request->filled('coupon_code')) {
                    $couponCode = strtoupper(trim($request->coupon_code));
                    $coupon = Coupon::where('code', $couponCode)->lockForUpdate()->first();
                    if ($coupon && $coupon->isValid()) {
                        $validBasecamp = !$coupon->basecamp_id || $package->basecamp_id == $coupon->basecamp_id;
                        $validTrail = !$coupon->trail_id || $package->basecamp->trail_id == $coupon->trail_id;
                        $validMinOrder = !$coupon->min_order || $subtotal >= $coupon->min_order;

                        if ($validBasecamp && $validTrail && $validMinOrder) {
                            $discount = $coupon->applyDiscount($subtotal);
                        } else {
                            throw new \Exception("Kupon '{$couponCode}' tidak berlaku untuk pesanan ini (syarat basecamp/jalur/min. transaksi tidak terpenuhi).");
                        }
                    } else {
                        throw new \Exception("Kupon '{$couponCode}' tidak valid atau sudah kedaluwarsa.");
                    }
                }

                $discountedSubtotal = max(0, $subtotal - $discount);

                $taxPercent = Setting::getValue('tax_percent', 1);
                $tax = $discountedSubtotal * ($taxPercent / 100);
                $ppnActive = Setting::getValue('ppn_active', 0);
                $ppnAmount = 0;
                if ($ppnActive) {
                    $ppnPercent = Setting::getValue('ppn_percent', 11);
                    $ppnAmount = $discountedSubtotal * ($ppnPercent / 100);
                }
                $total = $discountedSubtotal + $tax + $ppnAmount;
                $cashbackUsed = 0;

                if ($request->boolean('use_cashback') && Setting::getValue('cashback_active', '0') === '1') {
                    $cashbackRows = UserCashback::where('user_id', Auth::id())
                        ->where(function ($q) {
                            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        })
                        ->lockForUpdate()
                        ->get(['amount', 'type']);
                    $cashbackBalance = (int) $cashbackRows->reduce(function ($balance, $row) {
                        return $balance + ($row->type === 'earn' ? (int) $row->amount : -(int) $row->amount);
                    }, 0);
                    $cashbackBalance = max(0, $cashbackBalance);
                    $cashbackUsed = min($cashbackBalance, (int) round($total));
                    $total = max(0, $total - $cashbackUsed);
                }

                // Create booking
                $booking = Booking::create([
                    'user_id' => Auth::id(),
                    'source' => 'web',
                    'basecamp_id' => $basecamp->id,
                    'is_basecamp_locked' => $request->boolean('is_basecamp_locked'),
                    'package_id' => $package->id,
                    'group_size' => $memberCount,
                    'check_in_date' => $checkInDate,
                    'subtotal' => $subtotal,
                    'unit_cost' => $package->original_price ?? 0,
                    'discount' => $discount,
                    'cashback_used' => $cashbackUsed,
                    'tax' => $tax,
                    'ppn_amount' => $ppnAmount,
                    'total_amount' => $total,
                    'status' => $total <= 0 ? 'lunas' : 'pending',
                    'notes' => $request->notes,
                    'created_by' => Auth::id(),
                    'confirmed_by' => $total <= 0 ? Auth::id() : null,
                    'confirmed_at' => $total <= 0 ? now() : null,
                ]);

                if ($cashbackUsed > 0) {
                    UserCashback::create([
                        'user_id' => Auth::id(),
                        'amount' => $cashbackUsed,
                        'type' => 'use',
                        'description' => "Digunakan untuk booking {$booking->booking_code}",
                        'booking_id' => $booking->id,
                    ]);
                }

                // Create Booking Coupon connection and increment used count
                if ($coupon && $discount > 0) {
                    BookingCoupon::create([
                        'booking_id' => $booking->id,
                        'coupon_id' => $coupon->id,
                        'discount_amount' => $discount,
                    ]);
                    $coupon->increment('used_count');
                }

                // Create group leader (member index 0)
                // (File uploads have been moved outside the transaction to prevent locking)

                BookingMember::create([
                    'booking_id' => $booking->id,
                    'name' => $leaderData['name'],
                    'nik' => $leaderData['nik'],
                    'phone' => $leaderData['phone'] ?? null,
                    'gender' => $leaderData['gender'],
                    'ktp_path' => $ktpPath,
                    'health_certificate_path' => $healthPath,
                    'address' => $leaderData['address'],
                    'emergency_contact_name' => $leaderData['emergency_contact_name'],
                    'emergency_contact_phone' => $leaderData['emergency_contact_phone'],
                    'emergency_contact_relation' => $leaderData['emergency_contact_relation'],
                    'is_leader' => true,
                ]);

                // Auto-save/update missing profile fields back to User model
                $user = Auth::user();
                if ($user) {
                    $userUpdate = [];
                    if (empty($user->nik) && !empty($leaderData['nik'])) {
                        $nikExists = \App\Domain\Auth\Models\User::where('nik', $leaderData['nik'])->where('id', '!=', $user->id)->exists();
                        if (!$nikExists) {
                            $userUpdate['nik'] = $leaderData['nik'];
                        }
                    }
                    if (empty($user->phone) && !empty($leaderData['phone'])) $userUpdate['phone'] = $leaderData['phone'];
                    if (empty($user->gender) && !empty($leaderData['gender'])) $userUpdate['gender'] = $leaderData['gender'];
                    if (empty($user->address) && !empty($leaderData['address'])) $userUpdate['address'] = $leaderData['address'];
                    if (empty($user->emergency_contact_name) && !empty($leaderData['emergency_contact_name'])) $userUpdate['emergency_contact_name'] = $leaderData['emergency_contact_name'];
                    if (empty($user->emergency_contact_phone) && !empty($leaderData['emergency_contact_phone'])) $userUpdate['emergency_contact_phone'] = $leaderData['emergency_contact_phone'];
                    if (empty($user->emergency_contact_relation) && !empty($leaderData['emergency_contact_relation'])) $userUpdate['emergency_contact_relation'] = $leaderData['emergency_contact_relation'];
                    if (!empty($userUpdate)) {
                        try {
                            $user->update($userUpdate);
                        } catch (\Throwable $e) {
                            \Log::warning("Failed to auto-update profile for user {$user->id}: " . $e->getMessage());
                        }
                    }
                }

                // Create remaining members with placeholder names based on group size
                for ($i = 1; $i < $memberCount; $i++) {
                    BookingMember::create([
                        'booking_id' => $booking->id,
                        'name' => 'Anggota ' . ($i + 1),
                        'is_leader' => false,
                    ]);
                }

                // Save rental items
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

                // Create default pending Payment record
                Payment::create([
                    'booking_id' => $booking->id,
                    'transaction_id' => 'TRX-' . strtoupper(\Illuminate\Support\Str::random(10)),
                    'payment_method' => $total <= 0 ? 'cashback' : 'bank_transfer',
                    'amount' => $total,
                    'status' => $total <= 0 ? 'paid' : 'pending',
                    'paid_at' => $total <= 0 ? now() : null,
                    'created_by' => Auth::id(),
                ]);

                if ($total <= 0) {
                    foreach ($booking->members as $member) {
                        \App\Domain\Ticket\Models\Ticket::create([
                            'booking_id' => $booking->id,
                            'booking_member_id' => $member->id,
                            'status' => 'active',
                            'created_by' => Auth::id(),
                        ]);
                    }

                    \App\Domain\Finance\Models\BasecampRevenue::create([
                        'basecamp_id' => $booking->basecamp_id,
                        'booking_id' => $booking->id,
                        'amount' => \App\Helpers\BookingHelper::basecampRevenueAmount($booking),
                        'recorded_at' => now(),
                    ]);
                }

                return $booking;
            });

            try {
                if ($booking->status === 'lunas') {
                    \App\Helpers\NotificationHelper::paymentConfirmed($booking);
                } else {
                    \App\Jobs\SendNotificationJob::dispatchAfterResponse('booking_created', $booking);
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Notif booking gagal: ' . $e->getMessage());
            }

            return redirect()->route('payment.show', $booking->uuid)->with('booking_just_created', true);

        } catch (\Exception $e) {
            // Clean up any uploaded files if the transaction fails (e.g. quota runs out at the last second)
            if (!empty($uploadedPaths)) {
                foreach ($uploadedPaths as $p) {
                    ImageHelper::deleteOld($p, disk: 'local');
                }
            }
            return back()->withErrors(['checkout_error' => $e->getMessage()])->withInput();
        }
    }

    public function success($uuid)
    {
        $booking = Booking::where('uuid', $uuid)->where('user_id', Auth::id())->with('basecamp', 'package', 'members')->firstOrFail();

        // iPaymu finalizes bookings via its webhook + returnUrl, so nothing to sync here.

        return view('booking.success', compact('booking'));
    }
}





