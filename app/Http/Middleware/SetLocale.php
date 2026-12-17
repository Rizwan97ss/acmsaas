<?php

namespace App\Http\Middleware;

use App\Services\Localization\LocaleContext;
use App\Services\Localization\LocaleResolver;
use App\Services\Localization\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Sets the language of every request, also when it is the default: an Octane worker just
 * served someone else. Never use PHP's setlocale(), which changes the whole process.
 */
class SetLocale
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $resolver = app(LocaleResolver::class);
        $requested = $request->hasSession() ? $resolver->requested($request) : null;

        self::apply($request);

        $response = $next($request);
        $response->headers->set('Content-Language', App::getLocale());

        if ($requested !== null) {
            $response->headers->setCookie(self::cookie($requested));
        }

        return $response;
    }

    /**
     * For error pages: choose a language unless that was done already. Never fails, because
     * the error may be that the database is down.
     */
    public static function ensure(Request $request): void
    {
        if ($request->attributes->has('locale')) {
            return;
        }

        try {
            self::apply($request);
        } catch (Throwable) {
            $locales = app(Locales::class);
            App::setLocale($locales->negotiate(array_values($request->getLanguages())) ?? $locales->source());
        }
    }

    private static function apply(Request $request): void
    {
        $resolver = app(LocaleResolver::class);

        app(LocaleContext::class)->schoolDefault = $resolver->schoolDefault();
        App::setLocale($resolver->resolve($request));
        $request->attributes->set('locale', App::getLocale());
    }

    public static function cookie(string $locale): Cookie
    {
        return cookie(LocaleResolver::COOKIE, $locale, 60 * 24 * 365);
    }
}
