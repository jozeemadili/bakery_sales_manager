<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** English by default; Swahili when chosen (session, then the user's saved choice, then the bakery default). */
class SetLocale
{
    public const LOCALES = ['en' => 'English', 'sw' => 'Kiswahili'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? $request->user()?->tenant?->default_locale
            ?? config('app.locale', 'en');

        App::setLocale(array_key_exists($locale, self::LOCALES) ? $locale : 'en');

        return $next($request);
    }
}
