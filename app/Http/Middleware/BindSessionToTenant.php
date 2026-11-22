<?php

namespace App\Http\Middleware;

use App\Multitenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Defence in depth: a session belongs to the tenant that created it. Sessions are kept
 * in each tenant's own database and cookies are host-only, but if a session ever turns
 * up on another tenant (shared session store, forged cookie), it is thrown away.
 */
class BindSessionToTenant
{
    public const string KEY = 'multitenancy.tenant';

    public function __construct(private TenantManager $manager) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = $this->manager->current()?->id;

        if (! $request->hasSession() || $tenantId === null) {
            return $next($request);
        }

        $session = $request->session();
        $owner = $session->get(self::KEY);

        if ($owner !== null && $owner !== $tenantId) {
            Auth::guard('web')->logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->guest(route('login'));
        }

        $session->put(self::KEY, $tenantId);

        return $next($request);
    }
}
