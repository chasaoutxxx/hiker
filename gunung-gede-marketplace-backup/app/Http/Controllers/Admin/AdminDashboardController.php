<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Auth\Models\User;
use App\Domain\Booking\Models\Booking;
use App\Domain\Finance\Models\Expense;
use App\Domain\Finance\Models\BasecampRevenue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $currentYear = now()->year;

        $bcFinanceFilter = request('basecamp_finance_id');
        $financeDateFrom = request('finance_date_from');
        $financeDateTo   = request('finance_date_to');

        $cacheKey = "admin_dashboard_stats_{$bcFinanceFilter}_{$financeDateFrom}_{$financeDateTo}";

        // Use cache for aggregate dashboard stats (refresh every 5 minutes)
        $cache = \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function () use ($currentYear, $bcFinanceFilter, $financeDateFrom, $financeDateTo) {
            // --- Core Counts ---
            $totalBasecamps     = Basecamp::count();
            $activeBasecamps    = Basecamp::where('status', 'active')->count();
            $totalUsers         = User::whereHas('role', fn($q) => $q->where('name', 'pendaki'))->count();
            $pendingBasecamps   = Basecamp::with('trail')->where('status', 'pending')->get();
            $pendingConfirmations = Booking::where('status', 'menunggu_konfirmasi')->count();
            $rescheduleCount    = Booking::where('reschedule_status', 'pending')->count();
            $refundRequestCount = \App\Domain\Booking\Models\RefundRequest::where('status', 'pending')->count();
            $refundRequestPending = \App\Domain\Booking\Models\RefundRequest::with(['booking.basecamp', 'booking.package', 'user'])
                ->where('status', 'pending')
                ->orderByDesc('created_at')
                ->take(5)
                ->get();

            // --- Profit Summary (current year/filtered, confirmed + completed) ---
            $profitQuery = Booking::whereIn('status', ['confirmed', 'lunas', 'completed']);
            if ($bcFinanceFilter) {
                $profitQuery->where('basecamp_id', $bcFinanceFilter);
            }
            if ($financeDateFrom) {
                $profitQuery->whereDate('created_at', '>=', $financeDateFrom);
            }
            if ($financeDateTo) {
                $profitQuery->whereDate('created_at', '<=', $financeDateTo);
            }
            if (!$financeDateFrom && !$financeDateTo) {
                $profitQuery->whereYear('created_at', $currentYear);
            }

            $profitData = $profitQuery->selectRaw('COUNT(*) as total_orders')
                ->selectRaw('COALESCE(SUM(total_amount), 0) as total_sales')
                ->selectRaw('COALESCE(SUM(unit_cost * (SELECT COUNT(*) FROM booking_members WHERE booking_members.booking_id = bookings.id)), 0) as total_cost')
                ->selectRaw('COALESCE(SUM((SELECT COALESCE(SUM(subtotal), 0) FROM booking_rentals WHERE booking_rentals.booking_id = bookings.id)), 0) as total_rental_cost')
                ->first();

            $totalOrders  = (int) ($profitData->total_orders ?? 0);
            $totalSales   = (float) ($profitData->total_sales ?? 0);
            $totalCost    = (float) ($profitData->total_cost ?? 0) + (float) ($profitData->total_rental_cost ?? 0);
            $totalProfit  = $totalSales - $totalCost;
            $marginPercent = $totalSales > 0 ? round(($totalProfit / $totalSales) * 100, 1) : 0;

            $isSqlite = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite';
            $m = fn($col) => $isSqlite ? "CAST(strftime('%m', {$col}) AS INTEGER)" : "MONTH({$col})";
            $y = fn($col) => $isSqlite ? "CAST(strftime('%Y', {$col}) AS INTEGER)" : "YEAR({$col})";

            // --- Monthly Revenue (modal dari basecamp_revenues) ---
            $revenueQuery = BasecampRevenue::query();
            if ($bcFinanceFilter) {
                $revenueQuery->where('basecamp_id', $bcFinanceFilter);
            }
            if ($financeDateFrom) {
                $revenueQuery->whereDate('recorded_at', '>=', $financeDateFrom);
            }
            if ($financeDateTo) {
                $revenueQuery->whereDate('recorded_at', '<=', $financeDateTo);
            }
            if (!$financeDateFrom && !$financeDateTo) {
                $revenueQuery->whereYear('recorded_at', $currentYear);
            }

            $monthlyRevenue = $revenueQuery->selectRaw($m('recorded_at') . ' as month, COALESCE(SUM(amount), 0) as total')
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            // --- Yearly Revenue ---
            $yearlyRevenueQuery = BasecampRevenue::query();
            if ($bcFinanceFilter) {
                $yearlyRevenueQuery->where('basecamp_id', $bcFinanceFilter);
            }
            $yearlyRevenue = $yearlyRevenueQuery->selectRaw($y('recorded_at') . ' as year, COALESCE(SUM(amount), 0) as total')
                ->groupBy('year')
                ->orderBy('year', 'desc')
                ->pluck('total', 'year');

            // Revenue per basecamp for current year/filtered
            $bcRevenueQuery = BasecampRevenue::query();
            if ($bcFinanceFilter) {
                $bcRevenueQuery->where('basecamp_id', $bcFinanceFilter);
            }
            if ($financeDateFrom) {
                $bcRevenueQuery->whereDate('recorded_at', '>=', $financeDateFrom);
            }
            if ($financeDateTo) {
                $bcRevenueQuery->whereDate('recorded_at', '<=', $financeDateTo);
            }
            if (!$financeDateFrom && !$financeDateTo) {
                $bcRevenueQuery->whereYear('recorded_at', $currentYear);
            }
            $revenueByBasecamp = $bcRevenueQuery->selectRaw('basecamp_id, COALESCE(SUM(amount), 0) as total')
                ->groupBy('basecamp_id')
                ->orderByDesc('total')
                ->get()
                ->keyBy('basecamp_id');

            // --- Monthly Markup (harga jual dari bookings) ---
            $markupQuery = Booking::whereIn('status', ['confirmed', 'lunas', 'completed']);
            if ($bcFinanceFilter) {
                $markupQuery->where('basecamp_id', $bcFinanceFilter);
            }
            if ($financeDateFrom) {
                $markupQuery->whereDate('created_at', '>=', $financeDateFrom);
            }
            if ($financeDateTo) {
                $markupQuery->whereDate('created_at', '<=', $financeDateTo);
            }
            if (!$financeDateFrom && !$financeDateTo) {
                $markupQuery->whereYear('created_at', $currentYear);
            }
            $monthlyMarkup = $markupQuery->selectRaw($m('created_at') . ' as month, COALESCE(SUM(subtotal), 0) as total')
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            $yearlyMarkupQuery = Booking::whereIn('status', ['confirmed', 'lunas', 'completed']);
            if ($bcFinanceFilter) {
                $yearlyMarkupQuery->where('basecamp_id', $bcFinanceFilter);
            }
            $yearlyMarkup = $yearlyMarkupQuery->selectRaw($y('created_at') . ' as year, COALESCE(SUM(subtotal), 0) as total')
                ->groupBy('year')
                ->orderBy('year', 'desc')
                ->pluck('total', 'year');

            // Markup per basecamp for current year/filtered
            $bcMarkupQuery = Booking::whereIn('status', ['confirmed', 'lunas', 'completed']);
            if ($bcFinanceFilter) {
                $bcMarkupQuery->where('basecamp_id', $bcFinanceFilter);
            }
            if ($financeDateFrom) {
                $bcMarkupQuery->whereDate('created_at', '>=', $financeDateFrom);
            }
            if ($financeDateTo) {
                $bcMarkupQuery->whereDate('created_at', '<=', $financeDateTo);
            }
            if (!$financeDateFrom && !$financeDateTo) {
                $bcMarkupQuery->whereYear('created_at', $currentYear);
            }
            $markupByBasecamp = $bcMarkupQuery->selectRaw('basecamp_id, COALESCE(SUM(subtotal), 0) as total')
                ->groupBy('basecamp_id')
                ->orderByDesc('total')
                ->get()
                ->keyBy('basecamp_id');

            // --- Combine markup + modal per basecamp ---
            $allBcIds = $markupByBasecamp->keys()
                ->merge($revenueByBasecamp->keys()->map(fn($id) => (int) $id))
                ->unique();

            $basecampsMap = Basecamp::whereIn('id', $allBcIds)->pluck('name', 'id');

            $basecampFinance = $allBcIds->map(function ($bcId) use ($markupByBasecamp, $revenueByBasecamp, $basecampsMap) {
                return (object) [
                    'basecamp_id'   => $bcId,
                    'basecamp_name' => $basecampsMap[$bcId] ?? 'Unknown',
                    'markup'        => (int) ($markupByBasecamp->get($bcId)?->total ?? 0),
                    'modal'         => (int) ($revenueByBasecamp->get($bcId)?->total ?? 0),
                ];
            })->values();

            // --- Expenses ---
            $expenseQuery = Expense::query();
            if ($financeDateFrom) {
                $expenseQuery->whereDate('expense_date', '>=', $financeDateFrom);
            }
            if ($financeDateTo) {
                $expenseQuery->whereDate('expense_date', '<=', $financeDateTo);
            }
            if (!$financeDateFrom && !$financeDateTo) {
                $expenseQuery->whereYear('expense_date', $currentYear);
            }

            $monthlyExpenses = $expenseQuery->selectRaw($m('expense_date') . ' as month, COALESCE(SUM(amount), 0) as total')
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            $yearlyExpensesQuery = Expense::query();
            $yearlyExpenses = $yearlyExpensesQuery->selectRaw($y('expense_date') . ' as year, COALESCE(SUM(amount), 0) as total')
                ->groupBy('year')
                ->orderBy('year', 'desc')
                ->pluck('total', 'year');

            // Booking status breakdown for donut chart
            $bookingStatusCounts = Booking::selectRaw('status, COUNT(*) as total')
                ->whereYear('created_at', $currentYear)
                ->groupBy('status')
                ->pluck('total', 'status');

            return compact(
                'totalBasecamps', 'activeBasecamps', 'totalUsers',
                'pendingBasecamps', 'pendingConfirmations', 'rescheduleCount', 'refundRequestCount', 'refundRequestPending',
                'totalOrders', 'totalSales', 'totalCost', 'totalProfit', 'marginPercent',
                'monthlyRevenue', 'yearlyRevenue',
                'monthlyMarkup', 'yearlyMarkup', 'basecampFinance',
                'monthlyExpenses', 'yearlyExpenses',
                'bookingStatusCounts'
            );
        });

        extract($cache);

        // Never cache recent bookings & basecamp list (need to be fresh)
        $basecampList   = Basecamp::orderBy('name')->get();
        $basecampFilter = request('basecamp_id');

        $recentBookings = Booking::with(['user', 'basecamp', 'package'])
            ->when($basecampFilter, fn($q) => $q->where('basecamp_id', $basecampFilter))
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();

        // --- Daily Hikers Stats ---
        $hikersDate = request('hikers_date', now()->toDateString());
        
        $dailyBookings = Booking::whereBetween('check_in_date', [
                \Carbon\Carbon::parse($hikersDate)->startOfDay(),
                \Carbon\Carbon::parse($hikersDate)->endOfDay(),
            ])
            ->whereIn('status', ['confirmed', 'lunas', 'checked_in', 'completed'])
            ->with(['user', 'basecamp.trail', 'members'])
            ->get();

        $bookingsByBasecamp = $dailyBookings->groupBy('basecamp_id');

        $basecampsHikers = Basecamp::with('trail')->get()->map(function ($bc) use ($bookingsByBasecamp, $hikersDate) {
            $bcBookings = $bookingsByBasecamp->get($bc->id, collect());
            $totalHikers = $bcBookings->sum(function ($b) {
                return $b->group_size ?: $b->members->count() ?: 1;
            });
            $bc->daily_hikers = $totalHikers;
            $bc->daily_bookings = $bcBookings;

            // Load quota limit & used for this hikersDate
            $quota = \App\Domain\Quota\Models\Quota::where('basecamp_id', $bc->id)
                ->whereBetween('date', [
                    \Carbon\Carbon::parse($hikersDate)->startOfDay(),
                    \Carbon\Carbon::parse($hikersDate)->endOfDay(),
                ])
                ->first();
            $bc->daily_quota_limit = $quota ? $quota->quota_limit : 25;
            $bc->daily_quota_used = $quota ? $quota->quota_used : 0;

            return $bc;
        })->sortByDesc('daily_hikers')->values();

        // --- Arrivals Today ---
        $todayArrivals = Booking::with(['user', 'basecamp'])
            ->withCount('members')
            ->whereBetween('check_in_date', [
                \Carbon\Carbon::today()->startOfDay(),
                \Carbon\Carbon::today()->endOfDay(),
            ])
            ->whereIn('status', ['confirmed', 'lunas', 'checked_in', 'completed'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Return partial for AJAX live filter
        if (request()->ajax()) {
            if (request()->has('hikers_date')) {
                return view('dashboard.admin._daily_hikers', compact('basecampsHikers', 'hikersDate'));
            }
            return view('dashboard.admin._booking_table', compact('recentBookings'));
        }

        // --- Chart data: monthly profit for current year (JSON for JS chart) ---
        $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $chartLabels   = json_encode($months);
        $chartMarkup   = json_encode(array_values(array_map(fn($m) => (float) ($monthlyMarkup[$m] ?? 0), range(1, 12))));
        $chartModal    = json_encode(array_values(array_map(fn($m) => (float) ($monthlyRevenue[$m] ?? 0), range(1, 12))));
        $chartExpenses = json_encode(array_values(array_map(fn($m) => (float) ($monthlyExpenses[$m] ?? 0), range(1, 12))));
        $chartProfit   = json_encode(array_values(array_map(fn($m) => (float) (($monthlyMarkup[$m] ?? 0) - ($monthlyRevenue[$m] ?? 0) - ($monthlyExpenses[$m] ?? 0)), range(1, 12))));

        $settings = \App\Domain\Settings\Models\Setting::where('key', 'live_tracking_enabled')->pluck('value', 'key')->toArray();

        return view('dashboard.admin.index', compact(
            'totalBasecamps', 'activeBasecamps', 'totalUsers',
            'pendingBasecamps', 'pendingConfirmations', 'rescheduleCount', 'refundRequestCount', 'refundRequestPending',
            'recentBookings', 'basecampList',
            'totalOrders', 'totalSales', 'totalCost', 'totalProfit', 'marginPercent',
            'monthlyRevenue', 'yearlyRevenue', 'currentYear',
            'monthlyMarkup', 'yearlyMarkup', 'basecampFinance',
            'monthlyExpenses', 'yearlyExpenses',
            'chartLabels', 'chartMarkup', 'chartModal', 'chartExpenses', 'chartProfit',
            'bookingStatusCounts', 'hikersDate', 'basecampsHikers', 'todayArrivals',
            'settings'
        ));
    }    public function showProfile()
    {
        $user = Auth::user();
        return view('dashboard.admin.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'current_password' => 'required_with:password|current_password',
        ]);

        $data = ['name' => $request->name, 'email' => $request->email];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('admin.profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function dailyRevenue(Request $request)
    {
        $startDate = $request->input('start', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end', now()->toDateString());
        $basecampId = $request->input('basecamp_id');

        $query = Booking::whereIn('status', ['confirmed', 'completed', 'lunas', 'checked_in'])
            ->whereDate('confirmed_at', '>=', $startDate)
            ->whereDate('confirmed_at', '<=', $endDate)
            ->with(['user', 'basecamp', 'members', 'tickets']);

        if ($basecampId) {
            $query->where('basecamp_id', $basecampId);
        }

        $bookings = $query->get();

        $basecampList = Basecamp::orderBy('name')->get();

        $dailyData = collect();
        $grouped = $bookings->groupBy(function ($booking) {
            return \Carbon\Carbon::parse($booking->confirmed_at)->toDateString();
        });

        foreach ($grouped as $date => $dayBookings) {
            $orders = $dayBookings->count();
            $revenue = $dayBookings->sum('total_amount');
            $cashback_used = $dayBookings->sum('cashback_used');

            $modal = $dayBookings->sum(function ($booking) {
                return \App\Helpers\BookingHelper::basecampRevenueAmount($booking);
            });

            $dailyData->put($date, (object) [
                'orders' => $orders,
                'revenue' => $revenue,
                'cashback_used' => $cashback_used,
                'modal' => $modal,
                'bookings' => $dayBookings,
            ]);
        }

        $totals = (object) [
            'orders' => $dailyData->sum('orders'),
            'revenue' => $dailyData->sum('revenue'),
            'cashback' => $dailyData->sum('cashback_used'),
            'modal' => $dailyData->sum('modal'),
            'net' => $dailyData->sum('revenue') - $dailyData->sum('cashback_used'),
            'profit' => $dailyData->sum('revenue') - $dailyData->sum('modal'),
        ];

        // Generate full date range including days with no data
        $period = new \DatePeriod(
            new \DateTime($startDate),
            new \DateInterval('P1D'),
            (new \DateTime($endDate))->modify('+1 day')
        );

        $chartLabels = [];
        $chartRevenue = [];
        $chartOrders = [];
        $rows = [];

        foreach ($period as $dt) {
            $date = $dt->format('Y-m-d');
            $dayLabel = $dt->format('d M');
            $dayName = $dt->format('D');
            $data = $dailyData->get($date);
            $modalVal = (float) ($data?->modal ?? 0);
            $revenueVal = (float) ($data?->revenue ?? 0);
            $profitVal = $revenueVal - $modalVal;

            $row = (object) [
                'date' => $date,
                'label' => $dayLabel,
                'day' => $dayName,
                'orders' => $data?->orders ?? 0,
                'revenue' => $revenueVal,
                'cashback' => $data?->cashback_used ?? 0,
                'net' => $revenueVal - ($data?->cashback_used ?? 0),
                'modal' => $modalVal,
                'profit' => $profitVal,
                'bookings' => $data?->bookings ?? collect(),
            ];
            $rows[] = $row;
            $chartLabels[] = $dayLabel;
            $chartRevenue[] = (int) $revenueVal;
            $chartModal[] = (int) $modalVal;
            $chartProfit[] = (int) $profitVal;
            $chartOrders[] = (int) ($data?->orders ?? 0);
        }

        return view('dashboard.admin.daily-revenue', compact(
            'rows', 'totals', 'startDate', 'endDate', 'basecampList', 'basecampId',
            'chartLabels', 'chartRevenue', 'chartModal', 'chartProfit', 'chartOrders'
        ));
    }

    public function toggleTracking(Request $request)
    {
        $enabled = $request->input('enabled') === '1';
        \App\Domain\Settings\Models\Setting::updateOrCreate(
            ['key' => 'live_tracking_enabled'],
            ['value' => $enabled ? '1' : '0']
        );
        \Illuminate\Support\Facades\Cache::forget('api_platform_settings_v2');

        return response()->json([
            'success' => true,
            'enabled' => $enabled,
            'message' => $enabled ? 'Live tracking diaktifkan.' : 'Live tracking dinonaktifkan.',
        ]);
    }

    public function liveTrackingData(Request $request)
    {
        if (\App\Domain\Settings\Models\Setting::getValue('live_tracking_enabled', '1') !== '1') {
            return response()->json(['success' => true, 'data' => [], 'disabled' => true]);
        }

        $basecampId = $request->get('basecamp_id');

        $query = Booking::whereIn('status', ['lunas', 'confirmed', 'checked_in'])
            ->with(['user', 'basecamp.trail']);

        if ($basecampId && $basecampId !== 'all') {
            $query->where('basecamp_id', $basecampId);
        }

        $activeBookings = $query->get()->map(function ($b) {
            $latestLoc = \App\Domain\Tracking\Models\UserTracking::where('booking_id', $b->id)
                ->orderByDesc('captured_at')
                ->first();

            return [
                'booking_id' => $b->id,
                'booking_uuid' => $b->uuid,
                'booking_code' => $b->booking_code,
                'hiker_name' => $b->user?->name ?? 'Pendaki',
                'hiker_phone' => $b->user?->phone ?? '-',
                'basecamp_name' => $b->basecamp?->name ?? 'Unknown',
                'trail_name' => $b->basecamp?->trail?->name ?? 'Gunung Gede',
                'status' => $b->status,
                'check_in_date' => $b->check_in_date?->format('Y-m-d'),
                'last_location' => $latestLoc ? [
                    'lat' => (float) $latestLoc->latitude,
                    'lng' => (float) $latestLoc->longitude,
                    'alt' => (int) $latestLoc->altitude,
                    'speed' => (float) $latestLoc->speed,
                    'updated_at' => $latestLoc->captured_at ? $latestLoc->captured_at->format('H:i:s d M Y') : '-',
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $activeBookings,
        ]);
    }
}