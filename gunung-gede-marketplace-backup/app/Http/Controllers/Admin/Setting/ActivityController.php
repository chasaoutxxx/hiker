<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function activityLogs()
    {
        $query = Activity::with('causer');

        if ($logName = request('log_name')) {
            $query->where('log_name', $logName);
        }

        if ($search = request('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhereHas('causer', fn($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        if ($dateFrom = request('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = request('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $activities = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        $logNames = Activity::select('log_name')->distinct()->pluck('log_name');

        return view('dashboard.admin.activity-logs', compact('activities', 'logNames'));
    }

    public function visitorStats()
    {
        $totalLogins = Activity::where('log_name', 'login')->count();
        $loginsToday = Activity::where('log_name', 'login')->whereDate('created_at', today())->count();
        $loginsThisWeek = Activity::where('log_name', 'login')->where('created_at', '>=', now()->startOfWeek())->count();
        $loginsThisMonth = Activity::where('log_name', 'login')->where('created_at', '>=', now()->startOfMonth())->count();

        $totalRegisters = Activity::where('log_name', 'register')->count();
        $registersToday = Activity::where('log_name', 'register')->whereDate('created_at', today())->count();

        $recentLogins = Activity::where('log_name', 'login')
            ->with('causer')
            ->orderBy('created_at', 'desc')
            ->paginate(15, ['*'], 'page_logins')
            ->withQueryString();

        $mostActive = Activity::where('log_name', 'login')
            ->selectRaw('causer_id, count(*) as login_count, max(created_at) as last_login_at')
            ->whereNotNull('causer_id')
            ->groupBy('causer_id')
            ->orderBy('login_count', 'desc')
            ->limit(10)
            ->get();

        $mostActive->load(['causer' => function($q) {
            $q->select('id', 'name', 'email', 'role_id')->with('role');
        }]);

        return view('dashboard.admin.visitor-stats', compact(
            'totalLogins', 'loginsToday', 'loginsThisWeek', 'loginsThisMonth',
            'totalRegisters', 'registersToday', 'recentLogins', 'mostActive'
        ));
    }
}
