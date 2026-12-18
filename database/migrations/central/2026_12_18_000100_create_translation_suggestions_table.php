<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Better wordings people suggest for machine-translated languages, reviewed in the
 * platform console. Kept centrally: a fix helps every institute. Who suggested it is
 * not kept, only which institute. tenant_id has no foreign key: suggestions outlive tenants.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('translation_suggestions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36)->nullable()->index();
            $table->string('locale', 15);
            // The text's key (its English), when it could be found from what was on screen.
            $table->text('key')->nullable();
            $table->char('key_hash', 64)->nullable();
            $table->text('shown_text');
            $table->text('suggestion');
            $table->string('page', 255)->nullable();
            $table->string('status', 12)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['locale', 'status']);
            $table->index(['locale', 'key_hash']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('translation_suggestions');
    }
};
