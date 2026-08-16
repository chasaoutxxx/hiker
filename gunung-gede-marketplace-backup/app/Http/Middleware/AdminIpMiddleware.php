<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminIpMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowedIps = config('app.admin_allowed_ips', []);

        if (empty($allowedIps)) {
            \Illuminate\Support\Facades\Log::warning('ADMIN_ALLOWED_IPS kosong. Admin hanya bisa diakses dari localhost.');
            return $this->allowOnlyPrivate($request, $next);
        }

        if (is_string($allowedIps)) {
            $allowedIps = array_map('trim', explode(',', $allowedIps));
        }

        if (!in_array($request->ip(), $allowedIps)) {
            abort(403, 'Akses admin hanya dari IP yang terdaftar.');
        }

        return $next($request);
    }

    private function allowOnlyPrivate(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        if (in_array($ip, ['127.0.0.1', '::1'])) {
            return $next($request);
        }
        if (filter_var($ip, \FILTER_VALIDATE_IP, \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE) !== false) {
            abort(403, 'Akses admin dibatasi ke localhost. Set ADMIN_ALLOWED_IPS di .env.');
        }
        return $next($request);
    }
}
