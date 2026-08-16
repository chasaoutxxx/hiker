<?php
namespace App\Http\Controllers\Api;

use App\Domain\Booking\Models\Booking;
use App\Domain\Tracking\Models\UserTracking;
use Illuminate\Http\Request;

class TrackingController extends ApiController
{
    private function isTrackingEnabled(): bool
    {
        return \App\Domain\Settings\Models\Setting::getValue('live_tracking_enabled', '1') === '1';
    }

    private function disabledResponse()
    {
        return $this->errorResponse('Live tracking sedang dinonaktifkan oleh admin', 403);
    }

    public function store(Request $request)
    {
        if (!$this->isTrackingEnabled()) {
            return $this->disabledResponse();
        }

        $request->validate([
            'booking_uuid' => 'required|string|exists:bookings,uuid',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'altitude' => 'nullable|numeric',
            'speed' => 'nullable|numeric',
            'captured_at' => 'nullable|string',
        ]);

        $booking = Booking::where('uuid', $request->booking_uuid)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking tidak ditemukan', 404);
        }

        if (!in_array($booking->status, ['lunas', 'confirmed', 'checked_in'])) {
            return $this->errorResponse('Tracking hanya aktif untuk booking lunas/confirmed/check-in', 400);
        }

        try {
            $capturedAt = $request->captured_at ? \Carbon\Carbon::parse($request->captured_at) : now();
        } catch (\Exception $e) {
            $capturedAt = now();
        }

        $tracking = UserTracking::create([
            'user_id' => $request->user()->id,
            'booking_id' => $booking->id,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'altitude' => $request->altitude,
            'speed' => $request->speed,
            'captured_at' => $capturedAt,
        ]);

        return $this->successResponse($tracking, 'Lokasi terkirim');
    }

    public function storeBatch(Request $request)
    {
        if (!$this->isTrackingEnabled()) {
            return $this->disabledResponse();
        }

        $request->validate([
            'booking_uuid' => 'required|string|exists:bookings,uuid',
            'points' => 'required|array|min:1',
            'points.*.latitude' => 'required|numeric|between:-90,90',
            'points.*.longitude' => 'required|numeric|between:-180,180',
            'points.*.altitude' => 'nullable|numeric',
            'points.*.speed' => 'nullable|numeric',
            'points.*.captured_at' => 'required|string',
        ]);

        $booking = Booking::where('uuid', $request->booking_uuid)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking tidak ditemukan', 404);
        }

        if (!in_array($booking->status, ['lunas', 'confirmed', 'checked_in', 'completed'])) {
            return $this->errorResponse('Tracking hanya aktif untuk booking lunas/confirmed/check-in/selesai', 400);
        }

        $insertData = [];
        $now = now();
        foreach ($request->points as $point) {
            try {
                $capturedAt = \Carbon\Carbon::parse($point['captured_at']);
            } catch (\Exception $e) {
                $capturedAt = $now;
            }

            $insertData[] = [
                'user_id' => $request->user()->id,
                'booking_id' => $booking->id,
                'latitude' => $point['latitude'],
                'longitude' => $point['longitude'],
                'altitude' => $point['altitude'] ?? null,
                'speed' => $point['speed'] ?? null,
                'captured_at' => $capturedAt,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        UserTracking::insert($insertData);

        return $this->successResponse(null, count($insertData) . ' titik lokasi berhasil disinkronisasi.');
    }

    public function show($bookingUuid, Request $request)
    {
        if (!$this->isTrackingEnabled()) {
            return $this->disabledResponse();
        }

        $booking = Booking::where('uuid', $bookingUuid)->firstOrFail();
        
        $user = $request->user();
        if ($user->hasRole('admin_basecamp') && $user->basecamp_id) {
            if ($booking->basecamp_id && (int) $booking->basecamp_id !== (int) $user->basecamp_id && !$user->hasRole('super_admin')) {
                return $this->errorResponse('Booking ini bukan milik basecamp Anda', 403);
            }
        }

        if (!in_array($booking->status, ['lunas', 'confirmed', 'checked_in', 'completed'])) {
            return $this->errorResponse('Tracking tidak tersedia untuk booking ini', 400);
        }

        $tracking = UserTracking::where('booking_id', $booking->id)
            ->orderBy('captured_at')
            ->get()
            ->map(fn($t) => [
                'lat' => (float) $t->latitude,
                'lng' => (float) $t->longitude,
                'alt' => $t->altitude,
                'speed' => $t->speed,
                'time' => $t->captured_at->toIso8601String(),
            ]);

        return $this->successResponse([
            'booking_code' => $booking->booking_code,
            'hiker' => $booking->user?->name,
            'trail' => $booking->basecamp?->trail?->name,
            'check_in_date' => $booking->check_in_date->format('Y-m-d'),
            'points' => $tracking,
            'total_points' => $tracking->count(),
        ]);
    }

    public function basecampTracking(Request $request)
    {
        if (!$this->isTrackingEnabled()) {
            return $this->disabledResponse();
        }

        $user = $request->user();
        if (!$user->hasRole('admin_basecamp') && !$user->hasRole('super_admin')) {
            return $this->errorResponse('Akses hanya untuk admin basecamp', 403);
        }

        $basecampId = $request->get('basecamp_id', $user->basecamp_id);

        $query = Booking::whereIn('status', ['lunas', 'confirmed', 'checked_in'])
            ->with(['user', 'basecamp.trail']);

        if ($basecampId) {
            $query->where('basecamp_id', $basecampId);
        }

        $activeBookings = $query->get()->map(function ($b) {
            $latestLoc = UserTracking::where('booking_id', $b->id)
                ->orderByDesc('captured_at')
                ->first();

            return [
                'booking_id' => $b->id,
                'booking_uuid' => $b->uuid,
                'booking_code' => $b->booking_code,
                'hiker_name' => $b->user?->name,
                'hiker_phone' => $b->user?->phone,
                'status' => $b->status,
                'check_in_date' => $b->check_in_date?->format('Y-m-d'),
                'last_location' => $latestLoc ? [
                    'lat' => (float) $latestLoc->latitude,
                    'lng' => (float) $latestLoc->longitude,
                    'alt' => $latestLoc->altitude,
                    'speed' => $latestLoc->speed,
                    'updated_at' => $latestLoc->captured_at->toIso8601String(),
                ] : null,
            ];
        });

        return $this->successResponse($activeBookings, 'Data live tracking pendaki basecamp');
    }
}
