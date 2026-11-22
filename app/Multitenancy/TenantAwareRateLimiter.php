<?php

namespace App\Multitenancy;

use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * The framework rate limiter keeps the cache store it was built with. Named limiters are
 * registered while the app boots, before the host decides between the platform console
 * and a tenant, so that store would point at the tenant-less connection with no tenant
 * prefix. TenantManager swaps the store every time it changes context, keeping the
 * registered limiters, so throttle counters live in the right database and never mix
 * between tenants.
 */
class TenantAwareRateLimiter extends RateLimiter
{
    public function useCache(Cache $cache): void
    {
        $this->cache = $cache;
    }
}
