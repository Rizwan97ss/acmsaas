<?php

use App\Enums\SettingScope;
use App\Enums\TenantStatus;
use App\Models\Central\BillingInvoice;
use App\Models\Central\BillingPayment;
use App\Models\Central\Domain;
use App\Models\Central\Plan;
use App\Models\Central\PlanFeature;
use App\Models\Central\PlatformAdmin;
use App\Models\Central\PlatformAuditLog;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Models\Central\TenantFeatureOverride;
use App\Models\Central\TenantUsageSnapshot;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Multitenancy\TenantHasNoDatabase;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantProvisioner;
use App\Multitenancy\TenantResolver;
use App\Services\Central\DomainService;
use App\Services\Settings\SettingsService;
use App\Services\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

afterEach(function () {
    app(TenantManager::class)->end();
});

test('a tenant without a database cannot be entered or reached', function () {
    $tenant = Tenant::factory()->create(['slug' => 'applicant', 'database' => null, 'status' => TenantStatus::Active]);
    $tenant->domains()->create(['domain' => 'applicant.acmsaas.test', 'is_primary' => true]);
    $manager = app(TenantManager::class);

    expect(fn () => $manager->run($tenant, fn () => null))->toThrow(TenantHasNoDatabase::class)
        ->and(fn () => $manager->run($tenant, fn () => null, force: true))->toThrow(TenantHasNoDatabase::class)
        ->and($manager->current()?->slug)->toBe('testing');
    $this->get('http://applicant.acmsaas.test/login')->assertNotFound();
    $this->artisan('tenants:db-audit')->doesntExpectOutputToContain('applicant')->run();
});

test('a tenant on its own database server is connected to there, the rest to the shared one', function () {
    config(['multitenancy.database.driver' => 'mysql', 'database.connections.central.host' => 'shared.internal']);
    $manager = app(TenantManager::class);
    $tenant = Tenant::factory()->create();

    expect($manager->connectionFor($tenant)['host'])->toBe('shared.internal');
    $tenant->forceFill(['db_host' => 'db2.internal'])->save();
    expect($manager->connectionFor($tenant)['host'])->toBe('db2.internal');
});

test('only verified domains lead to a tenant', function () {
    $domain = $this->tenant->domains()->create(['domain' => 'School.Example.COM.', 'is_primary' => false]);
    $resolver = app(TenantResolver::class);

    expect($domain->domain)->toBe('school.example.com')
        ->and($domain->verified_at)->toBeNull()
        ->and($resolver->findByHost('school.example.com'))->toBeNull()
        ->and($this->tenant->domains()->create(['domain' => 'second.acmsaas.test'])->verified_at)->not->toBeNull();

    $domain->forceFill(['verified_at' => now()])->save();
    expect($resolver->findByHost('SCHOOL.example.com')?->is($this->tenant))->toBeTrue();
});

test('a tenant always has exactly one primary domain, and never an unverified one', function () {
    $service = app(DomainService::class);
    $custom = $service->addVerified($this->tenant, 'school.example.com');
    $service->makePrimary($custom);
    $service->makePrimary($custom);

    expect(Domain::query()->where('tenant_id', $this->tenant->id)->where('is_primary', true)->pluck('domain')->all())->toBe(['school.example.com']);

    $unverified = $this->tenant->domains()->create(['domain' => 'other.example.com', 'is_primary' => false]);
    expect(fn () => $service->makePrimary($unverified))->toThrow(ValidationException::class)
        ->and(Domain::query()->where('tenant_id', $this->tenant->id)->where('is_primary', true)->count())->toBe(1);
});

test('a deactivated platform admin cannot sign in, and loses an open session', function () {
    [$admin] = platformAdminWithTwoFactor();
    $this->actingAs($admin, 'platform')->get('http://acmsaas.test/tenants')->assertOk();
    $admin->forceFill(['is_active' => false])->save();

    $this->get('http://acmsaas.test/tenants')->assertRedirect('http://acmsaas.test/login');
    $this->assertGuest('platform');
    $this->post('http://acmsaas.test/login', ['email' => $admin->email, 'password' => PLATFORM_PASSWORD])->assertSessionHasErrors('email');
    expect(PlatformAuditLog::query()->where('event', 'platform.login_refused')->sole())
        ->target_type->toBe('platform_admin')
        ->target_id->toBe((string) $admin->id);
});

test('a deleted platform admin cannot sign in, and can be brought back from the server', function () {
    [$admin] = platformAdminWithTwoFactor();
    $admin->delete();

    $this->post('http://acmsaas.test/login', ['email' => $admin->email, 'password' => PLATFORM_PASSWORD])->assertSessionHasErrors('email');
    expect(PlatformAdmin::query()->count())->toBe(0);
});

test('the billing tables hold a subscription, its bills and what was used', function () {
    $tenant = Tenant::factory()->create(['name' => 'Alpha']);
    $plan = Plan::factory()->has(PlanFeature::factory()->state(['feature' => 'students', 'limit_value' => 500]), 'features')->create();
    TenantFeatureOverride::factory()->create(['tenant_id' => $tenant->id, 'feature' => 'students', 'limit_value' => 800]);
    $subscription = Subscription::factory()->create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id]);
    $invoice = BillingInvoice::factory()->create(['tenant_id' => $tenant->id, 'tenant_name' => 'Alpha', 'subscription_id' => $subscription->id]);
    BillingPayment::factory()->create(['billing_invoice_id' => $invoice->id]);
    TenantUsageSnapshot::factory()->create(['tenant_id' => $tenant->id]);

    expect($plan->features->sole()->limit_value)->toBe(500)
        ->and($subscription->invoices->sole()->payments->sole()->tenant_id)->toBe($tenant->id);

    // Money records survive the tenant.
    $tenant->forceDelete();
    expect($invoice->fresh())->tenant_id->toBeNull()->tenant_name->toBe('Alpha')
        ->and(Subscription::query()->count())->toBe(0);
});

test('the database audit passes clean data and names each kind of problem', function () {
    expect(Artisan::call('tenants:db-audit', ['--tenant' => ['testing']]))->toBe(0);

    [$one, $two] = School::factory()->count(2)->create();
    $setup = teachingSchool();
    $orphan = User::factory()->forSchool($one)->create();
    DB::table('users')->where('id', $orphan->id)->update(['school_id' => null]);
    Guardian::factory()->create(['school_id' => $one->id, 'email' => 'same@example.com']);
    Guardian::factory()->create(['school_id' => $two->id, 'email' => 'same@example.com']);
    DB::table('enrollments')->where('student_id', $setup['student']->id)->update(['school_id' => $one->id]);

    expect(Artisan::call('tenants:db-audit', ['--tenant' => ['testing']]))->toBe(1);
    expect(Artisan::output())->toContain((string) $orphan->id)
        ->toContain('enrollments.student_id')
        ->toContain('same email')
        ->not->toContain('same@example.com');
    expect(DB::table('users')->where('id', $orphan->id)->value('is_active'))->toBeTruthy();
});

test('a worker that served one tenant and school shows nothing of it to the next', function () {
    $manager = app(TenantManager::class);
    $alpha = provisionTenant('alpha');
    $beta = provisionTenant('beta');
    $prepare = fn (string $currency, array $permissions) => function () use ($currency, $permissions): int {
        $school = School::query()->firstOrFail();
        app(SettingsService::class)->put(SettingScope::School, $school->id, ['localization.currency' => $currency]);
        Student::factory()->create(['school_id' => $school->id]);

        return userWithPermissions($permissions, $school)->id;
    };
    $users = [
        'alpha' => $manager->run($alpha, $prepare('INR', ['students.view', 'invoices.view'])),
        'beta' => $manager->run($beta, $prepare('EUR', ['events.view'])),
    ];

    foreach (['alpha', 'beta', 'alpha'] as $slug) {
        newBrowser();
        app()->forgetScopedInstances();
        $user = $manager->run($slug === 'alpha' ? $alpha : $beta, fn () => User::query()->findOrFail($users[$slug]));

        $this->actingAs($user)->get(hostOf($slug).'/help')->assertOk()->assertInertia(fn ($page) => $page
            ->where('tenant.current.name', ucfirst($slug).' Academy')
            ->where('preferences.currency', $slug === 'alpha' ? 'INR' : 'EUR')
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->sort()->values()->all() === ($slug === 'alpha' ? ['invoices.view', 'students.view'] : ['events.view'])));
    }

    app()->forgetScopedInstances();
    expect(app(CurrentSchool::class)->id())->toBeNull();
    $manager->end();
    foreach ([$alpha, $beta] as $tenant) {
        app(TenantProvisioner::class)->delete($tenant);
    }
});
