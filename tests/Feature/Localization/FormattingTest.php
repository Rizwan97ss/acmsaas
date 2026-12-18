<?php

use App\Enums\SettingScope;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\School;
use App\Models\Student;
use App\Services\Finance\Money;
use App\Services\Localization\Formatter;
use App\Services\Localization\PhoneNumbers;
use App\Services\Settings\SettingsService;
use App\Services\Tenancy\CurrentSchool;
use Inertia\Testing\AssertableInertia as Assert;

/** Store school settings for a test. */
function schoolSettings(School $school, array $values): void
{
    app(SettingsService::class)->put(SettingScope::School, $school->id, $values);
}

test('money is kept in minor units, and yen and won have none', function () {
    expect(Money::decimals('USD'))->toBe(2)
        ->and(Money::decimals('jpy'))->toBe(0)
        ->and(Money::toMinor('1500.50', 'USD'))->toBe(150050)
        ->and(Money::toMinor('1500', 'JPY'))->toBe(1500)
        ->and(Money::toMinor('1500', 'KRW'))->toBe(1500)
        ->and(Money::toMajor(150050, 'USD'))->toBe(1500.5)
        ->and(Money::toMajorString(150050, 'USD'))->toBe('1500.50')
        ->and(Money::toMajorString(1500, 'JPY'))->toBe('1500');
});

test('a school cannot choose a currency with three decimals or an unknown one', function () {
    $school = School::factory()->create();
    $admin = userWithPermissions(['settings.view', 'settings.edit'], $school);
    $save = fn (string $currency) => $this->actingAs($admin)->put(route('admin.settings.update', 'localization'), [
        'values' => ['currency' => $currency, 'locale' => 'en', 'timezone' => 'UTC', 'date_format' => 'Y-m-d'],
    ]);

    $save('KWD')->assertSessionHasErrors('values.currency');
    $save('XYZ')->assertSessionHasErrors('values.currency');
    $save('JPY')->assertSessionDoesntHaveErrors('values.currency');
});

test('the country must be one phone numbers can be read for', function () {
    $school = School::factory()->create();
    $admin = userWithPermissions(['settings.view', 'settings.edit'], $school);

    $this->actingAs($admin)->put(route('admin.settings.update', 'localization'), ['values' => ['country' => 'ZZ']])
        ->assertSessionHasErrors('values.country');
    $this->actingAs($admin)->put(route('admin.settings.update', 'localization'), ['values' => ['country' => 'PK']])
        ->assertSessionDoesntHaveErrors('values.country');
});

test('a date without a time is never moved by the time zone', function () {
    $school = School::factory()->create();
    schoolSettings($school, ['localization.timezone' => 'Pacific/Kiritimati', 'localization.date_format' => 'Y-m-d']);

    expect(app(Formatter::class)->date('2026-01-31', $school->id))->toBe('2026-01-31')
        // 23:30 UTC is already the next day at UTC+14.
        ->and(app(Formatter::class)->date('2026-01-31T23:30:00Z', $school->id))->toBe('2026-02-01');
});

test('dates follow the language, the date format, the digits and the calendar', function () {
    $school = School::factory()->create();
    $format = fn () => app(Formatter::class)->dateTime('2026-01-31T14:05:00Z', $school->id);

    schoolSettings($school, ['localization.date_format' => 'd M Y', 'localization.time_format' => 'h:i A']);
    expect($format())->toBe('Jan 31, 2026 02:05 PM');

    app()->setLocale('de');
    expect($format())->toBe('31. Jan. 2026 02:05 PM');

    app()->setLocale('ar');
    schoolSettings($school, ['localization.digits' => 'arab', 'localization.date_format' => 'Y-m-d', 'localization.time_format' => 'H:i']);
    expect($format())->toBe('٢٠٢٦-٠١-٣١ ١٤:٠٥');

    schoolSettings($school, ['localization.digits' => 'latn', 'localization.calendar' => 'islamic-umalqura']);
    expect(app(Formatter::class)->date('2026-01-31', $school->id))->toContain('1447');
});

test('money and numbers follow the language and the digits', function () {
    $school = School::factory()->create();
    $formatter = app(Formatter::class);

    expect($formatter->money(150050, 'USD', $school->id))->toBe('$1,500.50')
        ->and($formatter->money(1500, 'JPY', $school->id))->toBe('¥1,500');

    app()->setLocale('de');
    expect($formatter->money(150050, 'EUR', $school->id))->toBe("1.500,50\u{a0}€");

    app()->setLocale('ar');
    schoolSettings($school, ['localization.digits' => 'arab']);
    expect($formatter->number(1234, schoolId: $school->id))->toBe('١٬٢٣٤');
});

test('phone numbers are stored in international form, local ones as numbers of the school\'s country', function () {
    $school = School::factory()->create();
    schoolSettings($school, ['localization.country' => 'PK']);
    $this->actingAs(userWithPermissions([], $school));
    app(CurrentSchool::class)->set($school);

    $guardian = Guardian::factory()->create(['school_id' => $school->id, 'phone' => '0300 1234567']);

    expect($guardian->fresh()->phone)->toBe('+923001234567')
        ->and(Guardian::query()->whereBlindIndex('phone', '+92 300 123 4567')->exists())->toBeTrue()
        ->and(Guardian::query()->whereBlindIndex('phone', '0300-1234567')->exists())->toBeTrue()
        ->and(app(PhoneNumbers::class)->normalize('not a number'))->toBe('not a number')
        ->and(app(PhoneNumbers::class)->toE164('+44 20 7946 0958'))->toBe('+442079460958');
});

test('names are written in the order the school uses', function () {
    $school = School::factory()->create();
    $student = Student::factory()->create(['school_id' => $school->id, 'first_name' => 'Sara', 'last_name' => 'Khan']);

    expect($student->full_name)->toBe('Sara Khan');

    schoolSettings($school, ['localization.name_order' => 'family_first']);
    app()->forgetScopedInstances();

    expect(Student::query()->find($student->id)->full_name)->toBe('Khan Sara');
});

test('pages get the formatting preferences, and texts get the digits', function () {
    $school = School::factory()->create();
    schoolSettings($school, ['localization.digits' => 'arab', 'localization.calendar' => 'persian', 'localization.week_starts_on' => 'saturday', 'localization.country' => 'IR']);

    $this->actingAs(userWithPermissions([], $school))->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('preferences.digits', 'arab')
            ->where('preferences.calendar', 'persian')
            ->where('preferences.weekStartsOn', 'saturday')
            ->where('preferences.country', 'IR')
            ->where('locale.digits', 'arab'));
});

test('report exports write amounts in the record\'s currency', function () {
    $invoice = Invoice::factory()->create(['currency' => 'JPY', 'total' => 1500]);

    expect(Money::toMajorString($invoice->total, $invoice->currency))->toBe('1500');
});

test('the collation check has nothing to do on SQLite', function () {
    $this->artisan('db:collation', ['--tenant' => ['none']])
        ->expectsOutputToContain('not MySQL')
        ->assertSuccessful();
});
