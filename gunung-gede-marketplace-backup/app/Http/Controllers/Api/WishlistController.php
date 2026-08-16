<?php

namespace App\Http\Controllers\Api;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Wishlist\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $wishlists = Wishlist::where('user_id', $request->user()->id)
            ->with('basecamp')
            ->orderByDesc('created_at')
            ->get();

        return $this->successResponse($wishlists, 'Wishlists retrieved');
    }

    public function toggle(int $basecampId, Request $request): JsonResponse
    {
        $basecamp = Basecamp::find($basecampId);
        if (!$basecamp) {
            return $this->errorResponse('Basecamp not found', 404);
        }

        $existing = Wishlist::where('user_id', $request->user()->id)
            ->where('basecamp_id', $basecampId)
            ->first();

        if ($existing) {
            $existing->delete();
            return $this->successResponse([
                'wishlisted' => false,
                'basecamp_id' => $basecampId,
            ], 'Basecamp removed from wishlist');
        }

        $wishlist = Wishlist::firstOrCreate([
            'user_id' => $request->user()->id,
            'basecamp_id' => $basecampId,
        ]);

        return $this->successResponse([
            'wishlisted' => true,
            'basecamp_id' => $basecampId,
            'wishlist' => $wishlist->load('basecamp'),
        ], 'Basecamp added to wishlist', 201);
    }
}
