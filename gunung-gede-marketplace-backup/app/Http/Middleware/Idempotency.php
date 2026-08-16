<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class Idempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');
        if (!$key) {
            return $next($request);
        }

        $cacheKey = 'idempotency:' . $key;
        $existing = Cache::get($cacheKey);

        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'Request sudah diproses sebelumnya.',
                'data' => $existing,
            ]);
        }

        $response = $next($request);

        if ($response->isSuccessful()) {
            $ttl = 3600 * 24;
            $data = null;
            try {
                $data = json_decode($response->getContent(), true);
            } catch (\Exception $e) {
                $data = null;
            }
            Cache::put($cacheKey, $data, $ttl);
        }

        return $response;
    }
}
