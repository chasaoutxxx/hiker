<?php

namespace App\Http\Controllers\Api;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Quota\Models\Quota;
use App\Domain\Settings\Models\Setting;
use App\Http\Resources\Api\BasecampResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BasecampController extends ApiController
{
    public function index(): JsonResponse
    {
        $basecamps = Basecamp::active()->with('trail')->orderBy('sort_order')->paginate(20);
        return $this->resourceResponse(BasecampResource::collection($basecamps), 'Basecamps retrieved');
    }

    public function show(string $slug): JsonResponse
    {
        $basecamp = Basecamp::where('slug', $slug)
            ->with(['trail', 'packages', 'facilities', 'photos', 'reviews.user', 'rentalItems'])
            ->first();

        if (!$basecamp) {
            return $this->errorResponse('Basecamp not found', 404);
        }

        return $this->resourceResponse(new BasecampResource($basecamp), 'Basecamp retrieved');
    }

    public function byTrail(int $trailId): JsonResponse
    {
        $basecamps = Basecamp::active()
            ->where('trail_id', $trailId)
            ->with('trail')
            ->orderBy('sort_order')
            ->get();

        return $this->resourceResponse(BasecampResource::collection($basecamps), 'Basecamps by trail retrieved');
    }

    /**
     * GET /api/v1/basecamps/by-package-type/{type}?trail_id={id}&date={YYYY-MM-DD}
     * Daftar basecamp aktif yang memiliki paket dengan tipe/kategori tertentu (reguler|private|open_trip).
     * Bila query `trail_id` diisi, hanya basecamp di jalur yang sama yang dikembalikan
     * (paritas dengan web checkoutForm). Termasuk info paket tipe tsb untuk prefill form booking.
     * Bila query `date` diisi, tiap basecamp menyertakan blok `quota` (available/limit/used)
     * untuk tanggal tsb (fallback default_daily_quota bila baris kuota belum dibuat).
     */
    public function byPackageType(string $type, Request $request): JsonResponse
    {
        $type = strtolower($type);
        $trailId = $request->integer('trail_id') ?: null;
        $date = $request->input('date');

        $query = Basecamp::active()
            ->whereHas('packages', function ($q) use ($type) {
                $q->where('type', $type)->where('is_active', true);
            })
            ->with(['trail', 'packages' => function ($q) use ($type) {
                $q->where('type', $type)->where('is_active', true)->orderBy('sort_order');
            }]);

        if ($trailId !== null) {
            $query->where('trail_id', $trailId);
        }

        $basecamps = $query->orderBy('sort_order')->get();

        if ($date) {
            try {
                $rawDate = trim((string) $date);
                if (str_contains($rawDate, '/')) {
                    $parts = explode('/', $rawDate);
                    if (count($parts) === 3 && strlen($parts[2]) === 4) {
                        $rawDate = "{$parts[2]}-{$parts[1]}-{$parts[0]}";
                    }
                } elseif (str_contains($rawDate, '-')) {
                    $parts = explode('-', $rawDate);
                    if (count($parts) === 3 && strlen($parts[2]) === 4) {
                        $rawDate = "{$parts[2]}-{$parts[1]}-{$parts[0]}";
                    }
                }
                $dateStr = \Carbon\Carbon::parse($rawDate)->toDateString();
            } catch (\Throwable $e) {
                $dateStr = now()->toDateString();
            }
            $defaultLimit = (int) Setting::getValue('default_daily_quota', 15);

            $quotas = $basecamps->isNotEmpty()
                ? Quota::whereIn('basecamp_id', $basecamps->pluck('id')->all())
                    ->whereBetween('date', [
                        \Carbon\Carbon::parse($dateStr)->startOfDay(),
                        \Carbon\Carbon::parse($dateStr)->endOfDay(),
                    ])
                    ->get()
                    ->keyBy('basecamp_id')
                : collect();

            foreach ($basecamps as $bc) {
                $quota = $quotas->get($bc->id);
                if ($quota) {
                    $bc->quotaForDate = [
                        'date' => $dateStr,
                        'quota_limit' => (int) $quota->quota_limit,
                        'quota_used' => (int) $quota->quota_used,
                        'available' => $quota->available_quota,
                        'has_quota' => (bool) $quota->is_active,
                    ];
                } else {
                    $bc->quotaForDate = [
                        'date' => $dateStr,
                        'quota_limit' => $defaultLimit,
                        'quota_used' => 0,
                        'available' => $defaultLimit,
                        'has_quota' => true,
                    ];
                }
            }
        }

        return $this->resourceResponse(BasecampResource::collection($basecamps), 'Basecamps by package type retrieved');
    }

    public function quota(Request $request, string $slug): JsonResponse
    {
        $basecamp = Basecamp::where('slug', $slug)->first(['id']);
        if (!$basecamp) {
            return $this->errorResponse('Basecamp not found', 404);
        }

        $days = min((int) $request->get('days', 14), 30);
        $quotas = Quota::where('basecamp_id', $basecamp->id)
            ->where('date', '>=', now()->startOfDay())
            ->where('is_active', true)
            ->orderBy('date')
            ->limit($days)
            ->get(['id', 'date', 'quota_limit', 'quota_used']);

        $defaultLimit = (int) Setting::getValue('default_daily_quota', 15);

        $quotasKeyed = $quotas->keyBy(function ($q) {
            return $q->date instanceof \Carbon\Carbon
                ? $q->date->format('Y-m-d')
                : \Carbon\Carbon::parse($q->date)->format('Y-m-d');
        });

        $result = collect();
        for ($i = 0; $i < $days; $i++) {
            $date = now()->addDays($i)->startOfDay();
            $dateStr = $date->format('Y-m-d');
            $existing = $quotasKeyed->get($dateStr);
            $result->push($existing ? [
                'id' => $existing->id,
                'date' => $dateStr,
                'quota_limit' => (int) $existing->quota_limit,
                'quota_used' => (int) $existing->quota_used,
                'available' => (int) $existing->available_quota,
                'has_quota' => true,
            ] : [
                'id' => null,
                'date' => $dateStr,
                'quota_limit' => $defaultLimit,
                'quota_used' => 0,
                'available' => $defaultLimit,
                'has_quota' => true,
            ]);
        }

        return $this->successResponse($result, 'Quota retrieved');
    }
}
