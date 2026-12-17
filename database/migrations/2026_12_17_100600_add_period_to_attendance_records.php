<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prepares for period-wise attendance. Daily records have no period; NULLs never clash in a
 * unique index, so it covers coalesce(period_id, 0): one daily record, or one per period.
 * MySQL 8.0.13+ and SQLite both support expressions in an index with this syntax.
 */
return new class extends Migration
{
    private const string UNIQUE = 'attendance_records_student_date_period_unique';

    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->foreignId('period_id')->nullable()->constrained()->restrictOnDelete();
        });

        DB::statement('CREATE UNIQUE INDEX '.self::UNIQUE.' ON attendance_records (student_id, date, (coalesce(period_id, 0)))');

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->index(['student_id', 'date']);
            $table->dropUnique(['student_id', 'date']);
        });
    }

    public function down(): void
    {
        if (DB::table('attendance_records')->whereNotNull('period_id')->exists()) {
            throw new RuntimeException('Period-wise attendance exists, which the previous schema cannot hold.');
        }

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->unique(['student_id', 'date']);
            $table->dropIndex(['student_id', 'date']);
        });

        DB::statement(DB::getDriverName() === 'mysql'
            ? 'DROP INDEX '.self::UNIQUE.' ON attendance_records'
            : 'DROP INDEX '.self::UNIQUE);

        Schema::table('attendance_records', fn (Blueprint $table) => $table->dropConstrainedForeignId('period_id'));
    }
};
