<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dosen\Concerns\ResolvesSupervisor;
use App\Support\LogbookTrend;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LogbookController extends Controller
{
    use ResolvesSupervisor;

    public function index(Request $request): View
    {
        $supervisor = $this->getSupervisor();

        $allowedStatuses = ['all', 'submitted', 'approved', 'revision'];
        $requestedStatus = (string) $request->query('status', 'all');
        $statusFilter = in_array($requestedStatus, $allowedStatuses, true) ? $requestedStatus : 'all';
        $studentFilter = $request->filled('student_id') ? (int) $request->query('student_id') : null;
        $search = trim((string) $request->query('q', ''));

        // Supervised active students with logbook summary counts
        $myStudents = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('internship_logs', 'internship_logs.internship_id', '=', 'internships.id')
            ->where('internships.supervisor_id', $supervisor->id)
            ->where('users.is_active', true)
            ->groupBy('internships.id', 'users.name', 'students.npm', 'companies.name', 'internships.title')
            ->orderBy('users.name')
            ->get([
                'internships.id as internship_id',
                'users.name',
                'users.name as student_name',
                'students.npm',
                'companies.name as company_name',
                'internships.title as internship_title',
                DB::raw('COUNT(internship_logs.id) as total_logs'),
                DB::raw("COUNT(CASE WHEN internship_logs.status = 'approved' THEN 1 END) as approved_logs"),
                DB::raw("COUNT(CASE WHEN internship_logs.status = 'submitted' THEN 1 END) as submitted_logs"),
                DB::raw("COUNT(CASE WHEN internship_logs.status = 'revision' THEN 1 END) as revision_logs"),
            ]);

        $selectedStudent = $studentFilter
            ? $myStudents->firstWhere('internship_id', $studentFilter)
            : null;
        $studentFilter = $selectedStudent ? (int) $selectedStudent->internship_id : null;

        $logs = collect();
        if ($selectedStudent !== null) {
            $query = DB::table('internship_logs')
                ->join('internships', 'internships.id', '=', 'internship_logs.internship_id')
                ->join('students', 'students.id', '=', 'internships.student_id')
                ->join('users', 'users.id', '=', 'students.user_id')
                ->join('companies', 'companies.id', '=', 'internships.company_id')
                ->where('internships.supervisor_id', $supervisor->id)
                ->where('internship_logs.internship_id', $studentFilter)
                ->select([
                    'internship_logs.*',
                    'internships.title as internship_title',
                    'users.name as student_name',
                    'students.npm',
                    'companies.name as company_name',
                ]);

            if ($statusFilter !== 'all') {
                $query->where('internship_logs.status', $statusFilter);
            }

            if ($search !== '') {
                $searchTerm = '%'.$search.'%';
                $query->where(function ($subQuery) use ($searchTerm): void {
                    $subQuery->whereRaw('LOWER(internship_logs.activity) LIKE LOWER(?)', [$searchTerm])
                        ->orWhereRaw("LOWER(COALESCE(internship_logs.description, '')) LIKE LOWER(?)", [$searchTerm])
                        ->orWhereRaw("LOWER(COALESCE(internship_logs.output, '')) LIKE LOWER(?)", [$searchTerm]);
                });
            }

            $logs = $query
                ->orderByRaw("CASE internship_logs.status WHEN 'submitted' THEN 0 WHEN 'revision' THEN 1 ELSE 2 END")
                ->orderByDesc('internship_logs.date')
                ->orderByDesc('internship_logs.id')
                ->paginate(10)
                ->withQueryString();
        }

        // Summary counts (scoped to selected student when viewing details, otherwise overall)
        $baseQuery = DB::table('internship_logs')
            ->join('internships', 'internships.id', '=', 'internship_logs.internship_id')
            ->where('internships.supervisor_id', $supervisor->id);

        if ($studentFilter) {
            $baseQuery->where('internship_logs.internship_id', $studentFilter);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'submitted' => (clone $baseQuery)->where('internship_logs.status', 'submitted')->count(),
            'approved' => (clone $baseQuery)->where('internship_logs.status', 'approved')->count(),
            'revision' => (clone $baseQuery)->where('internship_logs.status', 'revision')->count(),
        ];

        $trendRows = DB::table('internship_logs')
            ->join('internships', 'internships.id', '=', 'internship_logs.internship_id')
            ->where('internships.supervisor_id', $supervisor->id)
            ->when($studentFilter !== null, fn ($q) => $q->where('internship_logs.internship_id', $studentFilter))
            ->get(['internship_logs.date', 'internship_logs.status']);

        $trendData = LogbookTrend::build($trendRows);

        return view('dosen.logbook.index', [
            'logs' => $logs,
            'myStudents' => $myStudents,
            'selectedStudent' => $selectedStudent,
            'statusFilter' => $statusFilter,
            'studentFilter' => $studentFilter,
            'search' => $search,
            'counts' => $counts,
            'monthlyLogTrend' => $trendData['monthlyLogTrend'],
            'logSummary' => $trendData['logSummary'],
        ]);
    }

    public function review(Request $request, int $logId): RedirectResponse
    {
        $supervisor = $this->getSupervisor();

        $validated = $request->validate([
            'status' => ['required', 'in:approved,revision'],
            'supervisor_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $log = DB::table('internship_logs')
            ->join('internships', 'internships.id', '=', 'internship_logs.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->where('internship_logs.id', $logId)
            ->where('internships.supervisor_id', $supervisor->id)
            ->select('internship_logs.*', 'internships.group_id', 'students.user_id as student_user_id')
            ->first();

        abort_if(! $log, 404, 'Data logbook tidak ditemukan atau bukan bimbingan Anda.');

        $note = trim((string) ($validated['supervisor_note'] ?? ''));

        DB::table('internship_logs')
            ->where('id', $logId)
            ->update([
                'status' => $validated['status'],
                'supervisor_note' => $note !== '' ? $note : null,
                'updated_at' => now(),
            ]);

        // Kirim notifikasi ke mahasiswa (termasuk anggota kelompok bila KP kelompok)
        $statusText = $validated['status'] === 'approved' ? 'Disetujui' : 'Perlu Revisi';
        $noteMsg = $note !== '' ? "\nCatatan: ".$note : '';
        $recipientIds = $this->resolveInternshipRecipientUserIds(
            (int) $log->student_user_id,
            $log->group_id ? (int) $log->group_id : null
        );
        $now = now();

        DB::table('notifications')->insert(
            $recipientIds->map(fn (int $recipientId): array => [
                'user_id' => $recipientId,
                'title' => "Logbook {$statusText}",
                'message' => "Logbook kegiatan tanggal {$log->date} ({$log->activity}) telah ditinjau oleh dosen pembimbing. Status: {$statusText}.{$noteMsg}",
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all()
        );

        return back()->with('success', "Logbook berhasil ditinjau (Status: {$statusText}).");
    }
}
