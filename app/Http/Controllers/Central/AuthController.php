<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\PlatformAdmin;
use App\Models\Central\PlatformAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform admin sign-in. Separate guard, table and session from every tenant.
 */
class AuthController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('platform/login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $guard = Auth::guard('platform');
        $email = Str::lower($credentials['email']);

        if (! $guard->validate(['email' => $email, 'password' => $credentials['password']])) {
            PlatformAuditLog::record('platform.login_failed', null, ['email' => $email]);

            throw ValidationException::withMessages(['email' => __('These credentials do not match our records.')]);
        }

        $admin = PlatformAdmin::query()->where('email', $email)->sole();

        if (! $admin->is_active) {
            PlatformAuditLog::record('platform.login_refused', null, ['email' => $email, 'reason' => 'inactive'], $admin);

            throw ValidationException::withMessages(['email' => __('These credentials do not match our records.')]);
        }

        // With an authenticator app set up, the password alone does not sign in: the
        // admin is remembered as "half signed in" until the code is checked.
        if ($admin->hasEnabledTwoFactorAuthentication()) {
            $request->session()->regenerate();
            $request->session()->put(TwoFactorChallengeController::PENDING, [
                'id' => $admin->id,
                'expires_at' => now()->addMinutes(TwoFactorChallengeController::PENDING_MINUTES)->getTimestamp(),
                'failures' => 0,
            ]);

            return to_route('central.two-factor.login');
        }

        return self::completeSignIn($request, $admin);
    }

    /**
     * Sign the admin in for real, once every factor has been checked.
     */
    public static function completeSignIn(Request $request, PlatformAdmin $admin): RedirectResponse
    {
        Auth::guard('platform')->login($admin);
        $request->session()->forget(TwoFactorChallengeController::PENDING);
        $request->session()->regenerate();

        $admin->forceFill(['last_login_at' => now()])->save();
        PlatformAuditLog::record('platform.login', null, ['two_factor' => $admin->hasEnabledTwoFactorAuthentication()]);

        return redirect()->intended(route('central.tenants.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('platform')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('central.login');
    }
}
