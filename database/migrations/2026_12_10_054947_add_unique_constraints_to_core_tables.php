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
        Schema::table('students', function (Blueprint $table): void {
            $table->unique('user_id');
        });

        Schema::table('supervisors', function (Blueprint $table): void {
            $table->unique('user_id');
        });

        Schema::table('sidang_kps', function (Blueprint $table): void {
            $table->unique('internship_id');
        });

        Schema::table('internship_group_members', function (Blueprint $table): void {
            $table->unique(['group_id', 'student_id']);
        });

        Schema::table('internship_experiences', function (Blueprint $table): void {
            $table->unique(['internship_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('internship_experiences', function (Blueprint $table): void {
            $table->dropUnique(['internship_id', 'student_id']);
        });

        Schema::table('internship_group_members', function (Blueprint $table): void {
            $table->dropUnique(['group_id', 'student_id']);
        });

        Schema::table('sidang_kps', function (Blueprint $table): void {
            $table->dropUnique(['internship_id']);
        });

        Schema::table('supervisors', function (Blueprint $table): void {
            $table->dropUnique(['user_id']);
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropUnique(['user_id']);
        });
    }
};
