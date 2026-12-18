<?php

namespace App\Http\Controllers;

use App\Models\Central\TranslationSuggestion;
use App\Multitenancy\TenantManager;
use App\Services\Localization\Locales;
use App\Services\Localization\TranslationCatalog;
use App\Services\Localization\TranslationOverrides;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * "Suggest a fix" on a machine-translated language: anyone signed in can send a better
 * wording. It goes to the platform's review, not straight onto the screen.
 */
class TranslationSuggestionController extends Controller
{
    public const int PER_HOUR = 10;

    public function store(Request $request, Locales $locales, TranslationCatalog $catalog, TranslationOverrides $overrides, TenantManager $tenants): RedirectResponse
    {
        $machine = array_keys(array_filter($locales->available(), fn (array $locale): bool => $locale['tier'] === 'machine'));

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in($machine)],
            'shown_text' => ['required', 'string', 'max:1000'],
            'suggestion' => ['required', 'string', 'max:1000', 'different:shown_text'],
            'page' => ['nullable', 'string', 'max:255'],
        ]);

        $limiter = 'translation-suggestions:'.($tenants->current()->id ?? 'none').':'.$request->user()->id;

        if (RateLimiter::tooManyAttempts($limiter, self::PER_HOUR)) {
            throw ValidationException::withMessages(['suggestion' => __('Thank you! That is enough suggestions for one hour.')]);
        }

        RateLimiter::hit($limiter, 3600);
        $key = $catalog->keyOf($validated['shown_text'], $validated['locale'], $overrides->for($validated['locale']));

        TranslationSuggestion::query()->create([
            'tenant_id' => $tenants->current()?->id,
            'locale' => $validated['locale'],
            'key' => $key,
            'key_hash' => $key === null ? null : hash('sha256', $key),
            'shown_text' => $validated['shown_text'],
            'suggestion' => $validated['suggestion'],
            // The page's path only: a query string can hold names or search terms.
            'page' => isset($validated['page']) ? (parse_url($validated['page'], PHP_URL_PATH) ?: null) : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thank you. Your suggestion will be reviewed.')]);

        return back();
    }
}
