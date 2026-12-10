<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\PlatformAdmin;
use App\Models\Central\PlatformAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\RecoveryCode;

/**
 * A platform admin's own sign-in security. An authenticator app is required for
 * every platform admin (EnsurePlatformTwoFactor), so there is no "turn off" action:
 * a lost device is reset from the server with `php artisan platform:admin --reset-two-factor`.
 */
class SecurityController extends Controller
{
    public function show(Request $request): Response
    {
        $admin = $this->admin($request);
        $settingUp = $admin->two_factor_secret !== null && $admin->two_factor_confirmed_at === null;

        return Inertia::render('platform/security', [
            'enabled' => $admin->hasEnabledTwoFactorAuthentication(),
            'setup' => $settingUp ? [
                'qr' => $admin->twoFactorQrCodeSvg(),
                'secret' => Fortify::currentEncrypter()->decrypt($admin->two_factor_secret),
            ] : null,
        ]);
    }

    public function enable(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password:platform']]);
        $admin = $this->admin($request);

        if ($admin->hasEnabledTwoFactorAuthentication()) {
            throw ValidationException::withMessages(['password' => __('Two-factor sign-in is already on.')]);
        }

        $admin->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($provider->generateSecretKey()),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt((string) json_encode($this->newRecoveryCodes())),
            'two_factor_confirmed_at' => null,
        ])->save();
        PlatformAuditLog::record('platform.two_factor_setup_started');

        return to_route('central.security.show');
    }

    public function confirm(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $input = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $admin = $this->admin($request);

        if ($admin->two_factor_secret === null || $admin->two_factor_confirmed_at !== null
            || ! $provider->verify(Fortify::currentEncrypter()->decrypt($admin->two_factor_secret), preg_replace('/\s+/', '', $input['code']) ?? '')) {
            throw ValidationException::withMessages(['code' => __('That code is not valid.')]);
        }

        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        PlatformAuditLog::record('platform.two_factor_enabled');
        Inertia::flash('recoveryCodes', $admin->recoveryCodes());

        return to_route('central.security.show');
    }

    public function recoveryCodes(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password:platform']]);
        $admin = $this->admin($request);

        if (! $admin->hasEnabledTwoFactorAuthentication()) {
            return to_route('central.security.show');
        }

        $codes = $this->newRecoveryCodes();
        $admin->forceFill(['two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt((string) json_encode($codes))])->save();
        PlatformAuditLog::record('platform.recovery_codes_regenerated');
        Inertia::flash('recoveryCodes', $codes);

        return to_route('central.security.show');
    }

    private function admin(Request $request): PlatformAdmin
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');

        return $admin;
    }

    /**
     * @return list<string>
     */
    private function newRecoveryCodes(): array
    {
        $codes = [];

        for ($i = 0; $i < 8; $i++) {
            $codes[] = RecoveryCode::generate();
        }

        return $codes;
    }
}
