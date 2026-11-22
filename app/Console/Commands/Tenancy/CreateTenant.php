<?php

namespace App\Console\Commands\Tenancy;

use App\Models\Central\Tenant;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantProvisioner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

#[Signature('tenants:create {slug} {name} {--owner-email=} {--owner-name=Owner} {--owner-password=} {--multi : Allow several branches} {--demo : Fill with the demo data}')]
#[Description('Create a tenant: its database, schema, roles, first branch and owner account')]
class CreateTenant extends Command
{
    public function handle(TenantProvisioner $provisioner, TenantManager $manager): int
    {
        $data = [
            'slug' => strtolower((string) $this->argument('slug')),
            'name' => (string) $this->argument('name'),
            'branches_mode' => $this->option('multi') ? 'multi' : 'single',
            'owner_name' => (string) $this->option('owner-name'),
            'owner_email' => (string) $this->option('owner-email'),
            'owner_password' => (string) ($this->option('owner-password') ?: $this->secret('Owner password')),
        ];

        $validator = Validator::make($data, [
            'slug' => ['required', 'min:3', 'max:30', 'regex:/^[a-z][a-z0-9-]*[a-z0-9]$/', 'not_regex:/--/', Rule::notIn((array) config('multitenancy.reserved_subdomains')), Rule::unique('central.tenants', 'slug')],
            'name' => ['required', 'max:150'],
            'owner_email' => ['required', 'email'],
            'owner_password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $tenant = $provisioner->create($data);
        $this->components->info("{$tenant->name} is ready at {$tenant->url()}");

        if ($this->option('demo')) {
            $this->components->task('Demo data', fn () => $manager->run($tenant, fn (Tenant $tenant) => $provisioner->artisan('db:seed', ['--force' => true])));
        }

        return self::SUCCESS;
    }
}
