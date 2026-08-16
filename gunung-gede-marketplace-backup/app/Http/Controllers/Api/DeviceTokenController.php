<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DeviceTokenController extends ApiController
{
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => 'required|string',
            'device_type' => 'nullable|string|in:android,ios',
        ]);

        $user = $request->user();

        // Update or create fcm token record across all users (since it must be unique).
        // Wrapped in a transaction with a row lock to avoid race conditions where two
        // concurrent requests from the same device both try to INSERT and one fails
        // with a duplicate-key violation on user_devices_fcm_token_unique.
        DB::transaction(function () use ($request, $user) {
            $device = \App\Domain\Auth\Models\UserDevice::where('fcm_token', $request->fcm_token)
                ->lockForUpdate()
                ->first();

            if ($device) {
                $device->update([
                    'user_id' => $user->id,
                    'device_type' => $request->device_type,
                ]);
            } else {
                \App\Domain\Auth\Models\UserDevice::create([
                    'fcm_token' => $request->fcm_token,
                    'user_id' => $user->id,
                    'device_type' => $request->device_type,
                ]);
            }
        });

        return $this->successResponse(null, 'Device token registered successfully');
    }
}
