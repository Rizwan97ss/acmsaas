<?php

use App\Models\Central\PlatformAdmin;
use App\Models\Central\Tenant;
use App\Multitenancy\TenantDatabase;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

const PLATFORM_PASSWORD = 'Platform-Passw0rd!';

/**
 * A platform admin with a confirmed authenticator app. Returns the admin and the raw
 * TOTP secret so the test can work out valid codes.
 *
 * @return array{0: PlatformAdmin, 1: string}
 */
function platformAdminWithTwoFactor(string $email = 'root@platform.test'): array
{
    $secret = app(Google2FA::class)->generateSecretKey();
    $admin = PlatformAdmin::query()->create(['name' => 'Root', 'email' => $email, 'password' => PLATFORM_PASSWORD]);
    $admin->forceFill([
        'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
        'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt((string) json_encode(['recovery-one-1111', 'recovery-two-2222'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return [$admin, $secret];
}

function totp(string $secret): string
{
    return app(Google2FA::class)->getCurrentOtp($secret);
}

afterEach(function () {
    foreach (Tenant::query()->where('slug', '!=', 'testing')->get() as $tenant) {
        app(TenantProvisioner::class)->delete($tenant);
    }

    app(TenantManager::class)->end();
});

test('a platform admin with an authenticator app is not signed in by the password alone', function () {
    [$admin, $secret] = platformAdminWithTwoFactor();

    $this->post('http://acmsaas.test/login', ['email' => 'root@platform.test', 'password' => PLATFORM_PASSWORD])
        ->assertRedirect('http://acmsaas.test/two-factor-challenge');
    $this->assertGuest('platform');
    $this->get('http://acmsaas.test/tenants')->assertRedirect('http://acmsaas.test/login');

    $this->post('http://acmsaas.test/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->assertGuest('platform');

    $this->post('http://acmsaas.test/two-factor-challenge', ['code' => totp($secret)])
        ->assertRedirect('http://acmsaas.test/tenants');
    $this->assertAuthenticatedAs($admin, 'platform');
    $this->get('http://acmsaas.test/tenants')->assertOk();

    expect(DB::connection('central')->table('platform_audit_logs')->where('event', 'platform.two_factor_failed')->count())->toBe(1)
        ->and(DB::connection('central')->table('platform_audit_logs')->where('event', 'platform.login')->count())->toBe(1);
});

test('the code step cannot be reached without the password step, and expires', function () {
    [, $secret] = platformAdminWithTwoFactor();

    $this->get('http://acmsaas.test/two-factor-challenge')->assertRedirect('http://acmsaas.test/login');
    $this->post('http://acmsaas.test/two-factor-challenge', ['code' => totp($secret)])->assertRedirect('http://acmsaas.test/login');
    $this->assertGuest('platform');

    $this->post('http://acmsaas.test/login', ['email' => 'root@platform.test', 'password' => PLATFORM_PASSWORD]);
    $this->travel(6)->minutes();
    $this->post('http://acmsaas.test/two-factor-challenge', ['code' => totp($secret)])->assertRedirect('http://acmsaas.test/login');
    $this->assertGuest('platform');
});

test('too many wrong codes send the admin back to the password step', function () {
    [, $secret] = platformAdminWithTwoFactor();
    $this->post('http://acmsaas.test/login', ['email' => 'root@platform.test', 'password' => PLATFORM_PASSWORD]);

    for ($i = 0; $i < 4; $i++) {
        $this->post('http://acmsaas.test/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
    }

    // The throttle allows 5 a minute; the fifth wrong code ends the pending sign-in.
    $this->post('http://acmsaas.test/two-factor-challenge', ['code' => '000000'])->assertRedirect('http://acmsaas.test/login');
    $this->travel(2)->minutes();
    $this->post('http://acmsaas.test/two-factor-challenge', ['code' => totp($secret)])->assertRedirect('http://acmsaas.test/login');
    $this->assertGuest('platform');
});

test('a recovery code signs in once and is then used up', function () {
    platformAdminWithTwoFactor();

    $this->post('http://acmsaas.test/login', ['email' => 'root@platform.test', 'password' => PLATFORM_PASSWORD]);
    $this->post('http://acmsaas.test/two-factor-challenge', ['recovery_code' => 'recovery-one-1111'])->assertRedirect('http://acmsaas.test/tenants');
    $this->assertAuthenticated('platform');

    $this->post('http://acmsaas.test/logout');
    $this->post('http://acmsaas.test/login', ['email' => 'root@platform.test', 'password' => PLATFORM_PASSWORD]);
    $this->post('http://acmsaas.test/two-factor-challenge', ['recovery_code' => 'recovery-one-1111'])->assertSessionHasErrors('recovery_code');
    $this->assertGuest('platform');
});

test('a platform admin without an authenticator app can only set one up', function () {
    $admin = PlatformAdmin::query()->create(['name' => 'New', 'email' => 'new@platform.test', 'password' => PLATFORM_PASSWORD]);

    $this->post('http://acmsaas.test/login', ['email' => 'new@platform.test', 'password' => PLATFORM_PASSWORD])->assertRedirect('http://acmsaas.test/tenants');
    $this->get('http://acmsaas.test/tenants')->assertRedirect('http://acmsaas.test/security');
    $this->post('http://acmsaas.test/tenants', ['name' => 'X'])->assertRedirect('http://acmsaas.test/security');
    $this->delete("http://acmsaas.test/tenants/{$this->tenant->id}", ['confirm' => 'testing', 'password' => PLATFORM_PASSWORD])
        ->assertRedirect('http://acmsaas.test/security');
    expect(Tenant::query()->whereKey($this->tenant->id)->exists())->toBeTrue();

    $this->post('http://acmsaas.test/security/two-factor', ['password' => 'wrong'])->assertSessionHasErrors('password');
    $this->post('http://acmsaas.test/security/two-factor', ['password' => PLATFORM_PASSWORD])->assertRedirect('http://acmsaas.test/security');

    $secret = Fortify::currentEncrypter()->decrypt((string) $admin->refresh()->two_factor_secret);
    expect($admin->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $this->post('http://acmsaas.test/security/two-factor/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->post('http://acmsaas.test/security/two-factor/confirm', ['code' => totp($secret)])->assertRedirect('http://acmsaas.test/security');

    expect($admin->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and($admin->recoveryCodes())->toHaveCount(8)
        ->and($admin->getAttributes()['two_factor_secret'])->not->toContain($secret);
    $this->get('http://acmsaas.test/tenants')->assertOk();
});

test('deleting a tenant needs the admin password as well as the typed address', function () {
    [$admin] = platformAdminWithTwoFactor();
    $gamma = app(TenantProvisioner::class)->create([
        'name' => 'Gamma School', 'slug' => 'gamma', 'owner_name' => 'Gamma Owner',
        'owner_email' => 'owner@gamma.test', 'owner_password' => 'Secret-Passw0rd!',
    ]);

    $this->actingAs($admin, 'platform')->delete("http://acmsaas.test/tenants/{$gamma->id}", ['confirm' => 'gamma'])->assertSessionHasErrors('password');
    $this->actingAs($admin, 'platform')->delete("http://acmsaas.test/tenants/{$gamma->id}", ['confirm' => 'gamma', 'password' => 'wrong'])->assertSessionHasErrors('password');
    expect(File::exists(TenantDatabase::sqlitePath($gamma->database)))->toBeTrue();

    $this->actingAs($admin, 'platform')->delete("http://acmsaas.test/tenants/{$gamma->id}", ['confirm' => 'gamma', 'password' => PLATFORM_PASSWORD])->assertRedirect();
    expect(Tenant::query()->whereKey($gamma->id)->exists())->toBeFalse();
});

test('a lost authenticator can be reset from the server console', function () {
    [$admin] = platformAdminWithTwoFactor();

    $this->artisan('platform:admin', ['email' => 'root@platform.test', '--reset-two-factor' => true])->assertSuccessful();

    expect($admin->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse()
        ->and(DB::connection('central')->table('platform_audit_logs')->where('event', 'platform.two_factor_reset')->exists())->toBeTrue();
});
