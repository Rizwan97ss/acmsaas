<?php

namespace App\Services\Finance;

use App\Enums\SettingScope;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\PayrollRun;
use App\Models\School;
use App\Models\Setting;
use App\Services\Settings\SettingsService;
use Illuminate\Validation\ValidationException;

/**
 * A school keeps one currency once it has money records: ledger balances and totals add
 * amounts up and would be meaningless across currencies.
 */
class CurrencyLock
{
    private const string KEY = 'localization.currency';

    public function __construct(private SettingsService $settings) {}

    /**
     * Refuse a settings change that would give a school with money records another currency.
     *
     * @param  array<string, mixed>  $values  Full setting keys, as passed to SettingsService::put().
     */
    public function guard(SettingScope $scope, int $scopeId, array $values): void
    {
        if (! array_key_exists(self::KEY, $values)) {
            return;
        }

        $overriding = Setting::query()->where('scope', SettingScope::School)->where('key', self::KEY)->pluck('scope_id')->all();

        $schools = $scope === SettingScope::School
            ? School::query()->whereKey($scopeId)->get()
            : School::withTrashed()->whereNotIn('id', $overriding)->get();

        $inherited = $scope === SettingScope::School
            ? $this->settings->get(self::KEY)
            : $this->settings->defaultOf(self::KEY, $this->settings->definition(self::KEY));
        $new = strtoupper((string) ($values[self::KEY] ?: $inherited));

        foreach ($schools as $school) {
            if ($new !== strtoupper((string) $this->settings->get(self::KEY, $school->id)) && $this->hasRecords($school->id)) {
                throw ValidationException::withMessages([
                    'values.currency' => __('{school} already has financial records, so its currency can no longer change.', ['school' => $school->name]),
                ]);
            }
        }
    }

    private function hasRecords(int $schoolId): bool
    {
        foreach ([Invoice::class, Expense::class, PayrollRun::class, JournalEntry::class] as $model) {
            if ($model::query()->withoutGlobalScopes()->where('school_id', $schoolId)->exists()) {
                return true;
            }
        }

        return false;
    }
}
