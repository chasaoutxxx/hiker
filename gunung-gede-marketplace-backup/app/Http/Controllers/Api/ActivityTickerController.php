<?php

namespace App\Http\Controllers\Api;

use App\Domain\Booking\Models\Booking;
use App\Domain\Auth\Models\User;
use Illuminate\Http\JsonResponse;

class ActivityTickerController extends ApiController
{
    public function index(): JsonResponse
    {
        $recentBookings = Booking::whereIn('status', ['confirmed', 'completed'])
            ->with('basecamp:id,name')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn($b) => [
                'basecamp' => $b->basecamp?->name ?? 'Basecamp',
                'participants' => (int) $b->total_participants,
                'date' => $b->check_in_date?->format('d M'),
            ]);

        $totalBookings = Booking::whereIn('status', ['confirmed', 'completed'])->count();
        $totalPendaki = User::whereHas('role', fn($q) => $q->where('name', 'pendaki'))->count();

        return $this->successResponse([
            'recent_bookings' => $recentBookings,
            'total_bookings' => (int) $totalBookings,
            'total_pendaki' => (int) $totalPendaki,
        ], 'Activity ticker data retrieved');
    }
}