<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $defaultLocale = \App\Domain\Settings\Models\Setting::getValue('default_locale');
        if (empty($defaultLocale)) {
            $defaultLocale = 'id';
        }
        $locale = session('locale', $defaultLocale);
        if ($request->has('lang') && in_array($request->lang, ['id', 'en'])) {
            $locale = $request->lang;
            session(['locale' => $locale]);
        }
        app()->setLocale($locale);
        return $next($request);
    }
}
