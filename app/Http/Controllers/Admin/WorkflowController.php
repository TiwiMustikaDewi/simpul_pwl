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
use App\Support\UploadStorage;
use Illuminate\Database\Query\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
                'internships.student_rejection_reason',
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
                'internships.student_rejection_reason',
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
        $search = trim($request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ])['search'] ?? '');

        $applicationsQuery = DB::table('internships')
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
            );

        $this->applySearchFilter($applicationsQuery, $search, [
            'users.name',
            'students.npm',
            'internships.title',
            'internships.application_code',
            'companies.name',
        ]);

        $applications = $applicationsQuery
            ->orderByRaw("CASE WHEN internships.status = 'pending' THEN 0 WHEN internships.status = 'letter_issued' AND internships.company_confirmation_status = 'pending' THEN 1 WHEN internships.status = 'letter_issued' THEN 2 ELSE 3 END")
            ->orderByDesc('internships.created_at')
            ->orderByDesc('internships.id')
            ->paginate(15, [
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
                'internships.student_rejection_reason',
                'internships.krs_path',
                'internships.transcript_path',
                'internships.recommendation_letter_path',
                'internships.letter_number',
                'internships.letter_issued_at',
                'internships.company_confirmed_at',
                'internships.company_confirmation_type',
                'internships.company_confirmation_status',
                'internships.company_confirmation_letter_path',
                'internships.created_at',
                'users.name as student_name',
                'students.npm',
                'companies.name as company_name',
                'supervisor_users.name as supervisor_name',
            ])
            ->withQueryString();

        return view('admin.workflow', [
            'section' => 'applications',
            'title' => 'Verifikasi Pengajuan',
            'description' => 'Periksa berkas KRS & Transkrip mahasiswa, terbitkan surat rekomendasi KP, atau tolak dengan catatan perbaikan.',
            'applications' => $applications,
            'search' => $search,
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
                'internships.group_id',
                'internships.type',
                'internships.title',
                'internships.start_date',
                'internships.end_date',
                'internships.academic_year',
                'internships.kp_period',
                'internships.status',
                'internships.admin_note',
                'internships.student_rejection_reason',
                'internships.krs_path',
                'internships.transcript_path',
                'internships.recommendation_letter_path',
                'internships.letter_number',
                'internships.letter_issued_at',
                'internships.company_confirmed_at',
                'internships.company_confirmation_type',
                'internships.company_confirmation_status',
                'internships.company_confirmation_letter_path',
                'internships.company_confirmation_verified_at',
                'users.name as student_name',
                'users.email as student_email',
                'students.npm',
                'students.faculty as student_faculty',
                'students.major as student_major',
                'students.phone as student_phone',
                'companies.name as company_name',
                'companies.city as company_city',
                'companies.address as company_address',
                'supervisor_users.name as supervisor_name',
            ]);

        abort_if($application === null, 404);

        $groupMembers = $application->group_id !== null
            ? DB::table('internship_group_members')
                ->join('students', 'students.id', '=', 'internship_group_members.student_id')
                ->join('users', 'users.id', '=', 'students.user_id')
                ->join('internship_groups', 'internship_groups.id', '=', 'internship_group_members.group_id')
                ->where('internship_group_members.group_id', $application->group_id)
                ->orderBy('users.name')
                ->select('users.name as student_name', 'students.npm', 'students.major')
                ->selectRaw("CASE WHEN internship_groups.leader_id = internship_group_members.student_id THEN 'leader' ELSE 'member' END as role")
                ->get()
            : collect();

        $canVerifyConfirmation = $application->status === 'letter_issued'
            && $application->company_confirmation_status === 'pending'
            && in_array($application->company_confirmation_type, ['accepted', 'rejected'], true);
        $confirmationExtension = $application->company_confirmation_letter_path
            ? strtolower(pathinfo($application->company_confirmation_letter_path, PATHINFO_EXTENSION))
            : null;

        return view('admin.applications.edit', [
            'application' => $application,
            'groupMembers' => $groupMembers,
            'canVerifyConfirmation' => $canVerifyConfirmation,
            'confirmationExtension' => $confirmationExtension,
            'canChangeDecision' => ! $canVerifyConfirmation
                && (in_array($application->status, ['pending', 'letter_issued'], true)
                || ($application->status === 'rejected' && empty($application->student_rejection_reason))),
            'title' => 'Detail Pengajuan KP',
        ]);
    }

    public function downloadApplicationDocument(
        int $internship,
        string $document
    ): BinaryFileResponse|StreamedResponse|RedirectResponse {
        $column = match ($document) {
            'krs' => 'krs_path',
            'transcript' => 'transcript_path',
            'letter' => 'recommendation_letter_path',
            'confirmation' => 'company_confirmation_letter_path',
            default => null,
        };

        abort_if($column === null, 404);

        $record = DB::table('internships')
            ->where('id', $internship)
            ->first(['id', 'application_code', $column]);

        abort_if($record === null, 404);

        $path = $record->{$column};
        $disk = UploadStorage::resolveDiskWithFile($path);

        if (! $path || $disk === null) {
            return to_route('admin.applications.edit', $internship)
                ->with('error', 'Berkas dokumen tidak ditemukan di penyimpanan server.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $appCode = ApplicationCode::format((int) $record->id, $record->application_code);
        $downloadName = Str::slug($document.'-'.$appCode).($extension !== '' ? '.'.$extension : '');

        if (in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true) && $disk instanceof FilesystemAdapter) {
            $mime = match ($extension) {
                'pdf' => 'application/pdf',
                'png' => 'image/png',
                default => 'image/jpeg',
            };

            return $disk->response($path, $downloadName, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.$downloadName.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->download($path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function reviewApplication(Request $request, int $internship): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:letter_issued,rejected'],
            'admin_note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:5000'],
            'letter_number' => ['nullable', 'string', 'max:100'],
            'recommendation_letter_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ], [
            'admin_note.required_if' => 'Catatan wajib diisi saat pengajuan ditolak.',
            'recommendation_letter_file.mimes' => 'File surat rekomendasi harus berupa PDF, DOC, atau DOCX.',
            'recommendation_letter_file.max' => 'Ukuran file surat rekomendasi maksimal 5 MB.',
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
                'internships.recommendation_letter_path',
                'internships.letter_number',
                'internships.letter_issued_at',
                'companies.name as company_name',
            ]);

        abort_if($application === null, 404);

        $uploadedLetterPath = null;
        if ($request->hasFile('recommendation_letter_file')) {
            $storedLetterPath = UploadStorage::store($request->file('recommendation_letter_file'), 'recommendation_letters');
            if (! is_string($storedLetterPath)) {
                return back()->withInput()->withErrors([
                    'recommendation_letter_file' => 'File surat rekomendasi gagal disimpan. Silakan unggah kembali.',
                ]);
            }

            $uploadedLetterPath = $storedLetterPath;
        }

        $result = DB::transaction(function () use ($application, $validated, $internship, $uploadedLetterPath): string {
            $company = Company::query()
                ->whereKey($application->company_id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentApplication = DB::table('internships')
                ->where('id', $internship)
                ->lockForUpdate()
                ->first();

            abort_if($currentApplication === null, 404);

            if (! in_array($currentApplication->status, ['pending', 'letter_issued', 'rejected'], true)) {
                return 'not_editable';
            }

            if ($currentApplication->student_rejection_reason !== null) {
                return 'student_rejected';
            }

            if ($currentApplication->company_confirmation_status === 'pending') {
                return 'confirmation_pending';
            }

            $letterPath = $uploadedLetterPath ?? $currentApplication->recommendation_letter_path;
            if (
                $validated['decision'] === 'letter_issued'
                && UploadStorage::resolveDiskWithFile($letterPath) === null
            ) {
                return 'missing_letter';
            }

            if ($validated['decision'] === 'letter_issued' && $currentApplication->status !== 'letter_issued') {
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

            $isIssued = $validated['decision'] === 'letter_issued';
            $letterNumber = trim((string) ($validated['letter_number'] ?? ''))
                ?: ($currentApplication->letter_number ?: sprintf('%03d/UN26.17.07/KP/%d', (int) $currentApplication->id, now()->year));

            if ($isIssued) {
                $internships->whereIn('status', ['pending', 'letter_issued', 'rejected'])
                    ->update([
                        'status' => 'letter_issued',
                        'admin_note' => $validated['admin_note'] ?? null,
                        'letter_number' => $letterNumber,
                        'recommendation_letter_path' => $letterPath,
                        'letter_issued_at' => $currentApplication->letter_issued_at ?? now(),
                        'updated_at' => now(),
                    ]);
            } else {
                $internships->whereIn('status', ['pending', 'letter_issued', 'rejected'])
                    ->update([
                        'status' => 'rejected',
                        'admin_note' => $validated['admin_note'] ?? null,
                        'updated_at' => now(),
                    ]);
            }

            $studentUserIds = DB::table('students')
                ->whereIn('id', $studentIds)
                ->pluck('user_id');
            $applicationCode = ApplicationCode::format(
                (int) $currentApplication->id,
                $currentApplication->application_code
            );

            foreach ($studentUserIds as $studentUserId) {
                Notification::create([
                    'user_id' => $studentUserId,
                    'title' => $isIssued ? 'Berkas Disetujui & Surat Rekomendasi Terbit' : 'Pengajuan KP Tidak Disetujui',
                    'message' => $isIssued
                        ? "Berkas pengajuan KP Anda ({$applicationCode}) di {$application->company_name} telah disetujui Admin Jurusan. Silakan unduh/cetak Surat Rekomendasi KP ({$letterNumber}), serahkan ke instansi tujuan, lalu konfirmasi hasil penerimaan di dashboard."
                        : "Pengajuan KP Anda ({$applicationCode}) di {$application->company_name} ditolak Admin. Catatan: {$validated['admin_note']} Silakan perbaiki berkas dan ajukan kembali.",
                    'is_read' => false,
                ]);
            }

            return 'updated';
        });

        if ($result !== 'updated' && $uploadedLetterPath) {
            UploadStorage::delete($uploadedLetterPath);
        }

        if ($result === 'not_editable') {
            abort_unless(DB::table('internships')->where('id', $internship)->exists(), 404);

            return back()->with('error', 'Keputusan tidak dapat diubah setelah mahasiswa diterima instansi, KP berjalan, atau selesai.');
        }

        if ($result === 'quota_full') {
            return back()->with('error', 'Kuota instansi pada periode pengajuan ini sudah penuh.');
        }

        if ($result === 'student_rejected') {
            return back()->with('error', 'Pengajuan sudah ditolak oleh instansi dan tidak dapat diterbitkan ulang.');
        }

        if ($result === 'confirmation_pending') {
            return back()->with('error', 'Konfirmasi hasil instansi dari mahasiswa sedang menunggu verifikasi pada bagian Verifikasi Hasil Konfirmasi.');
        }

        if ($result === 'missing_letter') {
            return back()->withInput()->withErrors([
                'recommendation_letter_file' => 'Unggah file surat rekomendasi sebelum menyetujui pengajuan.',
            ]);
        }

        $successMessage = $validated['decision'] === 'letter_issued'
            ? 'Berkas disetujui dan Surat Rekomendasi KP berhasil diterbitkan untuk mahasiswa.'
            : 'Pengajuan ditolak dan catatan perbaikan telah dikirim kepada mahasiswa.';

        return to_route('admin.applications.index')
            ->with('success', $successMessage);
    }

    public function verifyConfirmation(Request $request, int $internship): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'admin_note' => ['nullable', 'required_if:decision,reject', 'string', 'max:5000'],
        ], [
            'admin_note.required_if' => 'Catatan wajib diisi saat menolak hasil konfirmasi mahasiswa agar mahasiswa mengetahui bagian yang perlu diperbaiki.',
        ]);

        $application = DB::table('internships')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->where('internships.id', $internship)
            ->first([
                'internships.id',
                'internships.company_id',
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

            if (
                $currentApplication->status !== 'letter_issued'
                || $currentApplication->company_confirmation_status !== 'pending'
                || ! in_array($currentApplication->company_confirmation_type, ['accepted', 'rejected'], true)
            ) {
                return 'not_pending_confirmation';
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

            $studentUserIds = DB::table('students')
                ->whereIn('id', $studentIds)
                ->pluck('user_id');

            $applicationCode = ApplicationCode::format(
                (int) $currentApplication->id,
                $currentApplication->application_code
            );

            $internships = DB::table('internships');
            if ($currentApplication->group_id !== null) {
                $internships->where('group_id', $currentApplication->group_id);
            } else {
                $internships->where('id', $internship);
            }

            $adminNote = trim((string) ($validated['admin_note'] ?? ''));

            if ($validated['decision'] === 'reject') {
                $internships->where('status', 'letter_issued')->update([
                    'company_confirmation_status' => 'rejected',
                    'company_confirmation_verified_at' => now(),
                    'admin_note' => $adminNote,
                    'updated_at' => now(),
                ]);

                foreach ($studentUserIds as $studentUserId) {
                    Notification::create([
                        'user_id' => $studentUserId,
                        'title' => 'Verifikasi Konfirmasi Instansi Ditolak',
                        'message' => "Konfirmasi hasil instansi untuk pengajuan KP ({$applicationCode}) di {$application->company_name} belum dapat disetujui Admin. Catatan: {$adminNote} Silakan unggah ulang surat balasan yang valid.",
                        'is_read' => false,
                    ]);
                }

                return 'rejected_confirmation';
            }

            if ($currentApplication->company_confirmation_type === 'accepted') {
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

                $internships->where('status', 'letter_issued')->update([
                    'status' => 'approved',
                    'company_confirmation_status' => 'approved',
                    'company_confirmation_verified_at' => now(),
                    'admin_note' => $adminNote !== ''
                        ? $adminNote
                        : 'Konfirmasi penerimaan instansi telah diverifikasi dan disetujui Admin Jurusan.',
                    'updated_at' => now(),
                ]);

                DB::table('students')
                    ->whereIn('id', $studentIds)
                    ->update([
                        'status' => 'kp_aktif',
                        'updated_at' => now(),
                    ]);

                foreach ($studentUserIds as $studentUserId) {
                    Notification::create([
                        'user_id' => $studentUserId,
                        'title' => 'Konfirmasi Penerimaan KP Disetujui Admin',
                        'message' => "Selamat! Konfirmasi penerimaan KP Anda ({$applicationCode}) di {$application->company_name} telah diverifikasi Admin Jurusan. Status Anda kini DITERIMA dan siap untuk penetapan Dosen Pembimbing.",
                        'is_read' => false,
                    ]);
                }

                $freshQuota = $company->quotaInfoForPeriod($period['academic_year'], $period['kp_period']);
                if ($freshQuota['is_full']) {
                    $otherPendingInternships = Internship::query()
                        ->with('student')
                        ->where('company_id', $company->id)
                        ->where('id', '!=', $internship)
                        ->when(
                            $currentApplication->group_id !== null,
                            fn ($q) => $q->where(fn ($sub) => $sub->whereNull('group_id')->orWhere('group_id', '!=', $currentApplication->group_id))
                        )
                        ->whereIn('status', ['pending', 'letter_issued'])
                        ->where('academic_year', $period['academic_year'])
                        ->where('kp_period', $period['kp_period'])
                        ->get();

                    foreach ($otherPendingInternships as $other) {
                        $other->update([
                            'status' => 'rejected',
                            'admin_note' => "Tempat KP di {$company->name} sudah diisi oleh mahasiswa yang lebih dulu diterima (kuota terpenuhi). Silakan ajukan ke instansi lain.",
                        ]);

                        if ($other->student?->user_id) {
                            Notification::create([
                                'user_id' => $other->student->user_id,
                                'title' => 'Tempat KP Sudah Terisi Penuh',
                                'message' => "Pemberitahuan: Kuota tempat KP di {$company->name} telah terisi penuh oleh mahasiswa yang lebih dulu diterima. Anda dapat segera mengajukan pendaftaran baru ke instansi lain.",
                                'is_read' => false,
                            ]);
                        }
                    }
                }

                return 'approved_acceptance';
            }

            $internships->where('status', 'letter_issued')->update([
                'status' => 'rejected',
                'company_confirmation_status' => 'approved',
                'company_confirmation_verified_at' => now(),
                'admin_note' => $adminNote !== '' ? $adminNote : null,
                'updated_at' => now(),
            ]);

            foreach ($studentUserIds as $studentUserId) {
                Notification::create([
                    'user_id' => $studentUserId,
                    'title' => 'Pengajuan KP Ditolak oleh Instansi',
                    'message' => "Konfirmasi penolakan pengajuan KP Anda ({$applicationCode}) di {$application->company_name} telah diverifikasi Admin. Alasan: {$currentApplication->student_rejection_reason} Anda dapat mengajukan KP baru.",
                    'is_read' => false,
                ]);
            }

            return 'approved_rejection';
        });

        if ($result === 'not_pending_confirmation') {
            return back()->with('error', 'Pengajuan ini tidak memiliki konfirmasi hasil instansi yang sedang menunggu verifikasi.');
        }

        if ($result === 'quota_full') {
            return back()->with('error', 'Kuota instansi pada periode pengajuan ini sudah penuh.');
        }

        $message = match ($result) {
            'approved_acceptance' => 'Konfirmasi penerimaan mahasiswa berhasil diverifikasi. Status KP kini Diterima Instansi dan siap untuk penetapan dosen pembimbing.',
            'approved_rejection' => 'Konfirmasi penolakan instansi berhasil diverifikasi. Status pengajuan resmi Ditolak sehingga mahasiswa dapat mengajukan KP baru.',
            default => 'Bukti konfirmasi mahasiswa ditolak. Mahasiswa telah diminta mengunggah ulang surat balasan yang valid.',
        };

        return to_route('admin.applications.index')->with('success', $message);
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
        $search = trim($request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ])['search'] ?? '');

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

        $baseQuery = DB::table('internships')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->leftJoin('sidang_kps', 'sidang_kps.internship_id', '=', 'internships.id')
            ->when(
                $periodFilters['yearFilter'] !== 'all',
                fn ($q) => $q->where('internships.academic_year', $periodFilters['yearFilter'])
            )
            ->when(
                $periodFilters['periodFilter'] !== null,
                fn ($q) => $q->where('internships.kp_period', $periodFilters['periodFilter'])
            );

        $this->applySearchFilter($baseQuery, $search, [
            'users.name',
            'students.npm',
            'internships.title',
            'internships.application_code',
            'companies.name',
        ]);

        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $classificationCounts = [
            'all' => (clone $baseQuery)->count('internships.id'),
        ];

        foreach (['applying', 'in_progress', 'completed'] as $classification) {
            $classificationQuery = clone $baseQuery;
            $this->applyKpClassificationFilter($classificationQuery, $classification, $today);
            $classificationCounts[$classification] = $classificationQuery->count('internships.id');
        }

        $internshipsQuery = (clone $baseQuery)
            ->leftJoin('supervisors', 'supervisors.id', '=', 'internships.supervisor_id')
            ->leftJoin('users as supervisor_users', 'supervisor_users.id', '=', 'supervisors.user_id')
            ->leftJoinSub($logCounts, 'log_counts', 'log_counts.internship_id', '=', 'internships.id')
            ->leftJoinSub($reportCounts, 'report_counts', 'report_counts.internship_id', '=', 'internships.id');

        if ($classificationFilter !== 'all') {
            $this->applyKpClassificationFilter($internshipsQuery, $classificationFilter, $today);
        }

        $internships = $internshipsQuery
            ->orderByDesc('internships.updated_at')
            ->orderByDesc('internships.id')
            ->paginate(15, [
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
            ])
            ->withQueryString();

        $internships->getCollection()->each(function (object $internship): void {
            $internship->classification = KpClassification::classify(
                (string) $internship->status,
                $internship->end_date ? (string) $internship->end_date : null,
                $internship->sidang_status !== null,
            );
        });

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
            'search' => $search,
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
        $disk = UploadStorage::resolveDiskWithFile($report->file_path);

        if ($disk === null) {
            return to_route('admin.monitoring.reports', $internship)
                ->with('error', 'Berkas laporan tidak ditemukan di penyimpanan server.');
        }

        $extension = strtolower(pathinfo($report->file_path, PATHINFO_EXTENSION));
        $downloadName = Str::slug($report->title) ?: 'laporan-'.$report->id;
        if ($extension !== '') {
            $downloadName .= '.'.$extension;
        }

        if ($extension === 'pdf' && $disk instanceof FilesystemAdapter) {
            return $disk->response($report->file_path, $downloadName, [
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
        $search = trim($request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ])['search'] ?? '');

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
            ->when($statusFilter !== 'all', fn ($q) => $q->where('sidang_kps.status', $statusFilter));

        $this->applySearchFilter($sidangQuery, $search, [
            'users.name',
            'students.npm',
            'internships.title',
            'internships.application_code',
            'companies.name',
            'sidang_kps.room',
            'sidang_kps.proposed_room',
        ]);

        $sidang = $sidangQuery
            ->orderByRaw("CASE sidang_kps.status WHEN 'submitted' THEN 0 WHEN 'scheduled' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->orderBy('sidang_kps.sidang_date')
            ->orderByDesc('sidang_kps.created_at')
            ->orderByDesc('sidang_kps.id')
            ->paginate(15, [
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
            ])
            ->withQueryString();

        return view('admin.workflow', [
            'section' => 'sidang',
            'title' => 'Sidang KP',
            'description' => 'Tinjau usulan jadwal, setujui atau tolak pengajuan sidang, dan pantau ketersediaan ruang seminar.',
            'sidang' => $sidang,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'statusCounts' => $statusCounts,
            'rooms' => SidangSchedule::rooms(),
            'upcomingBookings' => SidangSchedule::upcomingBookings(),
        ]);
    }

    private function applyKpClassificationFilter(Builder $query, string $classification, string $today): void
    {
        if ($classification === KpClassification::KEY_APPLYING) {
            $query->where(function (Builder $classificationQuery) use ($today): void {
                $classificationQuery->whereIn('internships.status', ['pending', 'letter_issued'])
                    ->orWhere(function (Builder $approvedQuery) use ($today): void {
                        $approvedQuery->where('internships.status', 'approved')
                            ->whereNull('sidang_kps.id')
                            ->where(function (Builder $dateQuery) use ($today): void {
                                $dateQuery->whereNull('internships.end_date')
                                    ->orWhereDate('internships.end_date', '>=', $today);
                            });
                    });
            });

            return;
        }

        if ($classification === KpClassification::KEY_COMPLETED) {
            $query->where(function (Builder $classificationQuery) use ($today): void {
                $classificationQuery->where('internships.status', 'completed')
                    ->orWhere(function (Builder $otherStatusQuery) use ($today): void {
                        $otherStatusQuery->whereNotIn('internships.status', ['rejected', 'pending', 'letter_issued', 'completed'])
                            ->where(function (Builder $dateQuery) use ($today): void {
                                $dateQuery->whereDate('internships.end_date', '<', $today)
                                    ->orWhereNotNull('sidang_kps.id');
                            });
                    });
            });

            return;
        }

        $query->whereNotIn('internships.status', ['rejected', 'completed', 'pending', 'letter_issued', 'approved'])
            ->whereNull('sidang_kps.id')
            ->where(function (Builder $dateQuery) use ($today): void {
                $dateQuery->whereNull('internships.end_date')
                    ->orWhereDate('internships.end_date', '>=', $today);
            });
    }

    /**
     * Terapkan pencarian teks portabel (case-insensitive) pada daftar kolom Query Builder.
     *
     * @param  list<string>  $columns
     */
    private function applySearchFilter(Builder $query, string $search, array $columns): void
    {
        if ($search === '') {
            return;
        }

        $pattern = '%'.mb_strtolower($search).'%';
        $query->where(function (Builder $subQuery) use ($columns, $pattern): void {
            foreach ($columns as $column) {
                $subQuery->orWhereRaw("LOWER({$column}) LIKE ?", [$pattern]);
            }
        });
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
            ->join('users', 'users.id', '=', 'students.user_id')
            ->where('sidang_kps.id', $sidang)
            ->first([
                'sidang_kps.id',
                'sidang_kps.status',
                'students.user_id as student_user_id',
                'users.name as student_name',
                'internships.group_id',
                'internships.supervisor_id',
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
        $room = trim($validated['room']);
        $note = trim((string) ($validated['notes'] ?? ''));

        DB::transaction(function () use ($sidang, $existingSidang, $scheduledDate, $room, $note): void {
            DB::table('sidang_kps')
                ->where('id', $sidang)
                ->where('status', 'submitted')
                ->update([
                    'sidang_date' => $scheduledDate->format('Y-m-d H:i:s'),
                    'room' => $room,
                    'notes' => $note !== '' ? $note : null,
                    'status' => 'scheduled',
                    'updated_at' => now(),
                ]);

            $formattedDate = $scheduledDate->locale('id')->translatedFormat('d M Y, H:i');

            foreach ($this->sidangParticipantUserIds((int) $existingSidang->student_user_id, $existingSidang->group_id) as $recipientUserId) {
                Notification::create([
                    'user_id' => $recipientUserId,
                    'title' => 'Jadwal Sidang KP Disetujui',
                    'message' => "Pengajuan sidang KP Anda telah di-ACC pada {$formattedDate} WIB di {$room}.",
                    'is_read' => false,
                ]);
            }

            $this->notifySidangSupervisor(
                $existingSidang->supervisor_id ? (int) $existingSidang->supervisor_id : null,
                'Jadwal Sidang KP Bimbingan',
                "Sidang KP mahasiswa bimbingan Anda ({$existingSidang->student_name} - {$existingSidang->title}) dijadwalkan pada {$formattedDate} WIB di {$room}."
            );
        });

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
            ->join('users', 'users.id', '=', 'students.user_id')
            ->where('sidang_kps.id', $sidang)
            ->first([
                'sidang_kps.status',
                'students.user_id as student_user_id',
                'users.name as student_name',
                'internships.group_id',
                'internships.supervisor_id',
                'internships.title',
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
                foreach ($this->sidangParticipantUserIds((int) $existingSidang->student_user_id, $existingSidang->group_id) as $recipientUserId) {
                    Notification::create([
                        'user_id' => $recipientUserId,
                        'title' => 'Pengajuan Sidang KP Ditolak',
                        'message' => "Pengajuan sidang KP Anda ditolak. Catatan Admin: {$note} Silakan perbaiki dan ajukan kembali.",
                        'is_read' => false,
                    ]);
                }

                $this->notifySidangSupervisor(
                    $existingSidang->supervisor_id ? (int) $existingSidang->supervisor_id : null,
                    'Pengajuan Sidang KP Ditolak Admin',
                    "Pengajuan sidang KP mahasiswa bimbingan Anda ({$existingSidang->student_name} - {$existingSidang->title}) ditolak Admin. Catatan: {$note}"
                );
            }

            return $updated;
        });

        if ($updated === 0) {
            return back()->with('error', 'Pengajuan sidang ini sudah diproses.');
        }

        return to_route('admin.sidang.index')
            ->with('success', 'Pengajuan sidang berhasil ditolak dan catatan telah dikirim kepada mahasiswa.');
    }

    /**
     * Kumpulkan seluruh user_id mahasiswa yang tergabung dalam pengajuan sidang (ketua & anggota).
     *
     * @return list<int>
     */
    private function sidangParticipantUserIds(int $primaryStudentUserId, int|string|null $groupId): array
    {
        $recipientIds = [$primaryStudentUserId];

        if ($groupId !== null) {
            $groupUserIds = DB::table('internship_group_members')
                ->join('students', 'students.id', '=', 'internship_group_members.student_id')
                ->where('internship_group_members.group_id', (int) $groupId)
                ->pluck('students.user_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $recipientIds = array_merge($recipientIds, $groupUserIds);
        }

        return array_values(array_unique($recipientIds));
    }

    private function notifySidangSupervisor(?int $supervisorId, string $title, string $message): void
    {
        if ($supervisorId === null) {
            return;
        }

        $supervisorUserId = DB::table('supervisors')
            ->where('id', $supervisorId)
            ->value('user_id');

        if ($supervisorUserId === null) {
            return;
        }

        Notification::create([
            'user_id' => (int) $supervisorUserId,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);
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
