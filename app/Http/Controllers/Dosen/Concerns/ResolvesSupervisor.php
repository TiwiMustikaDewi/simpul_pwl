<?php

namespace App\Http\Controllers\Dosen\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait ResolvesSupervisor
{
    /**
     * Resolve or provision the supervisor record for the authenticated user.
     */
    protected function getSupervisor(): object
    {
        $userId = Auth::id();
        $supervisor = DB::table('supervisors')->where('user_id', $userId)->first();

        if (! $supervisor) {
            $id = DB::table('supervisors')->insertGetId([
                'user_id' => $userId,
                'nip' => '19800101'.str_pad((string) $userId, 6, '0', STR_PAD_LEFT),
                'department' => 'Ilmu Komputer',
                'phone' => '08123456789',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $supervisor = DB::table('supervisors')->where('id', $id)->first();
        }

        return $supervisor;
    }

    /**
     * Resolve recipient student user IDs for an internship (including group members when applicable).
     *
     * @return Collection<int, int>
     */
    protected function resolveInternshipRecipientUserIds(int $primaryStudentUserId, ?int $groupId): Collection
    {
        $userIds = collect([$primaryStudentUserId]);

        if ($groupId !== null) {
            $memberUserIds = DB::table('internship_group_members')
                ->join('students', 'students.id', '=', 'internship_group_members.student_id')
                ->where('internship_group_members.group_id', $groupId)
                ->pluck('students.user_id');

            $userIds = $userIds->merge($memberUserIds);
        }

        return $userIds->filter()->map(fn ($id): int => (int) $id)->unique()->values();
    }
}
