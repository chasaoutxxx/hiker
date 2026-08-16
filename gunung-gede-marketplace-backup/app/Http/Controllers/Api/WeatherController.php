<?php

namespace App\Http\Controllers\Api;

use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;

class WeatherController extends ApiController
{
    public function index(): JsonResponse
    {
        $weatherService = new WeatherService();
        $data = $weatherService->getForecastData();

        if ($data) {
            return $this->successResponse($data, 'Weather retrieved');
        }

        return $this->errorResponse('Cuaca tidak tersedia saat ini', 503);
    }
}
