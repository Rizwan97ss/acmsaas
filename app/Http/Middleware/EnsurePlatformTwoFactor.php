<?php

namespace App\Http\Middleware;

use App\Models\Central\PlatformAdmin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform admins can create, suspend and delete every tenant, so an authenticator
 * app is required. Until one is set up, only the security page and sign-out work.
 */
class EnsurePlatformTwoFactor
{
    /**
     * The "alternate" names are the same pages on the other central domains (bootstrap/app.php).
     *
     * @var list<string>
     */
    private const array ALLOWED = ['central.security.*', 'central.logout', 'alternate*.central.security.*', 'alternate*.central.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('platform');

        if (! $admin instanceof PlatformAdmin || $admin->hasEnabledTwoFactorAuthentication() || $request->routeIs(...self::ALLOWED)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('Set up two-factor sign-in first.'));
        }

        return to_route('central.security.show');
    }
}
