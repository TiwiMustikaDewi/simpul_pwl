<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Internship;
use App\Models\InternshipGroup;
use App\Models\InternshipGroupMember;
use App\Models\Notification;
use App\Models\Student;
use App\Models\User;
use App\Support\KpPeriod;
use App\Support\UploadStorage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function edit(Internship $internship): View
    {
        $student = Auth::user()->student;
        abort_if(! $student || ($internship->student_id !== $student->id && ! $internship->group?->members()->where('student_id', $student->id)->exists()), 403, 'Akses tidak sah.');
        abort_if($internship->status !== 'pending', 403, 'Hanya pengajuan yang masih menunggu pemeriksaan yang dapat diubah.');

        $internship->load(['company', 'group.leader.user', 'group.members.student.user']);
        $currentPeriod = [
            'academic_year' => $internship->academic_year,
            'kp_period' => $internship->kp_period,
        ];
        $suggestedDates = [
            'start_date' => $internship->start_date?->format('Y-m-d'),
            'end_date' => $internship->end_date?->format('Y-m-d'),
        ];

        return view('student.applications.create', [
            'student' => $student,
            'existingCompanies' => Company::orderBy('name')->get(),
            'prefillCompany' => $internship->company,
            'selectedCompanyName' => $internship->company->name,
            'availableStudents' => Student::with('user')->where('id', '!=', $student->id)->get(),
            'currentPeriod' => $currentPeriod,
            'academicYearOptions' => KpPeriod::academicYearOptions(),
            'periodOptions' => KpPeriod::periodOptions(),
            'suggestedDates' => $suggestedDates,
            'editInternship' => $internship,
        ]);
    }

    public function update(Request $request, Internship $internship): RedirectResponse
    {
        $student = Auth::user()->student;
        abort_if(! $student || ($internship->student_id !== $student->id && ! $internship->group?->members()->where('student_id', $student->id)->exists()), 403, 'Akses tidak sah.');
        abort_if($internship->status !== 'pending', 403, 'Hanya pengajuan yang masih menunggu pemeriksaan yang dapat diubah.');

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'company_city' => ['required', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_contact' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in([$internship->type])],
            'title' => ['nullable', 'string', 'max:255'],
            'academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'],
            'kp_period' => ['nullable', 'integer', 'in:1,2'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'krs_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'transcript_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'krs_file.mimes' => 'File KRS harus berupa PDF, JPG, atau PNG.',
            'krs_file.max' => 'Ukuran file KRS maksimal 5 MB.',
            'transcript_file.mimes' => 'File Transkrip Nilai harus berupa PDF, JPG, atau PNG.',
            'transcript_file.max' => 'Ukuran file Transkrip Nilai maksimal 5 MB.',
        ]);

        $companyName = trim($validated['company_name']);
        $company = Company::whereRaw('LOWER(name) = ?', [mb_strtolower($companyName)])->first();
        if (! $company) {
            $company = Company::create([
                'name' => $companyName,
                'city' => trim($validated['company_city']),
                'address' => trim($validated['company_address'] ?? 'Alamat sesuai pengajuan mahasiswa'),
                'contact_person' => trim($validated['company_contact'] ?? 'Divisi HR / Pembimbing Lapangan'),
                'phone' => '-',
            ]);
        }

        $period = KpPeriod::resolve(
            $validated['start_date'],
            $validated['academic_year'] ?? null,
            isset($validated['kp_period']) ? (int) $validated['kp_period'] : null
        );
        $quota = $company->quotaInfoForPeriod($period['academic_year'], $period['kp_period']);
        $quotaAvailable = $validated['type'] === 'group'
            ? $quota['can_accept_group']
            : $quota['can_accept_individual'];

        if (! $quotaAvailable) {
            return back()->withInput()->withErrors([
                'company_name' => 'Kuota instansi pada periode yang dipilih tidak mencukupi untuk jenis pengajuan ini.',
            ]);
        }

        $krsPath = $internship->krs_path;
        if ($request->hasFile('krs_file')) {
            UploadStorage::delete($krsPath);
            $krsPath = UploadStorage::store($request->file('krs_file'), 'applications/krs');
        }

        $transcriptPath = $internship->transcript_path;
        if ($request->hasFile('transcript_file')) {
            UploadStorage::delete($transcriptPath);
            $transcriptPath = UploadStorage::store($request->file('transcript_file'), 'applications/transcripts');
        }

        $internship->update([
            'company_id' => $company->id,
            'type' => $validated['type'],
            'title' => trim((string) ($validated['title'] ?? '')) ?: $internship->title,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'academic_year' => $period['academic_year'],
            'kp_period' => $period['kp_period'],
            'krs_path' => $krsPath,
            'transcript_path' => $transcriptPath,
        ]);

        return redirect()->route('mahasiswa.dashboard')->with('success', 'Berkas pengajuan KP berhasil diperbarui.');
    }

    /**
     * Tampilkan form pengajuan kesiapan KP.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        if (! $student) {
            return redirect()->route('dashboard')->with('error', 'Profil mahasiswa belum lengkap.');
        }

        // Cek apakah mahasiswa sedang memiliki pengajuan aktif / berjalan
        $existing = Internship::where(function ($query) use ($student): void {
            $query->where('student_id', $student->id)
                ->orWhereHas('group.members', fn ($memberQuery) => $memberQuery->where('student_id', $student->id));
        })
            ->whereIn('status', ['pending', 'letter_issued', 'approved', 'in_progress'])
            ->first();

        if ($existing) {
            return redirect()->route('mahasiswa.dashboard')->with(
                'info',
                'Kamu sudah memiliki pengajuan KP aktif berstatus: '.strtoupper($existing->status).'.'
            );
        }

        $selectedCompanyName = $request->query('company_name');
        $selectedCompanyId = $request->query('company_id');

        $prefillCompany = null;
        if ($selectedCompanyId) {
            $prefillCompany = Company::find($selectedCompanyId);
        }

        // Daftar perusahaan yang sudah pernah diajukan untuk datalist / rekomendasi
        $existingCompanies = Company::orderBy('name')->get();

        // Rekan mahasiswa lain yang belum terdaftar KP untuk diundang kelompok
        $availableStudents = Student::with('user')
            ->where('id', '!=', $student->id)
            ->whereDoesntHave('internships', function ($q) {
                $q->whereIn('status', ['pending', 'letter_issued', 'approved', 'in_progress']);
            })
            ->whereDoesntHave('memberGroups.internships', function ($q) {
                $q->whereIn('status', ['pending', 'letter_issued', 'approved', 'in_progress']);
            })
            ->get();

        $rejectedApplications = Internship::with('company')
            ->where(function ($query) use ($student): void {
                $query->where('student_id', $student->id)
                    ->orWhereHas('group.members', fn ($memberQuery) => $memberQuery->where('student_id', $student->id));
            })
            ->where('status', 'rejected')
            ->latest()
            ->get();

        return view('student.applications.create', [
            'student' => $student,
            'existingCompanies' => $existingCompanies,
            'prefillCompany' => $prefillCompany,
            'selectedCompanyName' => $selectedCompanyName ?? $prefillCompany?->name,
            'availableStudents' => $availableStudents,
            'rejectedApplications' => $rejectedApplications,
            'currentPeriod' => KpPeriod::current(),
            'academicYearOptions' => KpPeriod::academicYearOptions(),
            'periodOptions' => KpPeriod::periodOptions(),
        ]);
    }

    /**
     * Simpan pengajuan kesiapan KP mahasiswa.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        if (! $student) {
            return back()->with('error', 'Profil mahasiswa tidak ditemukan.');
        }

        $hasActiveApplication = Internship::where(function ($query) use ($student): void {
            $query->where('student_id', $student->id)
                ->orWhereHas('group.members', fn ($memberQuery) => $memberQuery->where('student_id', $student->id));
        })
            ->whereIn('status', ['pending', 'letter_issued', 'approved', 'in_progress'])
            ->exists();

        if ($hasActiveApplication) {
            return redirect()->route('mahasiswa.dashboard')->with(
                'info',
                'Kamu sudah memiliki pengajuan KP aktif.'
            );
        }

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'company_city' => ['required', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_contact' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:individual,group'],
            'title' => ['nullable', 'string', 'max:255'],
            'academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'],
            'kp_period' => ['nullable', 'integer', 'in:1,2'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'krs_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'transcript_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'members' => ['nullable', 'array', 'max:2'],
            'members.*.npm' => ['nullable', 'string', 'max:50'],
        ], [
            'krs_file.required' => 'Lampiran KRS semester terakhir wajib diunggah.',
            'krs_file.mimes' => 'File KRS harus berupa PDF, JPG, atau PNG.',
            'krs_file.max' => 'Ukuran file KRS maksimal 5 MB.',
            'transcript_file.required' => 'Lampiran Transkrip Nilai wajib diunggah.',
            'transcript_file.mimes' => 'File Transkrip Nilai harus berupa PDF, JPG, atau PNG.',
            'transcript_file.max' => 'Ukuran file Transkrip Nilai maksimal 5 MB.',
        ]);

        if ($validated['type'] === 'group') {
            $memberEntries = collect($validated['members'] ?? []);
            $memberNpms = $memberEntries
                ->pluck('npm')
                ->map(fn (?string $npm): string => trim((string) $npm))
                ->filter()
                ->values();

            if ($memberNpms->contains($student->npm) || $memberNpms->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'members' => 'NPM anggota tidak boleh sama dengan ketua atau berulang dalam satu kelompok.',
                ]);
            }

            $existingMembersByNpm = Student::with('user')
                ->whereIn('npm', $memberNpms)
                ->get()
                ->keyBy('npm');

            $unregisteredNpms = $memberNpms->filter(function (string $npm) use ($existingMembersByNpm): bool {
                $found = $existingMembersByNpm->get($npm);

                return ! $found || ! $found->user || ! $found->user->is_active;
            })->values();

            if ($unregisteredNpms->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'members' => 'Anggota dengan NPM '.$unregisteredNpms->implode(', ').' belum terdaftar atau akunnya belum aktif di SIMPUL. Setiap anggota wajib mendaftarkan akun dengan NPM masing-masing agar dapat login.',
                ]);
            }

            $registeredMembers = Student::query()
                ->whereIn('npm', $memberNpms)
                ->where(function ($query): void {
                    $query->whereHas('internships', fn ($internshipQuery) => $internshipQuery->whereIn('status', ['pending', 'letter_issued', 'approved', 'in_progress']))
                        ->orWhereHas('memberGroups.internships', fn ($internshipQuery) => $internshipQuery->whereIn('status', ['pending', 'letter_issued', 'approved', 'in_progress']));
                })
                ->pluck('npm');

            if ($registeredMembers->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'members' => 'Salah satu anggota sudah terdaftar pada pengajuan KP aktif dan tidak dapat ditambahkan.',
                ]);
            }
        }

        $companyName = trim($validated['company_name']);

        // Cari atau buat instansi baru secara otomatis
        $company = Company::whereRaw('LOWER(name) = ?', [strtolower($companyName)])->first();

        if (! $company) {
            $company = Company::create([
                'name' => $companyName,
                'city' => trim($validated['company_city']),
                'address' => trim($validated['company_address'] ?? 'Alamat sesuai pengajuan mahasiswa'),
                'contact_person' => trim($validated['company_contact'] ?? 'Divisi HR / Pembimbing Lapangan'),
                'phone' => '-',
            ]);
        }

        $resolvedPeriod = KpPeriod::resolve(
            $validated['start_date'],
            $validated['academic_year'] ?? null,
            isset($validated['kp_period']) ? (int) $validated['kp_period'] : null
        );

        $quota = $company->quotaInfoForPeriod(
            $resolvedPeriod['academic_year'],
            $resolvedPeriod['kp_period']
        );

        // Validasi kuota jika instansi sudah terisi fix oleh mahasiswa yang diterima
        if ($validated['type'] === 'group') {
            if (! $quota['can_accept_group']) {
                $reason = $quota['has_group']
                    ? 'Instansi ini sudah terisi penuh oleh 1 kelompok lain yang telah diterima.'
                    : "Instansi ini sudah terisi oleh {$quota['individual_count']} mahasiswa individu yang telah diterima, sehingga tidak menerima kelompok baru.";

                return back()
                    ->withInput()
                    ->withErrors(['company_name' => "Tidak dapat mendaftar kelompok: {$reason}"]);
            }
        } else {
            if (! $quota['can_accept_individual']) {
                $reason = $quota['has_group']
                    ? 'Instansi ini telah terisi penuh oleh 1 kelompok KP yang telah diterima.'
                    : 'Tempat KP di instansi ini sudah terisi penuh (maksimal 3 mahasiswa diterima).';

                return back()
                    ->withInput()
                    ->withErrors(['company_name' => "Tidak dapat mendaftar individu: {$reason}"]);
            }
        }

        $krsPath = UploadStorage::store($request->file('krs_file'), 'applications/krs');
        $transcriptPath = UploadStorage::store($request->file('transcript_file'), 'applications/transcripts');

        $createdInternship = DB::transaction(function () use ($student, $validated, $company, $resolvedPeriod, $krsPath, $transcriptPath): Internship {
            $groupId = null;

            if ($validated['type'] === 'group') {
                $group = InternshipGroup::create([
                    'name' => null,
                    'leader_id' => $student->id,
                ]);

                InternshipGroupMember::create([
                    'group_id' => $group->id,
                    'student_id' => $student->id,
                ]);

                if (! empty($validated['members'])) {
                    $memberNpmsToAttach = collect($validated['members'])
                        ->pluck('npm')
                        ->map(fn (?string $npm): string => trim((string) $npm))
                        ->filter()
                        ->unique()
                        ->values();

                    $membersByNpm = Student::query()
                        ->whereIn('npm', $memberNpmsToAttach)
                        ->get()
                        ->keyBy('npm');

                    foreach ($memberNpmsToAttach as $mNpm) {
                        $memberStudent = $membersByNpm->get($mNpm);
                        if ($memberStudent) {
                            InternshipGroupMember::create([
                                'group_id' => $group->id,
                                'student_id' => $memberStudent->id,
                            ]);
                        }
                    }
                }

                $groupId = $group->id;
            }

            $internship = Internship::create([
                'student_id' => $student->id,
                'company_id' => $company->id,
                'supervisor_id' => null,
                'group_id' => $groupId,
                'type' => $validated['type'],
                'title' => ! empty($validated['title']) ? $validated['title'] : ('Kuliah Praktik di '.$company->name),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'academic_year' => $resolvedPeriod['academic_year'],
                'kp_period' => $resolvedPeriod['kp_period'],
                'status' => 'pending',
                'admin_note' => null,
                'krs_path' => $krsPath,
                'transcript_path' => $transcriptPath,
            ]);

            $applicationCode = $internship->applicationCode();

            // Buat notifikasi untuk mahasiswa
            Notification::create([
                'user_id' => $student->user_id,
                'title' => 'Pengajuan Kesiapan KP Berhasil Dikirim',
                'message' => "Pengajuan KP Anda ({$applicationCode}) di {$company->name} beserta berkas KRS & Transkrip berhasil dikirim ke Admin Jurusan untuk verifikasi dan penerbitan surat rekomendasi.",
                'is_read' => false,
            ]);

            // Beritahu admin jurusan
            $admins = User::where('role', 'admin')->get();
            foreach ($admins as $adm) {
                Notification::create([
                    'user_id' => $adm->id,
                    'title' => 'Pengajuan Surat Pengantar KP Baru',
                    'message' => "Mahasiswa {$student->user->name} mengajukan permohonan KP ({$applicationCode}) di {$company->name}.",
                    'is_read' => false,
                ]);
            }

            return $internship;
        });

        $applicationCode = $createdInternship->applicationCode();

        return redirect()->route('mahasiswa.dashboard')->with(
            'success',
            "Pengajuan kesiapan KP dengan ID {$applicationCode} di {$company->name} berhasil dikirimkan! Informasi instansi otomatis tercatat di fitur Eksplorasi Perusahaan."
        );
    }

    public function showConfirmAcceptance(Internship $internship): View|RedirectResponse
    {
        $student = Auth::user()->student;
        abort_if(! $this->ownsInternship($internship, $student), 403, 'Akses tidak sah.');

        if ($redirect = $this->ensureCanSubmitConfirmation($internship)) {
            return $redirect;
        }

        $internship->load(['company', 'group.leader.user', 'group.members.student.user']);

        return view('student.applications.confirm-acceptance', [
            'internship' => $internship,
            'student' => $student,
        ]);
    }

    /**
     * Kirim konfirmasi diterima beserta surat balasan dari instansi untuk diverifikasi Admin.
     */
    public function confirmAcceptance(Request $request, Internship $internship): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;
        abort_if(! $this->ownsInternship($internship, $student), 403, 'Akses tidak sah.');

        if ($redirect = $this->ensureCanSubmitConfirmation($internship)) {
            return $redirect;
        }

        $request->validate([
            'confirmation_letter_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'confirmation_letter_file.required' => 'Surat balasan penerimaan dari instansi wajib diunggah.',
            'confirmation_letter_file.mimes' => 'File surat balasan harus berupa PDF, JPG, atau PNG.',
            'confirmation_letter_file.max' => 'Ukuran file surat balasan maksimal 5 MB.',
        ]);

        return $this->submitCompanyConfirmation(
            $internship,
            $user,
            'accepted',
            $request->file('confirmation_letter_file'),
            null
        );
    }

    /**
     * Mahasiswa membatalkan pengajuan yang masih menunggu verifikasi.
     */
    public function cancel(Request $request, Internship $internship): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        if (! $this->ownsInternship($internship, $student)) {
            abort(403, 'Akses tidak sah.');
        }

        if ($internship->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan yang masih menunggu verifikasi yang dapat dibatalkan.');
        }

        $company = $internship->company;

        $internship->update([
            'status' => 'rejected',
            'admin_note' => 'Pengajuan dibatalkan oleh mahasiswa.',
        ]);

        Notification::create([
            'user_id' => $user->id,
            'title' => 'Pengajuan KP Dibatalkan',
            'message' => "Pengajuan di {$company->name} telah dibatalkan. Anda sekarang dapat mendaftar kembali ke instansi lain.",
            'is_read' => false,
        ]);

        return redirect()->route('mahasiswa.dashboard')->with(
            'info',
            "Pengajuan di {$company->name} telah dibatalkan. Anda dapat mengajukan pendaftaran baru ke instansi tujuan lain."
        );
    }

    public function showConfirmRejection(Internship $internship): View|RedirectResponse
    {
        $student = Auth::user()->student;
        abort_if(! $this->ownsInternship($internship, $student), 403, 'Akses tidak sah.');

        if ($redirect = $this->ensureCanSubmitConfirmation($internship)) {
            return $redirect;
        }

        $internship->load(['company', 'group.leader.user', 'group.members.student.user']);

        return view('student.applications.confirm-rejection', [
            'internship' => $internship,
            'student' => $student,
        ]);
    }

    public function confirmRejection(Request $request, Internship $internship): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;
        abort_if(! $this->ownsInternship($internship, $student), 403, 'Akses tidak sah.');

        if ($redirect = $this->ensureCanSubmitConfirmation($internship)) {
            return $redirect;
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:5000'],
            'confirmation_letter_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'rejection_reason.required' => 'Tuliskan alasan penolakan dari instansi sebelum mengonfirmasi status ditolak.',
            'confirmation_letter_file.required' => 'Surat penolakan dari instansi wajib diunggah.',
            'confirmation_letter_file.mimes' => 'File surat penolakan harus berupa PDF, JPG, atau PNG.',
            'confirmation_letter_file.max' => 'Ukuran file surat penolakan maksimal 5 MB.',
        ]);

        return $this->submitCompanyConfirmation(
            $internship,
            $user,
            'rejected',
            $request->file('confirmation_letter_file'),
            trim($validated['rejection_reason'])
        );
    }

    /**
     * Unduh atau lihat surat balasan/penolakan instansi yang diunggah mahasiswa.
     */
    public function downloadConfirmationLetter(Internship $internship): BinaryFileResponse|StreamedResponse|RedirectResponse
    {
        $student = Auth::user()->student;
        abort_if(! $this->ownsInternship($internship, $student), 403, 'Akses tidak sah.');

        $path = $internship->company_confirmation_letter_path;
        $disk = UploadStorage::resolveDiskWithFile($path);

        if (! $path || $disk === null) {
            return redirect()->route('mahasiswa.dashboard')->with(
                'error',
                'File surat balasan dari instansi belum tersedia.'
            );
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $prefix = $internship->company_confirmation_type === 'rejected' ? 'surat-penolakan-' : 'surat-balasan-';
        $downloadName = $prefix.Str::slug($internship->applicationCode()).($extension !== '' ? '.'.$extension : '');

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

    /**
     * Unduh atau cetak Surat Rekomendasi KP yang telah diterbitkan Admin Jurusan.
     */
    public function downloadRecommendationLetter(Internship $internship): View|BinaryFileResponse|StreamedResponse|RedirectResponse
    {
        $student = Auth::user()->student;

        if (! $this->ownsInternship($internship, $student)) {
            abort(403, 'Akses tidak sah.');
        }

        if (! in_array($internship->status, ['letter_issued', 'approved', 'in_progress', 'completed'], true)) {
            return redirect()->route('mahasiswa.dashboard')->with(
                'error',
                'Surat Rekomendasi belum diterbitkan oleh Admin Jurusan.'
            );
        }

        if ($internship->recommendation_letter_path) {
            $disk = UploadStorage::resolveDiskWithFile($internship->recommendation_letter_path);
            if ($disk !== null) {
                $extension = strtolower(pathinfo($internship->recommendation_letter_path, PATHINFO_EXTENSION));
                $downloadName = 'surat-rekomendasi-'.Str::slug($internship->applicationCode());
                if ($extension !== '') {
                    $downloadName .= '.'.$extension;
                }

                return $disk->download($internship->recommendation_letter_path, $downloadName, [
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        $internship->load([
            'company',
            'student.user',
            'group.leader.user',
            'group.members.student.user',
        ]);

        return view('student.applications.recommendation-letter', [
            'internship' => $internship,
        ]);
    }

    private function ownsInternship(Internship $internship, ?Student $student): bool
    {
        if (! $student) {
            return false;
        }

        return $internship->student_id === $student->id
            || ($internship->group?->members()->where('student_id', $student->id)->exists() ?? false);
    }

    private function ensureCanSubmitConfirmation(Internship $internship): ?RedirectResponse
    {
        if ($internship->status === 'pending') {
            return redirect()->route('mahasiswa.dashboard')->with(
                'error',
                'Pengajuan berkas Anda masih menunggu verifikasi Admin Jurusan dan penerbitan Surat Rekomendasi.'
            );
        }

        if ($internship->status !== 'letter_issued') {
            return redirect()->route('mahasiswa.dashboard')->with(
                'error',
                'Status pengajuan sudah tidak dalam masa tunggu konfirmasi penerimaan instansi.'
            );
        }

        if ($internship->company_confirmation_status === 'pending') {
            return redirect()->route('mahasiswa.dashboard')->with(
                'info',
                'Konfirmasi hasil dari instansi sudah dikirim dan sedang menunggu verifikasi Admin Jurusan.'
            );
        }

        return null;
    }

    private function submitCompanyConfirmation(
        Internship $internship,
        User $user,
        string $confirmationType,
        UploadedFile $file,
        ?string $rejectionReason
    ): RedirectResponse {
        $letterPath = UploadStorage::store($file, 'applications/confirmations');
        if (! is_string($letterPath)) {
            return back()->withInput()->withErrors([
                'confirmation_letter_file' => 'File surat gagal disimpan. Silakan unggah kembali.',
            ]);
        }

        $company = $internship->company;
        $oldLetterPath = null;

        $saved = DB::transaction(function () use (
            $internship,
            $user,
            $company,
            $confirmationType,
            $letterPath,
            $rejectionReason,
            &$oldLetterPath
        ): bool {
            $currentInternship = Internship::query()
                ->whereKey($internship->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($currentInternship->status !== 'letter_issued' || $currentInternship->company_confirmation_status === 'pending') {
                return false;
            }

            $oldLetterPath = $currentInternship->company_confirmation_letter_path;

            $query = Internship::query();
            if ($currentInternship->group_id !== null) {
                $query->where('group_id', $currentInternship->group_id);
            } else {
                $query->whereKey($currentInternship->id);
            }

            $query->where('status', 'letter_issued')->update([
                'company_confirmation_type' => $confirmationType,
                'company_confirmation_status' => 'pending',
                'company_confirmation_letter_path' => $letterPath,
                'company_confirmed_at' => now(),
                'company_confirmation_verified_at' => null,
                'student_rejection_reason' => $confirmationType === 'rejected' ? $rejectionReason : null,
                'admin_note' => $currentInternship->company_confirmation_status === 'rejected' ? null : $currentInternship->admin_note,
                'updated_at' => now(),
            ]);

            $studentIds = collect([(int) $currentInternship->student_id]);
            if ($currentInternship->group_id !== null) {
                $studentIds = $studentIds->merge(
                    DB::table('internship_group_members')
                        ->where('group_id', $currentInternship->group_id)
                        ->pluck('student_id')
                        ->map(fn ($studentId): int => (int) $studentId)
                );
            }

            $recipientUserIds = DB::table('students')
                ->whereIn('id', $studentIds->unique())
                ->pluck('user_id');
            $applicationCode = $currentInternship->applicationCode();
            $isAccepted = $confirmationType === 'accepted';

            foreach ($recipientUserIds as $recipientUserId) {
                Notification::create([
                    'user_id' => $recipientUserId,
                    'title' => $isAccepted ? 'Konfirmasi Penerimaan KP Dikirim' : 'Konfirmasi Penolakan KP Dikirim',
                    'message' => $isAccepted
                        ? "Konfirmasi DITERIMA beserta surat balasan dari {$company->name} ({$applicationCode}) berhasil dikirim. Status KP menunggu verifikasi Admin Jurusan sebelum lanjut ke tahap pemilihan dosen pembimbing."
                        : "Laporan DITOLAK beserta surat penolakan dari {$company->name} ({$applicationCode}) berhasil dikirim. Menunggu verifikasi Admin Jurusan.",
                    'is_read' => false,
                ]);
            }

            User::query()->where('role', 'admin')->get()->each(function (User $admin) use (
                $user,
                $company,
                $applicationCode,
                $isAccepted,
                $rejectionReason
            ): void {
                Notification::create([
                    'user_id' => $admin->id,
                    'title' => $isAccepted
                        ? 'Verifikasi Konfirmasi Penerimaan Instansi'
                        : 'Verifikasi Konfirmasi Penolakan Instansi',
                    'message' => $isAccepted
                        ? "{$user->name} ({$applicationCode}) mengonfirmasi DITERIMA oleh {$company->name} dan mengunggah surat balasan. Silakan periksa dan verifikasi."
                        : "{$user->name} ({$applicationCode}) mengonfirmasi DITOLAK oleh {$company->name} dan mengunggah surat penolakan. Alasan: {$rejectionReason}. Silakan periksa dan verifikasi.",
                    'is_read' => false,
                ]);
            });

            return true;
        });

        if (! $saved) {
            UploadStorage::delete($letterPath);

            return redirect()->route('mahasiswa.dashboard')->with(
                'error',
                'Status pengajuan sudah berubah atau sedang menunggu verifikasi Admin.'
            );
        }

        if ($oldLetterPath && $oldLetterPath !== $letterPath) {
            UploadStorage::delete($oldLetterPath);
        }

        $successMessage = $confirmationType === 'accepted'
            ? "Konfirmasi penerimaan beserta surat balasan dari {$company->name} berhasil dikirim! Status KP menunggu verifikasi Admin Jurusan sebelum lanjut ke tahap penetapan dosen pembimbing."
            : "Konfirmasi penolakan beserta surat penolakan dari {$company->name} berhasil dikirim! Pengajuan Anda menunggu verifikasi Admin Jurusan.";

        return redirect()->route('mahasiswa.dashboard')->with('success', $successMessage);
    }
}
