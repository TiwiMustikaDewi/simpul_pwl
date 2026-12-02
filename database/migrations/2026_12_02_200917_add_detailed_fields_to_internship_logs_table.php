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
        Schema::table('internship_logs', function (Blueprint $table) {
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->text('output')->nullable();
            $table->text('obstacle')->nullable();
            $table->text('solution')->nullable();
            $table->string('documentation_path')->nullable();
            $table->string('documentation_url', 2048)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('internship_logs', function (Blueprint $table) {
            $table->dropColumn([
                'start_time',
                'end_time',
                'output',
                'obstacle',
                'solution',
                'documentation_path',
                'documentation_url',
            ]);
        });
    }
};
