<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dosen\Concerns\ResolvesSupervisor;
use App\Support\KpClassification;
use App\Support\KpPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BimbinganController extends Controller
{
    use ResolvesSupervisor;

    public function index(Request $request): View
    {
        $supervisor = $this->getSupervisor();

        $allowedStatuses = ['all', 'applying', 'in_progress', 'completed'];
        $requestedStatus = (string) $request->query('status', 'all');
        if ($requestedStatus === 'approved' || $requestedStatus === 'pending') {
            $requestedStatus = 'applying';
        }
        $statusFilter = in_array($requestedStatus, $allowedStatuses, true) ? $requestedStatus : 'all';
        $search = trim((string) $request->query('q', ''));

        $existingYears = DB::table('internships')
            ->where('supervisor_id', $supervisor->id)
            ->whereNotNull('academic_year')
            ->distinct()
            ->pluck('academic_year');
        $academicYearOptions = KpPeriod::academicYearOptions($existingYears);
        $periodOptions = KpPeriod::periodOptions();

        $requestedYear = trim((string) $request->query('academic_year', 'all'));
        $yearFilter = ($requestedYear !== 'all' && preg_match('/^\d{4}\/\d{4}$/', $requestedYear) === 1)
            ? $requestedYear
            : 'all';

        $requestedPeriod = (string) $request->query('kp_period', 'all');
        $periodFilter = in_array($requestedPeriod, ['1', '2'], true) ? (int) $requestedPeriod : null;

        // Subquery log counts
        $logStats = DB::table('internship_logs')
            ->select(
                'internship_id',
                DB::raw('COUNT(*) as total_logs'),
                DB::raw("COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_logs"),
                DB::raw("COUNT(CASE WHEN status = 'submitted' THEN 1 END) as pending_logs")
            )
            ->groupBy('internship_id');

        // Subquery report count
        $reportStats = DB::table('internship_reports')
            ->select(
                'internship_id',
                DB::raw('COUNT(*) as total_reports')
            )
            ->groupBy('internship_id');

        $query = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('sidang_kps', 'sidang_kps.internship_id', '=', 'internships.id')
            ->leftJoinSub($logStats, 'log_stats', 'log_stats.internship_id', '=', 'internships.id')
            ->leftJoinSub($reportStats, 'report_stats', 'report_stats.internship_id', '=', 'internships.id')
            ->where('internships.supervisor_id', $supervisor->id)
            ->select([
                'internships.id',
                'internships.application_code',
                'internships.type',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.academic_year',
                'internships.kp_period',
                'internships.status',
                'internships.group_id',
                'users.name as student_name',
                'users.email as student_email',
                'students.npm',
                'students.major',
                'companies.name as company_name',
                'companies.city as company_city',
                'sidang_kps.status as sidang_status',
                'sidang_kps.grade as sidang_grade',
                'sidang_kps.sidang_date',
                DB::raw('COALESCE(log_stats.total_logs, 0) as total_logs'),
                DB::raw('COALESCE(log_stats.approved_logs, 0) as approved_logs'),
                DB::raw('COALESCE(log_stats.pending_logs, 0) as pending_logs'),
                DB::raw('COALESCE(report_stats.total_reports, 0) as total_reports'),
            ]);

        if ($yearFilter !== 'all') {
            $query->where('internships.academic_year', $yearFilter);
        }

        if ($periodFilter !== null) {
            $query->where('internships.kp_period', $periodFilter);
        }

        if ($search !== '') {
            $searchTerm = "%{$search}%";
            $query->where(function ($q) use ($searchTerm): void {
                $q->whereRaw('LOWER(users.name) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw('LOWER(students.npm) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw('LOWER(companies.name) LIKE LOWER(?)', [$searchTerm]);
            });
        }

        $internships = $query->orderByDesc('internships.updated_at')->get();

        $latestReports = $internships->isEmpty()
            ? collect()
            : DB::table('internship_reports')
                ->whereIn('internship_id', $internships->pluck('id'))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get(['internship_id', 'status'])
                ->unique('internship_id')
                ->keyBy('internship_id');

        $internships->each(function (object $item) use ($latestReports): void {
            $item->latest_report_status = $latestReports->get($item->id)?->status;
            $item->classification = KpClassification::classify(
                (string) $item->status,
                $item->end_date ? (string) $item->end_date : null,
                $item->sidang_status !== null,
            );
        });

        // Status counts scoped to active year & period filters using 3-stage KP classification
        $countsBaseRows = DB::table('internships')
            ->leftJoin('sidang_kps', 'sidang_kps.internship_id', '=', 'internships.id')
            ->where('internships.supervisor_id', $supervisor->id)
            ->when($yearFilter !== 'all', fn ($q) => $q->where('internships.academic_year', $yearFilter))
            ->when($periodFilter !== null, fn ($q) => $q->where('internships.kp_period', $periodFilter))
            ->get(['internships.status', 'internships.end_date', 'sidang_kps.status as sidang_status'])
            ->map(fn (object $row): string => KpClassification::classify(
                (string) $row->status,
                $row->end_date ? (string) $row->end_date : null,
                $row->sidang_status !== null,
            )['key']);

        $counts = [
            'all' => $countsBaseRows->count(),
            'applying' => $countsBaseRows->filter(fn (string $key): bool => $key === KpClassification::KEY_APPLYING)->count(),
            'in_progress' => $countsBaseRows->filter(fn (string $key): bool => $key === KpClassification::KEY_IN_PROGRESS)->count(),
            'completed' => $countsBaseRows->filter(fn (string $key): bool => $key === KpClassification::KEY_COMPLETED)->count(),
        ];

        if ($statusFilter !== 'all') {
            $internships = $internships
                ->filter(fn (object $item): bool => $item->classification['key'] === $statusFilter)
                ->values();
        }

        return view('dosen.bimbingan.index', compact(
            'internships',
            'statusFilter',
            'search',
            'counts',
            'academicYearOptions',
            'periodOptions',
            'yearFilter',
            'periodFilter'
        ));
    }

    public function show(int $internshipId): View
    {
        $supervisor = $this->getSupervisor();
        $internship = $this->findSupervisedInternship($internshipId, $supervisor->id);
        $stageState = $this->buildStageState($internship, $internshipId);
        $groupMembers = $this->loadGroupMembers($internship);

        return view('dosen.bimbingan.show', [
            'internship' => $internship,
            'groupMembers' => $groupMembers,
            'activeStage' => 'info',
            ...$stageState,
        ]);
    }

    public function logbook(Request $request, int $internshipId): View|RedirectResponse
    {
        $supervisor = $this->getSupervisor();
        $internship = $this->findSupervisedInternship($internshipId, $supervisor->id);
        $stageState = $this->buildStageState($internship, $internshipId);

        if (! $stageState['stages']['logbook']['unlocked']) {
            return to_route('dosen.students.show', $internshipId)
                ->with('error', $stageState['stages']['logbook']['lock_reason']);
        }

        $allowedStatuses = ['all', 'submitted', 'approved', 'revision'];
        $requestedStatus = (string) $request->query('status', 'all');
        $statusFilter = in_array($requestedStatus, $allowedStatuses, true) ? $requestedStatus : 'all';
        $search = trim((string) $request->query('q', ''));

        $logsQuery = DB::table('internship_logs')
            ->where('internship_id', $internshipId);

        if ($statusFilter !== 'all') {
            $logsQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $searchTerm = '%'.$search.'%';
            $logsQuery->where(function ($query) use ($searchTerm): void {
                $query->whereRaw('LOWER(activity) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE LOWER(?)", [$searchTerm])
                    ->orWhereRaw("LOWER(COALESCE(output, '')) LIKE LOWER(?)", [$searchTerm]);
            });
        }

        $logs = $logsQuery
            ->orderByRaw("CASE status WHEN 'submitted' THEN 0 WHEN 'revision' THEN 1 ELSE 2 END")
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('dosen.bimbingan.logbook', [
            'internship' => $internship,
            'logs' => $logs,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'activeStage' => 'logbook',
            ...$stageState,
        ]);
    }

    public function reports(int $internshipId): View|RedirectResponse
    {
        $supervisor = $this->getSupervisor();
        $internship = $this->findSupervisedInternship($internshipId, $supervisor->id);
        $stageState = $this->buildStageState($internship, $internshipId);

        if (! $stageState['stages']['reports']['unlocked']) {
            $fallbackRoute = $stageState['stages']['logbook']['unlocked']
                ? 'dosen.students.logbook'
                : 'dosen.students.show';

            return to_route($fallbackRoute, $internshipId)
                ->with('error', $stageState['stages']['reports']['lock_reason']);
        }

        $reports = DB::table('internship_reports')
            ->where('internship_id', $internshipId)
            ->orderByDesc('created_at')
            ->get();

        return view('dosen.bimbingan.reports', [
            'internship' => $internship,
            'reports' => $reports,
            'activeStage' => 'reports',
            ...$stageState,
        ]);
    }

    public function sidang(int $internshipId): View|RedirectResponse
    {
        $supervisor = $this->getSupervisor();
        $internship = $this->findSupervisedInternship($internshipId, $supervisor->id);
        $stageState = $this->buildStageState($internship, $internshipId);

        if (! $stageState['stages']['sidang']['unlocked']) {
            $fallbackRoute = $stageState['stages']['reports']['unlocked']
                ? 'dosen.students.reports'
                : ($stageState['stages']['logbook']['unlocked'] ? 'dosen.students.logbook' : 'dosen.students.show');

            return to_route($fallbackRoute, $internshipId)
                ->with('error', $stageState['stages']['sidang']['lock_reason']);
        }

        return view('dosen.bimbingan.sidang', [
            'internship' => $internship,
            'activeStage' => 'sidang',
            ...$stageState,
        ]);
    }

    private function findSupervisedInternship(int $internshipId, int $supervisorId): object
    {
        $internship = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->where('internships.id', $internshipId)
            ->where('internships.supervisor_id', $supervisorId)
            ->select([
                'internships.*',
                'users.name as student_name',
                'users.email as student_email',
                'students.npm',
                'students.major',
                'students.phone as student_phone',
                'companies.name as company_name',
                'companies.address as company_address',
                'companies.city as company_city',
                'companies.contact_person as company_contact',
                'companies.phone as company_phone',
            ])
            ->first();

        abort_if(! $internship, 404, 'Data bimbingan KP tidak ditemukan atau bukan bimbingan Anda.');

        return $internship;
    }

    /**
     * @return Collection<int, object>
     */
    private function loadGroupMembers(object $internship): Collection
    {
        if (! $internship->group_id) {
            return collect();
        }

        return DB::table('internship_group_members')
            ->join('students', 'students.id', '=', 'internship_group_members.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->where('internship_group_members.group_id', $internship->group_id)
            ->orderBy('users.name')
            ->get([
                'users.name',
                'students.npm',
                'students.major',
            ]);
    }

    /**
     * @return array{
     *     stages: array<string, array{unlocked: bool, completed: bool, lock_reason: string}>,
     *     logCounts: array{all: int, submitted: int, approved: int, revision: int},
     *     reportCounts: array{all: int, submitted: int, approved: int, revision: int},
     *     sidang: ?object
     * }
     */
    private function buildStageState(object $internship, int $internshipId): array
    {
        $logRowCounts = DB::table('internship_logs')
            ->where('internship_id', $internshipId)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $logCounts = [
            'all' => (int) $logRowCounts->sum(),
            'submitted' => (int) ($logRowCounts['submitted'] ?? 0),
            'approved' => (int) ($logRowCounts['approved'] ?? 0),
            'revision' => (int) ($logRowCounts['revision'] ?? 0),
        ];

        $reportRowCounts = DB::table('internship_reports')
            ->where('internship_id', $internshipId)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $reportCounts = [
            'all' => (int) $reportRowCounts->sum(),
            'submitted' => (int) ($reportRowCounts['submitted'] ?? 0),
            'approved' => (int) ($reportRowCounts['approved'] ?? 0),
            'revision' => (int) ($reportRowCounts['revision'] ?? 0),
        ];

        $sidang = DB::table('sidang_kps')
            ->where('internship_id', $internshipId)
            ->first();

        $isCompletedKp = $internship->status === 'completed';
        $infoCompleted = $isCompletedKp || in_array($internship->status, ['approved', 'in_progress'], true);
        $logbookCompleted = $isCompletedKp || (
            $logCounts['all'] > 0
            && $logCounts['approved'] > 0
            && $logCounts['submitted'] === 0
            && $logCounts['revision'] === 0
        );
        $reportsCompleted = $isCompletedKp || (
            $reportCounts['all'] > 0
            && $reportCounts['approved'] > 0
            && $reportCounts['submitted'] === 0
            && $reportCounts['revision'] === 0
        );
        $sidangCompleted = $isCompletedKp || ($sidang !== null && $sidang->status === 'completed');

        $stages = [
            'info' => [
                'unlocked' => true,
                'completed' => $infoCompleted,
                'lock_reason' => '',
            ],
            'logbook' => [
                'unlocked' => $infoCompleted,
                'completed' => $logbookCompleted,
                'lock_reason' => 'Tahap Logbook Harian belum dapat diakses sebelum pelaksanaan KP berstatus Disetujui atau Sedang Berjalan.',
            ],
            'reports' => [
                'unlocked' => $infoCompleted && $logbookCompleted,
                'completed' => $reportsCompleted,
                'lock_reason' => 'Tahap Laporan Akhir belum dapat diakses. Pastikan minimal 1 logbook telah disetujui dan tidak ada logbook yang masih menunggu review atau perlu revisi.',
            ],
            'sidang' => [
                'unlocked' => $infoCompleted && $logbookCompleted && $reportsCompleted,
                'completed' => $sidangCompleted,
                'lock_reason' => 'Tahap Sidang & Nilai belum dapat diakses sebelum laporan akhir mahasiswa diunggah dan disetujui oleh dosen pembimbing.',
            ],
        ];

        return [
            'stages' => $stages,
            'logCounts' => $logCounts,
            'reportCounts' => $reportCounts,
            'sidang' => $sidang,
        ];
    }
}
