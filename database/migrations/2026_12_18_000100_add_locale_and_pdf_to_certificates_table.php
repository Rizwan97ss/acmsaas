<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A certificate is written in the school's language, whoever looks at it later:
     * `locale` keeps which one, for its direction and font. `pdf_path` is the PDF made
     * once it was issued.
     */
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('locale', 15)->nullable()->after('body');
            $table->string('pdf_path')->nullable()->after('verification_code');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn(['locale', 'pdf_path']);
        });
    }
};
