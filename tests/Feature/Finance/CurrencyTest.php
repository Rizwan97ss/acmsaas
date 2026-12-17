<?php

use App\Enums\SettingScope;
use App\Models\AttendanceRecord;
use App\Models\FeeItem;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\School;
use App\Services\Settings\SettingsService;
use Illuminate\Database\UniqueConstraintViolationException;
use Inertia\Testing\AssertableInertia as Assert;

test('a record takes the currency of its own school', function () {
    [$one, $two] = School::factory()->count(2)->create();
    app(SettingsService::class)->put(SettingScope::School, $one->id, ['localization.currency' => 'INR']);
    app(SettingsService::class)->put(SettingScope::School, $two->id, ['localization.currency' => 'EUR']);

    expect(Invoice::factory()->create(['school_id' => $one->id])->currency)->toBe('INR')
        ->and(Invoice::factory()->create(['school_id' => $two->id])->currency)->toBe('EUR');
});

test('a school without its own setting uses the tenant\'s currency', function () {
    $this->tenant->update(['currency' => 'GBP']);
    $school = School::factory()->create();

    expect(app(SettingsService::class)->get('localization.currency', $school->id))->toBe('GBP');
});

test('the currency is locked once a school has money records', function () {
    $school = School::factory()->create();
    $admin = userWithPermissions(['settings.view', 'settings.edit'], $school);
    $save = fn (string $currency) => $this->actingAs($admin)->put(route('admin.settings.update', 'localization'), [
        'values' => ['currency' => $currency, 'locale' => 'en', 'timezone' => 'UTC', 'date_format' => 'Y-m-d'],
    ]);

    $save('INR')->assertSessionDoesntHaveErrors('values.currency');
    Invoice::factory()->create(['school_id' => $school->id]);
    $save('USD')->assertSessionHasErrors('values.currency');

    expect(app(SettingsService::class)->get('localization.currency', $school->id))->toBe('INR');
});

test('pages show a record in the currency it was made in', function () {
    $school = School::factory()->create();
    $invoice = Invoice::factory()->create(['school_id' => $school->id, 'currency' => 'JPY']);

    $this->actingAs(userWithPermissions(['invoices.view'], $school))
        ->get(route('finance.invoices.show', $invoice))
        ->assertInertia(fn (Assert $page) => $page->where('invoice.currency', 'JPY'));
});

test('invoice and journal lines carry the school of their parent', function () {
    $invoice = Invoice::factory()->create();
    $line = $invoice->lines()->create(['description' => 'Tuition', 'amount' => 100, 'discount' => 0]);
    expect($line->school_id)->toBe($invoice->school_id);

    $setup = teachingSchool();
    $fee = FeeItem::query()->create(['school_id' => $setup['school']->id, 'academic_year_id' => $setup['year']->id, 'name' => 'Tuition', 'amount' => 20000, 'frequency' => 'monthly']);
    $this->actingAs(userWithPermissions(['invoices.view', 'invoices.create'], $setup['school']))->post(route('finance.invoices.store'), [
        'title' => 'Fees', 'issued_on' => now()->toDateString(), 'due_on' => now()->toDateString(),
        'fee_item_ids' => [$fee->id], 'class_ids' => [$setup['section']->school_class_id],
    ])->assertSessionHasNoErrors();

    expect(JournalEntry::query()->withoutGlobalScopes()->count())->toBe(1)
        ->and(JournalLine::query()->withoutGlobalScopes()->pluck('school_id')->unique()->all())->toBe([$setup['school']->id]);
});

test('attendance is unique per student and day, or per period', function () {
    $setup = teachingSchool();
    $record = fn (?int $period) => AttendanceRecord::query()->create([
        'school_id' => $setup['school']->id, 'academic_year_id' => $setup['year']->id, 'section_id' => $setup['section']->id,
        'student_id' => $setup['student']->id, 'date' => '2026-09-01', 'period_id' => $period, 'status' => 'present',
    ]);

    $record(null);
    $record($setup['period']->id);
    $record($setup['nextPeriod']->id);

    expect(fn () => $record(null))->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => $record($setup['period']->id))->toThrow(UniqueConstraintViolationException::class);
});
