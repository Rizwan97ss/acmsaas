<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which schools a user works in. users.school_id stays the home school and matches the
 * is_primary row; roles in the home school stay in role_user, while role_id is the role in
 * an additional school.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('role_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'school_id']);
            $table->index('school_id');
        });

        DB::table('school_user')->insertUsing(
            ['user_id', 'school_id', 'is_primary', 'created_at', 'updated_at'],
            DB::table('users')->whereNotNull('school_id')->select(['id', 'school_id', DB::raw('1'), DB::raw('current_timestamp'), DB::raw('current_timestamp')]),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('school_user');
    }
};
