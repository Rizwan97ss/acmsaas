<?php

namespace App\Http\Controllers;

use App\Enums\SettingScope;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Multitenancy\TenantManager;
use App\Services\Localization\LocaleResolver;
use App\Services\Localization\Locales;
use App\Services\Settings\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The language menu, for visitors, signed-in users and the platform console.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, Locales $locales, SettingsService $settings, TenantManager $tenants): RedirectResponse
    {
        $validated = $request->validate(['locale' => ['required', 'string', Rule::in(array_keys($locales->available()))]]);
        $user = $tenants->initialized() ? $request->user() : null;

        if ($user instanceof User) {
            $settings->put(SettingScope::User, $user->id, [LocaleResolver::SETTING => $validated['locale']]);
        }

        // Also for signed-in users, so the sign-in page speaks their language next time.
        return back()->withCookie(SetLocale::cookie($validated['locale']));
    }
}
