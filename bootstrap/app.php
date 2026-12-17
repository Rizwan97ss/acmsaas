<?php

use App\Http\Middleware\AddContentSecurityPolicy;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\BindSessionToTenant;
use App\Http\Middleware\EnforceAccountSecurity;
use App\Http\Middleware\EnsureCentralContext;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HandlePlatformInertiaRequests;
use App\Http\Middleware\InitializeTenancyByDomain;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\ResolveCurrentSchool;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleAuthEndpoints;
use App\Multitenancy\TenantResolver;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

$isCentral = fn (Request $request): bool => app(TenantResolver::class)->isCentral($request->getHost());

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        using: function (): void {
            Route::get('up', fn () => response('OK'))->name('health');

            // Platform console: only on the central domain(s). The first one owns the
            // "central.*" names; the others ("www.") get a prefix, because duplicate
            // names cannot be cached by route:cache.
            foreach (array_values((array) config('multitenancy.central_domains')) as $index => $domain) {
                Route::domain($domain)
                    ->middleware('central')
                    ->name($index === 0 ? '' : "alternate{$index}.")
                    ->group(base_path('routes/central.php'));
            }

            // The school app: only on tenant domains (the "web" and "api" groups start
            // with EnsureTenantContext).
            Route::middleware('web')->group(base_path('routes/web.php'));
            Route::middleware('api')->prefix('api')->group(base_path('routes/api.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) use ($isCentral): void {
        // Identify the tenant from the host before anything else (sessions, auth, queries).
        // Only TrustProxies runs earlier: tenancy reads the scheme, and an Octane worker would
        // otherwise still hold the trusted proxies of its previous request. X-Forwarded-Host
        // is never trusted, since the host decides the tenant. Addresses: config/trustedproxy.php.
        $middleware->prepend([TrustProxies::class, InitializeTenancyByDomain::class]);
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'locale']);

        $middleware->append(AddSecurityHeaders::class);

        $middleware->web(prepend: [EnsureTenantContext::class], append: [
            BindSessionToTenant::class,
            LogActivity::class,
            AddContentSecurityPolicy::class,
            ThrottleAuthEndpoints::class,
            ResolveCurrentSchool::class,
            SetLocale::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            EnforceAccountSecurity::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->api(prepend: [EnsureTenantContext::class], append: [
            LogActivity::class,
            SetLocale::class, // after auth:sanctum and ResolveCurrentSchool, by the priority list below
        ]);

        $middleware->group('central', [
            EnsureCentralContext::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            ValidateCsrfToken::class,
            SubstituteBindings::class,
            SetLocale::class,
            AddContentSecurityPolicy::class,
            HandleAppearance::class,
            HandlePlatformInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request): string => $isCentral($request) ? route('central.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request): string => $isCentral($request) ? route('central.tenants.index') : route('dashboard'));

        // Resolve the tenant before route-model binding so BelongsToSchool scopes bound models.
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolveCurrentSchool::class);

        // The language depends on the user and their school, so it is set right after both.
        $middleware->prependToPriorityList(SubstituteBindings::class, SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Errors before the middleware ran (an unknown address, say) need a language too.
        $exceptions->render(function (Throwable $exception, Request $request): null {
            SetLocale::ensure($request);

            return null;
        });
    })->create();
