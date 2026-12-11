<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('internships', function (Blueprint $table): void {
            $table->string('company_confirmation_type', 20)->nullable()->after('company_confirmed_at');
            $table->string('company_confirmation_status', 20)->nullable()->after('company_confirmation_type');
            $table->string('company_confirmation_letter_path')->nullable()->after('company_confirmation_status');
            $table->timestamp('company_confirmation_verified_at')->nullable()->after('company_confirmation_letter_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('internships', function (Blueprint $table): void {
            $table->dropColumn([
                'company_confirmation_type',
                'company_confirmation_status',
                'company_confirmation_letter_path',
                'company_confirmation_verified_at',
            ]);
        });
    }
};
