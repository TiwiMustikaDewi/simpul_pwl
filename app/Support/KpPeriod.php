<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class KpPeriod
{
    public const PERIOD_ONE = 1;

    public const PERIOD_TWO = 2;

    /**
     * Daftar pilihan periode pelaksanaan KP dalam satu tahun pelajaran.
     *
     * @return array<int, string>
     */
    public static function periodOptions(): array
    {
        return [
            self::PERIOD_ONE => 'Periode 1 (Desember – Februari)',
            self::PERIOD_TWO => 'Periode 2 (Juni – Agustus)',
        ];
    }

    /**
     * Label singkat bulan pelaksanaan periode KP.
     */
    public static function shortMonths(int $period): string
    {
        return $period === self::PERIOD_TWO ? 'Jun–Agu' : 'Des–Feb';
    }

    /**
     * Menentukan Tahun Pelajaran dan Periode KP dari tanggal mulai.
     *
     * @return array{academic_year: string, kp_period: int, label: string, short_months: string}
     */
    public static function inferFromDate(CarbonInterface|string|null $date = null): array
    {
        $parsed = $date instanceof CarbonInterface
            ? $date
            : ($date ? Carbon::parse($date) : now());

        $year = $parsed->year;
        $month = $parsed->month;

        if ($month === 12 || $month >= 9) {
            $academicYear = sprintf('%d/%d', $year, $year + 1);
            $period = self::PERIOD_ONE;
        } elseif ($month >= 6 && $month <= 8) {
            $academicYear = sprintf('%d/%d', $year - 1, $year);
            $period = self::PERIOD_TWO;
        } else {
            $academicYear = sprintf('%d/%d', $year - 1, $year);
            $period = self::PERIOD_ONE;
        }

        return [
            'academic_year' => $academicYear,
            'kp_period' => $period,
            'short_months' => self::shortMonths($period),
            'label' => self::formatLabel($academicYear, $period),
        ];
    }

    /**
     * Mengembalikan periode KP aktif saat ini.
     *
     * @return array{academic_year: string, kp_period: int, label: string, short_months: string}
     */
    public static function current(): array
    {
        return self::inferFromDate(now());
    }

    /**
     * Menyelesaikan nilai Tahun Pelajaran dan Periode KP dari input eksplisit atau tanggal mulai.
     *
     * @return array{academic_year: string, kp_period: int}
     */
    public static function resolve(?string $startDate, ?string $academicYear = null, ?int $kpPeriod = null): array
    {
        $hasValidYear = is_string($academicYear) && preg_match('/^\d{4}\/\d{4}$/', trim($academicYear)) === 1;
        $hasValidPeriod = in_array($kpPeriod, [self::PERIOD_ONE, self::PERIOD_TWO], true);

        if ($hasValidYear && $hasValidPeriod) {
            return [
                'academic_year' => trim((string) $academicYear),
                'kp_period' => (int) $kpPeriod,
            ];
        }

        $inferred = self::inferFromDate($startDate);

        return [
            'academic_year' => $hasValidYear ? trim((string) $academicYear) : $inferred['academic_year'],
            'kp_period' => $hasValidPeriod ? (int) $kpPeriod : $inferred['kp_period'],
        ];
    }

    /**
     * Menghasilkan daftar pilihan Tahun Pelajaran terurut dari terbaru ke terlama.
     *
     * @param  iterable<int, string|null>  $existingYears
     * @return array<int, string>
     */
    public static function academicYearOptions(iterable $existingYears = []): array
    {
        $current = self::current()['academic_year'];
        $startYear = (int) explode('/', $current)[0];
        $years = [];

        for ($offset = -2; $offset <= 1; $offset++) {
            $base = $startYear + $offset;
            $years[] = sprintf('%d/%d', $base, $base + 1);
        }

        foreach ($existingYears as $year) {
            if (is_string($year) && preg_match('/^\d{4}\/\d{4}$/', trim($year)) === 1) {
                $years[] = trim($year);
            }
        }

        $uniqueYears = array_values(array_unique($years));
        rsort($uniqueYears, SORT_STRING);

        return $uniqueYears;
    }

    /**
     * Mengembalikan rentang tanggal rekomendasi untuk Tahun Pelajaran & Periode tertentu.
     *
     * @return array{start_date: string, end_date: string}
     */
    public static function suggestedDateRange(string $academicYear, int $period): array
    {
        $parts = explode('/', $academicYear);
        $startYear = (int) ($parts[0] ?? now()->year);
        $endYear = (int) ($parts[1] ?? ($startYear + 1));

        if ($period === self::PERIOD_TWO) {
            return [
                'start_date' => sprintf('%04d-06-01', $endYear),
                'end_date' => sprintf('%04d-08-31', $endYear),
            ];
        }

        $febLastDay = Carbon::create($endYear, 2, 1)->endOfMonth()->day;

        return [
            'start_date' => sprintf('%04d-12-01', $startYear),
            'end_date' => sprintf('%04d-02-%02d', $endYear, $febLastDay),
        ];
    }

    /**
     * Format label ringkas Tahun Pelajaran dan Periode KP.
     */
    public static function formatLabel(?string $academicYear, ?int $period, ?string $startDate = null): string
    {
        if (! $academicYear || ! $period) {
            $inferred = self::inferFromDate($startDate);
            $academicYear ??= $inferred['academic_year'];
            $period ??= $inferred['kp_period'];
        }

        return sprintf('TA %s · Periode %d (%s)', $academicYear, $period, self::shortMonths((int) $period));
    }
}
