<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pick the language for the request.
 *
 * Website visitors get the language they chose with the switcher (kept in the
 * session), otherwise the primary language. API clients send `Accept-Language`.
 */
class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->localeFor($request));

        return $next($request);
    }

    private function localeFor(Request $request): string
    {
        /** @var list<string> $supportedLocales */
        $supportedLocales = config('app.supported_locales');
        $primaryLocale = $supportedLocales[0];

        if ($request->hasSession()) {
            $chosenLocale = $request->session()->get('locale');

            return in_array($chosenLocale, $supportedLocales, true) ? $chosenLocale : $primaryLocale;
        }

        if ($request->hasHeader('Accept-Language')) {
            return $request->getPreferredLanguage($supportedLocales) ?? $primaryLocale;
        }

        return $primaryLocale;
    }
}
