<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The queue and its failed jobs live in the central database (config/queue.php), so the
 * copies in tenant databases were never used. Refuses to drop them if they hold anything.
 */
return new class extends Migration
{
    private const array TABLES = ['jobs', 'job_batches', 'failed_jobs'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("The tenant table [{$table}] is not empty. Run tenants:db-audit, deal with its rows, then migrate again.");
            }
        }

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        (require database_path('migrations/0001_01_01_000002_create_jobs_table.php'))->up();
    }
};
