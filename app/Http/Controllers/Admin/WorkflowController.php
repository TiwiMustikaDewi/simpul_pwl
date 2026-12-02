<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Models\InternshipExperience;
use App\Models\InternshipReport;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkflowController extends Controller
{
    private const MONITORING_STATUS_OPTIONS = [
        'approved' => 'Disetujui',
        'in_progress' => 'Sedang berjalan',
        'completed' => 'Selesai',
    ];

    private const EDITABLE_MONITORING_STATUSES = ['approved', 'in_progress'];

    public function companies(Request $request): View
    {
        $search = trim($request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ])['search'] ?? '');

        $query = DB::table('companies')
            ->leftJoin('internships', 'internships.company_id', '=', 'companies.id')
            ->when($search !== '', function ($query) use ($search): void {
                $searchTerm = '%'.$search.'%';

                $query->where(function ($query) use ($searchTerm): void {
                    $query->whereRaw('LOWER(companies.name) LIKE LOWER(?)', [$searchTerm])
                        ->orWhereRaw('LOWER(companies.city) LIKE LOWER(?)', [$searchTerm]);
                });
            });

        $companies = $query
            ->select(
                'companies.id',
                'companies.name',
                'companies.address',
                'companies.city',
                'companies.contact_person',
                'companies.phone',
                DB::raw('COUNT(internships.id) as internship_count')
            )
            ->groupBy(
                'companies.id',
                'companies.name',
                'companies.address',
                'companies.city',
                'companies.contact_person',
                'companies.phone'
            )
            ->orderBy('companies.name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.workflow', [
            'section' => 'companies',
            'title' => 'Data Perusahaan',
            'description' => 'Kelola instansi tempat KP dan informasi kontaknya.',
            'companies' => $companies,
            'search' => $search,
        ]);
    }

    public function editCompany(int $company): View
    {
        $companyDetails = DB::table('companies')
            ->where('id', $company)
            ->first();

        abort_if($companyDetails === null, 404);

        $companyDetails->internship_count = DB::table('internships')
            ->where('company_id', $companyDetails->id)
            ->count();

        return view('admin.companies.edit', [
            'company' => $companyDetails,
            'title' => 'Edit Data Perusahaan',
        ]);
    }

    public function showCompany(int $company): View
    {
        $companyDetails = DB::table('companies')
            ->where('id', $company)
            ->first();

        abort_if($companyDetails === null, 404);

        $groupApplications = DB::table('internships')
            ->join('internship_groups', 'internship_groups.id', '=', 'internships.group_id')
            ->join('students as leaders', 'leaders.id', '=', 'internship_groups.leader_id')
            ->join('users as leader_users', 'leader_users.id', '=', 'leaders.user_id')
            ->where('internships.company_id', $company)
            ->where('internships.type', 'group')
            ->orderByDesc('internships.created_at')
            ->get([
                'internships.group_id',
                'internship_groups.name as group_name',
                'internship_groups.leader_id',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.status',
            ]);

        $groupIds = $groupApplications->pluck('group_id')->unique();
        $groupMembersByGroup = $groupIds->isEmpty()
            ? collect()
            : DB::table('internship_group_members')
                ->join('students', 'students.id', '=', 'internship_group_members.student_id')
                ->join('users', 'users.id', '=', 'students.user_id')
                ->whereIn('internship_group_members.group_id', $groupIds)
                ->orderBy('users.name')
                ->get([
                    'internship_group_members.group_id',
                    'students.id as student_id',
                    'students.npm',
                    'users.name',
                ])
                ->groupBy('group_id');

        return view('admin.companies.show', [
            'company' => $companyDetails,
            'groupApplicationsByGroup' => $groupApplications->groupBy('group_id'),
            'groupMembersByGroup' => $groupMembersByGroup,
            'title' => 'Detail Perusahaan',
        ]);
    }

    public function storeCompany(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'city' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        DB::table('companies')->insert([
            ...$validated,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return to_route('admin.companies.index')
            ->with('success', 'Data perusahaan berhasil ditambahkan.');
    }

    public function updateCompany(Request $request, int $company): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'city' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $updated = DB::table('companies')
            ->where('id', $company)
            ->update([
                ...$validated,
                'updated_at' => now(),
            ]);

        abort_if($updated === 0 && ! DB::table('companies')->where('id', $company)->exists(), 404);

        return to_route('admin.companies.index')
            ->with('success', 'Data perusahaan berhasil diperbarui.');
    }

    public function applications(): View
    {
        $applications = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->leftJoin('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->orderByRaw("CASE internships.status WHEN 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('internships.created_at')
            ->get([
                'internships.id',
                'internships.type',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.status',
                'internships.admin_note',
                'internships.created_at',
                'users.name as student_name',
                'students.npm',
                'companies.name as company_name',
                'supervisor_users.name as supervisor_name',
            ]);

        return view('admin.workflow', [
            'section' => 'applications',
            'title' => 'Verifikasi Pengajuan',
            'description' => 'Tinjau kesiapan KP, setujui pengajuan, atau kembalikan dengan catatan.',
            'applications' => $applications,
        ]);
    }

    public function editApplication(int $internship): View
    {
        $application = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->leftJoin('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->where('internships.id', $internship)
            ->first([
                'internships.id',
                'internships.type',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.status',
                'internships.admin_note',
                'users.name as student_name',
                'students.npm',
                'companies.name as company_name',
                'supervisor_users.name as supervisor_name',
            ]);

        abort_if($application === null, 404);

        return view('admin.applications.edit', [
            'application' => $application,
            'canChangeDecision' => in_array($application->status, ['pending', 'approved', 'rejected'], true),
            'title' => 'Detail Pengajuan KP',
        ]);
    }

    public function reviewApplication(Request $request, int $internship): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:5000'],
        ], [
            'admin_note.required_if' => 'Catatan wajib diisi saat pengajuan ditolak.',
        ]);

        $updated = DB::table('internships')
            ->where('id', $internship)
            ->whereIn('status', ['pending', 'approved', 'rejected'])
            ->update([
                'status' => $validated['decision'],
                'admin_note' => $validated['admin_note'] ?? null,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort_unless(DB::table('internships')->where('id', $internship)->exists(), 404);

            return back()->with('error', 'Keputusan tidak dapat diubah setelah KP berjalan atau selesai.');
        }

        return to_route('admin.applications.index')
            ->with('success', 'Keputusan verifikasi berhasil disimpan.');
    }

    public function groups(): View
    {
        $groupSupervisors = DB::table('internships')
            ->join('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->join('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->whereNotNull('internships.group_id')
            ->select('internships.group_id', DB::raw('MAX(supervisor_users.name) as supervisor_name'))
            ->groupBy('internships.group_id');

        $groups = DB::table('internship_groups')
            ->join('students as leaders', 'leaders.id', '=', 'internship_groups.leader_id')
            ->join('users as leader_users', 'leader_users.id', '=', 'leaders.user_id')
            ->leftJoinSub($groupSupervisors, 'group_supervisors', 'group_supervisors.group_id', '=', 'internship_groups.id')
            ->orderBy('internship_groups.name')
            ->get([
                'internship_groups.id',
                'internship_groups.name',
                'leader_users.name as leader_name',
                'group_supervisors.supervisor_name',
            ]);

        $membersByGroup = DB::table('internship_group_members')
            ->join('students', 'students.id', '=', 'internship_group_members.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->orderBy('users.name')
            ->get([
                'internship_group_members.group_id',
                'users.name',
                'students.npm',
            ])
            ->groupBy('group_id');

        $students = DB::table('students')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('internship_group_members')
                    ->whereColumn('internship_group_members.student_id', 'students.id');
            })
            ->orderBy('users.name')
            ->get(['students.id', 'students.npm', 'users.name']);

        $supervisors = DB::table('supervisors')
            ->join('users', 'users.id', '=', 'supervisors.user_id')
            ->where('users.role', 'supervisor')
            ->orderBy('users.name')
            ->get(['supervisors.id', 'supervisors.nip', 'users.name']);

        $assignableInternships = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->leftJoin('internship_groups', 'internship_groups.id', '=', 'internships.group_id')
            ->whereIn('internships.status', ['approved', 'in_progress'])
            ->whereNull('internships.supervisor_id')
            ->where(function ($query): void {
                $query->whereNull('internships.group_id')
                    ->orWhereColumn('students.id', 'internship_groups.leader_id');
            })
            ->orderBy('users.name')
            ->get([
                'internships.id',
                'internships.title',
                'internships.status',
                'internship_groups.name as group_name',
                'users.name as student_name',
                'students.npm',
            ]);

        return view('admin.workflow', [
            'section' => 'groups',
            'title' => 'Kelompok & Pembimbing',
            'description' => 'Bentuk kelompok KP dan tetapkan dosen pembimbing untuk KP yang disetujui.',
            'groups' => $groups,
            'membersByGroup' => $membersByGroup,
            'students' => $students,
            'supervisors' => $supervisors,
            'assignableInternships' => $assignableInternships,
        ]);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'leader_id' => [
                'required',
                'integer',
                'exists:students,id',
                Rule::unique('internship_group_members', 'student_id'),
            ],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:students,id',
                Rule::unique('internship_group_members', 'student_id'),
            ],
        ], [
            'leader_id.unique' => 'Ketua sudah terdaftar di kelompok lain.',
            'member_ids.*.unique' => 'Anggota sudah terdaftar di kelompok lain.',
        ]);

        $memberIds = array_values(array_unique([
            ...$validated['member_ids'],
            $validated['leader_id'],
        ]));

        DB::transaction(function () use ($validated, $memberIds): void {
            $now = now();
            $groupId = DB::table('internship_groups')->insertGetId([
                'name' => $validated['name'],
                'leader_id' => $validated['leader_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('internship_group_members')->insert(array_map(
                fn (int $studentId): array => [
                    'group_id' => $groupId,
                    'student_id' => $studentId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $memberIds
            ));

            DB::table('internships')
                ->whereIn('student_id', $memberIds)
                ->whereIn('status', ['pending', 'approved', 'in_progress'])
                ->whereNull('group_id')
                ->update([
                    'group_id' => $groupId,
                    'type' => 'group',
                    'updated_at' => $now,
                ]);
        });

        return to_route('admin.groups.index')
            ->with('success', 'Kelompok KP berhasil dibuat dan anggota telah disimpan.');
    }

    public function assignSupervisor(Request $request, int $internship): RedirectResponse
    {
        $validated = $request->validate([
            'supervisor_id' => ['required', 'integer', 'exists:supervisors,id'],
        ]);

        $internshipRecord = DB::table('internships')
            ->leftJoin('internship_groups', 'internship_groups.id', '=', 'internships.group_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users as student_users', 'student_users.id', '=', 'students.user_id')
            ->where('internships.id', $internship)
            ->first([
                'internships.id',
                'internships.group_id',
                'internships.status',
                'internships.title',
                'internship_groups.name as group_name',
                'student_users.name as student_name',
            ]);

        abort_if($internshipRecord === null, 404);

        if (! in_array($internshipRecord->status, ['approved', 'in_progress'], true)) {

            return back()->with('error', 'Pembimbing hanya dapat ditetapkan untuk KP yang disetujui atau sedang berjalan.');
        }

        $supervisor = DB::table('supervisors')
            ->join('users', 'users.id', '=', 'supervisors.user_id')
            ->where('supervisors.id', $validated['supervisor_id'])
            ->where('users.role', 'supervisor')
            ->first(['users.id as user_id']);

        abort_if($supervisor === null, 404);

        $assignmentTarget = $internshipRecord->group_name
            ? 'kelompok '.$internshipRecord->group_name
            : 'mahasiswa '.$internshipRecord->student_name;
        $internshipTitle = $internshipRecord->title ?: 'Kuliah Praktik';

        DB::transaction(function () use ($internshipRecord, $validated, $supervisor, $assignmentTarget, $internshipTitle): void {
            $internships = DB::table('internships')
                ->whereIn('status', ['approved', 'in_progress']);

            if ($internshipRecord->group_id === null) {
                $internships->where('id', $internshipRecord->id);
            } else {
                $internships->where('group_id', $internshipRecord->group_id);
            }

            $internships->update([
                'supervisor_id' => $validated['supervisor_id'],
                'supervisor_name' => null,
                'updated_at' => now(),
            ]);

            Notification::create([
                'user_id' => $supervisor->user_id,
                'title' => 'Penugasan Pembimbing KP',
                'message' => "Admin telah menetapkan Anda sebagai dosen pembimbing untuk {$assignmentTarget} pada KP {$internshipTitle}. Buka menu Mahasiswa Bimbingan untuk melihat detailnya.",
                'is_read' => false,
            ]);
        });

        return to_route('admin.groups.index')
            ->with('success', 'Dosen pembimbing berhasil ditetapkan.');
    }

    public function monitoring(): View
    {
        $logCounts = DB::table('internship_logs')
            ->select('internship_id', DB::raw('COUNT(*) as total'))
            ->groupBy('internship_id');
        $reportCounts = DB::table('internship_reports')
            ->select('internship_id', DB::raw('COUNT(*) as total'))
            ->groupBy('internship_id');

        $internships = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->leftJoin('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->leftJoinSub($logCounts, 'log_counts', 'log_counts.internship_id', '=', 'internships.id')
            ->leftJoinSub($reportCounts, 'report_counts', 'report_counts.internship_id', '=', 'internships.id')
            ->orderByDesc('internships.updated_at')
            ->get([
                'internships.id',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.status',
                'users.name as student_name',
                'students.npm',
                'companies.name as company_name',
                'supervisor_users.name as supervisor_name',
                DB::raw('COALESCE(log_counts.total, 0) as log_count'),
                DB::raw('COALESCE(report_counts.total, 0) as report_count'),
            ]);

        return view('admin.workflow', [
            'section' => 'monitoring',
            'title' => 'Monitoring KP',
            'description' => 'Pantau status KP, aktivitas logbook, laporan, dan pembimbing mahasiswa.',
            'internships' => $internships,
        ]);
    }

    public function showMonitoringLogbook(Internship $internship): View
    {
        $internship->load([
            'student.user',
            'company',
            'logs' => fn ($query) => $query->orderByDesc('date')->orderByDesc('id'),
        ]);

        return view('admin.workflows.logbook-details', [
            'internship' => $internship,
            'logs' => $internship->logs,
        ]);
    }

    public function showMonitoringReports(Internship $internship): View
    {
        $internship->load([
            'student.user',
            'company',
            'reports' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
        ]);

        return view('admin.workflows.report-details', [
            'internship' => $internship,
            'reports' => $internship->reports,
        ]);
    }

    public function downloadMonitoringReport(
        Internship $internship,
        InternshipReport $report
    ): BinaryFileResponse|StreamedResponse|RedirectResponse {
        $report = $internship->reports()->whereKey($report->id)->firstOrFail();
        $disk = Storage::disk('public');

        if (! $disk->exists($report->file_path)) {
            return to_route('admin.monitoring.reports', $internship)
                ->with('error', 'Berkas laporan tidak ditemukan di penyimpanan server.');
        }

        $extension = strtolower(pathinfo($report->file_path, PATHINFO_EXTENSION));
        $downloadName = Str::slug($report->title) ?: 'laporan-'.$report->id;
        if ($extension !== '') {
            $downloadName .= '.'.$extension;
        }

        if ($extension === 'pdf') {
            return response()->file($disk->path($report->file_path), [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$downloadName.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->download($report->file_path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function editMonitoringStatus(Internship $internship): View
    {
        abort_unless(
            in_array($internship->status, [...self::EDITABLE_MONITORING_STATUSES, 'completed'], true),
            404
        );

        $internship->load(['student.user', 'company']);

        return view('admin.workflows.monitoring-status-edit', [
            'internship' => $internship,
            'statusOptions' => self::MONITORING_STATUS_OPTIONS,
            'canUpdateStatus' => in_array($internship->status, self::EDITABLE_MONITORING_STATUSES, true),
        ]);
    }

    public function updateMonitoringStatus(Request $request, Internship $internship): RedirectResponse
    {
        if ($internship->status === 'completed') {
            return to_route('admin.monitoring.status.edit', $internship)
                ->with('error', 'Status Selesai sudah final dan tidak dapat diubah kembali.');
        }

        abort_unless(in_array($internship->status, self::EDITABLE_MONITORING_STATUSES, true), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::MONITORING_STATUS_OPTIONS))],
        ], [
            'status.in' => 'Pilih status KP yang tersedia.',
        ]);

        $updated = DB::table('internships')
            ->where('id', $internship->id)
            ->whereIn('status', self::EDITABLE_MONITORING_STATUSES)
            ->update([
                'status' => $validated['status'],
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort_unless(DB::table('internships')->where('id', $internship->id)->exists(), 404);

            return to_route('admin.monitoring.index')
                ->with('error', 'Status KP tidak dapat diubah karena statusnya sudah selesai.');
        }

        return to_route('admin.monitoring.index')
            ->with('success', 'Status KP berhasil diperbarui.');
    }

    public function sidang(): View
    {
        $sidang = DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->orderByRaw("CASE sidang_kps.status WHEN 'submitted' THEN 0 ELSE 1 END")
            ->orderBy('sidang_kps.sidang_date')
            ->get([
                'sidang_kps.id',
                'sidang_kps.proposed_date',
                'sidang_kps.presentation_file',
                'sidang_kps.student_notes',
                'sidang_kps.sidang_date',
                'sidang_kps.room',
                'sidang_kps.status',
                'sidang_kps.grade',
                'sidang_kps.notes',
                'internships.title',
                'users.name as student_name',
                'students.npm',
            ]);

        return view('admin.workflow', [
            'section' => 'sidang',
            'title' => 'Sidang KP',
            'description' => 'Kelola pengajuan sidang dan tentukan jadwal serta ruang pelaksanaannya.',
            'sidang' => $sidang,
        ]);
    }

    public function scheduleSidang(Request $request, int $sidang): RedirectResponse
    {
        $validated = $request->validate([
            'sidang_date' => ['required', 'date', 'after:now'],
            'room' => ['required', 'string', 'max:255'],
        ]);

        $updated = DB::table('sidang_kps')
            ->where('id', $sidang)
            ->where('status', 'submitted')
            ->update([
                'sidang_date' => Carbon::parse($validated['sidang_date'])->format('Y-m-d H:i:s'),
                'room' => $validated['room'],
                'status' => 'scheduled',
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort_unless(DB::table('sidang_kps')->where('id', $sidang)->exists(), 404);

            return back()->with('error', 'Pengajuan sidang ini sudah diproses.');
        }

        return to_route('admin.sidang.index')
            ->with('success', 'Jadwal sidang berhasil disimpan.');
    }

    public function experiences(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'pending', 'approved'])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $statusFilter = $filters['status'] ?? 'all';
        $search = trim($filters['search'] ?? '');

        $query = DB::table('internship_experiences')
            ->join('students', 'students.id', '=', 'internship_experiences.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internship_experiences.company_id');

        if ($statusFilter === 'pending') {
            $query->where('internship_experiences.is_validated', false);
        } elseif ($statusFilter === 'approved') {
            $query->where('internship_experiences.is_validated', true);
        }

        if ($search !== '') {
            $searchTerm = '%'.$search.'%';
            $query->where(function ($query) use ($searchTerm): void {
                $query->where('internship_experiences.position', 'like', $searchTerm)
                    ->orWhere('internship_experiences.selection_process', 'like', $searchTerm)
                    ->orWhere('internship_experiences.skills_used', 'like', $searchTerm)
                    ->orWhere('internship_experiences.experience_review', 'like', $searchTerm)
                    ->orWhere('users.name', 'like', $searchTerm)
                    ->orWhere('students.npm', 'like', $searchTerm)
                    ->orWhere('companies.name', 'like', $searchTerm);
            });
        }

        $experiences = $query
            ->select([
                'internship_experiences.id',
                'internship_experiences.position',
                'internship_experiences.selection_process',
                'internship_experiences.skills_used',
                'internship_experiences.experience_review',
                'internship_experiences.is_validated',
                'internship_experiences.created_at',
                'users.name as student_name',
                'students.npm',
                'companies.name as company_name',
            ])
            ->orderBy('internship_experiences.is_validated')
            ->orderByDesc('internship_experiences.created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.workflow', [
            'section' => 'experiences',
            'title' => 'Validasi Pengalaman',
            'description' => 'Cari dan tinjau ulasan. Ulasan hanya tampil di direktori mahasiswa setelah disetujui.',
            'experiences' => $experiences,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    public function showExperience(InternshipExperience $experience): View
    {
        $experience->load(['student.user', 'company']);

        return view('admin.experiences.show', [
            'experience' => $experience,
        ]);
    }

    public function moderateExperience(Request $request, InternshipExperience $experience): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['publish', 'unpublish'])],
        ]);
        $isValidated = $validated['decision'] === 'publish';

        $updated = DB::table('internship_experiences')
            ->where('id', $experience->id)
            ->where('is_validated', ! $isValidated)
            ->update([
                'is_validated' => $isValidated,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort_unless(DB::table('internship_experiences')->where('id', $experience->id)->exists(), 404);

            return to_route('admin.experiences.show', $experience)
                ->with('error', $isValidated
                    ? 'Ulasan ini sudah disetujui.'
                    : 'Ulasan ini sudah tidak ditampilkan di direktori.');
        }

        return to_route('admin.experiences.show', $experience)
            ->with('success', $isValidated
                ? 'Ulasan disetujui dan diterbitkan di direktori mahasiswa.'
                : 'Ulasan disembunyikan dari direktori mahasiswa.');
    }

    public function validateExperience(int $experience): RedirectResponse
    {
        $updated = DB::table('internship_experiences')
            ->where('id', $experience)
            ->where('is_validated', false)
            ->update([
                'is_validated' => true,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort_unless(DB::table('internship_experiences')->where('id', $experience)->exists(), 404);

            return back()->with('error', 'Pengalaman ini sudah divalidasi sebelumnya.');
        }

        return to_route('admin.experiences.index')
            ->with('success', 'Pengalaman mahasiswa berhasil divalidasi.');
    }
}
