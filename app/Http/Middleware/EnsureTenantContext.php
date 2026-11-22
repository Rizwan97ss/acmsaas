<?php

namespace App\Http\Middleware;

use App\Multitenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tenant routes (the whole school app, its login and API) exist only on tenant hosts.
 * On the central domain they are a 404, before a session is even started.
 */
class EnsureTenantContext
{
    public function __construct(private TenantManager $manager) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->manager->initialized(), 404);

        return $next($request);
    }
}
