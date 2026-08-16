<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use OpenApi\Attributes as OA;

#[
    OA\Info(
        version: '1.0.0',
        title: 'GEDEBOOKING API',
        description: 'API for GEDEBOOKING application',
    ),
    OA\Server(
        url: '/api/v1',
        description: 'API Server',
    ),
    OA\SecurityScheme(
        securityScheme: 'bearerAuth',
        type: 'http',
        scheme: 'bearer',
        bearerFormat: 'Sanctum',
    ),
]
abstract class ApiController extends Controller
{
    protected function successResponse(mixed $data = null, string $message = 'Success', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    protected function resourceResponse(JsonResource|ResourceCollection $resource, string $message = 'Success', int $code = 200): JsonResponse
    {
        return $resource->additional([
            'success' => true,
            'message' => $message,
        ])->response()->setStatusCode($code);
    }

    protected function errorResponse(string $message = 'Error', int $code = 400, mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $code);
    }
}
