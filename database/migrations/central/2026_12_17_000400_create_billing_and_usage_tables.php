<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Billing and usage, structure only. Money is in minor units (cents) with its currency.
 * Invoices and payments are financial records: they keep the tenant's name and stay when
 * the tenant is deleted.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('tenant_feature_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('feature', 64);
            $table->boolean('is_enabled')->nullable();
            $table->unsignedBigInteger('limit_value')->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'feature']);
        });

        Schema::connection('central')->create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $table->string('status', 20);
            $table->string('billing_interval', 16);
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('minimum_price')->default(0);
            $table->char('currency', 3);
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('cancel_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_customer_id', 190)->nullable();
            $table->string('gateway_subscription_id', 190)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'current_period_end']);
            $table->unique(['gateway', 'gateway_subscription_id']);
        });

        Schema::connection('central')->create('billing_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('tenant_name', 150);
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->string('number', 32)->unique();
            $table->string('status', 20);
            $table->char('currency', 3);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('amount_paid')->default(0);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_invoice_id', 190)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'due_at']);
            $table->unique(['gateway', 'gateway_invoice_id']);
        });

        Schema::connection('central')->create('billing_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('billing_invoice_id')->constrained('billing_invoices')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->string('method', 20);
            $table->string('status', 20);
            $table->string('reference', 100)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_payment_id', 190)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'paid_at']);
            $table->unique(['gateway', 'gateway_payment_id']);
        });

        Schema::connection('central')->create('tenant_usage_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->date('captured_on');
            $table->unsignedInteger('schools')->default(0);
            $table->unsignedInteger('students')->default(0);
            $table->unsignedInteger('staff')->default(0);
            $table->unsignedInteger('users')->default(0);
            $table->unsignedBigInteger('storage_bytes')->default(0);
            $table->unsignedBigInteger('database_bytes')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'captured_on']);
            $table->index('captured_on');
        });
    }

    public function down(): void
    {
        foreach (['tenant_usage_snapshots', 'billing_payments', 'billing_invoices', 'subscriptions', 'tenant_feature_overrides'] as $table) {
            Schema::connection('central')->dropIfExists($table);
        }
    }
};
