<?php

namespace App\Multitenancy;

use App\Enums\TenantStatus;
use App\Enums\UserScope;
use App\Models\Central\Tenant;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Services\Rbac\PermissionResolver;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Sets up and removes tenants.
 *
 * A new tenant gets its own database (and MySQL user), the full application schema,
 * the default roles and permissions, its first branch and an owner account with the
 * Super Admin role inside the tenant. If anything fails, everything created so far is
 * removed again.
 */
class TenantProvisioner
{
    public function __construct(
        private TenantManager $manager,
        private TenantDatabase $databases,
    ) {}

    /**
     * @param  array{name: string, slug: string, branches_mode?: string, contact_name?: string|null, contact_email?: string|null, owner_name: string, owner_email: string, owner_password: string}  $data
     */
    public function create(array $data): Tenant
    {
        $slug = Str::lower($data['slug']);
        $central = (string) config('multitenancy.base_domain');

        $tenant = Tenant::query()->create([
            'name' => $data['name'],
            'slug' => $slug,
            'status' => TenantStatus::Provisioning,
            'database' => TenantDatabase::nameFor($slug),
            'branches_mode' => ($data['branches_mode'] ?? 'single') === 'multi' ? 'multi' : 'single',
            'contact_name' => $data['contact_name'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
        ]);
        $tenant->domains()->create(['domain' => "{$slug}.{$central}", 'is_primary' => true]);
        $databaseCreated = false;

        try {
            $this->databases->create($tenant);
            $databaseCreated = true;
            $tenant->save();

            $this->manager->run($tenant, function () use ($data, $tenant): void {
                $this->artisan('migrate', ['--database' => 'tenant', '--force' => true]);
                $this->artisan('rbac:sync');

                School::query()->create([
                    'name' => $tenant->name,
                    'code' => Str::upper(Str::limit(Str::replace('-', '', $tenant->slug), 10, '')),
                    'is_active' => true,
                ]);

                $owner = new User;
                $owner->forceFill([
                    'name' => $data['owner_name'],
                    'email' => Str::lower($data['owner_email']),
                    'password' => $data['owner_password'],
                    'school_id' => null,
                    'scope' => UserScope::Platform,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ])->save();

                $role = Role::query()->whereNull('school_id')->where('slug', config('rbac.super_admin_role'))->firstOrFail();
                $owner->roles()->syncWithoutDetaching([$role->id => ['created_at' => now()]]);
                app(PermissionResolver::class)->flush();
            }, force: true);

            $tenant->forceFill(['status' => TenantStatus::Active])->save();
        } catch (Throwable $exception) {
            if ($databaseCreated) {
                $this->databases->drop($tenant);
            }

            $tenant->forceDelete();

            throw $exception;
        }

        return $tenant->refresh();
    }

    /**
     * Remove a tenant for good: its database, database user, files and domains.
     */
    public function delete(Tenant $tenant): void
    {
        if ($this->manager->current()?->id === $tenant->id) {
            $this->manager->end();
        }

        $this->databases->drop($tenant);
        File::deleteDirectory(rtrim((string) config('multitenancy.storage_root'), '/\\').DIRECTORY_SEPARATOR.$tenant->id);
        // For good: a soft-deleted row would keep the address and domains taken.
        $tenant->forceDelete();
    }

    /**
     * Run any command (migrate, seeders...) inside a tenant.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function artisan(string $command, array $parameters = []): string
    {
        $status = Artisan::call($command, $parameters);
        $output = Artisan::output();

        if ($status !== 0) {
            throw new RuntimeException("{$command} failed: ".Str::limit(trim($output), 500));
        }

        return $output;
    }
}
