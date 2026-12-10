<?php

use App\Enums\SettingScope;
use App\Enums\TenantStatus;
use App\Models\Central\Tenant;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Multitenancy\TenantDatabase;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantProvisioner;
use App\Services\Settings\SettingsService;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\RecordTenantCommand;
use Tests\Fixtures\RecordTenantJob;

const OWNER_PASSWORD = 'Secret-Passw0rd!';

/**
 * Provision a real tenant (its own SQLite database file) through the same code the
 * platform console uses.
 */
function provisionTenant(string $slug): Tenant
{
    return app(TenantProvisioner::class)->create([
        'name' => ucfirst($slug).' Academy',
        'slug' => $slug,
        'owner_name' => ucfirst($slug).' Owner',
        'owner_email' => "owner@{$slug}.test",
        'owner_password' => OWNER_PASSWORD,
    ]);
}

function hostOf(string $slug): string
{
    return "http://{$slug}.acmsaas.test";
}

/**
 * Tests share one in-memory session store and auth manager across requests. A real
 * browser sends each host only its own (host-only) cookies, so start afresh when a
 * test moves to another host.
 */
function newBrowser(): void
{
    app()->forgetInstance('session');
    app()->forgetInstance('session.store');
    app()->forgetInstance(StartSession::class);
    app('auth')->forgetGuards();
    Facade::clearResolvedInstance('session');
    Facade::clearResolvedInstance('auth');
}

afterEach(function () {
    $manager = app(TenantManager::class);

    foreach (Tenant::query()->where('slug', '!=', 'testing')->get() as $tenant) {
        app(TenantProvisioner::class)->delete($tenant);
    }

    $manager->end();
});

test('each tenant gets its own database with the full schema, roles and an owner account', function () {
    $alpha = provisionTenant('alpha');

    expect($alpha->status)->toBe(TenantStatus::Active)
        ->and(File::exists(TenantDatabase::sqlitePath($alpha->database)))->toBeTrue()
        ->and($alpha->domains()->value('domain'))->toBe('alpha.acmsaas.test');

    app(TenantManager::class)->run($alpha, function () {
        $owner = User::query()->sole();

        expect(Schema::hasTable('students'))->toBeTrue()
            ->and(Schema::hasTable('online_exams'))->toBeTrue()
            ->and($owner->email)->toBe('owner@alpha.test')
            ->and($owner->isSuperAdmin())->toBeTrue()
            ->and(School::query()->value('name'))->toBe('Alpha Academy');
    });
});

test('records created in one tenant never appear in another', function () {
    $alpha = provisionTenant('alpha');
    $beta = provisionTenant('beta');
    $manager = app(TenantManager::class);

    $manager->run($alpha, function () {
        $school = School::query()->firstOrFail();
        Student::factory()->count(3)->create(['school_id' => $school->id]);
    });

    expect($manager->run($alpha, fn () => Student::query()->withoutGlobalScopes()->count()))->toBe(3)
        ->and($manager->run($beta, fn () => Student::query()->withoutGlobalScopes()->count()))->toBe(0)
        ->and($manager->run($beta, fn () => User::query()->pluck('email')->all()))->toBe(['owner@beta.test']);
});

test('an account of one tenant cannot sign in on another', function () {
    provisionTenant('alpha');
    provisionTenant('beta');

    $this->post(hostOf('beta').'/login', ['email' => 'owner@alpha.test', 'password' => OWNER_PASSWORD])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
    newBrowser();

    $this->post(hostOf('alpha').'/login', ['email' => 'owner@alpha.test', 'password' => OWNER_PASSWORD])
        ->assertRedirect();
    $this->assertAuthenticated();
});

test('a session that belongs to one tenant is thrown away by another', function () {
    // One session store shared by every tenant (as a single Redis server would be).
    $files = storage_path('framework/testing/shared-sessions-'.getmypid());
    File::ensureDirectoryExists($files);
    config(['session.driver' => 'file', 'session.files' => $files]);

    $alpha = provisionTenant('alpha');
    provisionTenant('beta');

    $login = $this->post(hostOf('alpha').'/login', ['email' => 'owner@alpha.test', 'password' => OWNER_PASSWORD]);
    $sessionId = (string) $login->getCookie('acmsaas_alpha_session')?->getValue();
    expect($sessionId)->not->toBe('')
        ->and(session()->get('multitenancy.tenant'))->toBe($alpha->id);

    // A new request starts with no guards (as in production, and Octane forgets them).
    app('auth')->forgetGuards();

    // The same session id presented to beta (as if the session store were shared).
    $this->withCookie('acmsaas_beta_session', $sessionId)
        ->get(hostOf('beta').'/dashboard')
        ->assertRedirect();

    $this->assertGuest();
    // Beta found alpha's session in the shared store and invalidated it.
    expect(File::exists("{$files}/{$sessionId}"))->toBeFalse();
    File::deleteDirectory($files);
});

test('an API token issued by one tenant is refused by another, even where token ids collide', function () {
    $alpha = provisionTenant('alpha');
    $beta = provisionTenant('beta');
    $manager = app(TenantManager::class);

    $alphaToken = $manager->run($alpha, fn () => User::query()->sole()->createToken('sync', ['*'], now()->addDay()));
    $betaToken = $manager->run($beta, fn () => User::query()->sole()->createToken('sync', ['*'], now()->addDay()));
    expect($alphaToken->accessToken->id)->toBe($betaToken->accessToken->id);

    $this->getJson(hostOf('alpha').'/api/v1/me', ['Authorization' => 'Bearer '.$alphaToken->plainTextToken])
        ->assertOk()->assertJsonPath('data.email', 'owner@alpha.test');
    app('auth')->forgetGuards();

    $this->getJson(hostOf('beta').'/api/v1/me', ['Authorization' => 'Bearer '.$alphaToken->plainTextToken])->assertUnauthorized();
});

test('tenant accounts cannot use the platform console and platform admins cannot use a tenant', function () {
    provisionTenant('alpha');
    [$admin] = platformAdminWithTwoFactor();

    $this->post('http://acmsaas.test/login', ['email' => 'owner@alpha.test', 'password' => OWNER_PASSWORD])->assertSessionHasErrors('email');
    $this->assertGuest('platform');
    newBrowser();

    $this->post(hostOf('alpha').'/login', ['email' => $admin->email, 'password' => 'Platform-Passw0rd!'])->assertRedirect();
    $this->assertGuest();
    newBrowser();

    $this->actingAs($admin, 'platform')->get(hostOf('alpha').'/dashboard')->assertRedirect(hostOf('alpha').'/login');
});

test('the console answers on the base domain and its www, and tenants live exactly one level below it', function () {
    $alpha = provisionTenant('alpha');

    expect($alpha->domains()->value('domain'))->toBe('alpha.acmsaas.test')
        ->and($alpha->url())->toEndWith('://alpha.acmsaas.test');

    $this->get('http://www.acmsaas.test/login')->assertOk()->assertInertia(fn ($page) => $page->component('platform/login'));
    newBrowser();

    // Nothing below a tenant's subdomain is a tenant, and "www" can never be one.
    $this->get('http://portal.alpha.acmsaas.test/login')->assertNotFound();
    $this->get('http://www.alpha.acmsaas.test/login')->assertNotFound();
    [$admin] = platformAdminWithTwoFactor();
    $this->actingAs($admin, 'platform')->post('http://acmsaas.test/tenants', [
        'name' => 'WWW', 'slug' => 'www', 'branches_mode' => 'single', 'owner_name' => 'X', 'owner_email' => 'x@www.test',
        'owner_password' => OWNER_PASSWORD, 'owner_password_confirmation' => OWNER_PASSWORD,
    ])->assertRedirect();
    expect(Tenant::query()->where('slug', 'www')->exists())->toBeFalse();
});

test('a custom domain can never sit inside, or above, another tenant\'s domain', function () {
    $alpha = provisionTenant('alpha');
    $beta = provisionTenant('beta');
    [$admin] = platformAdminWithTwoFactor();

    $this->actingAs($admin, 'platform')->post("http://acmsaas.test/tenants/{$alpha->id}/domains", ['domain' => 'alnoor.edu'])->assertSessionHasNoErrors();

    $this->actingAs($admin, 'platform')->post("http://acmsaas.test/tenants/{$beta->id}/domains", ['domain' => 'portal.alnoor.edu'])->assertSessionHasErrors('domain');
    $this->actingAs($admin, 'platform')->post("http://acmsaas.test/tenants/{$beta->id}/domains", ['domain' => 'x.alpha.acmsaas.test'])->assertSessionHasErrors('domain');
    $this->actingAs($admin, 'platform')->post("http://acmsaas.test/tenants/{$alpha->id}/domains", ['domain' => 'portal.alnoor.edu'])->assertSessionHasNoErrors();
    $this->actingAs($admin, 'platform')->post("http://acmsaas.test/tenants/{$beta->id}/domains", ['domain' => 'beta-school.org'])->assertSessionHasNoErrors();

    expect($beta->domains()->pluck('domain')->sort()->values()->all())->toBe(['beta-school.org', 'beta.acmsaas.test']);
});

test('unknown hosts, the platform domain and suspended tenants cannot reach the school app', function () {
    $alpha = provisionTenant('alpha');

    $this->get(hostOf('nobody').'/login')->assertNotFound();
    $this->get('http://acmsaas.test/login')->assertOk()->assertInertia(fn ($page) => $page->component('platform/login'));
    $this->get('http://acmsaas.test/dashboard')->assertNotFound();
    $this->get('http://acmsaas.test/people/students')->assertNotFound();
    $this->getJson('http://acmsaas.test/api/v1/students')->assertNotFound();

    $alpha->forceFill(['status' => TenantStatus::Suspended])->save();
    $this->get(hostOf('alpha').'/login')->assertForbidden();
});

test('login throttling counts in the console and each tenant separately, in their own databases', function () {
    config(['cache.limiter' => 'database']);
    $manager = app(TenantManager::class);
    $alpha = provisionTenant('alpha');

    // The limiter is built while the app boots, before the host picks a context.
    app(RateLimiter::class);
    $manager->end();
    $manager->useCentralContext();
    RateLimiter::hit('login|203.0.113.5');

    $alphaAttempts = $manager->run($alpha, function (): int {
        RateLimiter::hit('login|203.0.113.5');
        RateLimiter::hit('login|203.0.113.5');

        return RateLimiter::attempts('login|203.0.113.5');
    });

    expect(RateLimiter::attempts('login|203.0.113.5'))->toBe(1)
        ->and($alphaAttempts)->toBe(2)
        ->and(DB::connection('central')->table('cache')->where('key', 'like', '%central_%')->exists())->toBeTrue()
        ->and($manager->run($alpha, fn (): bool => DB::table('cache')->where('key', 'like', '%t_'.$alpha->id.'_%')->exists()))->toBeTrue();
});

test('each tenant has its own files', function () {
    $alpha = provisionTenant('alpha');
    provisionTenant('beta');

    app(TenantManager::class)->run($alpha, fn () => Storage::disk('public')->put('schools/logos/crest.png', 'alpha-logo'));

    $this->get(hostOf('alpha').'/files/schools/logos/crest.png')->assertOk();
    newBrowser();
    $this->get(hostOf('beta').'/files/schools/logos/crest.png')->assertNotFound();
    newBrowser();
    $this->get(hostOf('alpha').'/files/..%2F..%2F.env')->assertNotFound();
});

test('queued jobs run inside the tenant that queued them', function () {
    config(['queue.default' => 'database']);
    $alpha = provisionTenant('alpha');
    $manager = app(TenantManager::class);
    RecordTenantJob::$seen = null;

    $manager->run($alpha, function (): void {
        RecordTenantJob::dispatch();
    });
    $manager->end();

    $payload = json_decode((string) DB::connection('central')->table('jobs')->where('payload', 'like', '%RecordTenantJob%')->value('payload'), true);
    expect($payload['tenant_id'])->toBe($alpha->id);

    DB::connection('central')->table('jobs')->where('payload', 'not like', '%RecordTenantJob%')->delete();
    Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--stop-when-empty' => true]);

    expect(RecordTenantJob::$seen)->toBe(['tenant' => 'alpha', 'users' => 1])
        ->and($manager->initialized())->toBeFalse();
});

test('tenants:run runs a command once in every active tenant', function () {
    provisionTenant('alpha');
    $beta = provisionTenant('beta');
    $beta->forceFill(['status' => TenantStatus::Suspended])->save();

    RecordTenantCommand::$visited = [];
    app(Kernel::class)->registerCommand(new RecordTenantCommand);

    expect(Artisan::call('tenants:run', ['artisan' => 'test:record-tenant']))->toBe(0)
        ->and(RecordTenantCommand::$visited)->toBe(['alpha', 'testing'])
        ->and(app(TenantManager::class)->current()?->slug)->toBe('testing');
});

test('only platform admins reach the console, which creates and deletes tenants', function () {
    [, $secret] = platformAdminWithTwoFactor();

    $this->get('http://acmsaas.test/tenants')->assertRedirect('http://acmsaas.test/login');
    $this->get(hostOf('testing').'/tenants')->assertNotFound();

    $this->post('http://acmsaas.test/login', ['email' => 'root@platform.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->post('http://acmsaas.test/login', ['email' => 'root@platform.test', 'password' => 'Platform-Passw0rd!'])
        ->assertRedirect('http://acmsaas.test/two-factor-challenge');
    $this->post('http://acmsaas.test/two-factor-challenge', ['code' => totp($secret)])
        ->assertRedirect('http://acmsaas.test/tenants');

    $this->post('http://acmsaas.test/tenants', [
        'name' => 'Gamma School', 'slug' => 'gamma', 'branches_mode' => 'multi',
        'owner_name' => 'Gamma Owner', 'owner_email' => 'owner@gamma.test',
        'owner_password' => OWNER_PASSWORD, 'owner_password_confirmation' => OWNER_PASSWORD,
    ])->assertSessionHasNoErrors();

    $gamma = Tenant::query()->where('slug', 'gamma')->sole();
    expect($gamma->isActive())->toBeTrue()->and($gamma->branches_mode)->toBe('multi');

    $this->post("http://acmsaas.test/tenants/{$gamma->id}/suspend")->assertSessionHasNoErrors();
    expect($gamma->refresh()->status)->toBe(TenantStatus::Suspended);

    $this->delete("http://acmsaas.test/tenants/{$gamma->id}", ['confirm' => 'wrong'])->assertSessionHasErrors('confirm');
    $this->delete("http://acmsaas.test/tenants/{$gamma->id}", ['confirm' => 'gamma', 'password' => 'Platform-Passw0rd!'])->assertRedirect();

    expect(Tenant::query()->where('slug', 'gamma')->exists())->toBeFalse()
        ->and(File::exists(TenantDatabase::sqlitePath($gamma->database)))->toBeFalse()
        ->and(DB::connection('central')->table('platform_audit_logs')->where('event', 'tenant.deleted')->exists())->toBeTrue();
});

test('reserved, duplicate and malformed addresses are refused, and custom domains cannot sit under the platform domain', function () {
    [$admin] = platformAdminWithTwoFactor();
    $base = ['name' => 'X', 'branches_mode' => 'single', 'owner_name' => 'O', 'owner_email' => 'o@x.test', 'owner_password' => OWNER_PASSWORD, 'owner_password_confirmation' => OWNER_PASSWORD];

    foreach (['admin', 'testing', 'Bad Slug', '1abc', 'a--b', 'x'] as $slug) {
        $this->actingAs($admin, 'platform')->post('http://acmsaas.test/tenants', [...$base, 'slug' => $slug])->assertSessionHasErrors('slug');
    }

    $this->actingAs($admin, 'platform')->post('http://acmsaas.test/tenants', [...$base, 'slug' => 'weak', 'owner_password' => 'short', 'owner_password_confirmation' => 'short'])
        ->assertSessionHasErrors('owner_password');

    $this->actingAs($admin, 'platform')->post("http://acmsaas.test/tenants/{$this->tenant->id}/domains", ['domain' => 'evil.acmsaas.test'])->assertSessionHasErrors('domain');
    $this->actingAs($admin, 'platform')->post("http://acmsaas.test/tenants/{$this->tenant->id}/domains", ['domain' => 'erp.testing-school.edu'])->assertSessionHasNoErrors();
    newBrowser();
    $this->get('http://erp.testing-school.edu/login')->assertOk();
});

test('cached settings never leak between tenants in one long-running process', function () {
    // Queue workers, tenants:run and Octane workers resolve services once and then switch
    // tenants many times. Each tenant has school #1 and global settings, so cache keys repeat.
    $alpha = provisionTenant('alpha');
    $beta = provisionTenant('beta');
    $manager = app(TenantManager::class);

    $manager->run($alpha, function (): void {
        app(SettingsService::class)->put(SettingScope::Global, 0, ['branding.app_name' => 'Alpha Portal']);
        app(CacheRepository::class)->put('probe', 'alpha');
        expect(app(SettingsService::class)->get('branding.app_name'))->toBe('Alpha Portal');
    });

    $manager->run($beta, function (): void {
        expect(app(CacheRepository::class)->get('probe'))->toBeNull()
            ->and(app(SettingsService::class)->get('branding.app_name'))->not->toBe('Alpha Portal');
    });
});

test('each request gets the session of its own host, as a long-running Octane worker needs', function () {
    provisionTenant('alpha');

    // The previous request on this worker was the platform console…
    $this->get('http://acmsaas.test/login')->assertCookie('acmsaas_platform_session');

    // …the next one is a school sign-in: its own session cookie, never the console's.
    $this->post(hostOf('alpha').'/login', ['email' => 'owner@alpha.test', 'password' => OWNER_PASSWORD])
        ->assertCookie('acmsaas_alpha_session')
        ->assertCookieMissing('acmsaas_platform_session');
});
