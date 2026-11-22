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

        if (! Auth::guard('platform')->attempt(['email' => Str::lower($credentials['email']), 'password' => $credentials['password']])) {
            PlatformAuditLog::record('platform.login_failed', null, ['email' => Str::lower($credentials['email'])]);

            throw ValidationException::withMessages(['email' => __('These credentials do not match our records.')]);
        }

        $request->session()->regenerate();

        /** @var PlatformAdmin $admin */
        $admin = Auth::guard('platform')->user();
        $admin->forceFill(['last_login_at' => now()])->save();
        PlatformAuditLog::record('platform.login');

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
