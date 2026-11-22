<?php

namespace App\Console\Commands\Tenancy;

use App\Enums\TenantStatus;
use App\Models\Central\Tenant;
use Illuminate\Support\Collection;

/**
 * Which tenants a tenancy command works on.
 */
final class TenantScope
{
    /**
     * The --tenant option as a clean list of slugs.
     *
     * @return list<string>
     */
    public static function slugs(mixed $option): array
    {
        return array_values(array_filter(array_map(strval(...), (array) $option), fn (string $slug): bool => $slug !== ''));
    }

    /**
     * @param  list<string>  $slugs
     * @return Collection<int, Tenant>
     */
    public static function tenants(array $slugs, bool $activeOnly = false): Collection
    {
        return Tenant::query()
            ->when($slugs !== [], fn ($query) => $query->whereIn('slug', $slugs))
            ->when($activeOnly, fn ($query) => $query->where('status', TenantStatus::Active))
            ->where('status', '!=', TenantStatus::Provisioning)
            ->orderBy('slug')
            ->get();
    }
}
