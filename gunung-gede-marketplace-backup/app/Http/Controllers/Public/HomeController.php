<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Domain\Trail\Models\Trail;
use App\Domain\Basecamp\Models\Basecamp;

use App\Domain\FAQ\Models\FAQ as FAQModel;
use App\Domain\Package\Models\Package;
use App\Domain\Basecamp\Models\Facility;
use App\Domain\Review\Models\Review;
use App\Domain\Settings\Models\Setting;

use App\Domain\WhyUs\Models\WhyUs;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        // Use aggressive caching for home page (1 hour)
        // This dramatically reduces database load on every home page visit
        $cacheKey = 'home_page_data';
        $cacheTTL = 3600; // 1 hour

        $data = \Illuminate\Support\Facades\Cache::remember($cacheKey, $cacheTTL, function () {
            // Fetch all static content in parallel-friendly queries
            return [
                
                'trails' => Trail::where('is_active', true)
                    ->orderBy('sort_order')
                    ->select(['id', 'code', 'name', 'slug', 'description', 'cover_image', 'difficulty', 'estimated_hours', 'distance_km', 'elevation_m', 'is_active', 'sort_order'])
                    ->get(),
                
                'featuredBasecamps' => Basecamp::active()
                    ->with([
                        'trail:id,name,slug',
                        'photos' => fn($q) => $q->select(['id', 'basecamp_id', 'path', 'is_cover', 'sort_order'])->orderBy('is_cover', 'desc')->orderBy('sort_order'),
                        'packages' => fn($q) => $q->where('is_active', true)->select(['id', 'basecamp_id', 'name', 'price', 'is_active']),
                        'todayQuota'
                    ])
                    ->select(['id', 'name', 'slug', 'trail_id', 'description', 'rating_average', 'is_featured', 'status'])
                    ->get(),
                
                'packages' => Package::where('is_active', true)
                    ->where('is_featured', true)
                    ->whereHas('basecamp', fn($q) => $q->active())
                    ->with(['basecamp:id,name,slug,trail_id', 'basecamp.trail:id,name,slug'])
                    ->select(['id', 'basecamp_id', 'name', 'slug', 'description', 'type', 'price', 'is_featured', 'is_active'])
                    ->limit(12)
                    ->get(),
                
                
                'faqs' => FAQModel::where('is_active', true)
                    ->orderBy('sort_order')
                    ->select(['id', 'question', 'answer', 'is_active', 'sort_order'])
                    ->limit(5)
                    ->get(),
                
                'heroBasecamps' => Basecamp::active()
                    ->with('trail:id,name')
                    ->orderBy('trail_id')
                    ->orderBy('name')
                    ->select(['id', 'name', 'slug', 'trail_id', 'status'])
                    ->get(),

                
                'testimonials' => Review::where('is_published', true)
                    ->whereHas('basecamp', fn($q) => $q->active())
                    ->with([
                        'user:id,name',
                        'basecamp:id,name,slug'
                    ])
                    ->select(['id', 'user_id', 'basecamp_id', 'rating', 'comment', 'created_at', 'is_published'])
                    ->latest()
                    ->take(4)
                    ->get(),


                
                'whyUs' => WhyUs::where('is_active', true)
                    ->orderBy('sort_order')
                    ->select(['id', 'title', 'description', 'icon', 'is_active', 'sort_order'])
                    ->get(),
                
                // Settings that rarely change
                'settings' => [
                    'trail_map_image' => Setting::getValue('trail_map_image', ''),
                    'show_section_hero' => Setting::getValue('show_section_hero', '1'),
                    'show_section_basecamps' => Setting::getValue('show_section_basecamps', '1'),
                    'show_section_trails' => Setting::getValue('show_section_trails', '1'),
                    'show_section_weather' => Setting::getValue('show_section_weather', '1'),
                    'show_section_map' => Setting::getValue('show_section_map', '1'),
                    'show_section_testimonials' => Setting::getValue('show_section_testimonials', '1'),

                    'show_section_cta' => Setting::getValue('show_section_cta', '1'),
                    'show_section_trail_reports' => Setting::getValue('show_section_trail_reports', '1'),
                ],
            ];
        });

        // Extract from cache
        extract($data);

        // Randomize basecamps on each refresh
        $featuredBasecamps = $featuredBasecamps->shuffle();

        // Fetch weather (already cached by WeatherService with stale-while-revalidate)
        $weatherService = new \App\Services\WeatherService();
        $weatherData = $weatherService->getForecastData();

        if ($weatherData) {
            $weatherTemperature = $weatherData['current']['temp'];
            $weatherCondition   = $weatherData['current']['condition'];
            $weatherHumidity    = $weatherData['current']['humidity'];
            $weatherWind        = $weatherData['current']['wind'];
            $weatherIcon        = $weatherData['current']['icon'];
            $weatherColor       = $weatherData['current']['color'];
            $weeklyForecast     = $weatherData['daily'];
        } else {
            // Fallback to settings
            $weatherTemperature = Setting::getValue('weather_temperature', '18');
            $weatherCondition   = Setting::getValue('weather_condition', 'Kabut Tipis');
            $weatherHumidity    = Setting::getValue('weather_humidity', '88');
            $weatherWind        = Setting::getValue('weather_wind', '9');
            $weatherIcon        = 'fa-cloud-sun';
            $weatherColor       = 'text-green-600';
            $weeklyForecast     = [];
        }

        // Extract settings
        $trailMapImage            = $settings['trail_map_image'];
        $showSectionHero          = $settings['show_section_hero'];
        $showSectionBasecamps     = $settings['show_section_basecamps'];
        $showSectionTrails        = $settings['show_section_trails'];
        $showSectionWeather       = $settings['show_section_weather'];
        $showSectionMap           = $settings['show_section_map'];
        $showSectionTestimonials  = $settings['show_section_testimonials'];
        $showSectionCta           = $settings['show_section_cta'];


        // Statistics (cache separately for 10 minutes since they change more often)
        $stats = \Illuminate\Support\Facades\Cache::remember('home_statistics_v2', 600, function () {
            return [
                'totalPendaki'    => \App\Domain\Auth\Models\User::count(),
                'totalTrails'     => Trail::count(),
                'totalQuotaToday' => max(0, \App\Domain\Quota\Models\Quota::where('date', today())->sum('quota_limit') 
                    - \App\Domain\Quota\Models\Quota::where('date', today())->sum('quota_used')),
                'averageRating'   => round(Basecamp::avg('rating_average') ?? 0, 1),
                'totalBookings'   => \App\Domain\Booking\Models\Booking::whereIn('status', ['confirmed', 'lunas', 'completed', 'checked_in'])->count(),
            ];
        });

        $totalPendaki    = $stats['totalPendaki'];
        $totalTrails     = $stats['totalTrails'];
        $totalQuotaToday = $stats['totalQuotaToday'];
        $averageRating   = $stats['averageRating'];
        $totalBookings   = $stats['totalBookings'];

        return view('public.home', compact(
            'trails', 'featuredBasecamps', 'packages', 'faqs',
            'weatherTemperature', 'weatherCondition', 'weatherHumidity', 'weatherWind', 'trailMapImage',
            'testimonials', 'totalPendaki', 'totalTrails', 'totalQuotaToday', 'averageRating',
            'totalBookings',
            'showSectionHero', 'showSectionBasecamps', 'showSectionTrails', 'showSectionWeather',
            'showSectionMap', 'showSectionTestimonials', 'showSectionCta',
            'heroBasecamps', 'whyUs', 'weatherIcon', 'weatherColor', 'weeklyForecast'
        ));
    }

    public function trail($slug)
    {

        $trail = Trail::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $basecamps = Basecamp::active()
            ->where('trail_id', $trail->id)
            ->with(['photos', 'packages', 'facilities'])
            ->inRandomOrder()
            ->get();
        $facilities = Facility::where('is_active', true)->get();

        // Weather
        $weatherService = new \App\Services\WeatherService();
        $weatherData = $weatherService->getForecastData();
        if ($weatherData) {
            $weatherTemperature = $weatherData['current']['temp'];
            $weatherCondition   = $weatherData['current']['condition'];
            $weatherHumidity    = $weatherData['current']['humidity'];
            $weatherWind        = $weatherData['current']['wind'];
            $weatherIcon        = $weatherData['current']['icon'];
            $weatherColor       = $weatherData['current']['color'];
            $weeklyForecast     = $weatherData['daily'];
        } else {
            $weatherTemperature = \App\Domain\Settings\Models\Setting::getValue('weather_temperature', '18');
            $weatherCondition   = \App\Domain\Settings\Models\Setting::getValue('weather_condition', 'Kabut Tipis');
            $weatherHumidity    = \App\Domain\Settings\Models\Setting::getValue('weather_humidity', '88');
            $weatherWind        = \App\Domain\Settings\Models\Setting::getValue('weather_wind', '9');
            $weatherIcon        = 'fa-cloud-sun';
            $weatherColor       = 'text-green-600';
            $weeklyForecast     = [];
        }

        return view('public.trail', compact(
            'trail', 'basecamps', 'facilities',
            'weatherTemperature', 'weatherCondition', 'weatherHumidity', 'weatherWind',
            'weatherIcon', 'weatherColor', 'weeklyForecast'
        ));
    }

    public function basecamps(Request $request)
    {

        $today = today();
        $query = Basecamp::active()
            ->with(['trail', 'photos', 'packages', 'facilities', 'quotas' => function ($q) use ($today) {
                $q->whereBetween('date', [$today->startOfDay(), $today->copy()->endOfDay()]);
            }]);

        if ($request->filled('trail')) {
            $query->where('trail_id', $request->trail);
        }

        $basecamps = $query->get()->sortByDesc(function ($bc) {
            $quota = $bc->quotas->first();
            return $quota ? $quota->quota_limit - $quota->quota_used : 999;
        });

        $facilities = Facility::where('is_active', true)->get();
        $trails = Trail::where('is_active', true)->orderBy('sort_order')->get();
        $selectedTrail = $request->input('trail');

        return view('public.basecamps', compact('basecamps', 'facilities', 'trails', 'selectedTrail'));
    }

    public function trails()
    {

        $trails = Trail::where('is_active', true)->orderBy('sort_order')->get();
        $totalBasecamps = Basecamp::active()->count();

        return view('public.trails', compact('trails', 'totalBasecamps'));
    }

    public function basecamp($slug)
    {

        $basecamp = Basecamp::active()
            ->where('slug', $slug)
            ->with([
                'trail',
                'photos',
                'facilities',
                'packages' => function ($query) {
                    $query->where('is_active', true)->with('facilities');
                },
            ])
            ->firstOrFail();

        // Get latest 5 reviews + total count (separate query, avoids loading all)
        $recentReviews = $basecamp->reviews()
            ->where('is_published', true)
            ->with('user')
            ->latest()
            ->limit(5)
            ->get();

        $reviewsCount = $basecamp->reviews()
            ->where('is_published', true)
            ->count();

        // Get quotas for the next 14 days
        $defaultLimit = (int) \App\Domain\Settings\Models\Setting::getValue('default_daily_quota', 15);
        $dbQuotas = $basecamp->quotas()
            ->where('date', '>=', now()->startOfDay())
            ->where('is_active', true)
            ->orderBy('date')
            ->limit(14)
            ->get();

        $quotas = collect();
        for ($i = 0; $i < 14; $i++) {
            $date = now()->addDays($i)->startOfDay();
            $existing = $dbQuotas->firstWhere(function ($q) use ($date) {
                return $q->date->format('Y-m-d') === $date->format('Y-m-d');
            });

            if ($existing) {
                $quotas->push($existing);
            } else {
                $quotas->push(new \App\Domain\Quota\Models\Quota([
                    'basecamp_id' => $basecamp->id,
                    'date' => $date->toDateString(),
                    'quota_limit' => $defaultLimit,
                    'quota_used' => 0,
                    'is_active' => true,
                ]));
            }
        }

        // Related basecamps (same trail, exclude current)
        $relatedBasecamps = Basecamp::active()
            ->where('trail_id', $basecamp->trail_id)
            ->where('id', '!=', $basecamp->id)
            ->with(['packages' => fn($q) => $q->where('is_active', true)->select(['id', 'basecamp_id', 'price']), 'trail:id,name'])
            ->select(['id', 'name', 'slug', 'trail_id', 'rating_average', 'cover_image'])
            ->inRandomOrder()
            ->limit(4)
            ->get();

        // Weather
        $weatherService = new \App\Services\WeatherService();
        $weatherData = $weatherService->getForecastData();
        if ($weatherData) {
            $weatherTemperature = $weatherData['current']['temp'];
            $weatherCondition   = $weatherData['current']['condition'];
            $weatherHumidity    = $weatherData['current']['humidity'];
            $weatherWind        = $weatherData['current']['wind'];
            $weatherIcon        = $weatherData['current']['icon'];
            $weatherColor       = $weatherData['current']['color'];
            $weeklyForecast     = $weatherData['daily'];
        } else {
            $weatherTemperature = \App\Domain\Settings\Models\Setting::getValue('weather_temperature', '18');
            $weatherCondition   = \App\Domain\Settings\Models\Setting::getValue('weather_condition', 'Kabut Tipis');
            $weatherHumidity    = \App\Domain\Settings\Models\Setting::getValue('weather_humidity', '88');
            $weatherWind        = \App\Domain\Settings\Models\Setting::getValue('weather_wind', '9');
            $weatherIcon        = 'fa-cloud-sun';
            $weatherColor       = 'text-green-600';
            $weeklyForecast     = [];
        }

        // Live view counter (FOMO)
        $liveViewers = \Illuminate\Support\Facades\Cache::remember('bc_live_views_' . $basecamp->id, 60, function () use ($basecamp) {
            $base = max($basecamp->view_count ?? 25, 25);
            $offset = random_int(3, 18);
            return $base + $offset;
        });

        // WhatsApp URL - only if WhatsApp is active
        $cleanWa = preg_replace('/[^0-9]/', '', $basecamp->whatsapp ?? $basecamp->phone ?? '');
        $waUrl = null;
        if ($basecamp->is_whatsapp_active && $cleanWa) {
            if (str_starts_with($cleanWa, '0')) {
                $cleanWa = '62' . substr($cleanWa, 1);
            }
            $waUrl = 'https://wa.me/' . $cleanWa . '?text=' . urlencode('Halo, saya ingin bertanya mengenai basecamp ' . $basecamp->name . '.');
        }

        return view('public.basecamp', compact(
            'basecamp', 'quotas', 'recentReviews', 'reviewsCount',
            'relatedBasecamps',
            'weatherTemperature', 'weatherCondition', 'weatherHumidity', 'weatherWind',
            'weatherIcon', 'weatherColor', 'weeklyForecast',
            'liveViewers', 'waUrl', 'cleanWa'
        ));
    }

    public function faq()
    {

        $faqs = FAQModel::where('is_active', true)->orderBy('sort_order')->get();
        return view('public.faq', compact('faqs'));
    }

    public function testimonials(Request $request)
    {

        $query = Review::where('is_published', true)->with(['user', 'basecamp']);

        if ($request->filled('basecamp')) {
            $query->where('basecamp_id', $request->basecamp);
        }

        $reviews = $query->latest()->paginate(12);

        $totalReviews = Review::where('is_published', true)->count();
        $avgRating = Review::where('is_published', true)->avg('rating');
        $topBasecamp = \App\Domain\Basecamp\Models\Basecamp::where('status', 'active')
            ->orderBy('rating_average', 'desc')
            ->first();

        $basecamps = \App\Domain\Basecamp\Models\Basecamp::where('status', 'active')
            ->whereHas('reviews', function ($q) {
                $q->where('is_published', true);
            })
            ->orderBy('name')
            ->get();

        $selectedBasecamp = $request->input('basecamp');

        return view('public.testimonials', compact(
            'reviews', 'totalReviews', 'avgRating', 'topBasecamp', 'basecamps', 'selectedBasecamp'
        ));
    }

    public function regulasi()
    {

        $regulasi = [
            'peraturan_umum' => Setting::getValue('regulasi_peraturan_umum', ''),
            'persyaratan_dokumen' => Setting::getValue('regulasi_persyaratan_dokumen', ''),
            'panduan_checkin' => Setting::getValue('regulasi_panduan_checkin', ''),
            'etika_lingkungan' => Setting::getValue('regulasi_etika_lingkungan', ''),
            'sanksi' => Setting::getValue('regulasi_sanksi', ''),
            'perlengkapan_wajib' => Setting::getValue('regulasi_perlengkapan_wajib', ''),
        ];

        return view('public.regulasi', compact('regulasi'));
    }

}






