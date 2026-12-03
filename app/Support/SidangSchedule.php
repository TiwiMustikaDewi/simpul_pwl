<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SidangSchedule
{
    /**
     * Daftar ruang seminar resmi untuk pelaksanaan Sidang KP.
     *
     * @var array<int, string>
     */
    public const ROOMS = [
        'Ruang Seminar A',
        'Ruang Seminar B',
        'Ruang Seminar C',
        'Ruang Seminar D',
    ];

    /**
     * @return array<int, string>
     */
    public static function rooms(): array
    {
        return self::ROOMS;
    }

    /**
     * Periksa apakah waktu dan ruang seminar sudah dibooking pada rentang +/- 59 menit.
     */
    public static function hasConflict(
        CarbonInterface|string $dateTime,
        string $room,
        ?int $ignoreSidangId = null
    ): bool {
        $target = $dateTime instanceof CarbonInterface ? Carbon::instance($dateTime) : Carbon::parse($dateTime);
        $normalizedRoom = mb_strtolower(trim($room));

        if ($normalizedRoom === '') {
            return false;
        }

        $windowStart = $target->copy()->subMinutes(59)->format('Y-m-d H:i:s');
        $windowEnd = $target->copy()->addMinutes(59)->format('Y-m-d H:i:s');

        return DB::table('sidang_kps')
            ->where('status', 'scheduled')
            ->whereNotNull('sidang_date')
            ->whereNotNull('room')
            ->whereRaw('LOWER(TRIM(room)) = ?', [$normalizedRoom])
            ->whereBetween('sidang_date', [$windowStart, $windowEnd])
            ->when($ignoreSidangId !== null, fn ($q) => $q->where('id', '!=', $ignoreSidangId))
            ->exists();
    }

    /**
     * Ambil daftar slot jadwal sidang aktif yang sudah dibooking.
     *
     * @return Collection<int, object>
     */
    public static function upcomingBookings(?int $ignoreSidangId = null): Collection
    {
        return DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->where('sidang_kps.status', 'scheduled')
            ->whereNotNull('sidang_kps.sidang_date')
            ->whereNotNull('sidang_kps.room')
            ->when($ignoreSidangId !== null, fn ($q) => $q->where('sidang_kps.id', '!=', $ignoreSidangId))
            ->orderBy('sidang_kps.sidang_date')
            ->get([
                'sidang_kps.id',
                'sidang_kps.sidang_date',
                'sidang_kps.room',
                'users.name as student_name',
                'students.npm',
            ]);
    }
}
