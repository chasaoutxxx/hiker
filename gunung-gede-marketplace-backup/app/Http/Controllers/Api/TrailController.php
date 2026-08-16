<?php

namespace App\Http\Controllers\Api;

use App\Domain\Trail\Models\Trail;
use App\Http\Resources\Api\TrailResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class TrailController extends ApiController
{
    public function index(): JsonResponse
    {
        $data = Cache::remember('api_trails_index', 600, function () {
            return Trail::orderBy('sort_order')->paginate(20);
        });
        return $this->resourceResponse(TrailResource::collection($data), 'Trails retrieved');
    }

    public function show(string $slug): JsonResponse
    {
        $data = Cache::remember('api_trail_show_' . md5($slug), 600, function () use ($slug) {
            $trail = Trail::where('slug', $slug)->with('basecamps')->first();

            if (!$trail) {
                return null;
            }

            $basecampIds = $trail->basecamps->pluck('id')->toArray();
            $packages = \App\Domain\Package\Models\Package::whereIn('basecamp_id', $basecampIds)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->unique('type')
                ->values();

            $resource = new TrailResource($trail);
            $responseData = $resource->toArray(request());
            $responseData['packages'] = $packages;

            return $responseData;
        });

        if ($data === null) {
            return $this->errorResponse('Trail not found', 404);
        }

        return $this->successResponse($data, 'Trail retrieved');
    }

    public function byDifficulty(string $level): JsonResponse
    {
        $trails = Trail::active()->where('difficulty', $level)->orderBy('sort_order')->get();
        return $this->resourceResponse(TrailResource::collection($trails), 'Trails filtered by difficulty');
    }
}
