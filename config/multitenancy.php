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

return [

    // Hosts that serve the platform console instead of a tenant.
    'central_domains' => array_values(array_filter(array_map('trim', explode(',', (string) env('TENANCY_CENTRAL_DOMAIN', 'acmsaas.test'))))),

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

    // Each tenant's private and public files live under {root}/{tenant id}/.
    'storage_root' => env('TENANCY_STORAGE_ROOT', storage_path('app/tenants')),

];
