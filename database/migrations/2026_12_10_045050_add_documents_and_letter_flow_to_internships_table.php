<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE internships DROP CONSTRAINT IF EXISTS internships_status_check');
            DB::statement('ALTER TABLE internships ALTER COLUMN status TYPE VARCHAR(32)');
            DB::statement("ALTER TABLE internships ALTER COLUMN status SET DEFAULT 'pending'");
            DB::statement("ALTER TABLE internships ADD CONSTRAINT internships_status_check CHECK (status IN ('pending', 'letter_issued', 'approved', 'rejected', 'in_progress', 'completed'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE internships MODIFY COLUMN status ENUM('pending', 'letter_issued', 'approved', 'rejected', 'in_progress', 'completed') NOT NULL DEFAULT 'pending'");
        } else {
            Schema::table('internships', function (Blueprint $table): void {
                $table->string('status', 32)->default('pending')->change();
            });
        }

        Schema::table('internships', function (Blueprint $table): void {
            $table->string('krs_path')->nullable()->after('admin_note');
            $table->string('transcript_path')->nullable()->after('krs_path');
            $table->string('recommendation_letter_path')->nullable()->after('transcript_path');
            $table->string('letter_number', 100)->nullable()->after('recommendation_letter_path');
            $table->timestamp('letter_issued_at')->nullable()->after('letter_number');
            $table->timestamp('company_confirmed_at')->nullable()->after('letter_issued_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('internships', function (Blueprint $table): void {
            $table->dropColumn([
                'krs_path',
                'transcript_path',
                'recommendation_letter_path',
                'letter_number',
                'letter_issued_at',
                'company_confirmed_at',
            ]);
        });
    }
};
