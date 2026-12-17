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

/**
 * Second step of a platform admin sign-in: an authenticator-app code or a one-time
 * recovery code. The password step leaves only a short-lived "pending" marker in the
 * session; the admin is not signed in until this step succeeds.
 */
class TwoFactorChallengeController extends Controller
{
    public const string PENDING = 'platform.two_factor.pending';

    public const int PENDING_MINUTES = 5;

    /** Wrong codes allowed before the password has to be entered again. */
    public const int MAX_FAILURES = 5;

    public function create(Request $request): Response|RedirectResponse
    {
        if ($this->pendingAdmin($request) === null) {
            return to_route('central.login');
        }

        return Inertia::render('platform/two-factor-challenge');
    }

    public function store(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $admin = $this->pendingAdmin($request);

        if ($admin === null) {
            return to_route('central.login')->withErrors(['email' => __('Your sign-in expired. Please enter your password again.')]);
        }

        $input = $request->validate([
            'code' => ['nullable', 'string', 'max:10', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
        ]);

        if (filled($input['code'] ?? null)) {
            $valid = $provider->verify(Fortify::currentEncrypter()->decrypt((string) $admin->two_factor_secret), preg_replace('/\s+/', '', (string) $input['code']) ?? '');
        } else {
            $recovery = trim((string) ($input['recovery_code'] ?? ''));
            $valid = $recovery !== '' && collect($admin->recoveryCodes())->contains(fn (string $code): bool => hash_equals($code, $recovery));

            if ($valid) {
                $admin->replaceRecoveryCode($recovery);
                PlatformAuditLog::record('platform.recovery_code_used', null, ['admin' => $admin->id]);
            }
        }

        if (! $valid) {
            $pending = $request->session()->get(self::PENDING);
            $failures = (int) ($pending['failures'] ?? 0) + 1;
            PlatformAuditLog::record('platform.two_factor_failed', null, ['admin' => $admin->id]);

            if ($failures >= self::MAX_FAILURES) {
                $request->session()->forget(self::PENDING);

                return to_route('central.login')->withErrors(['email' => __('Too many wrong codes. Please sign in again.')]);
            }

            $request->session()->put(self::PENDING.'.failures', $failures);

            throw ValidationException::withMessages([
                filled($input['code'] ?? null) ? 'code' : 'recovery_code' => __('That code is not valid.'),
            ]);
        }

        return AuthController::completeSignIn($request, $admin);
    }

    private function pendingAdmin(Request $request): ?PlatformAdmin
    {
        $pending = $request->session()->get(self::PENDING);

        if (! is_array($pending) || ! isset($pending['id'], $pending['expires_at']) || (int) $pending['expires_at'] < now()->getTimestamp()) {
            $request->session()->forget(self::PENDING);

            return null;
        }

        $admin = PlatformAdmin::query()->find($pending['id']);

        return $admin instanceof PlatformAdmin && $admin->is_active && $admin->hasEnabledTwoFactorAuthentication() ? $admin : null;
    }
}
