<?php

use App\Support\KpPeriod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internships', function (Blueprint $table): void {
            $table->string('academic_year', 20)->nullable()->after('end_date');
            $table->unsignedTinyInteger('kp_period')->nullable()->after('academic_year');
        });

        DB::table('internships')
            ->select(['id', 'start_date'])
            ->orderBy('id')
            ->each(function (object $internship): void {
                $resolved = KpPeriod::inferFromDate($internship->start_date);

                DB::table('internships')
                    ->where('id', $internship->id)
                    ->update([
                        'academic_year' => $resolved['academic_year'],
                        'kp_period' => $resolved['kp_period'],
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('internships', function (Blueprint $table): void {
            $table->dropColumn(['academic_year', 'kp_period']);
        });
    }
};
