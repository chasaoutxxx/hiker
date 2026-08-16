<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Domain\Trips\Models\UserTrip;

class TripApiController extends Controller
{
    public function index()
    {
        $trips = UserTrip::where('user_id', Auth::id())
            ->orderBy('start_time', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $trips,
        ]);
    }

    public function sync(Request $request)
    {
        $user = Auth::user();
        $trips = $request->input('trips', []);

        if (!is_array($trips)) {
            return response()->json(['success' => false, 'message' => 'Format data trips tidak valid'], 400);
        }

        $syncedCount = 0;
        foreach ($trips as $t) {
            $rawStart = $t['start_time'] ?? null;
            if (!$rawStart) continue;

            $startTime = date('Y-m-d H:i:s', strtotime($rawStart));
            $endTime = !empty($t['end_time']) ? date('Y-m-d H:i:s', strtotime($t['end_time'])) : null;

            $existing = UserTrip::where('user_id', $user->id)
                ->where('start_time', $startTime)
                ->first();

            if (!$existing) {
                UserTrip::create([
                    'user_id' => $user->id,
                    'trail_name' => $t['trail_name'] ?? 'Pendakian Gunung Gede',
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'total_distance_km' => $t['total_distance_km'] ?? 0,
                    'elevation_gain' => $t['elevation_gain'] ?? 0,
                    'elevation_loss' => $t['elevation_loss'] ?? 0,
                    'avg_speed_kmh' => $t['avg_speed_kmh'] ?? 0,
                    'max_speed_kmh' => $t['max_speed_kmh'] ?? 0,
                    'path_json' => is_string($t['path_json'] ?? null) ? $t['path_json'] : json_encode($t['path_json'] ?? []),
                ]);
                $syncedCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Berhasil menyinkronkan {$syncedCount} rekaman pendakian ke server cloud.",
            'synced_count' => $syncedCount,
        ]);
    }
}
