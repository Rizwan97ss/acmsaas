<?php

namespace App\Console\Commands\Tenancy;

use App\Models\Central\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tenants:list')]
#[Description('List tenants and their addresses')]
class ListTenants extends Command
{
    public function handle(): int
    {
        $this->table(['Slug', 'Name', 'Status', 'Address'], Tenant::query()->with('primaryDomain')->orderBy('slug')->get()
            ->map(fn (Tenant $tenant): array => [$tenant->slug, $tenant->name, $tenant->status->label(), $tenant->url()])->all());

        return self::SUCCESS;
    }
}
