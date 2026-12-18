<?php

use App\Services\Localization\LocaleContext;
use App\Services\Localization\Locales;
use App\Services\Localization\MessageSyntax;
use Illuminate\Support\Facades\File;

const BOOKS = '{count, plural, one {# book} other {# books}}';

test('every language in the config is complete', function (string $code) {
    $locale = config("locales.supported.{$code}");

    expect($locale['name'])->not->toBeEmpty()
        ->and($locale['native'])->not->toBeEmpty()
        ->and($locale['direction'])->toBeIn(['ltr', 'rtl'])
        ->and($locale['script'])->toMatch('/^[A-Z][a-z]{3}$/')
        ->and($locale['font'])->not->toBeEmpty()
        ->and($locale['status'])->toBeIn(['enabled', 'beta', 'disabled'])
        ->and($locale['tier'])->toBeIn(['reviewed', 'machine'])
        ->and($locale['base'] === null || config("locales.supported.{$locale['base']}") !== null)->toBeTrue()
        // ICU knows the plural rules rather than falling back to its root rules.
        ->and(ResourceBundle::getLocales(''))->toContain(str_replace('-', '_', $locale['plural']))
        ->and(MessageFormatter::formatMessage($locale['plural'], BOOKS, ['count' => 5]))->not->toBeFalse();

    withTranslations([$code => ['Language' => "in {$code}"]]);
    config(['locales.pseudo' => true]);

    expect(app(Locales::class)->isAvailable($code))->toBeTrue()
        ->and(__('Language', [], $code))->toBe("in {$code}");
})->with(fn () => array_keys((require dirname(__DIR__, 3).'/config/locales.php')['supported']));

test('languages without a file, switched off, or for testing only are not offered', function () {
    withTranslations(['ar' => [], 'fr' => [], 'en-XA' => []]);
    config(['locales.supported.fr.status' => 'disabled', 'locales.pseudo' => false]);

    expect(array_keys(app(Locales::class)->available()))->toBe(['en', 'en-US', 'en-GB', 'ar']);
});

test('a missing text is looked for in the base language, the school language, then English', function () {
    withTranslations(['fr-CA' => ['A' => 'fr-CA'], 'fr' => ['A' => 'fr', 'B' => 'fr'], 'de' => ['B' => 'de', 'C' => 'de', 'D' => '']]);
    app(LocaleContext::class)->schoolDefault = 'de';
    app()->setLocale('fr-CA');

    expect([__('A'), __('B'), __('C'), __('D'), __('E|noun')])->toBe(['fr-CA', 'fr', 'de', 'D', 'E']);
});

test('Portuguese and Chinese variants never borrow from each other', function () {
    withTranslations(['pt-BR' => ['A' => 'Brasil'], 'zh-Hans' => ['A' => '简']]);

    expect(__('A', [], 'pt-PT'))->toBe('A')
        ->and(__('A', [], 'zh-Hant'))->toBe('A')
        ->and(app(Locales::class)->chain('pt-PT'))->toBe(['pt-PT', 'en']);
});

test('Arabic uses its six plural forms', function (int $count, string $form) {
    withTranslations(['ar' => [BOOKS => '{count, plural, zero {zero} one {one} two {two} few {few} many {many} other {other}}']]);

    expect(__(BOOKS, ['count' => $count], 'ar'))->toBe($form);
})->with([[0, 'zero'], [1, 'one'], [2, 'two'], [3, 'few'], [10, 'few'], [11, 'many'], [99, 'many'], [100, 'other']]);

test('an English text shown to others keeps English plurals', function () {
    expect(__(BOOKS, ['count' => 0], 'fr'))->toBe('0 books')
        ->and(__(BOOKS, ['count' => 21], 'ru'))->toBe('21 books')
        ->and(__(BOOKS, ['count' => 1], 'ar'))->toBe('1 book');
});

test('both placeholder notations work, and values are shown as given', function () {
    expect(__(':name added.', ['name' => '{x}']))->toBe('{x} added.')
        ->and(__('Invoice {id} for {name}', ['id' => 12345, 'name' => ":o'{count}"]))->toBe("Invoice 12345 for :o'{count}")
        ->and(__('validation.required', ['attribute' => 'name']))->toBe('The name field is required.');
});

test('a broken translation is shown rather than breaking the page', function () {
    withTranslations(['fr' => ['Hello {name}' => 'Bonjour {name, plural, }']]);

    expect(__('Hello {name}', ['name' => 'A'], 'fr'))->toBeString();
});

test('placeholders are found, also inside plurals', function () {
    expect(MessageSyntax::arguments('{count, plural, one {{base} book} other {# books of {owner}}} {date, date, short}'))->toBe(['{base}', '{count}', '{date}', '{owner}'])
        ->and(MessageSyntax::arguments(':count of :total at 10:30'))->toBe([':count', ':total'])
        ->and(MessageSyntax::arguments("It''s '{quoted}'"))->toBe([]);
});

test('lang:check accepts the project files', function () {
    $this->artisan('lang:check')->assertSuccessful();
});

test('lang:check fails on a text missing in English, and --write adds it', function () {
    withTranslations(['en' => []]);

    $this->artisan('lang:check')->expectsOutputToContain('missing "Language"')->assertFailed();
    $this->artisan('lang:check --write')->assertSuccessful();

    expect(File::json(lang_path('en.json')))->toHaveKey('Language', 'Language')
        ->and(File::json(lang_path('en-XA.json'))['Language: {language}'])->toStartWith('[Láñgûágé: {language}~')
        ->and(MessageFormatter::formatMessage('en', File::json(lang_path('en-XA.json'))['{count, plural, one {# child} other {# children}}'], ['count' => 2]))->toStartWith('[2 çhîldréñ ~~~~~~~~~~ ~');
});

test('lang:check reports broken translations, but missing ones do not fail', function () {
    File::copy(lang_path('en.json'), $en = storage_path('framework/testing/en-'.getmypid().'.json'));
    $english = File::json($en);
    File::delete($en);

    withTranslations(['en' => $english, 'fr' => ['Language' => 'Langue']]);
    $this->artisan('lang:check')->assertSuccessful();

    withTranslations(['en' => $english, 'fr' => ['Language: {language}' => 'Langue : {langue}']]);
    $this->artisan('lang:check')->expectsOutputToContain('the placeholders differ')->assertFailed();

    $children = '{count, plural, one {# child} other {# children}}';
    withTranslations(['en' => $english, 'fr' => [$children => '{count, plural, one {# enfant}}']]);
    $this->artisan('lang:check')->expectsOutputToContain('invalid message syntax')->assertFailed();

    withTranslations(['en' => $english, 'xx' => []]);
    $this->artisan('lang:check')->expectsOutputToContain('not in config/locales.php')->assertFailed();
});
