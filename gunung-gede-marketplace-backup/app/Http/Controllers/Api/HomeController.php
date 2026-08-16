<?php

namespace App\Http\Controllers\Api;

use App\Domain\Article\Models\Article;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Trail\Models\Trail;
use App\Domain\Review\Models\Review;
use App\Domain\Settings\Models\Setting;
use App\Domain\Settings\Models\AdminContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * HomeController — Public aggregated homepage data endpoint.
 * Used by Flutter app to load all home data in a single request.
 */
class HomeController extends ApiController
{
    /**
     * GET /api/v1/home
     * Returns aggregated home page data: trails, basecamps, articles, testimonials, weather, settings.
     */
    public function index(): JsonResponse
    {
        $data = Cache::remember('api_home_data_v3', 300, function () {
            $trails = Trail::orderBy('sort_order')
                ->with(['basecamps' => fn($q) => $q->where('status', 'active')])
                ->get(['id', 'name', 'slug', 'description', 'difficulty', 'cover_image', 'elevation_m', 'estimated_hours', 'temperature_min', 'temperature_max', 'code', 'is_active'])
                ->map(function ($trail) {
                    return [
                        'id'              => $trail->id,
                        'name'            => $trail->name,
                        'slug'            => $trail->slug,
                        'description'     => $trail->description,
                        'difficulty'      => $trail->difficulty,
                        'cover_image_url' => $this->formatImageUrl($trail->cover_image),
                        'elevation_m'     => $trail->elevation_m,
                        'duration_hours'  => $trail->estimated_hours,
                        'temp_min'        => $trail->temperature_min,
                        'temp_max'        => $trail->temperature_max,
                        'basecamp_count'  => $trail->basecamps->count(),
                        'is_active'       => (bool) $trail->is_active,
                    ];
                });

            $basecamps = Basecamp::active()
                ->orderBy('sort_order')
                ->with(['trail', 'packages', 'facilities', 'photos'])
                ->take(6)
                ->get()
                ->map(function ($bc) {
                    $photo = $bc->photos->first()?->path ?? $bc->cover_image;
                    return [
                        'id'               => $bc->id,
                        'name'             => $bc->name,
                        'slug'             => $bc->slug,
                        'description'      => $bc->description,
                        'trail_name'       => $bc->trail?->name,
                        'trail_id'         => $bc->trail_id,
                        'cover_image_url'  => $this->formatImageUrl($photo),
                        'rating_average'   => $bc->rating_average,
                        'package_count'    => $bc->packages->count(),
                        'status'           => $bc->status,
                    ];
                });

            $articles = Article::published()
                ->orderByDesc('published_at')
                ->take(5)
                ->with('category')
                ->get()
                ->map(function ($art) {
                    return [
                        'id'           => $art->id,
                        'title'        => $art->title,
                        'slug'         => $art->slug,
                        'excerpt'      => $art->excerpt,
                        'image_url'    => $this->formatImageUrl($art->image),
                        'published_at' => $art->published_at?->toISOString(),
                        'category'     => $art->category?->name,
                    ];
                });

            $testimonials = Review::with('user', 'basecamp')
                ->where('rating', '>=', 4)
                ->orderByDesc('created_at')
                ->take(6)
                ->get()
                ->map(function ($rev) {
                    return [
                        'id'           => $rev->id,
                        'user_name'    => $rev->user?->name,
                        'basecamp'     => $rev->basecamp?->name,
                        'basecamp_slug'=> $rev->basecamp?->slug,
                        'rating'       => $rev->rating,
                        'comment'      => $rev->comment,
                        'created_at'   => $rev->created_at?->toISOString(),
                    ];
                });

            $avgRating = Review::avg('rating') ?? 5.0;

            $mountainStatus = Setting::getValue('mountain_status', 'open');

            $cs = AdminContact::where('is_cs_online', true)->where('is_active', true)->first();
            $csWa = null;
            if ($cs) {
                $csWa = preg_replace('/[^0-9]/', '', $cs->value);
                if (str_starts_with($csWa, '0')) $csWa = '62' . substr($csWa, 1);
            }

            return [
                'mountain_status' => $mountainStatus,
                'stats' => [
                    'total_trails'    => $trails->count(),
                    'total_basecamps' => Basecamp::active()->count(),
                    'average_rating'  => round($avgRating, 1),
                ],
                'trails'       => $trails,
                'basecamps'    => $basecamps,
                'articles'     => $articles,
                'testimonials' => $testimonials,
                'cs_whatsapp'  => $csWa,
            ];
        });

        return $this->successResponse($data, 'Home data retrieved');
    }

    /**
     * GET /api/v1/settings
     * Returns global platform settings used by Flutter app.
     */
    public function settings(): JsonResponse
    {
        $settings = Cache::remember('api_platform_settings_v2', 600, function () {
            $logo = Setting::getValue('web_logo');
            $cs   = AdminContact::where('is_cs_online', true)->where('is_active', true)->first();
            $csWa = null;
            if ($cs) {
                $csWa = preg_replace('/[^0-9]/', '', $cs->value);
                if (str_starts_with($csWa, '0')) $csWa = '62' . substr($csWa, 1);
            }

            return [
                'app_name'       => Setting::getValue('site_name', 'Gede Booking'),
                'logo_url'       => $logo ? asset('storage/' . $logo) : null,
                'base_url'       => config('app.url'),
                'api_base_url'   => config('app.url') . '/api/v1',
                'cs_whatsapp'    => $csWa,
                'cs_label'       => $cs?->label,
                'mountain_status'=> Setting::getValue('mountain_status', 'open'),
                'min_age'        => (int) Setting::getValue('min_age', Setting::getValue('min_age_hiking', 10)),
                'max_booking_days_ahead' => (int) Setting::getValue('max_booking_days_ahead', 30),
                'payment_deadline_hours' => (int) Setting::getValue('payment_deadline_hours', 1),
                'social_instagram' => Setting::getValue('social_instagram'),
                'social_facebook'  => Setting::getValue('social_facebook'),
                'social_youtube'   => Setting::getValue('social_youtube'),
                'currency'         => 'IDR',
                'tax_percent'      => (float) Setting::getValue('tax_percent', 1.0),
                'ppn_active'       => Setting::getValue('ppn_active', '0') === '1',
                'ppn_percent'      => (float) Setting::getValue('ppn_percent', 11.0),
                'live_tracking_enabled' => Setting::getValue('live_tracking_enabled', '1') === '1',
                'certificates_enabled' => Setting::getValue('certificates_enabled', '1') === '1',
                'popup_active' => Setting::getValue('popup_active', '0') === '1',
                'popup_image' => (Setting::getValue('popup_active', '0') === '1' && Setting::getValue('popup_image'))
                    ? asset('storage/' . Setting::getValue('popup_image'))
                    : null,
            ];
        });

        return $this->successResponse($settings, 'Platform settings retrieved');
    }

    /**
     * Helper to format image URLs safely.
     */
    protected function formatImageUrl(?string $path): ?string
    {
        if (!$path) return null;

        // Clean hardcoded localhost/127.0.0.1/100.113.128.16
        if (str_contains($path, 'localhost:8000') || str_contains($path, '127.0.0.1:8000') || str_contains($path, '100.113.128.16:8000')) {
            $path = str_replace([
                'http://localhost:8000/storage/', 'http://127.0.0.1:8000/storage/', 'http://100.113.128.16:8000/storage/',
                'http://localhost:8000/', 'http://127.0.0.1:8000/', 'http://100.113.128.16:8000/'
            ], '', $path);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }

        return asset('storage/' . $cleanPath);
    }
}
