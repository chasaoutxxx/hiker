<?php

namespace App\Http\Controllers\Api;

use App\Domain\Trail\Models\Trail;
use Illuminate\Http\JsonResponse;

class TrailPointController extends ApiController
{
    public function points(string $slug): JsonResponse
    {
        $trail = Trail::active()->where('slug', $slug)->first();
        if (!$trail) {
            return $this->errorResponse('Trail not found', 404);
        }

        $data = $trail->points()->get()->map(function ($p) {
            return [
                'id' => $p->identifier ?? "point_{$p->id}",
                'name' => $p->name,
                'type' => $p->type,
                'latitude' => (float) $p->latitude,
                'longitude' => (float) $p->longitude,
                'elevation' => $p->elevation,
                'distance_from_basecamp' => (float) $p->distance_from_basecamp,
                'estimated_time' => $p->estimated_time,
                'description' => $p->description,
            ];
        });

        return $this->successResponse($data, 'Trail points retrieved');
    }

    public function route(string $slug): JsonResponse
    {
        $trail = Trail::active()->where('slug', $slug)->first();
        if (!$trail) {
            return $this->errorResponse('Trail not found', 404);
        }

        $points = $trail->routes()->get()->map(function ($r) {
            return [
                'lat' => (float) $r->latitude,
                'lng' => (float) $r->longitude,
            ];
        });

        return $this->successResponse([
            'points' => $points,
            'color' => $trail->route_color ?? '#16A34A',
            'stroke_width' => $trail->route_stroke_width ?? 4,
        ], 'Trail route retrieved');
    }
}
