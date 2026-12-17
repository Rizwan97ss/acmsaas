<?php

namespace App\Multitenancy;

use App\Models\Central\Tenant;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Switches the whole application to one tenant, and back.
 *
 * Initialising a tenant points the `tenant` database connection (the default) at the
 * tenant's own database and credentials, and gives the tenant its own cache prefix,
 * session cookie, file storage roots, branch mode and log context. Request-scoped
 * services are forgotten so nothing computed for one tenant leaks into the next.
 *
 * Outside a tenant the `tenant` connection has no database, so any tenant query fails
 * closed rather than reaching another tenant's data.
 */
class TenantManager
{
    private ?Tenant $current = null;

    /**
     * Whether this request is the platform console (restored after briefly entering a tenant).
     */
    private bool $central = false;

    /**
     * Tests only: the tenant adopted onto the test database, and that connection.
     *
     * @var array{id: string, connection: array<string, mixed>}|null
     */
    private ?array $adopted = null;

    /**
     * Configuration as it was before any tenant was initialised.
     *
     * @var array<string, mixed>
     */
    private array $baseline;

    public function __construct(private Application $app)
    {
        $this->baseline = [
            'database.connections.tenant' => config('database.connections.tenant'),
            'cache.prefix' => config('cache.prefix'),
            'cache.stores.database.connection' => config('cache.stores.database.connection'),
            'cache.stores.database.lock_connection' => config('cache.stores.database.lock_connection'),
            'session.connection' => config('session.connection'),
            'session.cookie' => config('session.cookie'),
            'filesystems.disks.local.root' => config('filesystems.disks.local.root'),
            'filesystems.disks.public.root' => config('filesystems.disks.public.root'),
            'filesystems.disks.public.url' => config('filesystems.disks.public.url'),
            'tenancy.mode' => config('tenancy.mode'),
            'app.url' => config('app.url'),
        ];
    }

    public function current(): ?Tenant
    {
        return $this->current;
    }

    public function initialized(): bool
    {
        return $this->current !== null;
    }

    /**
     * Make $tenant the current tenant. Inactive tenants are refused unless $force is set
     * (provisioning, maintenance commands).
     */
    public function initialize(Tenant $tenant, bool $force = false): void
    {
        if (! $force && ! $tenant->isActive()) {
            throw new RuntimeException("Tenant {$tenant->slug} is not active.");
        }

        if (! $tenant->hasDatabase()) {
            throw new TenantHasNoDatabase($tenant);
        }

        if ($this->current?->id === $tenant->id) {
            return;
        }

        $this->end();
        $this->current = $tenant;

        config(['database.connections.tenant' => $this->adopted !== null && $this->adopted['id'] === $tenant->id
            ? $this->adopted['connection']
            : $this->connectionFor($tenant)]);
        DB::purge('tenant');
        DB::setDefaultConnection('tenant');

        $this->applyContext($tenant);
    }

    /**
     * Tests only: treat the already configured test database as $tenant's database.
     */
    public function adopt(Tenant $tenant): void
    {
        if (! $this->app->runningUnitTests()) {
            throw new RuntimeException('Tenants can only be adopted in tests.');
        }

        $this->current = $tenant;
        $this->adopted = ['id' => $tenant->id, 'connection' => (array) config('database.connections.tenant')];
        $this->applyContext($tenant);
    }

    /**
     * Leave the current tenant and restore the tenant-less state.
     */
    public function end(): void
    {
        if ($this->current === null) {
            return;
        }

        $this->current = null;
        config($this->baseline);
        DB::purge('tenant');
        Context::forget('tenant');
        URL::forceRootUrl(null);

        if ($this->central) {
            $this->applyCentralConfig();
        }

        $this->resetServices();
    }

    /**
     * Run $callback inside $tenant, then return to where we were.
     *
     * @template TReturn
     *
     * @param  callable(Tenant): TReturn  $callback
     * @return TReturn
     */
    public function run(Tenant $tenant, callable $callback, bool $force = false): mixed
    {
        $previous = $this->current;

        $this->initialize($tenant, $force);

        try {
            return $callback($tenant);
        } finally {
            if ($previous !== null) {
                $this->initialize($previous, true);
            } else {
                $this->end();
            }
        }
    }

    /**
     * The platform console's own context: sessions and cache in the central database.
     */
    public function useCentralContext(): void
    {
        $this->end();
        $this->central = true;
        $this->applyCentralConfig();
        $this->resetServices();
    }

    private function applyCentralConfig(): void
    {
        config([
            // "central" is a database connection; Redis sessions keep their own one and are
            // separated by the cache prefix below.
            'session.connection' => config('session.driver') === 'database' ? 'central' : $this->baseline['session.connection'],
            'session.cookie' => 'acmsaas_platform_session',
            'cache.stores.database.connection' => 'central',
            'cache.stores.database.lock_connection' => 'central',
            'cache.prefix' => $this->baseline['cache.prefix'].'central_',
        ]);
    }

    /**
     * Connection settings for a tenant's database.
     *
     * @return array<string, mixed>
     */
    public function connectionFor(Tenant $tenant): array
    {
        /** @var array<string, mixed> $template */
        $template = $this->baseline['database.connections.tenant'];

        if ($tenant->database === null) {
            throw new TenantHasNoDatabase($tenant);
        }

        if (config('multitenancy.database.driver') === 'sqlite') {
            return [
                'driver' => 'sqlite',
                'database' => TenantDatabase::sqlitePath($tenant->database),
                'prefix' => '',
                'foreign_key_constraints' => true,
            ];
        }

        $central = (array) config('database.connections.central');

        return [
            ...$template,
            'driver' => 'mysql',
            // Tenants moved to another server have their own host; the rest share the central one.
            'host' => $tenant->db_host ?? $template['host'] ?? $central['host'] ?? null,
            'database' => $tenant->database,
            'username' => $tenant->db_username ?? $central['username'] ?? null,
            'password' => $tenant->db_username !== null ? $tenant->db_password : ($central['password'] ?? null),
        ];
    }

    private function applyContext(Tenant $tenant): void
    {
        $root = rtrim((string) config('multitenancy.storage_root'), '/\\').DIRECTORY_SEPARATOR.$tenant->id;
        $baseUrl = $this->app->runningInConsole() || ! $this->app->bound('request')
            ? $tenant->url()
            : request()->getSchemeAndHttpHost();

        config([
            'cache.prefix' => $this->baseline['cache.prefix'].'t_'.$tenant->id.'_',
            'cache.stores.database.connection' => $this->baseline['cache.stores.database.connection'],
            'cache.stores.database.lock_connection' => $this->baseline['cache.stores.database.lock_connection'],
            'session.connection' => $this->baseline['session.connection'],
            'session.cookie' => 'acmsaas_'.Str::replace('-', '_', $tenant->slug).'_session',
            'filesystems.disks.local.root' => $root.DIRECTORY_SEPARATOR.'private',
            'filesystems.disks.public.root' => $root.DIRECTORY_SEPARATOR.'public',
            'filesystems.disks.public.url' => rtrim($baseUrl, '/').'/files',
            'tenancy.mode' => $tenant->branches_mode === 'multi' ? 'multi' : 'single',
        ]);

        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            // Links in notifications and emails sent from jobs and commands point at the tenant.
            config(['app.url' => $tenant->url()]);
            URL::forceRootUrl($tenant->url());
        }

        Context::add('tenant', $tenant->id);
        $this->resetServices();
    }

    /**
     * Drop every service built for the previous tenant. Long-running processes (queue
     * workers, tenants:run, Octane workers) switch tenants many times, and anything left
     * behind would read or write the previous tenant's data.
     */
    private function resetServices(): void
    {
        Cache::forgetDriver(array_keys((array) config('cache.stores')));
        // The default store is also a container singleton (injected as the Cache contract,
        // e.g. into SettingsService); it still holds the old tenant's prefix and connection.
        $this->app->forgetInstance('cache.store');
        Storage::forgetDisk(['local', 'public']);

        if ($this->app->resolved(RateLimiter::class)) {
            $this->app->make(RateLimiter::class)->useCache(Cache::driver(config('cache.limiter')));
        }

        $this->app->forgetScopedInstances();
    }

    /**
     * The session manager, its driver and StartSession remember the config (cookie name,
     * database) they were built with, and an Octane worker keeps them between requests.
     * Called once per web request, after the context is chosen and before the session
     * starts: when the cookie differs (another tenant, or the console), rebuild them from
     * the current config, and hand the new store to the redirector, which keeps the store
     * it was created with and is where validation errors and old input are flashed. Never
     * mid-request, which would drop the request's own session.
     */
    public function refreshSessionDriver(): void
    {
        if (! $this->app->resolved('session')) {
            return;
        }

        $cookie = (string) config('session.cookie');
        $stale = collect($this->app->make('session')->getDrivers())
            ->contains(fn (Store $store): bool => $store->getName() !== $cookie);

        if (! $stale) {
            return;
        }

        $this->app->forgetInstance('session');
        $this->app->forgetInstance('session.store');
        $this->app->forgetInstance(StartSession::class);
        Facade::clearResolvedInstance('session');

        if ($this->app->resolved('redirect')) {
            $this->app->make('redirect')->setSession($this->app->make('session.store'));
        }

        // Session guards hold a store as well, but none exists yet at this point: tenancy is
        // the first middleware, and Octane forgets guards before every request.
    }
}
