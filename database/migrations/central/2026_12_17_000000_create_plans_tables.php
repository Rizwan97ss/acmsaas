<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plans and what each one includes. Structure only: prices, limits and modules are data,
 * edited in the platform console in a later phase. Money is in minor units (cents).
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 60)->unique();
            $table->string('description', 1000)->nullable();
            $table->unsignedBigInteger('price_per_student_year')->default(0);
            $table->unsignedBigInteger('minimum_monthly_price')->default(0);
            $table->char('currency', 3);
            $table->json('billing_intervals');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->boolean('is_public')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_public', 'sort_order']);
        });

        Schema::connection('central')->create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->string('feature', 64);
            $table->boolean('is_enabled')->default(true);
            $table->unsignedBigInteger('limit_value')->nullable();
            $table->timestamps();

            $table->unique(['plan_id', 'feature']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('plan_features');
        Schema::connection('central')->dropIfExists('plans');
    }
};
