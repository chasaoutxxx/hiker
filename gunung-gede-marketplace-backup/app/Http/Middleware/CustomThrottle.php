<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CustomThrottle
{
    protected RateLimiter $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $limitKey = 'global'): Response
    {
        $key = $this->resolveRequestSignature($request, $limitKey);
        $maxAttempts = $this->getMaxAttempts($limitKey);
        $decayMinutes = $this->getDecayMinutes($limitKey);

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $this->logRateLimitExceeded($request, $limitKey);
            return $this->buildRateLimitResponse($key, $maxAttempts, $request);
        }

        $this->limiter->hit($key, $decayMinutes * 60);

        $response = $next($request);

        return $this->addHeaders(
            $response,
            $maxAttempts,
            $this->calculateRemainingAttempts($key, $maxAttempts)
        );
    }

    /**
     * Resolve request signature for rate limiting.
     */
    protected function resolveRequestSignature(Request $request, string $limitKey): string
    {
        $identifier = $request->user()?->id ?? $request->ip();
        return "throttle:{$limitKey}:{$identifier}";
    }

    /**
     * Get max attempts for limit key.
     */
    protected function getMaxAttempts(string $limitKey): int
    {
        return match($limitKey) {
            'login' => 3,
            'register' => 3,
            'forgot-password' => 3,
            'api' => 30,
            'checkout' => 10,
            'admin' => 100,
            default => 30,
        };
    }

    /**
     * Get decay minutes for limit key.
     */
    protected function getDecayMinutes(string $limitKey): int
    {
        return match($limitKey) {
            'login' => 1,
            'register' => 10,
            'forgot-password' => 10,
            'api' => 1,
            'checkout' => 1,
            'admin' => 1,
            default => 1,
        };
    }

    /**
     * Calculate remaining attempts.
     */
    protected function calculateRemainingAttempts(string $key, int $maxAttempts): int
    {
        return $maxAttempts - $this->limiter->attempts($key) + 1;
    }

    /**
     * Add rate limit headers to response.
     */
    protected function addHeaders(Response $response, int $maxAttempts, int $remainingAttempts): Response
    {
        $response->headers->set('X-RateLimit-Limit', $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', max(0, $remainingAttempts));

        return $response;
    }

    /**
     * Build rate limit exceeded response.
     */
    protected function buildRateLimitResponse(string $key, int $maxAttempts, ?Request $request = null): Response
    {
        $retryAfter = $this->limiter->availableIn($key);
        $message = 'Terlalu banyak percobaan. Silakan coba lagi dalam ' . $this->formatRetryAfter($retryAfter) . '.';

        if ($request && $request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'retry_after' => $retryAfter,
            ], 429)
            ->withHeaders([
                'X-RateLimit-Limit' => $maxAttempts,
                'X-RateLimit-Remaining' => 0,
                'Retry-After' => $retryAfter,
                'X-RateLimit-Reset' => now()->addSeconds($retryAfter)->timestamp,
            ]);
        }

        return back()->withInput()->withErrors(['email' => $message])->withHeaders([
            'X-RateLimit-Limit' => $maxAttempts,
            'X-RateLimit-Remaining' => 0,
            'Retry-After' => $retryAfter,
            'X-RateLimit-Reset' => now()->addSeconds($retryAfter)->timestamp,
        ]);
    }

    /**
     * Format retry after time.
     */
    protected function formatRetryAfter(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . ' detik';
        }

        $minutes = ceil($seconds / 60);
        return $minutes . ' menit';
    }

    /**
     * Log rate limit exceeded.
     */
    protected function logRateLimitExceeded(Request $request, string $limitKey): void
    {
        Log::warning('Rate limit exceeded', [
            'limit_key' => $limitKey,
            'ip' => $request->ip(),
            'user_id' => $request->user()?->id,
            'url' => $request->fullUrl(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
