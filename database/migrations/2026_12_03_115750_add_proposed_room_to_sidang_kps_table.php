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
        Schema::table('sidang_kps', function (Blueprint $table): void {
            $table->string('proposed_room')->nullable()->after('proposed_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sidang_kps', function (Blueprint $table): void {
            $table->dropColumn('proposed_room');
        });
    }
};
