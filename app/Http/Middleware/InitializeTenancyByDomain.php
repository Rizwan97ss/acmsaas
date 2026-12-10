<?php

namespace App\Http\Middleware;

use App\Enums\TenantStatus;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs first on every request: decides from the host whether this is the platform
 * console (central domain) or a tenant, and switches the app to that tenant before
 * sessions, authentication or any query happen. Unknown hosts get a 404; suspended
 * tenants a 403; tenants still being set up a 503.
 */
class InitializeTenancyByDomain
{
    public function __construct(
        private TenantManager $manager,
        private TenantResolver $resolver,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();

        if ($this->resolver->isCentral($host)) {
            $this->manager->useCentralContext();
            $this->manager->refreshSessionDriver();

            return $next($request);
        }

        $tenant = $this->resolver->findByHost($host);

        abort_if($tenant === null, 404);
        abort_if($tenant->status === TenantStatus::Suspended, 403, __('This institute’s account is suspended. Please contact the platform administrator.'));
        abort_unless($tenant->isActive(), 503, __('This institute is still being set up. Please try again in a few minutes.'));

        $this->manager->initialize($tenant);
        $this->manager->refreshSessionDriver();

        return $next($request);
    }
}
