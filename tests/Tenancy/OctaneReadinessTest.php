<?php

use App\Enums\TenantStatus;
use App\Http\Middleware\InitializeTenancyByDomain;
use App\Models\Central\PlatformAdmin;
use App\Models\Central\Tenant;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Multitenancy\TenantManager;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;

/*
 * What production relies on: cached routes, a reverse proxy in front, Redis, and workers
 * that serve one tenant or school after another. Requests in one test share the application,
 * like requests handled by one Octane worker.
 */

afterEach(function () {
    Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);
    app(TenantManager::class)->end();
});

function otherVisitor(): void
{
    app()->forgetInstance('session');
    app()->forgetInstance('session.store');
    app()->forgetInstance(StartSession::class);
    app()->forgetScopedInstances();
    app('auth')->forgetGuards();
    Facade::clearResolvedInstance('session');
    Facade::clearResolvedInstance('auth');
}

/** @return list<string> */
function proxiesFromEnv(string $value): array
{
    $previous = $_SERVER['TRUSTED_PROXIES'] ?? null;
    $_SERVER['TRUSTED_PROXIES'] = $value;

    try {
        return (require config_path('trustedproxy.php'))['proxies'];
    } finally {
        if ($previous === null) {
            unset($_SERVER['TRUSTED_PROXIES']);
        } else {
            $_SERVER['TRUSTED_PROXIES'] = $previous;
        }
    }
}

test('the routes can be cached', function () {
    $routes = Route::getRoutes();
    assert($routes instanceof RouteCollection);

    // Throws when two routes share a name, which is what breaks route:cache.
    expect($routes->compile()['attributes'])->not->toBeEmpty()
        ->and(route('central.login'))->toContain('://acmsaas.test/');
});

test('two-factor setup is enforced, and reachable, on every central domain', function (string $host) {
    $admin = PlatformAdmin::query()->create(['name' => 'New', 'email' => 'new@platform.test', 'password' => 'Platform-Passw0rd!']);

    $this->actingAs($admin, 'platform')->get("http://{$host}/security")->assertOk();
    $this->actingAs($admin, 'platform')->get("http://{$host}/tenants")->assertRedirect(route('central.security.show'));
})->with(['acmsaas.test', 'www.acmsaas.test']);

test('only exact proxy addresses and ranges can be trusted', function () {
    expect(proxiesFromEnv(' 127.0.0.1, 10.0.0.0/8 ,fd00::/8'))->toBe(['127.0.0.1', '10.0.0.0/8', 'fd00::/8'])
        ->and(proxiesFromEnv('*, **, REMOTE_ADDR, proxy.local, 0.0.0.0/0, ::/0, 10.0.0.0/33, 10.0.0.0/x'))->toBe([])
        ->and(proxiesFromEnv(''))->toBe([]);
});

test('a trusted proxy reports the visitor address and https, before tenancy runs', function () {
    config(['trustedproxy.proxies' => ['10.0.0.1']]);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->get('http://testing.acmsaas.test/login', ['X-Forwarded-For' => '203.0.113.7', 'X-Forwarded-Proto' => 'https'])
        ->assertOk()
        ->assertHeader('Strict-Transport-Security');

    expect(request()->ip())->toBe('203.0.113.7');

    // Tenancy reads the scheme (file links), so the proxy must be known before it runs.
    $order = array_flip(app(HttpKernel::class)->getGlobalMiddleware());
    expect($order[TrustProxies::class])->toBeLessThan($order[InitializeTenancyByDomain::class]);
});

test('forwarded headers from anyone else are ignored, also right after a proxied request', function () {
    config(['trustedproxy.proxies' => ['10.0.0.1']]);
    $forged = ['X-Forwarded-For' => '203.0.113.7', 'X-Forwarded-Proto' => 'https'];

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->get('http://testing.acmsaas.test/login', $forged)->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->get('http://testing.acmsaas.test/login', $forged)->assertOk();

    expect(request()->ip())->toBe('198.51.100.9')
        ->and(request()->isSecure())->toBeFalse();
});

test('a forwarded host never chooses the tenant', function () {
    config(['trustedproxy.proxies' => ['10.0.0.1']]);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->get('http://acmsaas.test/login', ['X-Forwarded-Host' => 'testing.acmsaas.test'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('platform/login'));
});

test('the health check on the central domain uses no database', function () {
    app(TenantManager::class)->end();
    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    $this->get('http://acmsaas.test/up')->assertOk()->assertSee('OK');

    expect($queries)->toBe(0);
});

test('with redis, the console has a valid session connection and every context its own keys', function () {
    // Prefixes and connection names only: no Redis server is contacted.
    config(['session.driver' => 'redis', 'cache.default' => 'redis']);
    $manager = app(TenantManager::class);
    $other = Tenant::query()->create(['name' => 'Other', 'slug' => 'other', 'status' => TenantStatus::Active, 'database' => 'acmsaas_t_other']);
    $prefix = fn (): string => Cache::store('redis')->getStore()->getPrefix();

    $manager->useCentralContext();
    $central = $prefix();
    expect(config('session.connection'))->toBeNull()
        ->and($central)->toEndWith('central_');

    $testing = $manager->run($this->tenant, $prefix);
    $second = $manager->run($other, $prefix);

    expect($testing)->toContain($this->tenant->id)
        ->and($second)->toContain($other->id)
        ->and($prefix())->toBe($central);
});

test('a worker that served one school shows nothing of it to the next', function () {
    $this->artisan('rbac:sync');
    [$north, $south] = School::factory()->count(2)->create();
    $admin = User::factory()->create(['school_id' => $north->id]);
    $admin->roles()->attach(Role::query()->whereNull('school_id')->where('slug', 'school-admin')->value('id'), ['created_at' => now()]);
    $plain = User::factory()->create(['school_id' => $south->id]);

    $this->actingAs($admin)->get('http://testing.acmsaas.test/help')->assertOk()->assertInertia(fn ($page) => $page
        ->where('tenant.current.id', $north->id)
        ->where('auth.user.id', $admin->id)
        ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('students.view')));

    otherVisitor();

    $this->actingAs($plain)->get('http://testing.acmsaas.test/help')->assertOk()->assertInertia(fn ($page) => $page
        ->where('tenant.current.id', $south->id)
        ->where('auth.user.id', $plain->id)
        ->where('auth.permissions', []));
});
