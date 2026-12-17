<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Only verified domains reach a tenant. Every domain so far was created or added by a
 * platform admin, so existing ones count as verified.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('domains', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_token', 64)->nullable()->unique();
        });

        DB::connection('central')->table('domains')->update(['verified_at' => now(), 'domain' => DB::raw('lower(domain)')]);
    }

    public function down(): void
    {
        Schema::connection('central')->table('domains', function (Blueprint $table) {
            $table->dropUnique(['verification_token']);
            $table->dropColumn(['verified_at', 'verification_token']);
        });
    }
};
