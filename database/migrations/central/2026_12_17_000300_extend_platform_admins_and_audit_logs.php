<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform admin roles and deactivation, and who/what details on the platform audit trail.
 * platform_audit_logs.tenant_id has no foreign key on purpose: history outlives tenants.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('platform_admins', function (Blueprint $table) {
            $table->string('role', 20)->default('super_admin');
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });

        Schema::connection('central')->table('platform_audit_logs', function (Blueprint $table) {
            $table->string('user_agent', 512)->nullable();
            $table->string('target_type', 64)->nullable();
            $table->string('target_id', 64)->nullable();

            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('platform_audit_logs', function (Blueprint $table) {
            $table->dropIndex(['target_type', 'target_id']);
            $table->dropColumn(['user_agent', 'target_type', 'target_id']);
        });

        Schema::connection('central')->table('platform_admins', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active', 'deleted_at']);
        });
    }
};
