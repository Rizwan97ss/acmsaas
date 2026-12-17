<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Domain;
use App\Models\Central\PlatformAuditLog;
use App\Models\Central\Tenant;
use App\Services\Central\DomainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Custom domains (e.g. erp.greenfield.edu) pointing at a tenant. Hosts under the
 * platform's own domain can't be added, so nobody can claim another tenant's subdomain.
 */
class DomainController extends Controller
{
    public function store(Request $request, Tenant $tenant, DomainService $domains): RedirectResponse
    {
        $request->merge(['domain' => Str::lower(trim((string) $request->input('domain')))]);
        $validated = $request->validate([
            'domain' => [
                'required', 'string', 'max:190',
                'regex:/^(?=.{4,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                Rule::unique('central.domains', 'domain'),
            ],
        ]);

        foreach ((array) config('multitenancy.central_domains') as $central) {
            if ($validated['domain'] === $central || Str::endsWith($validated['domain'], '.'.$central)) {
                throw ValidationException::withMessages(['domain' => __('Use a domain outside {central}.', ['central' => $central])]);
            }
        }

        // A tenant never sits inside another tenant: no domain below, or above, a domain
        // that already belongs to a different tenant.
        $clash = Domain::query()->where('tenant_id', '!=', $tenant->id)->pluck('domain')
            ->first(fn (string $taken): bool => Str::endsWith($validated['domain'], '.'.$taken) || Str::endsWith($taken, '.'.$validated['domain']));

        if ($clash !== null) {
            throw ValidationException::withMessages(['domain' => __('That domain overlaps {taken}, which belongs to another institute.', ['taken' => $clash])]);
        }

        $domains->addVerified($tenant, $validated['domain']);
        PlatformAuditLog::record('tenant.domain_added', $tenant, ['domain' => $validated['domain']]);

        return back();
    }

    public function destroy(Tenant $tenant, Domain $domain): RedirectResponse
    {
        abort_unless($domain->tenant_id === $tenant->id, 404);

        if ($domain->is_primary) {
            throw ValidationException::withMessages(['domain' => __('The main subdomain cannot be removed.')]);
        }

        $domain->delete();
        PlatformAuditLog::record('tenant.domain_removed', $tenant, ['domain' => $domain->domain]);

        return back();
    }
}
