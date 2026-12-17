<?php

namespace App\Multitenancy;

use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use Illuminate\Support\Str;

/**
 * Finds the tenant a host name belongs to. Only verified domains count, and tenants without a
 * database (waiting for approval) or deleted ones cannot be reached.
 */
class TenantResolver
{
    public function isCentral(string $host): bool
    {
        return in_array($this->normalise($host), array_map($this->normalise(...), (array) config('multitenancy.central_domains')), true);
    }

    public function findByHost(string $host): ?Tenant
    {
        $tenant = Domain::query()->with('tenant')
            ->where('domain', $this->normalise($host))
            ->whereNotNull('verified_at')
            ->first()?->tenant;

        return $tenant?->hasDatabase() ? $tenant : null;
    }

    public function normalise(string $host): string
    {
        return Str::lower(rtrim(trim($host), '.'));
    }
}
