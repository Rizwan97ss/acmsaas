<?php

use App\Models\Central\PlatformAdmin;
use App\Models\Central\PlatformAuditLog;
use App\Models\Central\Tenant;
use App\Models\Central\TranslationSuggestion;
use App\Models\TranslationOverride;
use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantProvisioner;
use App\Services\Localization\TranslationOverrides;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Institute wordings stay in their institute, also on one Octane worker; the platform
 * reviews suggested wordings from every institute.
 */

beforeEach(fn () => withTranslations([
    'en' => ['Language' => 'Language', 'Students' => 'Students', 'Save' => 'Save'],
    'ar' => ['Language' => 'اللغة', 'Students' => 'الطلاب'],
]));

afterEach(function () {
    foreach (Tenant::query()->where('slug', '!=', 'testing')->get() as $tenant) {
        app(TenantProvisioner::class)->delete($tenant);
    }

    app(TenantManager::class)->end();
});

function translationsReviewer(): PlatformAdmin
{
    $admin = PlatformAdmin::query()->create(['name' => 'Reviewer', 'email' => 'reviewer@platform.test', 'password' => 'Platform-Passw0rd!']);
    $admin->forceFill(['two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()])->save();

    return $admin;
}

test('one institute\'s wording never shows in another, on one worker', function () {
    $alpha = provisionTenant('alpha');
    $beta = provisionTenant('beta');
    $alpha->update(['locale' => 'ar']);
    $beta->update(['locale' => 'en']);

    app(TenantManager::class)->run($alpha, function () {
        TranslationOverride::query()->create(['locale' => 'ar', 'key' => 'Language', 'key_hash' => TranslationOverride::hashOf('Language'), 'text' => 'لغتنا']);
        TranslationOverride::query()->create(['locale' => 'en', 'key' => 'Students', 'key_hash' => TranslationOverride::hashOf('Students'), 'text' => 'Pupils']);
    }, force: true);

    foreach ([['alpha', 'لغتنا', 'Pupils'], ['beta', 'Language', 'Students'], ['alpha', 'لغتنا', 'Pupils']] as [$slug, $language, $students]) {
        newBrowser();
        app()->forgetScopedInstances();

        $this->get(hostOf($slug).'/login')->assertOk();

        expect(__('Language'))->toBe($language)
            ->and(__('Students', locale: 'en'))->toBe($students);
    }

    // Outside any institute there are no wordings at all.
    app(TenantManager::class)->end();
    app()->forgetScopedInstances();
    expect(app(TranslationOverrides::class)->for('en'))->toBe([]);
});

test('the platform sees completion and review per language and approves suggestions', function () {
    $admin = translationsReviewer();
    $suggestion = TranslationSuggestion::query()->create(['tenant_id' => $this->tenant->id, 'locale' => 'ar', 'key' => 'Save', 'key_hash' => hash('sha256', 'Save'), 'shown_text' => 'Save', 'suggestion' => 'حفظ']);

    $this->actingAs($admin, 'platform')->get('http://acmsaas.test/translations')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/translations/index')
            ->where('languages', fn ($languages) => collect($languages)->firstWhere('code', 'ar')['completion'] === 66.7
                && collect($languages)->firstWhere('code', 'ar')['pending'] === 1
                && collect($languages)->firstWhere('code', 'en')['completion'] == 100)
            ->has('suggestions.data', 1));

    $this->actingAs($admin, 'platform')->put("http://acmsaas.test/translations/suggestions/{$suggestion->id}", ['status' => 'approved'])
        ->assertSessionHasNoErrors();

    expect($suggestion->refresh())->status->toBe('approved')->reviewed_by->toBe($admin->id)
        ->and(PlatformAuditLog::query()->where('event', 'translation_suggestion.approved')->exists())->toBeTrue();

    $this->actingAs($admin, 'platform')->get('http://acmsaas.test/translations')
        ->assertInertia(fn (Assert $page) => $page->where('languages', fn ($languages) => collect($languages)->firstWhere('code', 'ar')['review'] === 33.3));
});

test('suggestions are reviewed only by signed-in platform admins', function () {
    $suggestion = TranslationSuggestion::query()->create(['locale' => 'ar', 'shown_text' => 'Save', 'suggestion' => 'حفظ']);

    $this->get('http://acmsaas.test/translations')->assertRedirect('http://acmsaas.test/login');
    $this->put("http://acmsaas.test/translations/suggestions/{$suggestion->id}", ['status' => 'approved'])->assertRedirect('http://acmsaas.test/login');

    $this->actingAs(translationsReviewer(), 'platform')->put("http://acmsaas.test/translations/suggestions/{$suggestion->id}", ['status' => 'applied'])
        ->assertSessionHasErrors('status');
    expect($suggestion->refresh()->status)->toBe('pending');
});
