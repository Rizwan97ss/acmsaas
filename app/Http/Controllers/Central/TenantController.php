<?php

namespace App\Http\Controllers\Central;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Central\TenantRequest;
use App\Models\Central\Domain;
use App\Models\Central\PlatformAuditLog;
use App\Models\Central\Tenant;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Platform admins create, inspect, suspend and delete tenants.
 */
class TenantController extends Controller
{
    public function __construct(
        private TenantProvisioner $provisioner,
        private TenantManager $manager,
    ) {}

    public function index(Request $request): Response
    {
        $search = (string) ($request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '');

        $tenants = Tenant::query()
            ->with('primaryDomain')
            ->withCount('domains')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('slug', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('platform/tenants/index', [
            'tenants' => [
                'data' => $tenants->getCollection()->map(fn (Tenant $tenant): array => $this->present($tenant))->values(),
                'meta' => [
                    'current_page' => $tenants->currentPage(),
                    'from' => $tenants->firstItem(),
                    'last_page' => $tenants->lastPage(),
                    'per_page' => $tenants->perPage(),
                    'to' => $tenants->lastItem(),
                    'total' => $tenants->total(),
                    'links' => $tenants->linkCollection()->all(),
                ],
            ],
            'filters' => ['search' => $search],
            'counts' => [
                'total' => Tenant::query()->count(),
                'active' => Tenant::query()->where('status', TenantStatus::Active)->count(),
                'suspended' => Tenant::query()->where('status', TenantStatus::Suspended)->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('platform/tenants/create', [
            'centralDomain' => config('multitenancy.base_domain'),
            'reserved' => config('multitenancy.reserved_subdomains'),
        ]);
    }

    public function store(TenantRequest $request): RedirectResponse
    {
        try {
            $tenant = $this->provisioner->create($request->tenantData());
        } catch (Throwable $exception) {
            Log::error('Tenant provisioning failed.', ['slug' => $request->validated('slug'), 'error' => $exception->getMessage()]);

            throw ValidationException::withMessages(['slug' => __('The institute could not be set up. Nothing was kept; check the logs and try again.')]);
        }

        PlatformAuditLog::record('tenant.created', $tenant, ['slug' => $tenant->slug, 'owner' => $request->validated('owner_email')]);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('{name} is ready at {url}', ['name' => $tenant->name, 'url' => $tenant->url()])]);

        return to_route('central.tenants.show', $tenant);
    }

    public function show(Tenant $tenant): Response
    {
        $tenant->load('domains');
        $stats = null;

        if ($tenant->isActive()) {
            try {
                $stats = $this->manager->run($tenant, fn (): array => [
                    'users' => User::query()->count(),
                    'students' => Student::query()->withoutGlobalScopes()->count(),
                    'branches' => School::query()->count(),
                ]);
            } catch (Throwable $exception) {
                Log::warning('Could not read tenant statistics.', ['tenant' => $tenant->id, 'error' => $exception->getMessage()]);
            }
        }

        return Inertia::render('platform/tenants/show', [
            'tenant' => [
                ...$this->present($tenant),
                'contact_name' => $tenant->contact_name,
                'contact_email' => $tenant->contact_email,
                'notes' => $tenant->notes,
                'branches_mode' => $tenant->branches_mode,
                'database' => $tenant->database,
                'dedicated_db_user' => $tenant->db_username !== null,
                'suspended_at' => $tenant->suspended_at?->toIso8601String(),
                'domains' => $tenant->domains->map(fn (Domain $domain): array => [
                    'id' => $domain->id,
                    'domain' => $domain->domain,
                    'is_primary' => $domain->is_primary,
                ])->values(),
            ],
            'stats' => $stats,
            'centralDomain' => config('multitenancy.base_domain'),
            'audit' => PlatformAuditLog::query()->with('admin:id,name')->where('tenant_id', $tenant->id)->latest('id')->limit(15)->get()
                ->map(fn (PlatformAuditLog $log): array => [
                    'id' => $log->id,
                    'event' => $log->event,
                    'admin' => $log->admin?->name,
                    'at' => $log->created_at?->toIso8601String(),
                ])->values(),
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'branches_mode' => ['required', 'in:single,multi'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $tenant->update($validated);
        PlatformAuditLog::record('tenant.updated', $tenant, ['changed' => array_keys($tenant->getChanges())]);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    public function suspend(Request $request, Tenant $tenant): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:300']])['reason'] ?? null;

        if ($tenant->status !== TenantStatus::Active) {
            throw ValidationException::withMessages(['status' => __('Only active institutes can be suspended.')]);
        }

        $tenant->forceFill(['status' => TenantStatus::Suspended, 'suspended_at' => now()])->save();
        PlatformAuditLog::record('tenant.suspended', $tenant, array_filter(['reason' => $reason]));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('{name} is suspended. Nobody can sign in until it is reactivated.', ['name' => $tenant->name])]);

        return back();
    }

    public function activate(Tenant $tenant): RedirectResponse
    {
        if ($tenant->status !== TenantStatus::Suspended) {
            throw ValidationException::withMessages(['status' => __('Only suspended institutes can be reactivated.')]);
        }

        $tenant->forceFill(['status' => TenantStatus::Active, 'suspended_at' => null])->save();
        PlatformAuditLog::record('tenant.activated', $tenant);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('{name} is active again.', ['name' => $tenant->name])]);

        return back();
    }

    /**
     * Permanently delete the tenant and its database. The slug must be typed to confirm.
     */
    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        // Deleting drops the tenant's whole database, so the admin re-enters their
        // password as well as typing the address.
        $request->validate([
            'confirm' => ['required', 'string', 'in:'.$tenant->slug],
            'password' => ['required', 'string', 'current_password:platform'],
        ], [
            'confirm.in' => __('Type {slug} to confirm.', ['slug' => $tenant->slug]),
        ]);

        $details = ['tenant' => $tenant->id, 'slug' => $tenant->slug, 'name' => $tenant->name, 'database' => $tenant->database];
        $this->provisioner->delete($tenant);
        PlatformAuditLog::record('tenant.deleted', null, $details);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('{name} and all its data were deleted.', ['name' => $details['name']])]);

        return to_route('central.tenants.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Tenant $tenant): array
    {
        return [
            'id' => $tenant->id,
            'name' => $tenant->name,
            'slug' => $tenant->slug,
            'status' => $tenant->status->value,
            'status_label' => $tenant->status->label(),
            'url' => $tenant->url(),
            'created_at' => $tenant->created_at?->toIso8601String(),
        ];
    }
}
