<?php

/*
|--------------------------------------------------------------------------
| Database-per-tenant multi-tenancy
|--------------------------------------------------------------------------
|
| Every institute (tenant) has its own database, reached at its own subdomain
| ({slug}.{central domain}) or custom domains. The central domain serves only
| the platform console. Branch mode inside a tenant (config/tenancy.php) is
| set per tenant.
|
*/

// The domain tenants live under: every tenant gets exactly one subdomain of it,
// {slug}.{base}. Defaults to the first central domain without a leading "www.".
$centralDomains = array_values(array_filter(array_map(fn (string $host): string => strtolower(trim($host)), explode(',', (string) env('TENANCY_CENTRAL_DOMAIN', 'acmsaas.test')))));
$baseDomain = strtolower(trim((string) (env('TENANCY_BASE_DOMAIN') ?: preg_replace('/^www\./', '', $centralDomains[0] ?? 'acmsaas.test'))));

return [

    // Hosts that serve the platform console instead of a tenant. The base domain and
    // its "www." always count, e.g. academia-erp.com and www.academia-erp.com.
    'central_domains' => array_values(array_unique([...$centralDomains, $baseDomain, 'www.'.$baseDomain])),

    'base_domain' => $baseDomain,

    // Subdomains that can never be given to a tenant.
    'reserved_subdomains' => ['www', 'admin', 'api', 'app', 'mail', 'smtp', 'ftp', 'central', 'platform', 'static', 'assets', 'cdn', 'status', 'support', 'help', 'docs', 'billing'],

    'database' => [
        // mysql (production) or sqlite (tests and local experiments).
        'driver' => env('TENANT_DB_DRIVER', 'mysql'),

        // Tenant databases are named {prefix}{slug with - replaced by _}.
        'prefix' => env('TENANCY_DATABASE_PREFIX', 'acmsaas_t_'),

        // Give each tenant its own MySQL user that can only reach its own database.
        'separate_users' => (bool) env('TENANCY_DATABASE_USERS', true),

        // Hosts the per-tenant MySQL users may connect from.
        'user_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('TENANCY_DATABASE_USER_HOSTS', 'localhost,127.0.0.1'))))),

        // Where SQLite tenant databases are kept.
        'sqlite_path' => env('TENANCY_SQLITE_PATH', storage_path('tenants/databases')),
    ],

    // Where a tenant's data is kept unless chosen otherwise (a label for now).
    'default_data_region' => env('TENANCY_DATA_REGION', 'default'),

    // Each tenant's private and public files live under {root}/{tenant id}/.
    'storage_root' => env('TENANCY_STORAGE_ROOT', storage_path('app/tenants')),

];
