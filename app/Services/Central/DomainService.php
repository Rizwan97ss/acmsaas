<?php

namespace App\Services\Central;

use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds domains to tenants and keeps exactly one of them primary.
 */
class DomainService
{
    /**
     * Add a custom domain on a platform admin's word, which counts as verified. Domains
     * added by tenants themselves (a later phase) start unverified and reach nothing.
     */
    public function addVerified(Tenant $tenant, string $host): Domain
    {
        $domain = new Domain(['tenant_id' => $tenant->id, 'domain' => $host, 'is_primary' => false]);
        $domain->forceFill(['verified_at' => now()])->save();

        return $domain;
    }

    /**
     * Make this the tenant's one primary domain, used in links and emails.
     */
    public function makePrimary(Domain $domain): void
    {
        if ($domain->verified_at === null) {
            throw ValidationException::withMessages(['domain' => __('Verify this domain before making it the main one.')]);
        }

        DB::connection('central')->transaction(function () use ($domain): void {
            // Locking the tenant makes two simultaneous changes wait for each other.
            Tenant::query()->whereKey($domain->tenant_id)->lockForUpdate()->firstOrFail();

            Domain::query()->where('tenant_id', $domain->tenant_id)->whereKeyNot($domain->id)->where('is_primary', true)->update(['is_primary' => false]);
            $domain->forceFill(['is_primary' => true])->save();
        });
    }
}
