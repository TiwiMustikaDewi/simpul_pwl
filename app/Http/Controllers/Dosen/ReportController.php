<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dosen\Concerns\ResolvesSupervisor;
use App\Support\UploadStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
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

        $selectedStudent = null;
        if ($studentFilter !== null) {
            $selectedStudent = DB::table('internships')
                ->join('students', 'students.id', '=', 'internships.student_id')
                ->join('users', 'users.id', '=', 'students.user_id')
                ->join('companies', 'companies.id', '=', 'internships.company_id')
                ->where('internships.supervisor_id', $supervisor->id)
                ->where('internships.id', $studentFilter)
                ->select([
                    'internships.id as internship_id',
                    'internships.title as internship_title',
                    'internships.application_code',
                    'users.name',
                    'students.npm',
                    'companies.name as company_name',
                ])
                ->first();
        }

        $studentFilter = $selectedStudent ? (int) $selectedStudent->internship_id : null;

        $baseQuery = DB::table('internship_reports')
            ->join('internships', 'internships.id', '=', 'internship_reports.internship_id')
            ->where('internships.supervisor_id', $supervisor->id);

        if ($studentFilter !== null) {
            $baseQuery->where('internship_reports.internship_id', $studentFilter);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'submitted' => (clone $baseQuery)->where('internship_reports.status', 'submitted')->count(),
            'approved' => (clone $baseQuery)->where('internship_reports.status', 'approved')->count(),
            'revision' => (clone $baseQuery)->where('internship_reports.status', 'revision')->count(),
        ];

        $students = null;
        $studentFilterCounts = [
            'all' => 0,
            'submitted' => 0,
            'approved' => 0,
            'revision' => 0,
        ];
        $reports = collect();

        if ($selectedStudent === null) {
            $reportStats = DB::table('internship_reports')
                ->select([
                    'internship_id',
                    DB::raw('COUNT(*) as total_reports'),
                    DB::raw("COUNT(CASE WHEN status = 'submitted' THEN 1 END) as submitted_reports"),
                    DB::raw("COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_reports"),
                    DB::raw("COUNT(CASE WHEN status = 'revision' THEN 1 END) as revision_reports"),
                    DB::raw('MAX(created_at) as latest_report_at'),
                ])
                ->groupBy('internship_id');

            $studentCountBase = DB::table('internships')
                ->joinSub($reportStats, 'report_stats', 'report_stats.internship_id', '=', 'internships.id')
                ->where('internships.supervisor_id', $supervisor->id);

            $studentFilterCounts = [
                'all' => (clone $studentCountBase)->count(),
                'submitted' => (clone $studentCountBase)->where('report_stats.submitted_reports', '>', 0)->count(),
                'approved' => (clone $studentCountBase)->where('report_stats.approved_reports', '>', 0)->count(),
                'revision' => (clone $studentCountBase)->where('report_stats.revision_reports', '>', 0)->count(),
            ];

            $studentQuery = DB::table('internships')
                ->join('students', 'students.id', '=', 'internships.student_id')
                ->join('users', 'users.id', '=', 'students.user_id')
                ->join('companies', 'companies.id', '=', 'internships.company_id')
                ->joinSub($reportStats, 'report_stats', 'report_stats.internship_id', '=', 'internships.id')
                ->where('internships.supervisor_id', $supervisor->id)
                ->select([
                    'internships.id as internship_id',
                    'internships.title as internship_title',
                    'internships.application_code',
                    'users.name as student_name',
                    'students.npm',
                    'companies.name as company_name',
                    'report_stats.total_reports',
                    'report_stats.submitted_reports',
                    'report_stats.approved_reports',
                    'report_stats.revision_reports',
                    'report_stats.latest_report_at',
                ]);

            if ($statusFilter === 'submitted') {
                $studentQuery->where('report_stats.submitted_reports', '>', 0);
            } elseif ($statusFilter === 'approved') {
                $studentQuery->where('report_stats.approved_reports', '>', 0);
            } elseif ($statusFilter === 'revision') {
                $studentQuery->where('report_stats.revision_reports', '>', 0);
            }

            if ($search !== '') {
                $searchTerm = "%{$search}%";
                $studentQuery->where(function ($q) use ($searchTerm): void {
                    $q->whereRaw('LOWER(users.name) LIKE LOWER(?)', [$searchTerm])
                        ->orWhereRaw('LOWER(students.npm) LIKE LOWER(?)', [$searchTerm])
                        ->orWhereRaw('LOWER(companies.name) LIKE LOWER(?)', [$searchTerm])
                        ->orWhereRaw("LOWER(COALESCE(internships.title, '')) LIKE LOWER(?)", [$searchTerm]);
                });
            }

            $students = $studentQuery
                ->orderByRaw('CASE WHEN report_stats.submitted_reports > 0 THEN 0 ELSE 1 END')
                ->orderByDesc('report_stats.latest_report_at')
                ->orderBy('users.name')
                ->paginate(10)
                ->withQueryString();

            $pageInternshipIds = $students->getCollection()->pluck('internship_id');
            $latestReports = $pageInternshipIds->isEmpty()
                ? collect()
                : DB::table('internship_reports')
                    ->whereIn('internship_id', $pageInternshipIds)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get(['internship_id', 'title', 'status', 'created_at'])
                    ->unique('internship_id')
                    ->keyBy('internship_id');

            $students->getCollection()->transform(function (object $student) use ($latestReports): object {
                $latest = $latestReports->get($student->internship_id);
                $student->latest_report_title = $latest?->title;
                $student->latest_report_status = $latest?->status;

                return $student;
            });
        } else {
            $query = DB::table('internship_reports')
                ->join('internships', 'internships.id', '=', 'internship_reports.internship_id')
                ->join('students', 'students.id', '=', 'internships.student_id')
                ->join('users', 'users.id', '=', 'students.user_id')
                ->join('companies', 'companies.id', '=', 'internships.company_id')
                ->where('internships.supervisor_id', $supervisor->id)
                ->where('internship_reports.internship_id', $studentFilter)
                ->select([
                    'internship_reports.*',
                    'internships.title as internship_title',
                    'users.name as student_name',
                    'students.npm',
                    'companies.name as company_name',
                ]);

            if ($statusFilter !== 'all') {
                $query->where('internship_reports.status', $statusFilter);
            }

            $reports = $query
                ->orderByDesc('internship_reports.created_at')
                ->orderByDesc('internship_reports.id')
                ->paginate(10)
                ->withQueryString();
        }

        return view('dosen.laporan.index', compact(
            'selectedStudent',
            'students',
            'studentFilter',
            'studentFilterCounts',
            'reports',
            'statusFilter',
            'search',
            'counts'
        ));
    }

    public function review(Request $request, int $reportId): RedirectResponse
    {
        $supervisor = $this->getSupervisor();

        $validated = $request->validate([
            'status' => ['required', 'in:approved,revision'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        $report = DB::table('internship_reports')
            ->join('internships', 'internships.id', '=', 'internship_reports.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->where('internship_reports.id', $reportId)
            ->where('internships.supervisor_id', $supervisor->id)
            ->select('internship_reports.*', 'internships.group_id', 'students.user_id as student_user_id')
            ->first();

        abort_if(! $report, 404, 'Data laporan tidak ditemukan atau bukan bimbingan Anda.');

        $feedback = trim((string) ($validated['feedback'] ?? ''));

        DB::table('internship_reports')
            ->where('id', $reportId)
            ->update([
                'status' => $validated['status'],
                'feedback' => $feedback !== '' ? $feedback : null,
                'updated_at' => now(),
            ]);

        $statusText = $validated['status'] === 'approved' ? 'Disetujui' : 'Perlu Revisi';
        $feedbackMsg = $feedback !== '' ? "\nCatatan: ".$feedback : '';
        $recipientIds = $this->resolveInternshipRecipientUserIds(
            (int) $report->student_user_id,
            $report->group_id ? (int) $report->group_id : null
        );
        $now = now();

        DB::table('notifications')->insert(
            $recipientIds->map(fn (int $recipientId): array => [
                'user_id' => $recipientId,
                'title' => "Laporan Akhir KP {$statusText}",
                'message' => "Laporan akhir '{$report->title}' telah diperiksa oleh dosen pembimbing. Status: {$statusText}.{$feedbackMsg}",
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all()
        );

        return back()->with('success', "Laporan akhir berhasil ditinjau (Status: {$statusText}).");
    }

    public function download(int $reportId): BinaryFileResponse|StreamedResponse|RedirectResponse
    {
        $supervisor = $this->getSupervisor();

        $report = DB::table('internship_reports')
            ->join('internships', 'internships.id', '=', 'internship_reports.internship_id')
            ->where('internship_reports.id', $reportId)
            ->where('internships.supervisor_id', $supervisor->id)
            ->select('internship_reports.*')
            ->first();

        abort_if(! $report, 404, 'Laporan tidak ditemukan.');

        if (! $report->file_path) {
            return back()->with('error', 'Berkas fisik laporan belum diunggah atau tidak ditemukan di penyimpanan server.');
        }

        $extension = strtolower(pathinfo($report->file_path, PATHINFO_EXTENSION));
        $downloadName = Str::slug($report->title) ?: 'laporan-'.$report->id;
        if ($extension !== '') {
            $downloadName .= '.'.$extension;
        }

        $uploadDisk = UploadStorage::resolveDiskWithFile($report->file_path);
        if ($uploadDisk !== null) {
            return $uploadDisk->download($report->file_path, $downloadName, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if (Storage::exists($report->file_path)) {
            return Storage::download($report->file_path, $downloadName, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if (file_exists(public_path($report->file_path))) {
            return response()->download(public_path($report->file_path), $downloadName, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return back()->with('error', "Berkas fisik laporan ('{$report->file_path}') belum diunggah atau tidak ditemukan di penyimpanan server.");
    }
}
