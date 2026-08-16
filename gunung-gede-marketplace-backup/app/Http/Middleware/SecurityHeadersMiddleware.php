<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-XSS-Protection', '0');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(), usb=(), serial=(), payment=(), accelerometer=(), gyroscope=(), magnetometer=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Allow Vite dev server origin in local environment
        $viteOrigin = app()->environment('local') && file_exists(public_path('hot'))
            ? 'http://192.168.0.254:5179'
            : null;
        $viteCsp = $viteOrigin ? "{$viteOrigin} ws://192.168.0.254:5179" : '';

        $appUrl = str_replace(['http://', 'https://'], '', rtrim(env('APP_URL', 'http://localhost:8000'), '/'));

        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com https://www.googletagmanager.com https://www.google-analytics.com https://js.pusher.com https://www.google.com https://www.gstatic.com {$viteCsp}; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://unpkg.com {$viteCsp}; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: https: {$appUrl} https://cdnjs.cloudflare.com; connect-src 'self' https://unpkg.com https://api.open-meteo.com https://www.google-analytics.com https://sentry.io https://api-ap1.pusher.com https://ws-ap1.pusher.com https://sockjs-ap1.pusher.com https://*.pusher.com wss://ws-ap1.pusher.com wss://*.pusher.com ws://192.168.0.254:5179 {$viteOrigin}; frame-src 'self' https://www.google.com https://www.openstreetmap.org;");

        return $response;
    }
}