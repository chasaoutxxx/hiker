<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class WeatherService
{
    private const LATITUDE  = -6.7897;
    private const LONGITUDE = 106.9792;
    private const CACHE_KEY = 'gunung_gede_weather';
    private const STALE_KEY = 'gunung_gede_weather_stale';
    private const CACHE_TTL = 3600;  // 1 hour fresh
    private const STALE_TTL = 86400; // 24 hours stale backup

    /**
     * Get both current weather and weekly forecast.
     * Stale-while-revalidate: returns cached data immediately,
     * falls back to stale copy if API is slow or unavailable.
     */
    public function getForecastData(): ?array
    {
        // 1. Fast path — return from fresh cache immediately
        $cached = Cache::get(self::CACHE_KEY);
        if ($cached !== null) {
            return $cached;
        }

        // 2. Cache is empty or expired — fetch live weather from API
        // Timeout is set to 3 seconds, ensuring no significant blocking
        $fresh = $this->fetchFromApi();

        if ($fresh !== null) {
            Cache::put(self::CACHE_KEY, $fresh, self::CACHE_TTL);
            Cache::put(self::STALE_KEY, $fresh, self::STALE_TTL);
            return $fresh;
        }

        // 3. API failed or offline — fall back to stale backup cache
        $stale = Cache::get(self::STALE_KEY);
        if ($stale !== null) {
            return $stale;
        }

        // 4. Everything failed — return null to fallback to static admin settings
        return null;
    }

    /**
     * Perform the HTTP request to Open-Meteo API.
     */
    private function fetchFromApi(): ?array
    {
        try {
            $response = Http::timeout(3)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude'  => self::LATITUDE,
                'longitude' => self::LONGITUDE,
                'current'   => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                'daily'     => 'weather_code,temperature_2m_max,temperature_2m_min',
                'timezone'  => 'Asia/Jakarta',
            ]);

            if ($response->successful()) {
                return $this->parseResponse($response->json());
            }

            Log::warning('Weather API non-200 status: ' . $response->status());
        } catch (\Exception $e) {
            Log::warning('WeatherService error: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Parse raw Open-Meteo response into structured Indonesian data.
     */
    private function parseResponse(array $data): array
    {
        $currentRaw    = $data['current'] ?? [];
        $currentParsed = $this->parseWeatherCode($currentRaw['weather_code'] ?? 3);

        $current = [
            'temp'      => round($currentRaw['temperature_2m'] ?? 18),
            'humidity'  => $currentRaw['relative_humidity_2m'] ?? 88,
            'wind'      => round($currentRaw['wind_speed_10m'] ?? 9),
            'condition' => $currentParsed['label'],
            'icon'      => $currentParsed['icon'],
            'color'     => $currentParsed['color'],
        ];

        $dailyRaw = $data['daily'] ?? [];
        $daily    = [];

        if (isset($dailyRaw['time'])) {
            foreach ($dailyRaw['time'] as $index => $timeStr) {
                $date   = Carbon::parse($timeStr);
                $parsed = $this->parseWeatherCode($dailyRaw['weather_code'][$index] ?? 3);
                $daily[] = [
                    'day'      => $date->isoFormat('dddd'),
                    'date'     => $date->format('d M'),
                    'temp_max' => round($dailyRaw['temperature_2m_max'][$index] ?? 20),
                    'temp_min' => round($dailyRaw['temperature_2m_min'][$index] ?? 12),
                    'condition'=> $parsed['label'],
                    'icon'     => $parsed['icon'],
                    'color'    => $parsed['color'],
                ];
            }
        }

        return ['current' => $current, 'daily' => $daily];
    }

    /**
     * Map WMO Weather Codes to Indonesian labels and FontAwesome icons.
     */
    public function parseWeatherCode(int $code): array
    {
        return match ($code) {
            0       => ['label' => 'Cerah - Sangat Baik Mendaki',       'icon' => 'fa-sun',                  'color' => 'text-amber-500'],
            1       => ['label' => 'Cerah Berawan - Aman Mendaki',      'icon' => 'fa-cloud-sun',             'color' => 'text-blue-400'],
            2       => ['label' => 'Berawan - Nyaman Mendaki',          'icon' => 'fa-cloud',                'color' => 'text-gray-400'],
            3       => ['label' => 'Mendung - Waspada Hujan',           'icon' => 'fa-cloud',                'color' => 'text-gray-500'],
            45, 48  => ['label' => 'Kabut - Jarak Pandang Terbatas',    'icon' => 'fa-smog',                 'color' => 'text-gray-300'],
            51, 53, 55 => ['label' => 'Gerimis - Siapkan Jas Hujan',    'icon' => 'fa-cloud-rain',           'color' => 'text-blue-300'],
            61, 63  => ['label' => 'Hujan - Trek Basah & Licin',        'icon' => 'fa-cloud-showers-heavy',  'color' => 'text-blue-500'],
            65      => ['label' => 'Hujan Lebat - Waspada Jalur Licin', 'icon' => 'fa-cloud-showers-heavy',  'color' => 'text-blue-600'],
            71, 73, 75 => ['label' => 'Salju - Waspada Suhu Dingin',    'icon' => 'fa-snowflake',           'color' => 'text-sky-200'],
            80, 81, 82 => ['label' => 'Hujan Lokal - Trek Basah',       'icon' => 'fa-cloud-showers-heavy', 'color' => 'text-blue-400'],
            95, 96, 99 => ['label' => 'Hujan Petir - Bahaya Mendaki',   'icon' => 'fa-cloud-bolt',          'color' => 'text-yellow-500'],
            default => ['label' => 'Berawan - Nyaman Mendaki',          'icon' => 'fa-cloud-sun',             'color' => 'text-gray-400'],
        };
    }
}
