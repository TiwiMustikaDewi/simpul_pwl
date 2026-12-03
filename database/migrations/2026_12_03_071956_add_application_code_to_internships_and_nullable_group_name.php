<?php

use App\Support\ApplicationCode;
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
        Schema::table('internships', function (Blueprint $table): void {
            $table->string('application_code', 32)->nullable()->index()->after('id');
        });

        Schema::table('internship_groups', function (Blueprint $table): void {
            $table->string('name')->nullable()->change();
        });

        $groupBaseIds = DB::table('internships')
            ->whereNotNull('group_id')
            ->select('group_id', DB::raw('MIN(id) as min_id'))
            ->groupBy('group_id')
            ->pluck('min_id', 'group_id');

        DB::table('internships')
            ->orderBy('id')
            ->get(['id', 'group_id'])
            ->each(function (object $internship) use ($groupBaseIds): void {
                $baseId = $internship->group_id !== null && isset($groupBaseIds[$internship->group_id])
                    ? (int) $groupBaseIds[$internship->group_id]
                    : (int) $internship->id;

                DB::table('internships')
                    ->where('id', $internship->id)
                    ->update(['application_code' => ApplicationCode::format($baseId)]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('internship_groups')
            ->whereNull('name')
            ->update(['name' => '']);

        Schema::table('internship_groups', function (Blueprint $table): void {
            $table->string('name')->nullable(false)->change();
        });

        Schema::table('internships', function (Blueprint $table): void {
            $table->dropIndex(['application_code']);
            $table->dropColumn('application_code');
        });
    }
};
