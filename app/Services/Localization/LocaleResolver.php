<?php

namespace App\Services\Localization;

use App\Models\User;
use App\Multitenancy\TenantManager;
use App\Services\Settings\SettingsService;
use App\Services\Tenancy\CurrentSchool;
use Illuminate\Http\Request;

/**
 * Chooses the language of a request: the user's preference, the school's, the tenant's,
 * the browser's, then English. Visitors can pick one with ?lang= or the language menu,
 * which is kept in a cookie.
 */
class LocaleResolver
{
    public const string SETTING = 'localization.locale';

    public const string COOKIE = 'locale';

    public function __construct(
        private Locales $locales,
        private SettingsService $settings,
        private CurrentSchool $currentSchool,
        private TenantManager $tenants,
    ) {}

    public function resolve(Request $request): string
    {
        $user = $this->tenants->initialized() ? $request->user() : null;

        // On a shared computer, the last visitor's choice must not decide for a signed-in user.
        $chosen = $user instanceof User
            ? $this->settings->get(self::SETTING, $this->currentSchool->id(), $user->id)
            : $this->requested($request) ?? $request->cookie(self::COOKIE);

        foreach ([$chosen, $this->schoolDefault()] as $code) {
            if (is_string($code) && $this->locales->isAvailable($code)) {
                return $code;
            }
        }

        return $this->locales->negotiate(array_values($request->getLanguages())) ?? $this->locales->source();
    }

    /**
     * The language asked for in the address (?lang=), if there is one to offer.
     */
    public function requested(Request $request): ?string
    {
        $code = $request->isMethod('GET') ? $request->query('lang') : null;

        return is_string($code) && $this->locales->isAvailable($code) ? $code : null;
    }

    /**
     * The school's language, or the tenant's. The platform console has neither.
     */
    public function schoolDefault(?int $schoolId = null): ?string
    {
        if (! $this->tenants->initialized()) {
            return null;
        }

        foreach ([$this->settings->get(self::SETTING, $schoolId ?? $this->currentSchool->id()), $this->settings->get(self::SETTING)] as $code) {
            if (is_string($code) && $this->locales->isAvailable($code)) {
                return $code;
            }
        }

        return null;
    }

    /**
     * The language for texts that are stored for everyone, such as a new school's leave
     * types or an invoice title: not the language of whoever happens to be signed in.
     */
    public function schoolLocale(?int $schoolId = null): string
    {
        return $this->schoolDefault($schoolId) ?? $this->locales->source();
    }

    /**
     * The language for messages to a user who is not the one making the request.
     */
    public function forRecipient(User $user): string
    {
        $chosen = $this->settings->get(self::SETTING, $user->school_id, $user->id);

        return is_string($chosen) && $this->locales->isAvailable($chosen) ? $chosen : $this->schoolLocale($user->school_id);
    }
}
