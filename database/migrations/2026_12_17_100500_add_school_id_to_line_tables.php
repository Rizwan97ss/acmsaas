<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Invoice and journal lines carry their own school_id, like every other school record.
 */
return new class extends Migration
{
    private const array LINES = [
        'invoice_lines' => ['invoices', 'invoice_id'],
        'journal_lines' => ['journal_entries', 'journal_entry_id'],
    ];

    public function up(): void
    {
        foreach (self::LINES as $lines => [$parents, $key]) {
            Schema::table($lines, fn (Blueprint $table) => $table->unsignedBigInteger('school_id')->nullable()->after('id'));

            DB::table($lines)->update(['school_id' => DB::raw("(select {$parents}.school_id from {$parents} where {$parents}.id = {$lines}.{$key})")]);

            Schema::table($lines, fn (Blueprint $table) => $table->unsignedBigInteger('school_id')->nullable(false)->change());
            Schema::table($lines, fn (Blueprint $table) => $table->foreign('school_id')->references('id')->on('schools')->restrictOnDelete());
            Schema::table($lines, fn (Blueprint $table) => $table->index('school_id'));
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::LINES) as $lines) {
            Schema::table($lines, function (Blueprint $table) {
                $table->dropForeign(['school_id']);
                $table->dropIndex(['school_id']);
                $table->dropColumn('school_id');
            });
        }
    }
};
