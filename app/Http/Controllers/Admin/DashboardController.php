<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\KpPeriod;
use App\Support\LogbookTrend;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $currentPeriod = KpPeriod::current();
        $period = $currentPeriod['label'];

        $stats = [
            'students' => DB::table('students')->count(),
            'supervisors' => DB::table('supervisors')->count(),
            'companies' => DB::table('companies')->count(),
            'pending' => DB::table('internships')
                ->where('status', 'pending')
                ->orWhere(function ($query): void {
                    $query->where('status', 'letter_issued')
                        ->where('company_confirmation_status', 'pending');
                })
                ->count(),
            // KP disetujui / berjalan yang belum punya dosen pembimbing
            'unassigned' => DB::table('internships')
                ->whereIn('status', ['approved', 'in_progress'])
                ->whereNull('supervisor_id')
                ->count(),
        ];

        // Hasil: ['pending' => 3, 'approved' => 5, ...]
        $statusCounts = DB::table('internships')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        // Sidang yang masih aktif (diajukan / terjadwal)
        $sidang = DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->whereIn('sidang_kps.status', ['submitted', 'scheduled'])
            ->orderByRaw('sidang_kps.sidang_date IS NULL')
            ->orderBy('sidang_kps.sidang_date')
            ->limit(5)
            ->get([
                'sidang_kps.id',
                'sidang_kps.sidang_date',
                'sidang_kps.room',
                'sidang_kps.status',
                'users.name as student_name',
            ]);

        // Pengalaman KP yang belum divalidasi
        $experiences = DB::table('internship_experiences')
            ->join('students', 'students.id', '=', 'internship_experiences.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internship_experiences.company_id')
            ->where('internship_experiences.is_validated', false)
            ->orderByDesc('internship_experiences.created_at')
            ->limit(5)
            ->get([
                'internship_experiences.id',
                'internship_experiences.position',
                'users.name as student_name',
                'companies.name as company_name',
            ]);

        // Tren aktivitas logbook 6 bulan terakhir (data nyata)
        $trendData = LogbookTrend::build(
            DB::table('internship_logs')->get(['date', 'status'])
        );
        $monthlyLogTrend = $trendData['monthlyLogTrend'];
        $logSummary = $trendData['logSummary'];

        // Sebaran pendaftar / peserta KP per instansi
        $companyDistribution = DB::table('companies')
            ->leftJoin('internships', 'internships.company_id', '=', 'companies.id')
            ->groupBy('companies.id', 'companies.name', 'companies.city')
            ->select([
                'companies.id',
                'companies.name',
                'companies.city',
                DB::raw('COUNT(internships.id) as total_internships'),
                DB::raw("COUNT(CASE WHEN internships.status IN ('approved', 'in_progress', 'completed') THEN 1 END) as active_internships"),
            ])
            ->orderByDesc('total_internships')
            ->orderBy('companies.name')
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'period',
            'stats',
            'statusCounts',
            'sidang',
            'experiences',
            'monthlyLogTrend',
            'logSummary',
            'companyDistribution'
        ));
    }
}
