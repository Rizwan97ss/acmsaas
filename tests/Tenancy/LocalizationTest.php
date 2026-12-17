<?php

use App\Enums\SettingScope;
use App\Models\Central\Tenant;
use App\Models\School;
use App\Models\User;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantProvisioner;
use App\Services\Settings\SettingsService;

/*
 * The language of one request never reaches the next one. Requests in one test share the
 * application, like requests handled by one Octane worker.
 */

beforeEach(fn () => withTranslations([
    'ar' => ['These credentials do not match our records.' => 'x', 'Language' => 'اللغة'],
    'fr' => ['Language' => 'Langue', 'Beta' => 'Bêta'],
]));

afterEach(function () {
    foreach (Tenant::query()->where('slug', '!=', 'testing')->get() as $tenant) {
        app(TenantProvisioner::class)->delete($tenant);
    }

    app(TenantManager::class)->end();
});

test('one tenant in Arabic, then another in English, on one worker', function () {
    $alpha = provisionTenant('alpha');
    $beta = provisionTenant('beta');
    $alpha->update(['locale' => 'ar']);
    $beta->update(['locale' => 'en']);

    foreach ([['alpha', 'ar', 'rtl', 'اللغة'], ['beta', 'en', 'ltr', 'Language'], ['alpha', 'ar', 'rtl', 'اللغة']] as [$slug, $locale, $direction, $text]) {
        newBrowser();
        app()->forgetScopedInstances();

        $this->get(hostOf($slug).'/login', ['Accept-Language' => 'fr'])
            ->assertOk()
            ->assertHeader('Content-Language', $locale)
            ->assertSee("<html lang=\"{$locale}\" dir=\"{$direction}\"", false);

        expect(__('Language'))->toBe($text)->and(app()->getLocale())->toBe($locale);
    }
});

test('a tenant without a language follows the browser, not the tenant before it', function () {
    provisionTenant('alpha')->update(['locale' => 'ar']);
    provisionTenant('beta');

    $this->get(hostOf('alpha').'/login')->assertHeader('Content-Language', 'ar');
    newBrowser();
    app()->forgetScopedInstances();
    $this->get(hostOf('beta').'/login', ['Accept-Language' => 'xx'])->assertHeader('Content-Language', 'en');

    // Nor does it fall back to the other tenant's language for a missing text.
    expect(__('Beta'))->toBe('Beta')->and(__('Language'))->toBe('Language');
});

test('school 1 in Arabic, then school 2 in French, on one worker', function () {
    foreach (['ar' => 'اللغة', 'fr' => 'Langue'] as $locale => $text) {
        $user = User::factory()->for(School::factory())->create();
        app(SettingsService::class)->put(SettingScope::School, $user->school_id, ['localization.locale' => $locale]);

        newBrowser();
        app()->forgetScopedInstances();
        $this->actingAs($user)->get('http://testing.acmsaas.test/dashboard')->assertHeader('Content-Language', $locale);

        expect(__('Language'))->toBe($text);
    }
});

test('the platform console has the language menu, and no tenant language', function () {
    $this->tenant->update(['locale' => 'fr']);

    $this->get('http://acmsaas.test/login', ['Accept-Language' => 'en'])->assertHeader('Content-Language', 'en');

    $this->from('http://acmsaas.test/login')->put('http://acmsaas.test/locale', ['locale' => 'ar'])
        ->assertRedirect('http://acmsaas.test/login')->assertPlainCookie('locale', 'ar');
    $this->withUnencryptedCookie('locale', 'ar')->get('http://acmsaas.test/login')->assertHeader('Content-Language', 'ar');
});
