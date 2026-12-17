<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Platform access becomes an explicit scope instead of "has no school", so losing a school
 * can never promote someone to every school.
 *
 * Super admins without a school become platform users. Anyone else without a school is an
 * orphan: deactivated, never promoted, and listed by `tenants:db-audit`. An active school
 * user must have a school (CHECK on MySQL; App\Models\User enforces it everywhere).
 */
return new class extends Migration
{
    private const string CHECK = 'users_school_scope_check';

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('scope', 16)->default('school')->after('school_id');
            $table->dropForeign(['school_id']);
            $table->foreign('school_id')->references('id')->on('schools')->restrictOnDelete();
        });

        $superAdmins = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->whereNull('roles.school_id')
            ->where('roles.is_system', true)
            ->where('roles.slug', config('rbac.super_admin_role'))
            ->pluck('role_user.user_id');

        DB::table('users')->whereNull('school_id')->whereIn('id', $superAdmins)->update(['scope' => 'platform']);

        $orphans = DB::table('users')->whereNull('school_id')->where('scope', 'school')->where('is_active', true)->pluck('id');

        if ($orphans->isNotEmpty()) {
            DB::table('users')->whereIn('id', $orphans)->update(['is_active' => false]);
            Log::warning('Users without a school were deactivated. Give them a school, then reactivate them.', ['user_ids' => $orphans->all()]);
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users ADD CONSTRAINT '.self::CHECK." CHECK (scope = 'platform' OR school_id IS NOT NULL OR is_active = 0)");
        }
    }

    /**
     * Deactivated orphans stay deactivated: the old rule would give them every school.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users DROP CHECK '.self::CHECK);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->foreign('school_id')->references('id')->on('schools')->nullOnDelete();
            $table->dropColumn('scope');
        });
    }
};
