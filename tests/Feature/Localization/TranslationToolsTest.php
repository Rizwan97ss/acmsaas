<?php

use App\Enums\SettingScope;
use App\Http\Controllers\TranslationSuggestionController;
use App\Models\Central\TranslationSuggestion;
use App\Models\TranslationOverride;
use App\Models\User;
use App\Services\Localization\Contracts\MachineTranslator;
use App\Services\Localization\DeepLTranslator;
use App\Services\Localization\FakeMachineTranslator;
use App\Services\Localization\Locales;
use App\Services\Localization\TranslationOverrides;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    withTranslations([
        'en' => ['Students' => 'Students', 'Hello :name' => 'Hello :name', '{count, plural, one {# child} other {# children}}' => '{count, plural, one {# child} other {# children}}', 'Save' => 'Save'],
        'fr' => ['Students' => 'Élèves', 'Save' => 'Enregistrer'],
    ]);
    app()->forgetScopedInstances();
});

function wordingAdmin(): User
{
    return userWithPermissions(['translations.view', 'translations.edit']);
}

test('an institute\'s own wording replaces the shared text, on the server and in the page', function () {
    $admin = wordingAdmin();

    $this->actingAs($admin)->put(route('admin.translations.update'), ['locale' => 'en', 'key' => 'Students', 'text' => 'Pupils'])
        ->assertSessionHasNoErrors();

    expect(TranslationOverride::query()->sole())->locale->toBe('en')->text->toBe('Pupils')->updated_by->toBe($admin->id)
        ->and(__('Students'))->toBe('Pupils')
        ->and(__('Save'))->toBe('Save');

    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('locale.overrides.en.Students', 'Pupils')
        ->where('locale.machine', false));

    $this->actingAs($admin)->delete(route('admin.translations.destroy'), ['locale' => 'en', 'key' => 'Students']);
    expect(TranslationOverride::query()->count())->toBe(0)->and(__('Students'))->toBe('Students');
});

test('an override applies to its own language only', function () {
    $this->actingAs(wordingAdmin())->put(route('admin.translations.update'), ['locale' => 'fr', 'key' => 'Students', 'text' => 'Écoliers']);

    expect(__('Students', locale: 'fr'))->toBe('Écoliers')
        ->and(__('Students', locale: 'en'))->toBe('Students')
        ->and(__('Save', locale: 'fr'))->toBe('Enregistrer');
});

test('the wording page lists texts with their shared and own wording', function () {
    TranslationOverride::query()->create(['locale' => 'fr', 'key' => 'Save', 'key_hash' => TranslationOverride::hashOf('Save'), 'text' => 'Valider']);

    $this->actingAs(wordingAdmin())->get(route('admin.translations.index', ['locale' => 'fr', 'changed' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/translations')
            ->has('texts.data', 1)
            ->where('texts.data.0.key', 'Save')
            ->where('texts.data.0.shared', 'Enregistrer')
            ->where('texts.data.0.override', 'Valider')
            ->where('language.changed', 1)
            ->where('can.edit', true));
});

test('wording needs translations.view to see and translations.edit to change', function () {
    $viewer = userWithPermissions(['translations.view']);
    $other = userWithPermissions(['students.view']);

    $this->actingAs($other)->get(route('admin.translations.index'))->assertForbidden();
    $this->actingAs($viewer)->get(route('admin.translations.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('can.edit', false));
    $this->actingAs($viewer)->put(route('admin.translations.update'), ['locale' => 'en', 'key' => 'Students', 'text' => 'Pupils'])->assertForbidden();
    $this->actingAs($viewer)->delete(route('admin.translations.destroy'), ['locale' => 'en', 'key' => 'Students'])->assertForbidden();

    expect(TranslationOverride::query()->count())->toBe(0);
});

test('the default roles: school admins edit wording, teachers and students do not see it', function () {
    $roles = config('rbac.roles');

    expect($roles['school-admin']['permissions'])->toBe(['*'])
        ->and($roles['teacher']['permissions'])->not->toContain('translations.view')
        ->and($roles['student']['permissions'])->not->toContain('translations.view')
        ->and(config('rbac.modules.translations.actions'))->toBe(['view', 'edit']);
});

test('own wording must keep the placeholders and be a known text', function () {
    $admin = wordingAdmin();

    $this->actingAs($admin)->put(route('admin.translations.update'), ['locale' => 'en', 'key' => 'Hello :name', 'text' => 'Hi there'])
        ->assertSessionHasErrors('text');
    $this->actingAs($admin)->put(route('admin.translations.update'), ['locale' => 'en', 'key' => '{count, plural, one {# child} other {# children}}', 'text' => '{total} kids'])
        ->assertSessionHasErrors('text');
    $this->actingAs($admin)->put(route('admin.translations.update'), ['locale' => 'en', 'key' => 'Not a text of the app', 'text' => 'x'])
        ->assertSessionHasErrors('key');
    $this->actingAs($admin)->put(route('admin.translations.update'), ['locale' => 'xx', 'key' => 'Students', 'text' => 'x'])
        ->assertSessionHasErrors('locale');

    $this->actingAs($admin)->put(route('admin.translations.update'), ['locale' => 'en', 'key' => 'Hello :name', 'text' => 'Welcome, :name'])
        ->assertSessionHasNoErrors();
    expect(__('Hello :name', ['name' => 'Amal']))->toBe('Welcome, Amal');
});

test('overrides are cached per language and dropped on change', function () {
    TranslationOverride::query()->create(['locale' => 'en', 'key' => 'Save', 'key_hash' => TranslationOverride::hashOf('Save'), 'text' => 'Keep']);

    expect(app(TranslationOverrides::class)->for('en'))->toBe(['Save' => 'Keep']);

    TranslationOverride::query()->update(['text' => 'Store']);
    expect(app(TranslationOverrides::class)->for('en'))->toBe(['Save' => 'Keep']);

    app(TranslationOverrides::class)->forget('en');
    expect(app(TranslationOverrides::class)->for('en'))->toBe(['Save' => 'Store']);
});

test('anyone signed in can suggest a fix for a machine-translated language', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('translation-suggestions.store'), [
        'locale' => 'fr', 'shown_text' => 'Élèves', 'suggestion' => 'Étudiants', 'page' => 'https://testing.acmsaas.test/students?search=Amal+Khan',
    ])->assertSessionHasNoErrors();

    expect(TranslationSuggestion::query()->sole())
        ->tenant_id->toBe($this->tenant->id)
        ->key->toBe('Students')
        ->status->toBe('pending')
        // Only the path: the query string can hold a name.
        ->page->toBe('/students');
});

test('suggestions are for machine-translated languages only, and must differ', function () {
    $user = User::factory()->create();

    $this->post(route('translation-suggestions.store'), ['locale' => 'fr', 'shown_text' => 'Élèves', 'suggestion' => 'Étudiants'])
        ->assertRedirect();
    $this->actingAs($user)->post(route('translation-suggestions.store'), ['locale' => 'en', 'shown_text' => 'Students', 'suggestion' => 'Pupils'])
        ->assertSessionHasErrors('locale');
    $this->actingAs($user)->post(route('translation-suggestions.store'), ['locale' => 'fr', 'shown_text' => 'Élèves', 'suggestion' => 'Élèves'])
        ->assertSessionHasErrors('suggestion');

    expect(TranslationSuggestion::query()->count())->toBe(0);
});

test('suggestions are limited per person per hour', function () {
    $user = User::factory()->create();

    foreach (range(1, TranslationSuggestionController::PER_HOUR) as $attempt) {
        $this->actingAs($user)->post(route('translation-suggestions.store'), ['locale' => 'fr', 'shown_text' => 'Élèves', 'suggestion' => "Étudiants {$attempt}"])
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($user)->post(route('translation-suggestions.store'), ['locale' => 'fr', 'shown_text' => 'Élèves', 'suggestion' => 'One more'])
        ->assertSessionHasErrors('suggestion');
    expect(TranslationSuggestion::query()->count())->toBe(TranslationSuggestionController::PER_HOUR);
});

test('the page says when a language is machine translated', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->put(SettingScope::User, $user->id, ['localization.locale' => 'fr']);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('locale.current', 'fr')
        ->where('locale.machine', true));
});

test('lang:translate fills only missing texts and keeps the message syntax', function () {
    app()->bind(MachineTranslator::class, FakeMachineTranslator::class);

    $this->artisan('lang:translate', ['locale' => ['ar']])->assertSuccessful();
    $this->artisan('lang:translate', ['locale' => ['fr']])->assertSuccessful();

    $ar = json_decode(File::get(lang_path('ar.json')), true);
    $fr = json_decode(File::get(lang_path('fr.json')), true);

    expect($ar)->toHaveKeys(['Students', 'Hello :name', 'Save'])
        ->and($ar['Hello :name'])->toContain(':name')->not->toContain('Hello')->toMatch('/\p{Arabic}/u')
        ->and($ar['{count, plural, one {# child} other {# children}}'])->toStartWith('{count, plural, one {# ')
        // Translated texts are kept as they were.
        ->and($fr['Students'])->toBe('Élèves')
        ->and($fr['Save'])->toBe('Enregistrer')
        ->and(array_keys($fr))->toBe(['Students', 'Hello :name', '{count, plural, one {# child} other {# children}}', 'Save']);
});

test('lang:translate stays within its budget and refuses test languages', function () {
    app()->bind(MachineTranslator::class, FakeMachineTranslator::class);

    $this->artisan('lang:translate', ['locale' => ['ar'], '--budget' => 5])->assertSuccessful();
    expect(File::exists(lang_path('ar.json')) ? json_decode(File::get(lang_path('ar.json')), true) : [])->toBe([]);

    $this->artisan('lang:translate', ['locale' => ['en-XA']])->assertFailed();
    $this->artisan('lang:translate', ['locale' => ['en']])->assertFailed();
});

test('lang:apply-suggestions writes approved wordings into the files', function () {
    $approved = TranslationSuggestion::query()->create(['locale' => 'fr', 'key' => 'Students', 'key_hash' => hash('sha256', 'Students'), 'shown_text' => 'Élèves', 'suggestion' => 'Étudiants']);
    $approved->forceFill(['status' => 'approved', 'reviewed_at' => now()])->save();
    TranslationSuggestion::query()->create(['locale' => 'fr', 'key' => 'Save', 'key_hash' => hash('sha256', 'Save'), 'shown_text' => 'Enregistrer', 'suggestion' => 'Garder']);

    $this->artisan('lang:apply-suggestions')->assertSuccessful();

    expect(json_decode(File::get(lang_path('fr.json')), true))->toBe(['Students' => 'Étudiants', 'Save' => 'Enregistrer'])
        ->and($approved->refresh()->status)->toBe('applied');
});

test('the DeepL driver sends words only and keeps placeholders as tags', function () {
    config(['services.translation.deepl.key' => 'test-key', 'services.translation.deepl.url' => 'https://deepl.test']);
    Http::fake(['deepl.test/*' => Http::response(['translations' => [['text' => 'Bonjour <x>:name</x>']]])]);
    app()->bind(MachineTranslator::class, DeepLTranslator::class);

    $this->artisan('lang:translate', ['locale' => ['fr'], '--limit' => 1])->assertSuccessful();

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'DeepL-Auth-Key test-key')
        && $request['target_lang'] === 'FR'
        && $request['text'] === ['Hello <x>:name</x>']
        && $request['ignore_tags'] === ['x']);
    expect(json_decode(File::get(lang_path('fr.json')), true)['Hello :name'])->toBe('Bonjour :name');
});

test('the DeepL driver needs a key', function () {
    config(['services.translation.deepl.key' => null]);

    expect(fn () => (new DeepLTranslator)->translate(['Hello'], 'fr'))->toThrow(RuntimeException::class, 'DEEPL_API_KEY');
});

test('the fake translator writes every script in the config', function () {
    $fake = new FakeMachineTranslator;

    foreach (array_keys(app(Locales::class)->all()) as $code) {
        $text = $fake->translate(['Students and <x>:name</x>'], $code)[0];

        expect($text)->toContain('<x>:name</x>')->not->toContain('Students');
    }

    // Chinese, Japanese and Korean come out shorter than English, others longer.
    expect(mb_strlen($fake->translate(['Sign in with a passkey'], 'zh-Hans')[0]))->toBeLessThan(mb_strlen('Sign in with a passkey'))
        ->and(mb_strlen($fake->translate(['Sign in with a passkey'], 'de')[0]))->toBeGreaterThan(mb_strlen('Sign in with a passkey'));
});
