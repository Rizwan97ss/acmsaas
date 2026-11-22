<?php

namespace App\Providers;

use App\Models\Central\PlatformAdmin;
use App\Models\Central\Tenant;
use App\Multitenancy\TenantAwareRateLimiter;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantResolver;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * Database-per-tenant plumbing that is not HTTP: one TenantManager for the process,
 * and queued jobs that always run inside the tenant that queued them.
 */
class MultitenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantManager::class);
        $this->app->singleton(TenantResolver::class);
        // extend(), not singleton(): the framework's deferred cache provider would replace a
        // plain binding the first time the limiter is resolved. Named limiters are only
        // registered after this runs, so nothing is lost by building a fresh one.
        $this->app->extend(RateLimiter::class, fn (RateLimiter $limiter, Application $app): TenantAwareRateLimiter => new TenantAwareRateLimiter(
            $app->make('cache')->driver($app->make('config')->get('cache.limiter')),
        ));
    }

    public function boot(): void
    {
        // Platform admins: central database, their own guard ("platform") and provider.
        Auth::provider('platform-admins', fn (Application $app): EloquentUserProvider => new EloquentUserProvider($app->make(Hasher::class), PlatformAdmin::class));

        // Commands, the scheduler and queue workers start outside any tenant, with their
        // cache and locks in the central database. tenants:run and queued jobs then
        // enter one tenant at a time.
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            $this->app->make(TenantManager::class)->useCentralContext();
        }

        // Every queued job records the tenant it was queued in.
        Queue::createPayloadUsing(function (): array {
            $tenant = $this->app->make(TenantManager::class)->current();

            return $tenant === null ? [] : ['tenant_id' => $tenant->id];
        });

        // ...and the worker switches into that tenant before running it.
        Event::listen(JobProcessing::class, function (JobProcessing $event): void {
            if ($event->connectionName === 'sync') {
                return;
            }

            $manager = $this->app->make(TenantManager::class);
            $tenantId = $event->job->payload()['tenant_id'] ?? null;

            if (! is_string($tenantId)) {
                $manager->end();

                return;
            }

            $tenant = Tenant::query()->whereKey($tenantId)->first();

            if ($tenant === null || ! $tenant->isActive()) {
                throw new RuntimeException("Job skipped: tenant {$tenantId} is missing or not active.");
            }

            $manager->initialize($tenant);
        });

        // Leave the tenant after each job so nothing carries over to the next one.
        Event::listen([JobProcessed::class, JobFailed::class, JobExceptionOccurred::class], function (JobProcessed|JobFailed|JobExceptionOccurred $event): void {
            if ($event->connectionName !== 'sync') {
                $this->app->make(TenantManager::class)->end();
            }
        });
    }
}
