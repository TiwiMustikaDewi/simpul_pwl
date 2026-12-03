<?php

namespace App\Support;

use Illuminate\Support\Collection;

class LogbookTrend
{
    /**
     * Menyusun deret tren bulanan aktivitas logbook beserta ringkasannya.
     *
     * @param  iterable<int, object{date: mixed, status: string}>  $rows
     * @return array{monthlyLogTrend: Collection<int, object>, logSummary: array{total: int, approved: int, pending: int}}
     */
    public static function build(iterable $rows, int $months = 6): array
    {
        $monthRangeStartKey = now()->startOfMonth()->subMonths($months - 1)->format('Y-m');
        $monthlyCounts = [];
        $totalAll = 0;
        $approvedAll = 0;
        $pendingAll = 0;

        foreach ($rows as $row) {
            $totalAll++;
            if ($row->status === 'approved') {
                $approvedAll++;
            } elseif (in_array($row->status, ['submitted', 'revision'], true)) {
                $pendingAll++;
            }

            $monthKey = substr((string) $row->date, 0, 7);
            if ($monthKey < $monthRangeStartKey) {
                continue;
            }

            if (! isset($monthlyCounts[$monthKey])) {
                $monthlyCounts[$monthKey] = ['total' => 0, 'approved' => 0, 'pending' => 0];
            }

            $monthlyCounts[$monthKey]['total']++;
            if ($row->status === 'approved') {
                $monthlyCounts[$monthKey]['approved']++;
            } else {
                $monthlyCounts[$monthKey]['pending']++;
            }
        }

        $monthlyLogTrend = collect();
        for ($offset = $months - 1; $offset >= 0; $offset--) {
            $cursor = now()->startOfMonth()->subMonths($offset);
            $monthKey = $cursor->format('Y-m');
            $counts = $monthlyCounts[$monthKey] ?? ['total' => 0, 'approved' => 0, 'pending' => 0];

            $monthlyLogTrend->push((object) [
                'month_key' => $monthKey,
                'label' => $cursor->locale('id')->translatedFormat('M Y'),
                'short_label' => $cursor->locale('id')->translatedFormat('M'),
                'total_logs' => $counts['total'],
                'approved_logs' => $counts['approved'],
                'pending_logs' => $counts['pending'],
            ]);
        }

        return [
            'monthlyLogTrend' => $monthlyLogTrend,
            'logSummary' => [
                'total' => $totalAll,
                'approved' => $approvedAll,
                'pending' => $pendingAll,
            ],
        ];
    }
}
