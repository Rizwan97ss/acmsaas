<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Services\Localization\LocaleContext;
use App\Services\Localization\Locales;
use App\Services\Localization\TranslationOverrides;
use App\Services\People\PortalScope;
use App\Services\Security\TwoFactorRequirement;
use App\Services\Settings\SettingsService;
use App\Services\Tenancy\CurrentSchool;
use App\Services\Tenancy\Tenancy;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private CurrentSchool $currentSchool,
        private SettingsService $settings,
        private Tenancy $tenancy,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $school = $this->currentSchool->get();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Digits too: numbers inside texts ("3 books") are written with the school's.
            'locale' => function (): array {
                $page = app(Locales::class)->forPage(app()->getLocale(), app(LocaleContext::class)->schoolDefault);

                return [
                    ...$page,
                    'digits' => (string) $this->settings->current('localization.digits'),
                    // The institute's own wordings, laid over the shared files in the browser too.
                    'overrides' => (object) app(TranslationOverrides::class)->forChain($page['chain']),
                    // Machine-translated: the page offers "suggest a fix".
                    'machine' => (app(Locales::class)->all()[app()->getLocale()]['tier'] ?? 'reviewed') === 'machine',
                ];
            },
            'auth' => [
                'user' => $user,
                'permissions' => fn (): array => $user?->permissionNames() ?? [],
                'roles' => fn (): array => $user?->rolesInEffect()->map(fn (Role $role): string => $role->displayName())->values()->all() ?? [],
                'isSuperAdmin' => fn (): bool => $user?->isSuperAdmin() ?? false,
                'isPortalUser' => fn (): bool => $user !== null && app(PortalScope::class)->isPortalUser($user),
                'unreadNotifications' => fn (): int => $user?->unreadNotifications()->count() ?? 0,
                'idleTimeout' => fn (): int => $user !== null ? (int) $this->settings->get('security.session_idle_timeout') : 0,
                'twoFactorSetupRequired' => fn (): bool => $user !== null
                    && $user->two_factor_confirmed_at === null
                    && app(TwoFactorRequirement::class)->appliesTo($user),
            ],
            'tenant' => fn (): array => [
                'current' => $school ? [
                    'id' => $school->id,
                    'name' => $school->name,
                    'code' => $school->code,
                    'logo_url' => $school->logo_url,
                ] : null,
                'mode' => $this->tenancy->isSingle() ? 'single' : 'multi',
                'canSwitch' => $this->tenancy->isMulti() && $user !== null && $user->isPlatformUser() && $user->hasPermission('schools.view'),
                'schools' => $this->tenancy->isMulti() && $user !== null && $user->isPlatformUser() && $user->hasPermission('schools.view')
                    ? School::query()->active()->orderBy('name')->get(['id', 'name', 'code'])
                    : [],
            ],
            'branding' => fn (): array => [
                'name' => $this->settings->current('branding.app_name') ?: ($school->name ?? config('app.name')),
                'primaryColor' => $this->settings->current('branding.primary_color'),
                'logoUrl' => $school?->logo_url,
            ],
            'preferences' => fn (): array => $user === null ? [] : [
                'timezone' => $this->settings->current('localization.timezone'),
                'dateFormat' => $this->settings->current('localization.date_format'),
                'timeFormat' => $this->settings->current('localization.time_format'),
                'currency' => $this->settings->current('localization.currency'),
                'digits' => $this->settings->current('localization.digits'),
                'calendar' => $this->settings->current('localization.calendar'),
                'weekStartsOn' => $this->settings->current('localization.week_starts_on'),
                'country' => $this->settings->current('localization.country'),
            ],
            'features' => fn (): array => $user === null ? [] : [
                'learning' => (bool) $this->settings->current('lms.enabled'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
