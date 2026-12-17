<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tenants can exist before their database does (applications waiting for approval), and
 * carry the approval, trial, plan, locale and placement details later phases use.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('tenants', function (Blueprint $table) {
            $table->string('database', 64)->nullable()->change();
        });

        Schema::connection('central')->table('tenants', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->string('rejected_reason', 1000)->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->char('country', 2)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->string('locale', 10)->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('data_region', 32)->default((string) config('multitenancy.default_data_region'));
            $table->string('db_host')->nullable();
            $table->string('db_connection_template', 64)->nullable();
            $table->string('signup_ip', 45)->nullable();
            $table->json('signup_meta')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index('trial_ends_at');
        });
    }

    public function down(): void
    {
        $pending = DB::connection('central')->table('tenants')->whereNull('database')->count();

        if ($pending > 0) {
            throw new RuntimeException("{$pending} tenant(s) have no database yet, which the previous schema cannot hold. Remove them first.");
        }

        Schema::connection('central')->table('tenants', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['trial_ends_at']);
            $table->dropConstrainedForeignId('plan_id');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'approved_at', 'rejected_reason', 'trial_ends_at', 'country', 'timezone', 'locale', 'currency', 'data_region',
                'db_host', 'db_connection_template', 'signup_ip', 'signup_meta', 'last_activity_at', 'deleted_at',
            ]);
        });

        Schema::connection('central')->table('tenants', function (Blueprint $table) {
            $table->string('database', 64)->nullable(false)->change();
        });
    }
};
