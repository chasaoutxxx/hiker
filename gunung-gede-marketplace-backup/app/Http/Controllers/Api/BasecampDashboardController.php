<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Booking\Models\Booking;
use App\Domain\Quota\Models\Quota;
use App\Domain\Package\Models\Package;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Finance\Models\BasecampRevenue;
use App\Domain\Review\Models\Review;
use App\Domain\Basecamp\Models\RentalItem;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class BasecampDashboardController extends Controller
{
    private function getBasecamp(Request $request, $fallback = false)
    {
        $user = $request->user();
        if ($user->hasRole('super_admin')) {
            if ($request->has('basecamp_id') && $request->basecamp_id !== 'all' && $request->basecamp_id !== '0' && !empty($request->basecamp_id)) {
                return Basecamp::find($request->basecamp_id);
            }
            return Basecamp::first();
        }
        return $user->basecamp;
    }

    public function index(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        $basecampId = $basecamp ? $basecamp->id : null;

        $today = now()->startOfDay();
        $startOfMonth = now()->startOfMonth();

        // Scope queries to a single basecamp or all basecamps
        $packageQuery = Package::query();
        $bookingQuery = Booking::query();
        $quotaQuery = Quota::query();
        $revenueQuery = BasecampRevenue::query();

        if ($basecampId) {
            $packageQuery->where('basecamp_id', $basecampId);
            $bookingQuery->where('basecamp_id', $basecampId);
            $quotaQuery->where('basecamp_id', $basecampId);
            $revenueQuery->where('basecamp_id', $basecampId);
        }

        $activePackagesCount = (clone $packageQuery)->where('is_active', true)->count();
        $bookingsTodayCount = (clone $bookingQuery)->where('check_in_date', $today)->count();
        $bookingsMonthCount = (clone $bookingQuery)->where('check_in_date', '>=', $startOfMonth)->count();
        $pendingConfirmations = (clone $bookingQuery)->where('status', 'menunggu_konfirmasi')->count();
        $totalBookings = (clone $bookingQuery)->count();
        $monthlyRevenue = (clone $revenueQuery)->where('recorded_at', '>=', $startOfMonth)->sum('amount');

        $todayQuota = (clone $quotaQuery)
            ->whereBetween('date', [$today, $today->copy()->endOfDay()])
            ->first();

        $todayArrivalsQuery = (clone $bookingQuery)
            ->where('check_in_date', $today)
            ->whereIn('status', ['confirmed', 'active', 'lunas'])
            ->with(['user', 'package', 'basecamp', 'members'])
            ->withCount('members');

        $todayArrivals = $todayArrivalsQuery->get()->map(function ($b) {
            return [
                'id' => $b->id,
                'uuid' => $b->uuid,
                'booking_code' => $b->booking_code,
                'basecamp_name' => $b->basecamp->name ?? 'N/A',
                'customer_name' => $b->user->name ?? 'N/A',
                'customer_email' => $b->user->email ?? 'N/A',
                'customer_phone' => $b->user->phone ?? 'N/A',
                'package_name' => $b->package->name ?? 'N/A',
                'check_in_date' => $b->check_in_date->format('Y-m-d'),
                'status' => $b->status,
                'total_amount' => (float)$b->total_amount,
                'participants_count' => $b->members_count,
                'members' => $b->members->map(function ($m) {
                    return [
                        'id' => $m->id,
                        'name' => $m->name,
                        'ktp_path' => $m->ktp_path,
                        'health_certificate_path' => $m->health_certificate_path,
                    ];
                }),
            ];
        });

        $recentBookingsQuery = (clone $bookingQuery)
            ->with(['user', 'package', 'basecamp'])
            ->withCount('members')
            ->latest()
            ->limit(5);

        $recentBookings = $recentBookingsQuery->get()->map(function ($b) {
            $memberCount = $b->members_count;
            $checkOut = $b->check_in_date->copy()->addDays(($b->package->duration_days ?? 1) - 1);
            return [
                'id' => $b->id,
                'uuid' => $b->uuid,
                'booking_code' => $b->booking_code,
                'basecamp_name' => $b->basecamp->name ?? 'N/A',
                'customer_name' => $b->user->name ?? 'N/A',
                'customer_email' => $b->user->email ?? 'N/A',
                'customer_phone' => $b->user->phone ?? 'N/A',
                'package_name' => $b->package->name ?? 'N/A',
                'check_in_date' => $b->check_in_date->format('Y-m-d'),
                'check_out_date' => $checkOut->format('Y-m-d'),
                'status' => $b->status,
                'subtotal' => (float)$b->subtotal,
                'unit_cost' => (float)$b->unit_cost,
                'discount' => (float)$b->discount,
                'tax' => (float)$b->tax,
                'ppn_amount' => (float)$b->ppn_amount,
                'total_amount' => (float)$b->total_amount,
                'notes' => $b->notes,
                'participants_count' => $memberCount,
            ];
        });

        // 1. Live Check-In Tracker Stats
        $todayConfirmedBookingIds = Booking::where('check_in_date', $today)
            ->whereIn('status', ['confirmed', 'completed'])
            ->when($basecampId, function($q) use ($basecampId) {
                $q->where('basecamp_id', $basecampId);
            })
            ->pluck('id');

        $totalTicketsToday = Ticket::whereIn('booking_id', $todayConfirmedBookingIds)->count();
        $checkedInTicketsToday = Ticket::whereIn('booking_id', $todayConfirmedBookingIds)
            ->where('status', 'checked_in')
            ->count();

        // 2. Recent Reviews Feed
        $reviewsQuery = Review::with(['user', 'booking', 'basecamp'])->latest();
        if ($basecampId) {
            $reviewsQuery->where('basecamp_id', $basecampId);
        }
        $recentReviews = $reviewsQuery->limit(3)->get()->map(function($r) {
            return [
                'id' => $r->id,
                'customer_name' => $r->user->name ?? 'Anonim',
                'basecamp_name' => $r->basecamp->name ?? 'N/A',
                'booking_code' => $r->booking->booking_code ?? 'N/A',
                'rating' => $r->rating,
                'comment' => $r->comment,
                'reply' => $r->reply,
                'created_at' => $r->created_at->format('Y-m-d H:i'),
            ];
        });

        $allFacilities = \App\Domain\Basecamp\Models\Facility::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function($f) {
                return [
                    'id' => $f->id,
                    'name' => $f->name,
                    'description' => $f->description,
                ];
            });

        // Return basecamp info or null (for super admin viewing all)
        $basecampData = $basecamp ? [
            'id' => $basecamp->id,
            'name' => $basecamp->name,
            'code' => $basecamp->code,
            'description' => $basecamp->description,
            'address' => $basecamp->address,
            'phone' => $basecamp->phone,
            'phone_owner' => $basecamp->phone_owner,
            'whatsapp' => $basecamp->whatsapp,
            'email' => $basecamp->email,
            'website' => $basecamp->website,
            'google_maps_url' => $basecamp->google_maps_url,
            'latitude' => $basecamp->latitude ? (float) $basecamp->latitude : null,
            'longitude' => $basecamp->longitude ? (float) $basecamp->longitude : null,
            'bank_name' => $basecamp->bank_name,
            'account_number' => $basecamp->account_number,
            'account_holder' => $basecamp->account_holder,
            'logo' => $basecamp->logo ? asset('storage/' . $basecamp->logo) : null,
            'cover_image' => $basecamp->cover_image ? asset('storage/' . $basecamp->cover_image) : null,
            'check_in_instructions' => $basecamp->check_in_instructions,
            'rules' => $basecamp->rules,
            'video_url' => $basecamp->video_url,
            'is_video_active' => (bool)$basecamp->is_video_active,
            'is_gallery_active' => (bool)$basecamp->is_gallery_active,
            'is_phone_active' => (bool)$basecamp->is_phone_active,
            'is_whatsapp_active' => (bool)$basecamp->is_whatsapp_active,
            'is_email_active' => (bool)$basecamp->is_email_active,
            'is_website_active' => (bool)$basecamp->is_website_active,
            'selected_facilities' => $basecamp->facilities->pluck('id')->toArray(),
            'gallery' => $basecamp->photos->map(function($p) {
                return ['id' => $p->id, 'path' => asset('storage/' . $p->path)];
            }),
        ] : null;

        return response()->json([
            'success' => true,
            'user_id' => $request->user()->id,
            'pusher' => [
                'active' => (
                    \App\Domain\Settings\Models\Setting::getValue('pusher_active', '0') === '1'
                    || !empty(\App\Domain\Settings\Models\Setting::getValue('pusher_app_key', null))
                    || !empty(env('PUSHER_APP_KEY'))
                ),
                'key'     => \App\Domain\Settings\Models\Setting::getValue('pusher_app_key',     env('PUSHER_APP_KEY')),
                'cluster' => \App\Domain\Settings\Models\Setting::getValue('pusher_app_cluster', env('PUSHER_APP_CLUSTER', 'ap1')),
            ],
            'basecamp' => $basecampData,
            'basecamps' => $request->user()->hasRole('super_admin') ? Basecamp::active()->select(['id', 'name', 'slug'])->get() : null,
            'facilities' => $allFacilities,
            'selected_facilities' => $basecamp ? $basecamp->facilities->pluck('id')->toArray() : [],
            'gallery' => $basecamp ? $basecamp->photos->map(function($p) {
                return ['id' => $p->id, 'path' => asset('storage/' . $p->path)];
            }) : [],
            'stats' => [
                'active_packages' => $activePackagesCount,
                'bookings_today' => $bookingsTodayCount,
                'bookings_this_month' => $bookingsMonthCount,
                'monthly_revenue' => (float)$monthlyRevenue,
                'pending_confirmations' => $pendingConfirmations,
                'total_bookings' => $totalBookings,
                'total_tickets_today' => $totalTicketsToday,
                'checked_in_tickets_today' => $checkedInTicketsToday,
                'quota' => [
                    'limit' => $todayQuota ? $todayQuota->quota_limit : 0,
                    'used' => $todayQuota ? $todayQuota->quota_used : 0,
                    'available' => $todayQuota ? max(0, $todayQuota->quota_limit - $todayQuota->quota_used) : 0,
                ]
            ],
            'today_arrivals' => $todayArrivals,
            'recent_bookings' => $recentBookings,
            'recent_reviews' => $recentReviews,
            'low_stock_rentals' => $basecamp ? \App\Domain\Basecamp\Models\RentalItem::where('basecamp_id', $basecamp->id)
                ->where('is_active', true)
                ->where('stock', '<=', 5)
                ->orderBy('stock')
                ->get(['id', 'name', 'stock'])
                ->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'stock' => (int) $r->stock])
                ->values()
                ->toArray() : [],
        ]);
    }

    public function bookings(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        $basecampId = $basecamp ? $basecamp->id : null;

        $query = Booking::with(['user', 'package', 'basecamp'])->withCount('members')->latest();

        if ($basecampId) {
            $query->where('basecamp_id', $basecampId);
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search booking code or leader name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $bookings = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $bookings->map(function ($b) {
                return [
                    'id' => $b->id,
                    'uuid' => $b->uuid,
                    'booking_code' => $b->booking_code,
                    'basecamp_name' => $b->basecamp->name ?? 'N/A',
                    'customer_name' => $b->user->name ?? 'N/A',
                    'package_name' => $b->package->name ?? 'N/A',
                    'check_in_date' => $b->check_in_date->format('Y-m-d'),
                    'status' => $b->status,
                    'total_amount' => (float)$b->total_amount,
                    'participants_count' => $b->members_count,
                ];
            }),
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'total' => $bookings->total(),
            ]
        ]);
    }

    public function bookingDetails(Request $request, $uuid)
    {
        $basecamp = $this->getBasecamp($request);
        $query = Booking::where(function ($q) use ($uuid) {
            $q->where('uuid', $uuid)
              ->orWhere('booking_code', $uuid)
              ->orWhereHas('tickets', function ($tq) use ($uuid) {
                  $tq->where('ticket_code', $uuid);
              });
            if (is_numeric($uuid)) {
                $q->orWhere('id', (int) $uuid);
            }
        });
        if ($basecamp) {
            $query->where('basecamp_id', $basecamp->id);
        }
        $booking = $query->with(['user', 'package', 'members', 'payments', 'tickets', 'basecamp', 'rentals.rentalItem'])
            ->firstOrFail();

        $payment = $booking->payments()->latest()->first();
        $groupTicket = $booking->tickets->first();
        $memberCount = $booking->members->count();

        return response()->json([
            'success' => true,
            'booking' => [
                'id' => $booking->id,
                'uuid' => $booking->uuid,
                'booking_code' => $booking->booking_code,
                'basecamp_name' => $booking->basecamp->name ?? 'N/A',
                'basecamp' => $booking->basecamp ? [
                    'id' => $booking->basecamp->id,
                    'name' => $booking->basecamp->name,
                ] : null,
                'status' => $booking->status,
                'check_in_date' => $booking->check_in_date->format('Y-m-d'),
                'check_out_date' => $booking->check_out_date ? $booking->check_out_date->format('Y-m-d') : null,
                'notes' => $booking->notes,
                'subtotal' => (float)$booking->subtotal,
                'unit_cost' => (float)$booking->unit_cost,
                'discount' => (float)$booking->discount,
                'tax' => (float)$booking->tax,
                'ppn_amount' => (float)$booking->ppn_amount,
                'total_amount' => (float)$booking->total_amount,
                'participants_count' => $memberCount,
                'created_at' => $booking->created_at ? $booking->created_at->format('Y-m-d H:i:s') : null,
                'confirmed_at' => $booking->confirmed_at ? $booking->confirmed_at->format('Y-m-d H:i:s') : null,
                'cancelled_at' => $booking->cancelled_at ? $booking->cancelled_at->format('Y-m-d H:i:s') : null,
                'cancellation_reason' => $booking->cancellation_reason,
                'refund_amount' => (float)$booking->refund_amount,
                'refunded_at' => $booking->refunded_at ? $booking->refunded_at->format('Y-m-d H:i:s') : null,
                'reschedule_status' => $booking->reschedule_status,
                'reschedule_requested_to' => $booking->reschedule_requested_to ? $booking->reschedule_requested_to->format('Y-m-d') : null,
                'rescheduled_to' => $booking->rescheduled_to ? $booking->rescheduled_to->format('Y-m-d') : null,
            ],
            'customer' => [
                'name' => $booking->user->name ?? 'N/A',
                'email' => $booking->user->email ?? 'N/A',
                'phone' => $booking->user->phone ?? 'N/A',
            ],
            'package' => [
                'name' => $booking->package->name ?? 'N/A',
                'duration_days' => $booking->package->duration_days ?? 1,
            ],
            'payment' => $payment ? [
                'transaction_id' => $payment->transaction_id,
                'payment_method' => $payment->payment_method,
                'status' => $payment->status,
                'amount' => (float)$payment->amount,
                'proof_of_transfer' => $payment->proof_of_transfer ? asset('storage/' . $payment->proof_of_transfer) : null,
                'paid_at' => $payment->paid_at ? $payment->paid_at->format('Y-m-d H:i:s') : null,
                'created_at' => $payment->created_at ? $payment->created_at->format('Y-m-d H:i:s') : null,
            ] : null,
            'tickets' => $booking->tickets->map(function ($t) {
                return [
                    'id' => $t->id,
                    'ticket_code' => $t->ticket_code,
                    'booking_member_id' => $t->booking_member_id,
                    'status' => $t->status,
                    'checked_in_at' => $t->checked_in_at ? $t->checked_in_at->format('Y-m-d H:i:s') : null,
                ];
            }),
            'members' => $booking->members->map(function ($m) {
                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'nik' => $m->nik,
                    'gender' => $m->gender,
                    'phone' => $m->phone,
                    'address' => $m->address,
                    'ktp_path' => $m->ktp_path,
                    'health_certificate_path' => $m->health_certificate_path,
                    'is_leader' => (bool)$m->is_leader,
                    'emergency_contact_name' => $m->emergency_contact_name,
                    'emergency_contact_phone' => $m->emergency_contact_phone,
                    'emergency_contact_relation' => $m->emergency_contact_relation,
                ];
            }),
            'rentals' => $booking->rentals->map(function ($r) {
                return [
                    'id' => $r->id,
                    'rental_item_id' => $r->rental_item_id,
                    'name' => $r->rentalItem->name ?? 'N/A',
                    'quantity' => (int) $r->quantity,
                    'price_per_day' => (float) $r->price_per_day,
                    'duration_days' => (int) $r->duration_days,
                    'subtotal' => (float) $r->subtotal,
                ];
            }),
        ]);
    }

    public function confirmBooking(Request $request, $uuid)
    {
        $basecamp = $this->getBasecamp($request);
        $bookingQuery = Booking::where('uuid', $uuid);
        if ($basecamp && !$request->user()->hasRole('super_admin')) {
            $bookingQuery->where('basecamp_id', $basecamp->id);
        }
        $booking = $bookingQuery->with(['members', 'payments', 'user'])->firstOrFail();

        if ($booking->status !== 'menunggu_konfirmasi') {            return response()->json([
                'success' => false,
                'message' => 'Booking tidak dalam status menunggu konfirmasi.',
            ], 400);
        }

        try {
            DB::transaction(function () use ($booking, $request) {
                $booking->update([
                    'status' => 'lunas',
                    'confirmed_at' => now(),
                    'confirmed_by' => $request->user()->id,
                ]);

                $booking->payments()->where('status', 'pending')->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                foreach ($booking->members as $member) {
                    Ticket::firstOrCreate(
                        ['booking_id' => $booking->id, 'booking_member_id' => $member->id],
                        ['status' => 'active', 'created_by' => $request->user()->id]
                    );
                }

                $basecampRevenueAmount = \App\Helpers\BookingHelper::basecampRevenueAmount($booking);
                BasecampRevenue::firstOrCreate(
                    ['booking_id' => $booking->id],
                    [
                        'basecamp_id' => $booking->basecamp_id,
                        'amount' => $basecampRevenueAmount,
                        'recorded_at' => now(),
                    ]
                );

                // Auto-earn cashback + referral bonus
                \App\Helpers\BookingHelper::awardRewards($booking);
            });

            \App\Helpers\NotificationHelper::paymentConfirmed($booking);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('ConfirmBooking failed: ' . $e->getMessage(), [
                'uuid' => $uuid,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal konfirmasi: ' . $e->getMessage(),
            ], 500);
        }

        $booking->load(['user', 'package', 'members', 'payments', 'tickets', 'rentals.rentalItem']);

        $payment = $booking->payments()->latest()->first();
        $memberCount = $booking->members->count();

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran dikonfirmasi, tiket berhasil diterbitkan.',
            'booking' => [
                'id' => $booking->id,
                'uuid' => $booking->uuid,
                'booking_code' => $booking->booking_code,
                'status' => $booking->status,
                'check_in_date' => $booking->check_in_date->format('Y-m-d'),
                'check_out_date' => $booking->check_out_date ? $booking->check_out_date->format('Y-m-d') : null,
                'notes' => $booking->notes,
                'subtotal' => (float)$booking->subtotal,
                'unit_cost' => (float)$booking->unit_cost,
                'discount' => (float)$booking->discount,
                'tax' => (float)$booking->tax,
                'ppn_amount' => (float)$booking->ppn_amount,
                'total_amount' => (float)$booking->total_amount,
                'participants_count' => $memberCount,
                'created_at' => $booking->created_at ? $booking->created_at->format('Y-m-d H:i:s') : null,
                'confirmed_at' => $booking->confirmed_at ? $booking->confirmed_at->format('Y-m-d H:i:s') : null,
                'cancelled_at' => $booking->cancelled_at ? $booking->cancelled_at->format('Y-m-d H:i:s') : null,
                'cancellation_reason' => $booking->cancellation_reason,
                'refund_amount' => (float)$booking->refund_amount,
                'refunded_at' => $booking->refunded_at ? $booking->refunded_at->format('Y-m-d H:i:s') : null,
                'reschedule_status' => $booking->reschedule_status,
                'reschedule_requested_to' => $booking->reschedule_requested_to ? $booking->reschedule_requested_to->format('Y-m-d') : null,
                'rescheduled_to' => $booking->rescheduled_to ? $booking->rescheduled_to->format('Y-m-d') : null,
            ],
            'customer' => [
                'name' => $booking->user->name ?? 'N/A',
                'email' => $booking->user->email ?? 'N/A',
                'phone' => $booking->user->phone ?? 'N/A',
            ],
            'package' => [
                'name' => $booking->package->name ?? 'N/A',
                'duration_days' => $booking->package->duration_days ?? 1,
            ],
            'payment' => $payment ? [
                'transaction_id' => $payment->transaction_id,
                'payment_method' => $payment->payment_method,
                'status' => $payment->status,
                'amount' => (float)$payment->amount,
                'proof_of_transfer' => $payment->proof_of_transfer ? asset('storage/' . $payment->proof_of_transfer) : null,
                'paid_at' => $payment->paid_at ? $payment->paid_at->format('Y-m-d H:i:s') : null,
                'created_at' => $payment->created_at ? $payment->created_at->format('Y-m-d H:i:s') : null,
            ] : null,
            'tickets' => $booking->tickets->map(function ($t) {
                return [
                    'id' => $t->id,
                    'ticket_code' => $t->ticket_code,
                    'booking_member_id' => $t->booking_member_id,
                    'status' => $t->status,
                    'checked_in_at' => $t->checked_in_at ? $t->checked_in_at->format('Y-m-d H:i:s') : null,
                ];
            }),
            'members' => $booking->members->map(function ($m) {
                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'nik' => $m->nik,
                    'gender' => $m->gender,
                    'phone' => $m->phone,
                    'address' => $m->address,
                    'ktp_path' => $m->ktp_path,
                    'health_certificate_path' => $m->health_certificate_path,
                    'is_leader' => (bool)$m->is_leader,
                    'emergency_contact_name' => $m->emergency_contact_name,
                    'emergency_contact_phone' => $m->emergency_contact_phone,
                    'emergency_contact_relation' => $m->emergency_contact_relation,
                ];
            }),
            'rentals' => $booking->rentals->map(function ($r) {
                return [
                    'id' => $r->id,
                    'rental_item_id' => $r->rental_item_id,
                    'name' => $r->rentalItem->name ?? 'N/A',
                    'quantity' => (int) $r->quantity,
                    'price_per_day' => (float) $r->price_per_day,
                    'duration_days' => (int) $r->duration_days,
                    'subtotal' => (float) $r->subtotal,
                ];
            }),
        ]);
    }

    public function rejectBooking(Request $request, $uuid)
    {
        $basecamp = $this->getBasecamp($request);
        $bookingQuery = Booking::where('uuid', $uuid);
        if ($basecamp) {
            $bookingQuery->where('basecamp_id', $basecamp->id);
        }
        $booking = $bookingQuery->with(['members', 'payments'])->firstOrFail();

        if ($booking->status !== 'menunggu_konfirmasi') {
            return response()->json([
                'success' => false,
                'message' => 'Status booking tidak valid untuk ditolak.',
            ], 400);
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        try {
            DB::transaction(function () use ($booking, $request) {
                $payment = $booking->payments()->where('status', 'pending')->lockForUpdate()->latest()->first();
                if ($payment) {
                    $payment->update([
                        'status' => 'failed',
                        'updated_by' => $request->user()->id,
                    ]);
                }

                // Restore quota AND rental stock (same helper the web rejection uses).
                \App\Helpers\BookingHelper::restoreQuotaAndRentals($booking);
                \App\Helpers\BookingHelper::restoreCashbackUse($booking);

                // Void any active tickets so they can no longer be used.
                $booking->tickets()->where('status', 'active')->update(['status' => 'cancelled']);

                $booking->update([
                    'status' => 'ditolak',
                    'cancellation_reason' => $request->rejection_reason,
                    'cancelled_at' => now(),
                    'cancelled_by' => $request->user()->id,
                    'updated_by' => $request->user()->id,
                ]);
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('RejectBooking failed: ' . $e->getMessage(), [
                'uuid' => $uuid,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menolak booking: ' . $e->getMessage(),
            ], 500);
        }

        \App\Helpers\NotificationHelper::paymentRejected($booking, $request->rejection_reason);

        return response()->json([
            'success' => true,
            'message' => "Booking {$booking->booking_code} ditolak. Kuota telah dikembalikan.",
        ]);
    }

    public function sendInvoiceToBooking(Request $request, $uuid)
    {
        $basecamp = $this->getBasecamp($request);
        $bookingQuery = Booking::where('uuid', $uuid);
        if ($basecamp) {
            $bookingQuery->where('basecamp_id', $basecamp->id);
        }
        $booking = $bookingQuery->with(['user', 'basecamp'])->firstOrFail();

        \App\Helpers\NotificationHelper::invoiceSent($booking);

        return response()->json([
            'success' => true,
            'message' => 'Invoice untuk pemesanan ' . $booking->booking_code . ' berhasil dikirim.',
        ]);
    }

    public function sendTicketToBooking(Request $request, $uuid)
    {
        $basecamp = $this->getBasecamp($request);
        $bookingQuery = Booking::where('uuid', $uuid);
        if ($basecamp) {
            $bookingQuery->where('basecamp_id', $basecamp->id);
        }
        $booking = $bookingQuery->with(['user', 'basecamp'])->firstOrFail();

        \App\Helpers\NotificationHelper::ticketInfoSent($booking);

        return response()->json([
            'success' => true,
            'message' => 'Informasi E-Tiket untuk pemesanan ' . $booking->booking_code . ' berhasil dikirim.',
        ]);
    }

    public function checkInTicket(Request $request)
    {
        $request->validate([
            'ticket_code' => 'required|string',
        ]);

        $basecamp = $this->getBasecamp($request);
        $code = $request->ticket_code;

        // 1. Try finding by ticket_code
        $ticketQuery = Ticket::where('ticket_code', $code);
        if ($basecamp && !$request->user()->hasRole('super_admin')) {
            $ticketQuery->whereHas('booking', function ($q) use ($basecamp) {
                $q->where('basecamp_id', $basecamp->id);
            });
        }
        $ticket = $ticketQuery->first();

        if ($ticket) {
            if ($ticket->status === 'checked_in') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tiket sudah melakukan check-in sebelumnya.',
                ], 400);
            }

            $ticket->update([
                'status' => 'checked_in',
                'checked_in_at' => now(),
                'checked_in_by' => $request->user()->id,
            ]);

            // If all tickets for the booking are checked in, update booking status
            $totalTickets = Ticket::where('booking_id', $ticket->booking_id)->count();
            $checkedInTickets = Ticket::where('booking_id', $ticket->booking_id)->where('status', 'checked_in')->count();
            if ($totalTickets === $checkedInTickets) {
                $ticket->booking->update(['status' => 'completed']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Check-in berhasil! Selamat mendaki.',
                'ticket' => [
                    'code' => $ticket->ticket_code,
                    'status' => $ticket->status,
                    'checked_in_at' => $ticket->checked_in_at->format('Y-m-d H:i:s'),
                ]
            ]);
        }

        // 2. Try finding by booking_code or uuid
        $bookingQuery = Booking::where(function ($q) use ($code) {
            $q->where('booking_code', $code)
              ->orWhere('uuid', $code);
        });
        if ($basecamp) {
            $bookingQuery->where('basecamp_id', $basecamp->id);
        }
        $booking = $bookingQuery->first();

        if ($booking) {
            if ($booking->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking rombongan ini sudah berstatus selesai/checked-in.',
                ], 400);
            }

            // E-tiket hanya terbit setelah pembayaran diverifikasi (status lunas/confirmed).
            // Jika belum ada tiket, booking belum diverifikasi -> tolak check-in.
            $tickets = Ticket::where('booking_id', $booking->id)->get();
            if ($tickets->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'E-tiket rombongan belum terbit. Pembayaran belum diverifikasi.',
                ], 400);
            }

            foreach ($tickets as $t) {
                $t->update([
                    'status' => 'checked_in',
                    'checked_in_at' => now(),
                    'checked_in_by' => $request->user()->id,
                ]);
            }

            $booking->update(['status' => 'completed']);

            return response()->json([
                'success' => true,
                'message' => 'Check-in rombongan berhasil! Status booking selesai.',
                'booking' => [
                    'code' => $booking->booking_code,
                    'status' => $booking->status,
                ]
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Tiket atau Kode Booking tidak ditemukan / tidak valid untuk basecamp ini.',
        ], 404);
    }

    public function checkInGroup(Request $request, $uuid)
    {
        $basecamp = $this->getBasecamp($request);
        $bookingQuery = Booking::where('uuid', $uuid);
        if ($basecamp && !$request->user()->hasRole('super_admin')) {
            $bookingQuery->where('basecamp_id', $basecamp->id);
        }
        $booking = $bookingQuery->with(['user', 'package', 'members', 'payments', 'tickets'])->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan untuk basecamp ini.',
            ], 404);
        }

        if ($booking->tickets->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada tiket untuk booking ini.',
            ], 400);
        }

        $now = now();
        $checkedCount = 0;
        foreach ($booking->tickets as $ticket) {
            if ($ticket->status !== 'checked_in') {
                $ticket->update([
                    'status' => 'checked_in',
                    'checked_in_at' => $now,
                    'checked_in_by' => $request->user()->id,
                ]);
                $checkedCount++;
            }
        }

        if ($checkedCount === 0) {
            return response()->json([
                'success' => false,
                'message' => "Rombongan {$booking->booking_code} sudah melakukan check-in sebelumnya.",
            ], 400);
        }

        $totalTickets = Ticket::where('booking_id', $booking->id)->count();
        $checkedInTickets = Ticket::where('booking_id', $booking->id)->where('status', 'checked_in')->count();
        if ($totalTickets === $checkedInTickets) {
            $booking->update(['status' => 'completed']);
        }
        $booking->load(['user', 'package', 'members', 'payments', 'tickets', 'rentals.rentalItem']);

        $payment = $booking->payments()->latest()->first();
        $memberCount = $booking->members->count();

        // Send check-in completed notification
        try {
            \App\Helpers\NotificationHelper::checkInCompleted($booking, 'Rombongan (Semua Pendaki)', $basecamp->name ?? $request->user()->name);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('CheckInGroup notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => "$checkedCount tiket berhasil check-in untuk rombongan {$booking->booking_code}.",
            'booking' => [
                'id' => $booking->id,
                'uuid' => $booking->uuid,
                'booking_code' => $booking->booking_code,
                'status' => $booking->status,
                'check_in_date' => $booking->check_in_date->format('Y-m-d'),
                'check_out_date' => $booking->check_out_date ? $booking->check_out_date->format('Y-m-d') : null,
                'notes' => $booking->notes,
                'subtotal' => (float)$booking->subtotal,
                'unit_cost' => (float)$booking->unit_cost,
                'discount' => (float)$booking->discount,
                'tax' => (float)$booking->tax,
                'ppn_amount' => (float)$booking->ppn_amount,
                'total_amount' => (float)$booking->total_amount,
                'participants_count' => $memberCount,
                'created_at' => $booking->created_at ? $booking->created_at->format('Y-m-d H:i:s') : null,
                'confirmed_at' => $booking->confirmed_at ? $booking->confirmed_at->format('Y-m-d H:i:s') : null,
                'cancelled_at' => $booking->cancelled_at ? $booking->cancelled_at->format('Y-m-d H:i:s') : null,
                'cancellation_reason' => $booking->cancellation_reason,
                'refund_amount' => (float)$booking->refund_amount,
                'refunded_at' => $booking->refunded_at ? $booking->refunded_at->format('Y-m-d H:i:s') : null,
                'reschedule_status' => $booking->reschedule_status,
                'reschedule_requested_to' => $booking->reschedule_requested_to ? $booking->reschedule_requested_to->format('Y-m-d') : null,
                'rescheduled_to' => $booking->rescheduled_to ? $booking->rescheduled_to->format('Y-m-d') : null,
            ],
            'customer' => [
                'name' => $booking->user->name ?? 'N/A',
                'email' => $booking->user->email ?? 'N/A',
                'phone' => $booking->user->phone ?? 'N/A',
            ],
            'package' => [
                'name' => $booking->package->name ?? 'N/A',
                'duration_days' => $booking->package->duration_days ?? 1,
            ],
            'payment' => $payment ? [
                'transaction_id' => $payment->transaction_id,
                'payment_method' => $payment->payment_method,
                'status' => $payment->status,
                'amount' => (float)$payment->amount,
                'proof_of_transfer' => $payment->proof_of_transfer ? asset('storage/' . $payment->proof_of_transfer) : null,
                'paid_at' => $payment->paid_at ? $payment->paid_at->format('Y-m-d H:i:s') : null,
                'created_at' => $payment->created_at ? $payment->created_at->format('Y-m-d H:i:s') : null,
            ] : null,
            'tickets' => $booking->tickets->map(function ($t) {
                return [
                    'id' => $t->id,
                    'ticket_code' => $t->ticket_code,
                    'booking_member_id' => $t->booking_member_id,
                    'status' => $t->status,
                    'checked_in_at' => $t->checked_in_at ? $t->checked_in_at->format('Y-m-d H:i:s') : null,
                ];
            }),
            'members' => $booking->members->map(function ($m) {
                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'nik' => $m->nik,
                    'phone' => $m->phone,
                    'address' => $m->address,
                    'ktp_path' => $m->ktp_path,
                    'health_certificate_path' => $m->health_certificate_path,
                    'is_leader' => (bool)$m->is_leader,
                    'emergency_contact_name' => $m->emergency_contact_name,
                    'emergency_contact_phone' => $m->emergency_contact_phone,
                    'emergency_contact_relation' => $m->emergency_contact_relation,
                ];
            }),
            'rentals' => $booking->rentals->map(function ($r) {
                return [
                    'id' => $r->id,
                    'rental_item_id' => $r->rental_item_id,
                    'name' => $r->rentalItem->name ?? 'N/A',
                    'quantity' => (int) $r->quantity,
                    'price_per_day' => (float) $r->price_per_day,
                    'duration_days' => (int) $r->duration_days,
                    'subtotal' => (float) $r->subtotal,
                ];
            }),
        ]);
    }

    public function quota(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        if (!$basecamp) {
            return response()->json(['error' => 'Basecamp not associated or found'], 404);
        }

        $quotas = Quota::where('basecamp_id', $basecamp->id)
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->limit(30)
            ->get();

        return response()->json([
            'success' => true,
            'quotas' => $quotas->map(function ($q) {
                return [
                    'id' => $q->id,
                    'date' => $q->date->format('Y-m-d'),
                    'quota_limit' => $q->quota_limit,
                    'quota_used' => $q->quota_used,
                    'available' => max(0, $q->quota_limit - $q->quota_used),
                ];
            })
        ]);
    }

    public function updateQuota(Request $request)
    {
        $request->validate([
            'date' => 'required|date|after_or_equal:today',
            'quota_limit' => 'required|integer|min:0',
        ]);

        $basecamp = $this->getBasecamp($request, true);
        
        $quota = Quota::updateOrCreate(
            ['basecamp_id' => $basecamp->id, 'date' => \Carbon\Carbon::parse($request->date)->startOfDay()],
            ['quota_limit' => $request->quota_limit, 'is_active' => true]
        );

        return response()->json([
            'success' => true,
            'message' => 'Kuota harian berhasil diperbarui.',
            'quota' => [
                'id' => $quota->id,
                'date' => $quota->date->format('Y-m-d'),
                'quota_limit' => $quota->quota_limit,
                'quota_used' => $quota->quota_used,
            ]
        ]);
    }

    public function packages(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        if (!$basecamp) {
            return response()->json(['error' => 'Basecamp not associated or found'], 404);
        }

        $packages = Package::with('facilities')->where('basecamp_id', $basecamp->id)->get();

        return response()->json([
            'success' => true,
            'packages' => $packages->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'type' => $p->type,
                    'price' => (float)$p->price,
                    'original_price' => (float)$p->original_price,
                    'min_participants' => $p->min_participants,
                    'max_participants' => $p->max_participants,
                    'is_active' => (bool)$p->is_active,
                    'description' => $p->description,
                    'facilities' => $p->facilities->map(fn($f) => [
                        'id' => $f->id,
                        'name' => $f->name,
                        'icon' => $f->icon,
                    ])->toArray(),
                ];
            })
        ]);
    }

    public function toggleActivePackage(Request $request, $id)
    {
        $basecamp = $this->getBasecamp($request);
        $package = Package::where('basecamp_id', $basecamp->id)->where('id', $id)->firstOrFail();

        $package->update([
            'is_active' => !$package->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status aktif paket berhasil diubah.',
            'package' => [
                'id' => $package->id,
                'name' => $package->name,
                'is_active' => (bool)$package->is_active,
            ]
        ]);
    }

    public function updatePackagePrice(Request $request, $id)
    {
        $request->validate([
            'original_price' => 'required|numeric|min:0',
        ]);

        $basecamp = $this->getBasecamp($request);
        $package = Package::where('basecamp_id', $basecamp->id)->where('id', $id)->firstOrFail();

        $originalPrice = $request->original_price;
        
        // Basecamp admin only updates original_price. 
        // If it's a super_admin, they can also update price (selling price).
        $price = $request->user()->hasRole('super_admin') && $request->has('price') 
            ? $request->price 
            : ($package->price ?: $originalPrice);

        $package->update([
            'original_price' => $originalPrice,
            'price' => $price,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Harga paket berhasil diperbarui.',
            'package' => [
                'id' => $package->id,
                'name' => $package->name,
                'original_price' => (float)$package->original_price,
                'price' => (float)$package->price,
            ]
        ]);
    }

    public function storePackage(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        if (!$basecamp) {
            return response()->json(['error' => 'Basecamp not associated or found'], 404);
        }

        $isSuperAdmin = $request->user()->hasRole('super_admin');

        $rules = [
            'name' => 'required|string|max:255',
            'type' => 'required|in:reguler,hemat,lengkap,open_trip,private_trip',
            'description' => 'nullable|string',
            'min_participants' => 'required|integer|min:1',
            'max_participants' => 'nullable|integer|min:1',
            'facilities' => 'nullable|array',
            'facilities.*' => 'exists:facilities,id',
            'is_active' => 'nullable|boolean',
        ];

        if ($isSuperAdmin) {
            $rules['price'] = 'required|numeric|min:0';
            $rules['original_price'] = 'nullable|numeric|min:0';
        } else {
            $rules['original_price'] = 'required|numeric|min:0';
            $rules['price'] = 'nullable|numeric|min:0';
        }

        $request->validate($rules);

        $originalPrice = $request->original_price;
        $price = $isSuperAdmin ? $request->price : ($request->price ?: $originalPrice);

        $package = Package::create([
            'basecamp_id' => $basecamp->id,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'type' => $request->type,
            'description' => $request->description,
            'price' => $price,
            'original_price' => $originalPrice,
            'min_participants' => $request->min_participants,
            'max_participants' => $request->max_participants,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        if ($request->has('facilities')) {
            $package->facilities()->attach($request->facilities);
        }

        $package->load('facilities');

        return response()->json([
            'success' => true,
            'message' => 'Paket layanan berhasil ditambahkan.',
            'package' => [
                'id' => $package->id,
                'name' => $package->name,
                'type' => $package->type,
                'description' => $package->description,
                'original_price' => (float)$package->original_price,
                'price' => (float)$package->price,
                'min_participants' => $package->min_participants,
                'max_participants' => $package->max_participants,
                'is_active' => (bool)$package->is_active,
                'facilities' => $package->facilities->map(fn($f) => [
                    'id' => $f->id,
                    'name' => $f->name,
                    'icon' => $f->icon,
                ])->toArray(),
            ]
        ], 201);
    }

    public function updateProfile(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        if (!$basecamp) {
            return response()->json(['error' => 'Basecamp not associated or found'], 404);
        }

        $request->validate([
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'phone_owner' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|string|max:150',
            'google_maps_url' => 'nullable|string|max:500',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'logo' => 'nullable|image|max:2048',
            'cover_image' => 'nullable|image|max:2048',
            'check_in_instructions' => 'nullable|string',
            'rules' => 'nullable|string',
            'video_url' => 'nullable|string|max:255',
            'is_phone_active' => 'nullable|boolean',
            'is_whatsapp_active' => 'nullable|boolean',
            'is_email_active' => 'nullable|boolean',
            'is_website_active' => 'nullable|boolean',
            'is_video_active' => 'nullable|boolean',
            'is_gallery_active' => 'nullable|boolean',
            'bank_name' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:50',
            'account_holder' => 'nullable|string|max:150',
            'facilities' => 'nullable',
            'gallery_photos' => 'nullable|array',
            'gallery_photos.*' => 'image|max:2048',
        ]);

        $data = [
            'description' => $request->filled('description') ? $request->description : $basecamp->description,
            'address' => $request->filled('address') ? $request->address : $basecamp->address,
            'phone' => $request->filled('phone') ? $request->phone : $basecamp->phone,
            'phone_owner' => $request->filled('phone_owner') ? $request->phone_owner : $basecamp->phone_owner,
            'whatsapp' => $request->filled('whatsapp') ? $request->whatsapp : $basecamp->whatsapp,
            'email' => $request->filled('email') ? $request->email : $basecamp->email,
            'website' => $request->filled('website') ? $request->website : $basecamp->website,
            'google_maps_url' => $request->filled('google_maps_url') ? $request->google_maps_url : $basecamp->google_maps_url,
            'latitude' => $request->filled('latitude') ? $request->latitude : $basecamp->latitude,
            'longitude' => $request->filled('longitude') ? $request->longitude : $basecamp->longitude,
            'check_in_instructions' => $request->filled('check_in_instructions') ? $request->check_in_instructions : $basecamp->check_in_instructions,
            'rules' => $request->filled('rules') ? $request->rules : $basecamp->rules,
            'video_url' => $request->filled('video_url') ? $request->video_url : $basecamp->video_url,
            'is_video_active' => $request->has('is_video_active') ? (bool)$request->is_video_active : $basecamp->is_video_active,
            'is_gallery_active' => $request->has('is_gallery_active') ? (bool)$request->is_gallery_active : $basecamp->is_gallery_active,
            'is_phone_active' => $request->has('is_phone_active') ? (bool)$request->is_phone_active : $basecamp->is_phone_active,
            'bank_name' => $request->filled('bank_name') ? $request->bank_name : $basecamp->bank_name,
            'account_number' => $request->filled('account_number') ? $request->account_number : $basecamp->account_number,
            'account_holder' => $request->filled('account_holder') ? $request->account_holder : $basecamp->account_holder,
            'is_whatsapp_active' => $request->has('is_whatsapp_active') ? (bool)$request->is_whatsapp_active : $basecamp->is_whatsapp_active,
            'is_email_active' => $request->has('is_email_active') ? (bool)$request->is_email_active : $basecamp->is_email_active,
            'is_website_active' => $request->has('is_website_active') ? (bool)$request->is_website_active : $basecamp->is_website_active,
        ];

        if ($request->hasFile('logo')) {
            $data['logo'] = \App\Helpers\ImageHelper::uploadWebp($request->file('logo'), 'basecamps/logos');
            \App\Helpers\ImageHelper::deleteOld($basecamp->logo);
        }

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = \App\Helpers\ImageHelper::uploadWebp($request->file('cover_image'), 'basecamps/covers');
            \App\Helpers\ImageHelper::deleteOld($basecamp->cover_image);
        }

        $basecamp->update($data);

        // Sync Facilities
        $facilities = $request->facilities;
        if (is_string($facilities)) {
            $facilities = array_filter(explode(',', $facilities));
        }
        $basecamp->facilities()->sync($facilities ?? []);

        // Upload Gallery Photos
        if ($request->hasFile('gallery_photos')) {
            foreach ($request->file('gallery_photos') as $file) {
                $path = \App\Helpers\ImageHelper::uploadWebp($file, 'basecamps/gallery', quality: 75, maxWidth: 800, maxHeight: 800);
                $basecamp->photos()->create([
                    'path' => $path,
                    'is_cover' => false,
                ]);
            }
        }

        $gallery = $basecamp->photos->map(function($p) {
            return [
                'id' => $p->id,
                'path' => asset('storage/' . $p->path),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Profil basecamp berhasil diperbarui.',
            'basecamp' => [
                'id' => $basecamp->id,
                'name' => $basecamp->name,
                'description' => $basecamp->description,
                'address' => $basecamp->address,
                'phone' => $basecamp->phone,
                'phone_owner' => $basecamp->phone_owner,
                'whatsapp' => $basecamp->whatsapp,
                'email' => $basecamp->email,
                'website' => $basecamp->website,
                'google_maps_url' => $basecamp->google_maps_url,
                'latitude' => $basecamp->latitude ? (float)$basecamp->latitude : null,
                'longitude' => $basecamp->longitude ? (float)$basecamp->longitude : null,
                'bank_name' => $basecamp->bank_name,
                'account_number' => $basecamp->account_number,
                'account_holder' => $basecamp->account_holder,
                'logo' => $basecamp->logo ? asset('storage/' . $basecamp->logo) : null,
                'cover_image' => $basecamp->cover_image ? asset('storage/' . $basecamp->cover_image) : null,
                'check_in_instructions' => $basecamp->check_in_instructions,
                'rules' => $basecamp->rules,
                'video_url' => $basecamp->video_url,
                'is_video_active' => (bool)$basecamp->is_video_active,
                'is_gallery_active' => (bool)$basecamp->is_gallery_active,
            ],
            'selected_facilities' => $basecamp->facilities->pluck('id')->toArray(),
            'gallery' => $gallery,
        ]);
    }

    public function contacts(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        if (!$basecamp) {
            return response()->json(['error' => 'Basecamp not associated or found'], 404);
        }

        return response()->json([
            'success' => true,
            'contacts' => [
                'phone' => $basecamp->is_phone_active ? $basecamp->phone : null,
                'phone_owner' => $basecamp->is_phone_active ? $basecamp->phone_owner : null,
                'whatsapp' => $basecamp->is_whatsapp_active ? $basecamp->whatsapp : null,
                'email' => $basecamp->is_email_active ? $basecamp->email : null,
                'website' => $basecamp->is_website_active ? $basecamp->website : null,
                'bank_name' => $basecamp->bank_name,
                'account_number' => $basecamp->account_number,
                'account_holder' => $basecamp->account_holder,
            ],
        ]);
    }

    public function rescheduleRequests(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        if (!$basecamp) {
            return response()->json(['error' => 'Basecamp not associated or found'], 404);
        }

        $requests = Booking::where('basecamp_id', $basecamp->id)
            ->where('reschedule_status', 'pending')
            ->with(['user', 'package'])
            ->withCount('members')
            ->orderBy('rescheduled_at', 'desc')
            ->get()
            ->map(function ($b) {
                $memberCount = $b->members_count;
                $checkOut = $b->check_in_date->copy()->addDays(($b->package->duration_days ?? 1) - 1);
                return [
                    'id' => $b->id,
                    'uuid' => $b->uuid,
                    'booking_code' => $b->booking_code,
                    'customer_name' => $b->user->name ?? 'N/A',
                    'customer_email' => $b->user->email ?? 'N/A',
                    'customer_phone' => $b->user->phone ?? 'N/A',
                    'package_name' => $b->package->name ?? 'N/A',
                    'check_in_date' => $b->check_in_date->format('Y-m-d'),
                    'check_out_date' => $checkOut->format('Y-m-d'),
                    'reschedule_requested_to' => $b->reschedule_requested_to ? $b->reschedule_requested_to->format('Y-m-d') : null,
                    'status' => $b->status,
                    'subtotal' => (float)$b->subtotal,
                    'unit_cost' => (float)$b->unit_cost,
                    'discount' => (float)$b->discount,
                    'tax' => (float)$b->tax,
                    'ppn_amount' => (float)$b->ppn_amount,
                    'total_amount' => (float)$b->total_amount,
                    'notes' => $b->notes,
                    'participants_count' => $memberCount,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $requests
        ]);
    }

    public function approveReschedule(Request $request, $uuid)
    {
        $basecamp = $this->getBasecamp($request);
        $booking = Booking::where('uuid', $uuid)
            ->where('basecamp_id', $basecamp->id)
            ->with(['members'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Pemesanan tidak ditemukan.'], 404);
        }

        if ($booking->reschedule_status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Permintaan reschedule ini sudah diproses.'], 400);
        }

        $newDate = $booking->reschedule_requested_to;
        $participantCount = $booking->members->count();

        try {
            DB::transaction(function () use ($booking, $newDate, $participantCount) {
                $newDateStart = \Carbon\Carbon::parse($newDate?->toDateString())->startOfDay();
                $quota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->whereBetween('date', [$newDateStart, $newDateStart->copy()->endOfDay()])
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$quota) {
                    throw new \RuntimeException('Kuota untuk tanggal yang diminta tidak tersedia.');
                }

                $available = $quota->quota_limit - $quota->quota_used;
                if ($participantCount > $available) {
                    throw new \RuntimeException("Kuota tidak mencukupi. Sisa kuota: {$available}, dibutuhkan: {$participantCount}.");
                }

                // Release old quota
                $oldDateStart = \Carbon\Carbon::parse($booking->check_in_date?->toDateString())->startOfDay();
                $oldQuota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->whereBetween('date', [$oldDateStart, $oldDateStart->copy()->endOfDay()])
                    ->lockForUpdate()
                    ->first();
                if ($oldQuota) {
                    $oldQuota->decrement('quota_used', $participantCount);
                }

                // Claim new quota
                $quota->increment('quota_used', $participantCount);

                $booking->update([
                    'check_in_date'           => $newDate,
                    'rescheduled_to'          => $newDate,
                    'reschedule_requested_to' => null,
                    'reschedule_status'       => 'approved',
                    'rescheduled_at'          => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('API approveReschedule failed: ' . $e->getMessage(), ['uuid' => $uuid]);
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan sistem.'], 500);
        }

        try {
            \App\Helpers\NotificationHelper::rescheduleApproved($booking, $basecamp->name);
        } catch (\Exception $e) {}

        return response()->json([
            'success' => true,
            'message' => "Reschedule booking {$booking->booking_code} telah disetujui."
        ]);
    }

    public function rejectReschedule(Request $request, $uuid)
    {
        $basecamp = $this->getBasecamp($request);
        $booking = Booking::where('uuid', $uuid)
            ->where('basecamp_id', $basecamp->id)
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Pemesanan tidak ditemukan.'], 404);
        }

        if ($booking->reschedule_status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Permintaan reschedule ini sudah diproses.'], 400);
        }

        $booking->update([
            'reschedule_requested_to' => null,
            'reschedule_status' => 'rejected',
        ]);

        try {
            \App\Helpers\NotificationHelper::rescheduleRejected($booking, $basecamp->name);
        } catch (\Exception $e) {}

        return response()->json([
            'success' => true,
            'message' => "Permintaan reschedule booking {$booking->booking_code} ditolak."
        ]);
    }

    public function reviews(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        if (!$basecamp) {
            return response()->json(['error' => 'Basecamp not associated or found'], 404);
        }

        $reviews = Review::where('basecamp_id', $basecamp->id)
            ->with(['user', 'booking'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'customer_name' => $r->user->name ?? 'Anonim',
                    'booking_code' => $r->booking->booking_code ?? 'N/A',
                    'rating' => $r->rating,
                    'comment' => $r->comment,
                    'reply' => $r->reply,
                    'created_at' => $r->created_at->format('Y-m-d H:i'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $reviews
        ]);
    }

    public function replyReview(Request $request, $id)
    {
        $basecamp = $this->getBasecamp($request);
        $review = Review::where('basecamp_id', $basecamp->id)->findOrFail($id);

        $request->validate([
            'reply' => 'required|string|max:1000',
        ]);

        $review->update([
            'reply' => $request->reply,
            'replied_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Balasan ulasan berhasil disimpan.',
            'data' => [
                'id' => $review->id,
                'reply' => $review->reply,
            ]
        ]);
    }

    public function updatePackage(Request $request, $id)
    {
        $basecamp = $this->getBasecamp($request);
        $package = \App\Domain\Package\Models\Package::where('basecamp_id', $basecamp->id)->where('id', $id)->first();

        if (!$package) {
            return response()->json(['success' => false, 'message' => 'Paket tidak ditemukan.'], 404);
        }

        $isSuperAdmin = $request->user()->hasRole('super_admin');

        $rules = [
            'name' => 'required|string|max:255',
            'type' => 'required|in:reguler,hemat,lengkap,open_trip,private_trip',
            'min_participants' => 'required|integer|min:1',
            'max_participants' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'facilities' => 'nullable|array',
            'facilities.*' => 'exists:facilities,id',
        ];

        if ($isSuperAdmin) {
            $rules['price'] = 'required|numeric|min:0';
            $rules['original_price'] = 'nullable|numeric|min:0';
        } else {
            $rules['original_price'] = 'required|numeric|min:0';
            $rules['price'] = 'nullable|numeric|min:0';
        }

        $request->validate($rules);

        $originalPrice = $request->original_price;
        $price = $isSuperAdmin ? $request->price : ($request->price ?: $originalPrice);

        $package->update([
            'name' => $request->name,
            'slug' => \Illuminate\Support\Str::slug($request->name),
            'type' => $request->type,
            'original_price' => $originalPrice,
            'price' => $price,
            'min_participants' => $request->min_participants,
            'max_participants' => $request->max_participants,
            'description' => $request->description,
        ]);

        if ($request->has('facilities')) {
            $package->facilities()->sync($request->facilities);
        }

        $package->load('facilities');

        return response()->json([
            'success' => true,
            'message' => 'Paket layanan berhasil diperbarui.',
            'package' => [
                'id' => $package->id,
                'name' => $package->name,
                'type' => $package->type,
                'description' => $package->description,
                'original_price' => (float)$package->original_price,
                'price' => (float)$package->price,
                'min_participants' => $package->min_participants,
                'max_participants' => $package->max_participants,
                'is_active' => (bool)$package->is_active,
                'facilities' => $package->facilities->map(fn($f) => [
                    'id' => $f->id,
                    'name' => $f->name,
                    'icon' => $f->icon,
                ])->toArray(),
            ]
        ]);
    }

    public function deletePackage(Request $request, $id)
    {
        $basecamp = $this->getBasecamp($request);
        $package = \App\Domain\Package\Models\Package::where('basecamp_id', $basecamp->id)->where('id', $id)->first();

        if (!$package) {
            return response()->json(['success' => false, 'message' => 'Paket tidak ditemukan.'], 404);
        }

        $package->facilities()->detach();
        $package->delete();

        return response()->json([
            'success' => true,
            'message' => 'Paket layanan berhasil dihapus.'
        ]);
    }

    public function deleteGalleryPhoto(Request $request, $id)
    {
        $basecamp = $this->getBasecamp($request);
        if (!$basecamp) {
            return response()->json(['error' => 'Basecamp not associated or found'], 404);
        }

        $photo = \App\Domain\Basecamp\Models\BasecampPhoto::where('basecamp_id', $basecamp->id)->findOrFail($id);
        \App\Helpers\ImageHelper::deleteOld($photo->path);
        $photo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Foto galeri berhasil dihapus.',
        ]);
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'notifications' => $notifications->map(function ($n) {
                return [
                    'id' => $n->id,
                    'uuid' => $n->uuid,
                    'title' => $n->title,
                    'message' => $n->message,
                    'type' => $n->type,
                    'is_read' => (bool)$n->is_read,
                    'reference_type' => $n->reference_type,
                    'reference_id' => $n->reference_id,
                    'created_at' => $n->created_at->format('Y-m-d H:i:s'),
                ];
            })
        ]);
    }

    public function markNotificationsRead(Request $request)
    {
        $user = $request->user();
        $ids = $request->input('ids') ?? $request->input('id');
        
        $query = $user->notifications()->where('is_read', false);
        if ($ids) {
            if (is_array($ids)) {
                $query->whereIn('id', $ids);
            } else {
                $query->where('id', $ids);
            }
        }
        
        $query->update([
            'is_read' => true,
            'read_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notifications marked as read.'
        ]);
    }

    public function adminBasecamps(Request $request)
    {
        $basecamps = Basecamp::with('trail')->orderBy('sort_order')->get()->map(function ($bc) {
            $bookingCount = Booking::where('basecamp_id', $bc->id)->count();
            return [
                'id' => $bc->id,
                'name' => $bc->name,
                'code' => $bc->code,
                'slug' => $bc->slug,
                'trail_name' => $bc->trail->name ?? 'N/A',
                'is_active' => (bool)$bc->is_active,
                'rating_average' => (float)$bc->rating_average,
                'booking_count' => $bookingCount,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $basecamps
        ]);
    }

    public function toggleBasecampActive(Request $request, $id)
    {
        $basecamp = Basecamp::findOrFail($id);
        $newActive = !$basecamp->is_active;
        $basecamp->update([
            'is_active' => $newActive,
            'status' => $newActive ? 'active' : 'suspended',
        ]);

        \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
        \Illuminate\Support\Facades\Cache::forget('home_page_data');

        return response()->json([
            'success' => true,
            'message' => "Status basecamp {$basecamp->name} berhasil diperbarui.",
            'is_active' => (bool)$basecamp->is_active
        ]);
    }


    public function adminTrails(Request $request)
    {
        $trails = \App\Domain\Trail\Models\Trail::orderBy('sort_order')->get()->map(function ($t) {
            return [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'difficulty' => $t->difficulty,
                'is_active' => (bool)$t->is_active,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $trails
        ]);
    }

    public function toggleTrailActive(Request $request, $id)
    {
        $trail = \App\Domain\Trail\Models\Trail::findOrFail($id);
        $trail->update(['is_active' => !$trail->is_active]);

        return response()->json([
            'success' => true,
            'message' => "Status jalur {$trail->name} berhasil diperbarui.",
            'is_active' => (bool)$trail->is_active
        ]);
    }

    public function adminUsers(Request $request)
    {
        $users = \App\Domain\Auth\Models\User::with('role')->get()->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role_id' => $u->role_id,
                'role_name' => $u->role->name ?? 'N/A',
                'is_active' => (bool)$u->is_active,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    public function updateUserRole(Request $request, $id)
    {
        $request->validate([
            'role_id' => 'required|integer|in:1,2,3',
        ]);

        $user = \App\Domain\Auth\Models\User::findOrFail($id);
        $user->update(['role_id' => $request->role_id]);

        return response()->json([
            'success' => true,
            'message' => "Role pengguna {$user->name} berhasil diperbarui.",
        ]);
    }

    public function broadcastAnnouncement(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $messageText = $request->message;
        $sender = $request->user();

        // Get all basecamp admins and operators (roles 1 and 2)
        $recipients = \App\Domain\Auth\Models\User::whereIn('role_id', [1, 2])->get();

        foreach ($recipients as $recipient) {
            \App\Domain\Notification\Models\Notification::create([
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'user_id' => $recipient->id,
                'title' => 'Pengumuman Super Admin',
                'message' => $messageText,
                'type' => 'announcement',
                'is_read' => false,
                'created_by' => $sender->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman broadcast berhasil disebarkan ke ' . $recipients->count() . ' operator.',
        ]);
    }

    public function revenueReport(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        $basecampId = $basecamp ? $basecamp->id : null;

        $perPage = max(1, min((int) $request->get('per_page', 30), 100));
        $page = max(1, (int) $request->get('page', 1));

        $revenueQuery = BasecampRevenue::with(['booking.user', 'booking.package']);

        if ($basecampId) {
            $revenueQuery->where('basecamp_id', $basecampId);
        }

        $totalRevenue = (clone $revenueQuery)->sum('amount');
        $dailyRevenue = (clone $revenueQuery)->where('recorded_at', '>=', now()->startOfDay())->sum('amount');
        $monthlyRevenue = (clone $revenueQuery)->where('recorded_at', '>=', now()->startOfMonth())->sum('amount');
        $yearlyRevenue = (clone $revenueQuery)->where('recorded_at', '>=', now()->startOfYear())->sum('amount');

        // Hitung breakdown paket/sewa dari SELURUH records agar agregat akurat,
        // lalu potong halaman yang dikirim ke app (payload kecil).
        $allRecords = (clone $revenueQuery)
            ->with(['booking' => fn($q) => $q
                ->with('user', 'package')
                ->withCount('members')
                ->withSum('rentals', 'subtotal')
            ])
            ->orderBy('recorded_at', 'desc')->get()->map(function ($r) {
            $booking = $r->booking;
            $breakdown = $booking
                ? \App\Helpers\BookingHelper::basecampRevenueBreakdown($booking)
                : ['package_amount' => 0.0, 'rental_amount' => 0.0, 'total' => (float)$r->amount];

            return [
                'id' => $r->id,
                'amount' => (float)$r->amount,
                'package_amount' => (float)$breakdown['package_amount'],
                'rental_amount' => (float)$breakdown['rental_amount'],
                'recorded_at' => $r->recorded_at->format('Y-m-d H:i:s'),
                'booking_code' => $booking->booking_code ?? 'N/A',
                'customer_name' => $booking->user->name ?? 'N/A',
                'package_name' => $booking->package->name ?? 'N/A',
            ];
        });

        $totalRentalRevenue = $allRecords->sum('rental_amount');
        $totalPackageRevenue = $allRecords->sum('package_amount');

        $totalCount = $allRecords->count();
        $lastPage = max(1, (int) ceil($totalCount / $perPage));
        $records = $allRecords->slice(($page - 1) * $perPage, $perPage)->values();

        $arrivalsQuery = \App\Domain\Booking\Models\Booking::with(['user', 'package', 'revenue'])
            ->whereIn('status', [
                \App\Domain\Booking\Models\Booking::STATUS_LUNAS,
                'checked_in',
                'completed',
            ])
            ->whereNotNull('check_in_date')
            ->where('check_in_date', '>=', now()->subMonths(6)->startOfMonth());

        if ($basecampId) {
            $arrivalsQuery->where('basecamp_id', $basecampId);
        }

        $arrivals = $arrivalsQuery->withCount('members')->orderBy('check_in_date', 'asc')->get();

        $today = now()->startOfDay();

        $arrivalsByDate = $arrivals->groupBy(function ($b) {
            return $b->check_in_date->format('Y-m-d');
        })->map(function ($group) {
            $bookings = $group->map(function ($b) {
                $hikerCount = (int)$b->members_count;
                if ($hikerCount === 0) {
                    $hikerCount = max(1, (int)($b->group_size ?? 1));
                }
                return [
                    'booking_code' => $b->booking_code,
                    'customer_name' => $b->user->name ?? 'N/A',
                    'package_name' => $b->package->name ?? 'N/A',
                    'hiker_count' => $hikerCount,
                    'amount' => $b->revenue ? (float)$b->revenue->amount : (float)$b->total_amount,
                ];
            });

            return [
                'date' => $group->first()->check_in_date->format('Y-m-d'),
                'booking_count' => $bookings->count(),
                'hiker_count' => $bookings->sum('hiker_count'),
                'revenue' => (float)$bookings->sum('amount'),
                'bookings' => $bookings->values(),
            ];
        })
        ->sortBy(function ($item) use ($today) {
            $itemDate = \Carbon\Carbon::parse($item['date']);
            if ($itemDate->gte($today)) {
                return $today->diffInDays($itemDate);
            } else {
                return 100000 + $today->diffInDays($itemDate);
            }
        })
        ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'total_revenue' => (float)$totalRevenue,
                'daily_revenue' => (float)$dailyRevenue,
                'monthly_revenue' => (float)$monthlyRevenue,
                'yearly_revenue' => (float)$yearlyRevenue,
                'total_package_revenue' => (float)$totalPackageRevenue,
                'total_rental_revenue' => (float)$totalRentalRevenue,
                'records' => $records,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'last_page' => $lastPage,
                    'total' => $totalCount,
                    'has_more' => $page < $lastPage,
                ],
                'arrivals_by_date' => $arrivalsByDate,
            ]
        ]);
    }

    /**
     * Owner/Operator can toggle their own basecamp active/inactive.
     */
    public function toggleOwnBasecamp(Request $request)
    {
        $user = $request->user();

        if (!$user->basecamp_id) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak terdaftar sebagai pengelola basecamp mana pun.',
            ], 403);
        }

        $basecamp = Basecamp::findOrFail($user->basecamp_id);

        $newActive = !$basecamp->is_active;
        $basecamp->update([
            'is_active' => $newActive,
            'status' => $newActive ? 'active' : 'suspended',
        ]);

        Cache::forget('home_page_data_v6');
        Cache::forget('home_page_data');

        return response()->json([
            'success' => true,
            'message' => $newActive
                ? "Basecamp {$basecamp->name} berhasil diaktifkan."
                : "Basecamp {$basecamp->name} berhasil dinonaktifkan.",
            'is_active' => $newActive,
        ]);
    }

    // Rental Items API
    public function rentalItems(Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        $items = RentalItem::where('basecamp_id', $basecamp->id)->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'price_per_day' => (float) $item->price_per_day,
                    'stock' => $item->stock,
                    'cover_image' => $item->cover_image ? asset('storage/' . $item->cover_image) : null,
                    'is_active' => (bool) $item->is_active,
                    'created_at' => $item->created_at->format('Y-m-d H:i'),
                ];
            }),
        ]);
    }

    public function rentalItemsStore(Request $request)
    {
        $basecamp = $this->getBasecamp($request);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_per_day' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'cover_image' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'basecamp_id' => $basecamp->id,
            'name' => $request->name,
            'description' => $request->description,
            'price_per_day' => $request->price_per_day,
            'stock' => $request->stock,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'rental-items');
        }

        $item = RentalItem::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Item rental berhasil ditambahkan.',
            'data' => $item,
        ], 201);
    }

    public function rentalItemsUpdate($id, Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        $item = RentalItem::where('basecamp_id', $basecamp->id)->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_per_day' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'cover_image' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $request->name,
            'description' => $request->description,
            'price_per_day' => $request->price_per_day,
            'stock' => $request->stock,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'rental-items');
            ImageHelper::deleteOld($item->cover_image);
        }

        $item->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Item rental berhasil diperbarui.',
            'data' => $item,
        ]);
    }

    public function updateRentalStock($id, Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        $item = RentalItem::where('basecamp_id', $basecamp->id)->findOrFail($id);

        $request->validate([
            'stock' => 'required|integer|min:0',
        ]);

        $item->update(['stock' => $request->stock]);

        return response()->json([
            'success' => true,
            'message' => 'Stok item rental berhasil diperbarui.',
            'data' => ['id' => $item->id, 'stock' => $item->stock],
        ]);
    }

    public function rentalItemsDelete($id, Request $request)
    {
        $basecamp = $this->getBasecamp($request);
        $item = RentalItem::where('basecamp_id', $basecamp->id)->findOrFail($id);
        ImageHelper::deleteOld($item->cover_image);
        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item rental berhasil dihapus.',
        ]);
    }
}
