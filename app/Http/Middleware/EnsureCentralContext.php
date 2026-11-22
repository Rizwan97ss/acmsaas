<?php

namespace App\Http\Middleware;

use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The platform console exists only on the central domain.
 */
class EnsureCentralContext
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
        abort_unless(! $this->manager->initialized() && $this->resolver->isCentral($request->getHost()), 404);

        return $next($request);
    }
}
