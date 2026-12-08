<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Internship;
use App\Models\InternshipExperience;
use App\Models\InternshipReport;
use App\Models\Notification;
use App\Support\ApplicationCode;
use App\Support\KpClassification;
use App\Support\KpPeriod;
use App\Support\LogbookTrend;
use App\Support\SidangSchedule;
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
                DB::raw("COUNT(DISTINCT CASE WHEN internships.type = 'group' THEN internships.group_id END) as group_count"),
                DB::raw("COUNT(CASE WHEN internships.type = 'individual' THEN 1 END) as individual_count"),
                DB::raw("COUNT(DISTINCT CASE WHEN internships.type = 'group' THEN internships.group_id END) + COUNT(CASE WHEN internships.type = 'individual' THEN 1 END) as internship_count")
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

        $groupUnitCount = DB::table('internships')
            ->where('company_id', $companyDetails->id)
            ->where('type', 'group')
            ->distinct()
            ->count('group_id');
        $individualUnitCount = DB::table('internships')
            ->where('company_id', $companyDetails->id)
            ->where('type', 'individual')
            ->count();
        $companyDetails->internship_count = $groupUnitCount + $individualUnitCount;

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
            ->leftJoin('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->leftJoin('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->where('internships.company_id', $company)
            ->where('internships.type', 'group')
            ->orderByRaw('CASE WHEN internships.student_id = internship_groups.leader_id THEN 0 ELSE 1 END')
            ->orderByDesc('internships.created_at')
            ->get([
                'internships.id',
                'internships.application_code',
                'internships.group_id',
                'internship_groups.leader_id',
                'leader_users.name as leader_name',
                'leaders.npm as leader_npm',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.academic_year',
                'internships.kp_period',
                'internships.status',
                'internships.admin_note',
                'internships.supervisor_name as custom_supervisor_name',
                'supervisor_users.name as supervisor_name',
            ]);

        $individualApplications = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->leftJoin('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->leftJoin('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->where('internships.company_id', $company)
            ->where('internships.type', 'individual')
            ->orderByDesc('internships.created_at')
            ->get([
                'internships.id',
                'internships.application_code',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.academic_year',
                'internships.kp_period',
                'internships.status',
                'internships.admin_note',
                'internships.supervisor_name as custom_supervisor_name',
                'supervisor_users.name as supervisor_name',
                'users.name as student_name',
                'users.email as student_email',
                'students.npm',
                'students.major as student_major',
                'students.faculty as student_faculty',
                'students.phone as student_phone',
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
                    'students.major',
                    'students.faculty',
                    'students.phone',
                    'users.name',
                    'users.email',
                ])
                ->groupBy('group_id');

        $groupApplicationsByGroup = $groupApplications->groupBy('group_id');
        $totalApplications = $groupApplicationsByGroup->count() + $individualApplications->count();

        return view('admin.companies.show', [
            'company' => $companyDetails,
            'groupApplicationsByGroup' => $groupApplicationsByGroup,
            'groupMembersByGroup' => $groupMembersByGroup,
            'individualApplications' => $individualApplications,
            'totalApplications' => $totalApplications,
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

    public function applications(Request $request): View
    {
        $periodFilters = $this->resolvePeriodFilters($request);

        $applications = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->leftJoin('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->when(
                $periodFilters['yearFilter'] !== 'all',
                fn ($q) => $q->where('internships.academic_year', $periodFilters['yearFilter'])
            )
            ->when(
                $periodFilters['periodFilter'] !== null,
                fn ($q) => $q->where('internships.kp_period', $periodFilters['periodFilter'])
            )
            ->orderByRaw("CASE internships.status WHEN 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('internships.created_at')
            ->get([
                'internships.id',
                'internships.application_code',
                'internships.type',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.academic_year',
                'internships.kp_period',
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
            ...$periodFilters,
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
                'internships.application_code',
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

        $application = DB::table('internships')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->where('internships.id', $internship)
            ->first([
                'internships.id',
                'internships.student_id',
                'internships.company_id',
                'internships.group_id',
                'internships.type',
                'internships.status',
                'internships.application_code',
                'internships.start_date',
                'internships.academic_year',
                'internships.kp_period',
                'companies.name as company_name',
            ]);

        abort_if($application === null, 404);

        $result = DB::transaction(function () use ($application, $validated, $internship): string {
            $company = Company::query()
                ->whereKey($application->company_id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentApplication = DB::table('internships')
                ->where('id', $internship)
                ->lockForUpdate()
                ->first();

            abort_if($currentApplication === null, 404);

            if (! in_array($currentApplication->status, ['pending', 'approved', 'rejected'], true)) {
                return 'not_editable';
            }

            if ($validated['decision'] === 'approved' && $currentApplication->status !== 'approved') {
                $hasActiveGroupApplication = $currentApplication->group_id !== null
                    && DB::table('internships')
                        ->where('group_id', $currentApplication->group_id)
                        ->whereIn('status', ['approved', 'in_progress'])
                        ->exists();

                if (! $hasActiveGroupApplication) {
                    $period = KpPeriod::resolve(
                        $currentApplication->start_date,
                        $currentApplication->academic_year,
                        $currentApplication->kp_period ? (int) $currentApplication->kp_period : null
                    );
                    $quota = $company->quotaInfoForPeriod($period['academic_year'], $period['kp_period']);
                    $canAccept = $currentApplication->type === 'group'
                        ? $quota['can_accept_group']
                        : $quota['can_accept_individual'];

                    if (! $canAccept) {
                        return 'quota_full';
                    }
                }
            }

            $studentIds = collect([(int) $currentApplication->student_id]);
            if ($currentApplication->group_id !== null) {
                $studentIds = $studentIds->merge(
                    DB::table('internship_group_members')
                        ->where('group_id', $currentApplication->group_id)
                        ->pluck('student_id')
                        ->map(fn ($studentId): int => (int) $studentId)
                );
            }
            $studentIds = $studentIds->unique()->values();

            $internships = DB::table('internships');
            if ($currentApplication->group_id !== null) {
                $internships->where('group_id', $currentApplication->group_id);
            } else {
                $internships->where('id', $internship);
            }

            $internships->whereIn('status', ['pending', 'approved', 'rejected'])
                ->update([
                    'status' => $validated['decision'],
                    'admin_note' => $validated['admin_note'] ?? null,
                    'updated_at' => now(),
                ]);

            if ($validated['decision'] === 'approved') {
                DB::table('students')
                    ->whereIn('id', $studentIds)
                    ->update([
                        'status' => 'kp_aktif',
                        'updated_at' => now(),
                    ]);
            } elseif ($currentApplication->status === 'approved') {
                foreach ($studentIds as $studentId) {
                    $hasOtherActiveInternship = DB::table('internships')
                        ->leftJoin('internship_group_members', 'internship_group_members.group_id', '=', 'internships.group_id')
                        ->whereIn('internships.status', ['approved', 'in_progress'])
                        ->where(function ($query) use ($studentId): void {
                            $query->where('internships.student_id', $studentId)
                                ->orWhere('internship_group_members.student_id', $studentId);
                        })
                        ->exists();

                    if (! $hasOtherActiveInternship) {
                        DB::table('students')
                            ->where('id', $studentId)
                            ->where('status', 'kp_aktif')
                            ->update([
                                'status' => 'belum_kp',
                                'updated_at' => now(),
                            ]);
                    }
                }
            }

            $studentUserIds = DB::table('students')
                ->whereIn('id', $studentIds)
                ->pluck('user_id');
            $applicationCode = ApplicationCode::format(
                (int) $currentApplication->id,
                $currentApplication->application_code
            );
            $isApproved = $validated['decision'] === 'approved';

            foreach ($studentUserIds as $studentUserId) {
                Notification::create([
                    'user_id' => $studentUserId,
                    'title' => $isApproved ? 'Pengajuan KP Disetujui' : 'Pengajuan KP Tidak Disetujui',
                    'message' => $isApproved
                        ? "Pengajuan KP Anda ({$applicationCode}) di {$application->company_name} telah disetujui Admin."
                        : "Pengajuan KP Anda ({$applicationCode}) di {$application->company_name} tidak disetujui Admin. Catatan: {$validated['admin_note']}",
                    'is_read' => false,
                ]);
            }

            return 'updated';
        });

        if ($result === 'not_editable') {
            abort_unless(DB::table('internships')->where('id', $internship)->exists(), 404);

            return back()->with('error', 'Keputusan tidak dapat diubah setelah KP berjalan atau selesai.');
        }

        if ($result === 'quota_full') {
            return back()->with('error', 'Kuota instansi pada periode pengajuan ini sudah penuh.');
        }

        return to_route('admin.applications.index')
            ->with('success', 'Keputusan verifikasi berhasil disimpan.');
    }

    public function groups(): View
    {
        $groupApplicationMeta = DB::table('internships')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->leftJoin('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->whereNotNull('internships.group_id')
            ->select(
                'internships.group_id',
                DB::raw('MIN(internships.id) as internship_id'),
                DB::raw('MIN(internships.application_code) as application_code'),
                DB::raw('MAX(companies.name) as company_name'),
                DB::raw('MAX(supervisor_users.name) as supervisor_name')
            )
            ->groupBy('internships.group_id');

        $groups = DB::table('internship_groups')
            ->join('students as leaders', 'leaders.id', '=', 'internship_groups.leader_id')
            ->join('users as leader_users', 'leader_users.id', '=', 'leaders.user_id')
            ->leftJoinSub($groupApplicationMeta, 'group_meta', 'group_meta.group_id', '=', 'internship_groups.id')
            ->orderBy('leader_users.name')
            ->get([
                'internship_groups.id',
                'internship_groups.leader_id',
                'leader_users.name as leader_name',
                'leaders.npm as leader_npm',
                'group_meta.internship_id',
                'group_meta.application_code',
                'group_meta.company_name',
                'group_meta.supervisor_name',
            ]);

        $membersByGroup = DB::table('internship_group_members')
            ->join('students', 'students.id', '=', 'internship_group_members.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->orderBy('users.name')
            ->get([
                'internship_group_members.group_id',
                'students.id as student_id',
                'users.name',
                'students.npm',
            ])
            ->groupBy('group_id');

        $supervisors = DB::table('supervisors')
            ->join('users', 'users.id', '=', 'supervisors.user_id')
            ->where('users.role', 'supervisor')
            ->orderBy('users.name')
            ->get(['supervisors.id', 'supervisors.nip', 'users.name']);

        $primaryGroupInternshipIds = DB::table('internships')
            ->whereNotNull('group_id')
            ->whereIn('status', ['approved', 'in_progress'])
            ->whereNull('supervisor_id')
            ->groupBy('group_id')
            ->selectRaw('MIN(id) as id');

        $assignableInternships = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('internship_groups', 'internship_groups.id', '=', 'internships.group_id')
            ->leftJoin('students as leaders', 'leaders.id', '=', 'internship_groups.leader_id')
            ->leftJoin('users as leader_users', 'leader_users.id', '=', 'leaders.user_id')
            ->whereIn('internships.status', ['approved', 'in_progress'])
            ->whereNull('internships.supervisor_id')
            ->where(function ($query) use ($primaryGroupInternshipIds): void {
                $query->whereNull('internships.group_id')
                    ->orWhereIn('internships.id', $primaryGroupInternshipIds);
            })
            ->orderByRaw('CASE WHEN internships.group_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('users.name')
            ->get([
                'internships.id',
                'internships.application_code',
                'internships.group_id',
                'internships.title',
                'internships.status',
                'users.name as student_name',
                'students.npm',
                'companies.name as company_name',
                'leader_users.name as leader_name',
            ]);

        return view('admin.workflow', [
            'section' => 'groups',
            'title' => 'Kelompok & Pembimbing',
            'description' => 'Tetapkan dosen pembimbing untuk kelompok dan pengajuan KP yang telah disetujui.',
            'groups' => $groups,
            'membersByGroup' => $membersByGroup,
            'supervisors' => $supervisors,
            'assignableInternships' => $assignableInternships,
        ]);
    }

    public function assignSupervisor(Request $request, int $internship): RedirectResponse
    {
        $validated = $request->validate([
            'supervisor_id' => ['required', 'integer', 'exists:supervisors,id'],
        ]);

        $internshipRecord = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users as student_users', 'student_users.id', '=', 'students.user_id')
            ->leftJoin('internship_groups', 'internship_groups.id', '=', 'internships.group_id')
            ->leftJoin('students as leaders', 'leaders.id', '=', 'internship_groups.leader_id')
            ->leftJoin('users as leader_users', 'leader_users.id', '=', 'leaders.user_id')
            ->where('internships.id', $internship)
            ->first([
                'internships.id',
                'internships.student_id',
                'internships.application_code',
                'internships.group_id',
                'internships.status',
                'internships.title',
                'student_users.name as student_name',
                'leader_users.name as leader_name',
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

        $applicationCode = ApplicationCode::format(
            (int) $internshipRecord->id,
            $internshipRecord->application_code
        );
        $assignmentTarget = $internshipRecord->group_id !== null
            ? 'kelompok pengajuan '.$applicationCode.' (Ketua: '.($internshipRecord->leader_name ?: $internshipRecord->student_name).')'
            : 'mahasiswa '.$internshipRecord->student_name.' ('.$applicationCode.')';
        $internshipTitle = $internshipRecord->title ?: 'Kuliah Praktik';

        $studentIds = collect([(int) $internshipRecord->student_id]);
        if ($internshipRecord->group_id !== null) {
            $studentIds = $studentIds->merge(
                DB::table('internship_group_members')
                    ->where('group_id', $internshipRecord->group_id)
                    ->pluck('student_id')
                    ->map(fn ($studentId): int => (int) $studentId)
            );
        }
        $studentUserIds = DB::table('students')
            ->whereIn('id', $studentIds->unique())
            ->pluck('user_id');

        DB::transaction(function () use ($internshipRecord, $validated, $supervisor, $assignmentTarget, $internshipTitle, $studentUserIds): void {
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

            foreach ($studentUserIds as $studentUserId) {
                Notification::create([
                    'user_id' => $studentUserId,
                    'title' => 'Pembimbing KP Ditetapkan',
                    'message' => "Admin telah menetapkan dosen pembimbing untuk {$assignmentTarget} pada KP {$internshipTitle}.",
                    'is_read' => false,
                ]);
            }
        });

        return to_route('admin.groups.index')
            ->with('success', 'Dosen pembimbing berhasil ditetapkan.');
    }

    public function monitoring(Request $request): View
    {
        $periodFilters = $this->resolvePeriodFilters($request);

        $allowedClassifications = ['all', 'applying', 'in_progress', 'completed'];
        $requestedClassification = (string) $request->query('classification', 'all');
        $classificationFilter = in_array($requestedClassification, $allowedClassifications, true)
            ? $requestedClassification
            : 'all';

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
            ->leftJoin('sidang_kps', 'sidang_kps.internship_id', '=', 'internships.id')
            ->leftJoinSub($logCounts, 'log_counts', 'log_counts.internship_id', '=', 'internships.id')
            ->leftJoinSub($reportCounts, 'report_counts', 'report_counts.internship_id', '=', 'internships.id')
            ->when(
                $periodFilters['yearFilter'] !== 'all',
                fn ($q) => $q->where('internships.academic_year', $periodFilters['yearFilter'])
            )
            ->when(
                $periodFilters['periodFilter'] !== null,
                fn ($q) => $q->where('internships.kp_period', $periodFilters['periodFilter'])
            )
            ->orderByDesc('internships.updated_at')
            ->get([
                'internships.id',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.academic_year',
                'internships.kp_period',
                'internships.status',
                'users.name as student_name',
                'students.npm',
                'companies.name as company_name',
                'supervisor_users.name as supervisor_name',
                'sidang_kps.status as sidang_status',
                DB::raw('COALESCE(log_counts.total, 0) as log_count'),
                DB::raw('COALESCE(report_counts.total, 0) as report_count'),
            ]);

        $internships->each(function (object $internship): void {
            $internship->classification = KpClassification::classify(
                (string) $internship->status,
                $internship->end_date ? (string) $internship->end_date : null,
                $internship->sidang_status !== null,
            );
        });

        $classificationCounts = [
            'all' => $internships->count(),
            'applying' => $internships->filter(fn (object $item): bool => $item->classification['key'] === KpClassification::KEY_APPLYING)->count(),
            'in_progress' => $internships->filter(fn (object $item): bool => $item->classification['key'] === KpClassification::KEY_IN_PROGRESS)->count(),
            'completed' => $internships->filter(fn (object $item): bool => $item->classification['key'] === KpClassification::KEY_COMPLETED)->count(),
        ];

        if ($classificationFilter !== 'all') {
            $internships = $internships
                ->filter(fn (object $item): bool => $item->classification['key'] === $classificationFilter)
                ->values();
        }

        $trendRows = DB::table('internship_logs')
            ->join('internships', 'internships.id', '=', 'internship_logs.internship_id')
            ->when(
                $periodFilters['yearFilter'] !== 'all',
                fn ($q) => $q->where('internships.academic_year', $periodFilters['yearFilter'])
            )
            ->when(
                $periodFilters['periodFilter'] !== null,
                fn ($q) => $q->where('internships.kp_period', $periodFilters['periodFilter'])
            )
            ->get(['internship_logs.date', 'internship_logs.status']);

        $trendData = LogbookTrend::build($trendRows);

        $activeStudentCount = DB::table('users')
            ->join('students', 'students.user_id', '=', 'users.id')
            ->where('users.role', 'student')
            ->where('users.is_active', true)
            ->count();

        return view('admin.workflow', [
            'section' => 'monitoring',
            'title' => 'Monitoring KP',
            'description' => 'Pantau status KP, aktivitas logbook, laporan, dan pembimbing mahasiswa.',
            'internships' => $internships,
            'classificationFilter' => $classificationFilter,
            'classificationCounts' => $classificationCounts,
            'monthlyLogTrend' => $trendData['monthlyLogTrend'],
            'logSummary' => $trendData['logSummary'],
            'activeStudentCount' => $activeStudentCount,
            ...$periodFilters,
        ]);
    }

    /**
     * Mengambil filter Tahun Pelajaran dan Periode KP dari request.
     *
     * @return array{academicYearOptions: array<int, string>, periodOptions: array<int, string>, yearFilter: string, periodFilter: ?int}
     */
    private function resolvePeriodFilters(Request $request): array
    {
        $existingYears = DB::table('internships')
            ->whereNotNull('academic_year')
            ->distinct()
            ->pluck('academic_year');

        $requestedYear = trim((string) $request->query('academic_year', 'all'));
        $yearFilter = ($requestedYear !== 'all' && preg_match('/^\d{4}\/\d{4}$/', $requestedYear) === 1)
            ? $requestedYear
            : 'all';

        $requestedPeriod = (string) $request->query('kp_period', 'all');
        $periodFilter = in_array($requestedPeriod, ['1', '2'], true) ? (int) $requestedPeriod : null;

        return [
            'academicYearOptions' => KpPeriod::academicYearOptions($existingYears),
            'periodOptions' => KpPeriod::periodOptions(),
            'yearFilter' => $yearFilter,
            'periodFilter' => $periodFilter,
        ];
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

    public function sidang(Request $request): View
    {
        $allowedStatuses = ['all', 'submitted', 'scheduled', 'completed', 'rejected'];
        $requestedStatus = (string) $request->query('status', 'all');
        $statusFilter = in_array($requestedStatus, $allowedStatuses, true) ? $requestedStatus : 'all';

        $rawCounts = DB::table('sidang_kps')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            'all' => (int) $rawCounts->sum(),
            'submitted' => (int) ($rawCounts['submitted'] ?? 0),
            'scheduled' => (int) ($rawCounts['scheduled'] ?? 0),
            'completed' => (int) ($rawCounts['completed'] ?? 0),
            'rejected' => (int) ($rawCounts['rejected'] ?? 0),
        ];

        $sidangQuery = DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->when($statusFilter !== 'all', fn ($q) => $q->where('sidang_kps.status', $statusFilter))
            ->orderByRaw("CASE sidang_kps.status WHEN 'submitted' THEN 0 WHEN 'scheduled' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->orderBy('sidang_kps.sidang_date')
            ->orderByDesc('sidang_kps.created_at');

        $sidang = $sidangQuery->get([
            'sidang_kps.id',
            'sidang_kps.proposed_date',
            'sidang_kps.proposed_room',
            'sidang_kps.presentation_file',
            'sidang_kps.student_notes',
            'sidang_kps.sidang_date',
            'sidang_kps.room',
            'sidang_kps.status',
            'sidang_kps.grade',
            'sidang_kps.notes',
            'internships.id as internship_id',
            'internships.application_code',
            'internships.title',
            'companies.name as company_name',
            'users.name as student_name',
            'students.npm',
        ]);

        return view('admin.workflow', [
            'section' => 'sidang',
            'title' => 'Sidang KP',
            'description' => 'Tinjau usulan jadwal, setujui atau tolak pengajuan sidang, dan pantau ketersediaan ruang seminar.',
            'sidang' => $sidang,
            'statusFilter' => $statusFilter,
            'statusCounts' => $statusCounts,
            'rooms' => SidangSchedule::rooms(),
            'upcomingBookings' => SidangSchedule::upcomingBookings(),
        ]);
    }

    public function scheduleSidang(Request $request, int $sidang): RedirectResponse
    {
        $validated = $request->validate([
            'sidang_date' => ['required', 'date', 'after:now'],
            'room' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $existingSidang = DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->where('sidang_kps.id', $sidang)
            ->first([
                'sidang_kps.id',
                'sidang_kps.status',
                'students.user_id as student_user_id',
                'internships.title',
            ]);

        abort_if($existingSidang === null, 404);

        if ($existingSidang->status !== 'submitted') {
            return back()->with('error', 'Pengajuan sidang ini sudah diproses.');
        }

        if (SidangSchedule::hasConflict($validated['sidang_date'], $validated['room'], $sidang)) {
            return back()
                ->withInput()
                ->with('error', "Jadwal bentrok: {$validated['room']} pada waktu tersebut sudah dibooking mahasiswa lain.")
                ->withErrors(['room' => "Ruang {$validated['room']} pada waktu tersebut sudah dibooking."]);
        }

        $scheduledDate = Carbon::parse($validated['sidang_date']);
        $note = trim((string) ($validated['notes'] ?? ''));

        DB::table('sidang_kps')
            ->where('id', $sidang)
            ->where('status', 'submitted')
            ->update([
                'sidang_date' => $scheduledDate->format('Y-m-d H:i:s'),
                'room' => trim($validated['room']),
                'notes' => $note !== '' ? $note : null,
                'status' => 'scheduled',
                'updated_at' => now(),
            ]);

        Notification::create([
            'user_id' => $existingSidang->student_user_id,
            'title' => 'Jadwal Sidang KP Disetujui',
            'message' => 'Pengajuan sidang KP Anda telah di-ACC pada '
                .$scheduledDate->locale('id')->translatedFormat('d M Y, H:i').' WIB di '
                .trim($validated['room']).'.',
            'is_read' => false,
        ]);

        return to_route('admin.sidang.index')
            ->with('success', 'Jadwal sidang berhasil di-ACC dan slot ruangan telah dibooking.');
    }

    public function rejectSidang(Request $request, int $sidang): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ], [
            'notes.required' => 'Catatan wajib diisi saat pengajuan sidang ditolak.',
        ]);

        $existingSidang = DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->where('sidang_kps.id', $sidang)
            ->first([
                'sidang_kps.status',
                'students.user_id as student_user_id',
            ]);

        abort_if($existingSidang === null, 404);

        if ($existingSidang->status !== 'submitted') {
            return back()->with('error', 'Pengajuan sidang ini sudah diproses.');
        }

        $note = trim($validated['notes']);
        $updated = DB::transaction(function () use ($sidang, $existingSidang, $note): int {
            $updated = DB::table('sidang_kps')
                ->where('id', $sidang)
                ->where('status', 'submitted')
                ->update([
                    'status' => 'rejected',
                    'sidang_date' => null,
                    'room' => null,
                    'notes' => $note,
                    'updated_at' => now(),
                ]);

            if ($updated > 0) {
                Notification::create([
                    'user_id' => $existingSidang->student_user_id,
                    'title' => 'Pengajuan Sidang KP Ditolak',
                    'message' => "Pengajuan sidang KP Anda ditolak. Catatan Admin: {$note} Silakan perbaiki dan ajukan kembali.",
                    'is_read' => false,
                ]);
            }

            return $updated;
        });

        if ($updated === 0) {
            return back()->with('error', 'Pengajuan sidang ini sudah diproses.');
        }

        return to_route('admin.sidang.index')
            ->with('success', 'Pengajuan sidang berhasil ditolak dan catatan telah dikirim kepada mahasiswa.');
    }

    public function experiences(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'pending', 'approved'])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $statusFilter = $filters['status'] ?? 'all';
        $search = trim($filters['search'] ?? '');

        $totalCount = DB::table('internship_experiences')->count();
        $approvedCount = DB::table('internship_experiences')->where('is_validated', true)->count();
        $statusCounts = [
            'all' => $totalCount,
            'pending' => $totalCount - $approvedCount,
            'approved' => $approvedCount,
        ];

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
                $query->whereRaw('LOWER(internship_experiences.position) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw('LOWER(internship_experiences.selection_process) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw('LOWER(internship_experiences.skills_used) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw('LOWER(internship_experiences.experience_review) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw('LOWER(users.name) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw('LOWER(students.npm) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereRaw('LOWER(companies.name) LIKE LOWER(?)', [$searchTerm]);
            });
        }

        $experiences = $query
            ->select([
                'internship_experiences.id',
                'internship_experiences.position',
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
            'description' => 'Kelola antrean moderasi pengalaman alumni secara terstruktur sebelum ditayangkan ke mahasiswa.',
            'experiences' => $experiences,
            'statusFilter' => $statusFilter,
            'statusCounts' => $statusCounts,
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
