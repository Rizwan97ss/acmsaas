<?php

use App\Enums\SettingScope;
use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use App\Services\Settings\SettingsService;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    withTranslations(['fr' => ['Language' => 'Langue'], 'de' => ['Language' => 'Sprache'], 'es' => ['Language' => 'Idioma'], 'ar' => ['Language' => 'اللغة'], 'hi' => ['Language' => 'भाषा'], 'zh-Hans' => ['Language' => '语言']]);
});

function localeOf(TestResponse $response): string
{
    return (string) $response->headers->get('Content-Language');
}

test('the order is: user, school, tenant, browser, English', function () {
    $user = User::factory()->for(School::factory())->create();
    $settings = app(SettingsService::class);
    $visit = fn (string $browser = 'hi'): string => localeOf($this->actingAs($user)->get('/dashboard', ['Accept-Language' => $browser]));

    expect($visit('xx'))->toBe('en')
        ->and($visit())->toBe('hi');

    $this->tenant->update(['locale' => 'de']);
    expect($visit())->toBe('de');

    $settings->put(SettingScope::Global, 0, ['localization.locale' => 'es']);
    expect($visit())->toBe('es');

    $settings->put(SettingScope::School, $user->school_id, ['localization.locale' => 'fr']);
    expect($visit())->toBe('fr');

    $settings->put(SettingScope::User, $user->id, ['localization.locale' => 'ar']);
    expect($visit())->toBe('ar');
});

test('a language that is no longer offered is skipped', function () {
    $user = User::factory()->for(School::factory())->create();
    app(SettingsService::class)->put(SettingScope::School, $user->school_id, ['localization.locale' => 'fr']);
    app(SettingsService::class)->put(SettingScope::User, $user->id, ['localization.locale' => 'ar']);
    config(['locales.supported.ar.status' => 'disabled']);

    expect(localeOf($this->actingAs($user)->get('/dashboard')))->toBe('fr');
});

test('the browser is matched to the closest language', function (string $wanted, string $expected) {
    expect(localeOf($this->get('/login', ['Accept-Language' => $wanted])))->toBe($expected);
})->with([
    ['de-AT,de;q=0.9', 'de'],
    ['es-MX', 'es-419'],
    ['es-ES', 'es'],
    ['fr-CA', 'fr-CA'],
    ['zh-CN', 'zh-Hans'],
    ['zh-TW,fr;q=0.5', 'fr'], // no Traditional file, and never Simplified instead
    ['ja,hi;q=0.5', 'hi'],
    ['en-GB', 'en-GB'],
    ['tlh', 'en'],
]);

test('a visitor can choose with ?lang, and it is remembered', function () {
    $response = $this->get('/login?lang=ar')->assertPlainCookie('locale', 'ar');
    expect(localeOf($response))->toBe('ar');

    expect(localeOf($this->withUnencryptedCookie('locale', 'ar')->get('/login')))->toBe('ar');

    $this->get('/login?lang=nope')->assertOk()->assertCookieMissing('locale');
    $this->get('/login?lang[]=ar')->assertOk()->assertCookieMissing('locale');
});

test('the last visitor of a shared computer does not decide for a user', function () {
    $user = User::factory()->for(School::factory())->create();

    expect(localeOf($this->actingAs($user)->withUnencryptedCookie('locale', 'ar')->get('/dashboard', ['Accept-Language' => 'fr'])))->toBe('fr');
});

test('the page says which language and direction it is in', function (string $locale, string $direction) {
    $this->get("/login?lang={$locale}")
        ->assertSee("<html lang=\"{$locale}\" dir=\"{$direction}\"", false)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('locale.current', $locale)
            ->where('locale.direction', $direction)
            ->where('locale.chain', [$locale, 'en']));
})->with([['ar', 'rtl'], ['hi', 'ltr']]);

test('the language menu saves the choice of a user', function () {
    $user = User::factory()->for(School::factory())->create();

    $this->actingAs($user)->from('/dashboard')->put('/locale', ['locale' => 'fr'])->assertRedirect('/dashboard');

    expect(Setting::query()->where(['scope' => SettingScope::User, 'scope_id' => $user->id, 'key' => 'localization.locale'])->sole()->value)->toBe('fr')
        ->and(localeOf($this->actingAs($user)->get('/dashboard')))->toBe('fr');
});

test('the language menu works for visitors, and only offers real languages', function () {
    $this->from('/login')->put('/locale', ['locale' => 'ar'])->assertRedirect('/login')->assertPlainCookie('locale', 'ar');
    $this->from('/login')->put('/locale', ['locale' => 'ja'])->assertSessionHasErrors('locale');
    $this->from('/login')->put('/locale', ['locale' => '../en'])->assertSessionHasErrors('locale');

    expect(Setting::query()->where('key', 'localization.locale')->exists())->toBeFalse();
});

test('the API answers in the language of the token owner', function () {
    $user = User::factory()->for(School::factory())->create();
    app(SettingsService::class)->put(SettingScope::User, $user->id, ['localization.locale' => 'fr']);
    $token = $user->createToken('test', ['*'])->plainTextToken;

    expect(localeOf($this->withToken($token)->getJson('/api/v1/me', ['Accept-Language' => 'de'])->assertOk()))->toBe('fr');
});

test('a school sets its language in settings, and can clear it', function () {
    $admin = superAdmin();

    $this->actingAs($admin)->get(route('admin.settings.edit', 'localization'))->assertOk();

    $save = function (?string $locale) use ($admin): TestResponse {
        $fields = collect(app(SettingsService::class)->fieldsFor('localization', SettingScope::Global, 0))->pluck('value', 'name');

        return $this->actingAs($admin)->put(route('admin.settings.update', 'localization'), ['values' => [...$fields, 'locale' => $locale]]);
    };

    $save('fr')->assertSessionHasNoErrors();
    expect(app(SettingsService::class)->get('localization.locale'))->toBe('fr');

    $save('')->assertSessionHasNoErrors();
    expect(app(SettingsService::class)->get('localization.locale'))->toBeNull();

    $save('ja')->assertSessionHasErrors('values.locale');
});
