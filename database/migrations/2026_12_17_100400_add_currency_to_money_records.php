<?php

use App\Multitenancy\TenantManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every money record keeps the currency it was made in, filled from its school's setting:
 * school, then institute-wide, then the tenant's currency, then the app default.
 */
return new class extends Migration
{
    private const array TABLES = ['invoices', 'payments', 'expenses', 'payroll_runs', 'payslips', 'journal_entries'];

    public function up(): void
    {
        $settings = DB::table('settings')->where('key', 'localization.currency')->get(['scope', 'scope_id', 'value'])
            ->mapWithKeys(fn (object $row): array => ["{$row->scope}:{$row->scope_id}" => json_decode((string) $row->value, true)]);
        $fallback = $settings->get('global:0')
            ?: app(TenantManager::class)->current()?->getAttribute('currency')
            ?: config('settings.groups.localization.settings')['localization.currency']['default'];

        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->char('currency', 3)->nullable());

            foreach (DB::table('schools')->pluck('id') as $schoolId) {
                DB::table($name)->where('school_id', $schoolId)->update(['currency' => strtoupper((string) ($settings->get("school:{$schoolId}") ?: $fallback))]);
            }

            Schema::table($name, fn (Blueprint $table) => $table->char('currency', 3)->nullable(false)->change());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('currency'));
        }
    }
};
