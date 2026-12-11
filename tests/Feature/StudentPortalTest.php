<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Internship;
use App\Models\Student;
use App\Models\User;
use App\Support\ApplicationCode;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function createStudentUser(string $npm = '2417051034'): User
    {
        $user = User::query()->create([
            'name' => 'Mahasiswa Test',
            'email' => 'mhs_'.uniqid().'@simpul.test',
            'password' => 'secret123',
            'role' => 'student',
        ]);
        Student::create([
            'user_id' => $user->id,
            'npm' => $npm,
            'major' => 'S1 Ilmu Komputer',
            'phone' => '082188990000',
        ]);

        return $user;
    }

    public function test_student_can_access_dashboard_and_company_catalog(): void
    {
        $user = $this->createStudentUser();
        $this->actingAs($user);

        $company = Company::create([
            'name' => 'PT Solusi Digital Lampung',
            'address' => 'Jl. ZA Pagar Alam No. 10',
            'city' => 'Bandar Lampung',
            'contact_person' => 'Bpk. Budi',
            'phone' => '0721-123456',
        ]);

        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Tahapan Pelaksanaan KP Kamu')
            ->assertSee('id="sessionTimeoutModal"', false)
            ->assertSee('data-unread-notification-link', false)
            ->assertSee('js/unread-notifications.js', false);

        $this->get(route('mahasiswa.companies.index'))
            ->assertOk()
            ->assertSee('PT Solusi Digital Lampung')
            ->assertSee('Kuota Tersedia');

        $this->get(route('mahasiswa.applications.create'))
            ->assertOk()
            ->assertSee('<datalist id="company-options">', false)
            ->assertSee('value="PT Solusi Digital Lampung"', false);
    }

    public function test_company_search_is_case_insensitive(): void
    {
        $user = $this->createStudentUser();
        Company::create(['name' => 'PT Solusi Digital', 'city' => 'Bandar Lampung', 'address' => 'Jalan Merdeka']);

        $this->actingAs($user)
            ->get(route('mahasiswa.companies.index', ['search' => 'SOLUSI DIGITAL']))
            ->assertOk()
            ->assertSee('PT Solusi Digital');

        $this->get(route('mahasiswa.companies.index', ['search' => 'solusi digital']))
            ->assertOk()
            ->assertSee('PT Solusi Digital');
    }

    public function test_rejected_and_completed_applications_do_not_block_new_application_form(): void
    {
        $user = $this->createStudentUser();
        foreach (['rejected', 'completed'] as $status) {
            $this->createActiveInternshipFor($user, $status);
        }

        $this->actingAs($user)
            ->get(route('mahasiswa.applications.create'))
            ->assertOk()
            ->assertSee('name="company_name"', false);
    }

    public function test_pending_approved_and_in_progress_applications_block_new_application_form(): void
    {
        foreach (['pending', 'approved', 'in_progress'] as $status) {
            $user = $this->createStudentUser('24170582'.str_pad((string) (array_search($status, ['pending', 'approved', 'in_progress'], true) + 1), 2, '0', STR_PAD_LEFT));
            $this->createActiveInternshipFor($user, $status);

            $this->actingAs($user)
                ->get(route('mahasiswa.applications.create'))
                ->assertRedirect(route('mahasiswa.dashboard'))
                ->assertSessionHas('info');
        }
    }

    public function test_student_can_edit_only_their_pending_application(): void
    {
        $user = $this->createStudentUser('2417058093');
        $internshipId = $this->createActiveInternshipFor($user, 'pending');

        $this->actingAs($user)
            ->get(route('mahasiswa.applications.edit', $internshipId))
            ->assertOk()
            ->assertSee('Anda sedang mengubah pengajuan KP yang masih menunggu pemeriksaan.')
            ->assertSee('value="PT Logbook Test"', false);

        $this->put(route('mahasiswa.applications.update', $internshipId), [
            'company_name' => 'PT Pengajuan Diperbarui',
            'company_city' => 'Metro',
            'company_address' => 'Jalan Baru',
            'type' => 'individual',
            'start_date' => '2026-06-01',
            'end_date' => '2026-08-31',
            'academic_year' => '2026/2027',
            'kp_period' => 2,
        ])->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'pending',
            'academic_year' => '2026/2027',
            'kp_period' => 2,
        ]);
        $this->assertDatabaseHas('companies', ['name' => 'PT Pengajuan Diperbarui']);
    }

    public function test_company_quota_only_counts_active_applications_in_requested_period(): void
    {
        $company = Company::create(['name' => 'PT Periode Kuota', 'city' => 'Bandar Lampung', 'address' => 'Jalan Merdeka']);
        foreach ([['2026/2027', 1], ['2026/2027', 2], ['2027/2028', 1]] as [$year, $period]) {
            $user = $this->createStudentUser('241705'.uniqid());
            DB::table('internships')->insert([
                'student_id' => $user->student->id, 'company_id' => $company->id, 'type' => 'individual',
                'title' => 'KP', 'start_date' => '2026-06-01', 'end_date' => '2026-08-31',
                'academic_year' => $year, 'kp_period' => $period, 'status' => 'approved',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $quota = $company->quotaInfoForPeriod('2026/2027', 2);
        $this->assertSame(1, $quota['individual_count']);
        $this->assertSame(2, $quota['remaining_individual']);
    }

    public function test_acceptance_uses_quota_from_the_application_period_only(): void
    {
        Storage::fake('public');

        $admin = User::query()->create([
            'name' => 'Admin Kuota Periode',
            'email' => 'admin-kuota-periode@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);
        $company = Company::create(['name' => 'PT Kuota Antar Periode', 'city' => 'Bandar Lampung', 'address' => 'Jalan Merdeka']);

        for ($index = 1; $index <= 3; $index++) {
            $otherUser = $this->createStudentUser('24170581'.str_pad((string) $index, 2, '0', STR_PAD_LEFT));
            DB::table('internships')->insert([
                'student_id' => $otherUser->student->id,
                'company_id' => $company->id,
                'type' => 'individual',
                'title' => 'KP Periode Lama',
                'start_date' => '2025-06-01',
                'end_date' => '2025-08-31',
                'academic_year' => '2024/2025',
                'kp_period' => 2,
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $applicant = $this->createStudentUser('2417058199');
        $internshipId = DB::table('internships')->insertGetId([
            'student_id' => $applicant->student->id,
            'company_id' => $company->id,
            'type' => 'individual',
            'title' => 'KP Periode Aktif',
            'start_date' => '2026-06-01',
            'end_date' => '2026-08-31',
            'academic_year' => '2025/2026',
            'kp_period' => 2,
            'status' => 'letter_issued',
            'letter_number' => '001/TI-KP/2026',
            'letter_issued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($applicant)
            ->post(route('mahasiswa.applications.confirm-acceptance', $internshipId), [
                'confirmation_letter_file' => UploadedFile::fake()->create('surat-balasan.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('success');

        // Status belum berubah sebelum verifikasi Admin
        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'letter_issued',
            'company_confirmation_type' => 'accepted',
            'company_confirmation_status' => 'pending',
        ]);
        $this->assertDatabaseHas('students', ['id' => $applicant->student->id, 'status' => 'belum_kp']);

        $this->actingAs($admin)
            ->post(route('admin.applications.verify-confirmation', $internshipId), [
                'decision' => 'approve',
            ])
            ->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'approved',
            'company_confirmation_status' => 'approved',
        ]);
        $this->assertDatabaseHas('students', ['id' => $applicant->student->id, 'status' => 'kp_aktif']);
    }

    public function test_student_dashboard_links_to_dedicated_confirmation_pages_and_uses_feedback_modals(): void
    {
        $user = $this->createStudentUser();
        $company = Company::create([
            'name' => 'PT Konfirmasi Test',
            'address' => 'Jl. Contoh',
            'city' => 'Bandar Lampung',
        ]);

        $internshipId = DB::table('internships')->insertGetId([
            'student_id' => $user->student->id,
            'company_id' => $company->id,
            'group_id' => null,
            'supervisor_id' => null,
            'type' => 'individual',
            'title' => 'Pengujian dialog konfirmasi',
            'start_date' => Carbon::today()->format('Y-m-d'),
            'end_date' => Carbon::today()->addMonths(2)->format('Y-m-d'),
            'status' => 'letter_issued',
            'letter_number' => '002/TI-KP/2026',
            'letter_issued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->withSession(['success' => 'Data berhasil disimpan.'])
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('id="simpulFeedbackModal"', false)
            ->assertSee('id="simpulConfirmModal"', false)
            ->assertSee('href="'.route('mahasiswa.applications.confirm-acceptance.show', $internshipId).'"', false)
            ->assertSee('href="'.route('mahasiswa.applications.confirm-rejection.show', $internshipId).'"', false)
            ->assertSee('Saya Diterima di Instansi')
            ->assertSee('Konfirmasi Pengajuan Ditolak')
            ->assertDontSee('name="rejection_reason"', false);

        $this->get(route('mahasiswa.applications.confirm-acceptance.show', $internshipId))
            ->assertOk()
            ->assertSee('Konfirmasi Diterima di Instansi')
            ->assertSee('name="confirmation_letter_file"', false);

        $this->get(route('mahasiswa.applications.confirm-rejection.show', $internshipId))
            ->assertOk()
            ->assertSee('Konfirmasi Pengajuan Ditolak oleh Instansi')
            ->assertSee('name="confirmation_letter_file"', false)
            ->assertSee('name="rejection_reason"', false);
    }

    public function test_student_notification_deletion_uses_confirmation_modal(): void
    {
        $user = $this->createStudentUser();
        DB::table('notifications')->insert([
            'user_id' => $user->id,
            'title' => 'Pemberitahuan logbook',
            'message' => 'Catatan logbook telah ditinjau.',
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('mahasiswa.notifications.index'))
            ->assertOk()
            ->assertSee('data-simpul-confirm-title="Hapus Notifikasi"', false)
            ->assertSee('id="simpulConfirmModal"', false);
    }

    public function test_newly_added_admin_company_appears_in_student_dashboard_preview(): void
    {
        $student = $this->createStudentUser();

        for ($companyNumber = 1; $companyNumber <= 4; $companyNumber++) {
            Company::create([
                'name' => "Perusahaan Lama {$companyNumber}",
                'address' => 'Jl. Contoh',
                'city' => 'Bandar Lampung',
            ]);
        }

        $admin = User::query()->create([
            'name' => 'Admin Test',
            'email' => 'admin_'.uniqid().'@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.companies.store'), [
                'name' => 'PT Perusahaan Terbaru',
                'address' => 'Jl. Terbaru',
                'city' => 'Metro',
            ])
            ->assertRedirect(route('admin.companies.index'));

        $this->actingAs($student)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('PT Perusahaan Terbaru');
    }

    public function test_company_quota_shows_individual_count_and_blocks_excess(): void
    {
        $user1 = $this->createStudentUser('2417051001');
        $student1 = $user1->student;

        $company = Company::create([
            'name' => 'PT Telkom Witel Lampung',
            'address' => 'Jl. Samodra',
            'city' => 'Bandar Lampung',
        ]);

        // Student 1 applies individually and is approved
        Internship::create([
            'student_id' => $student1->id,
            'company_id' => $company->id,
            'type' => 'individual',
            'title' => 'Pengembangan Backend API',
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addMonths(2),
            'status' => 'approved',
        ]);

        $this->actingAs($user1);

        // Check catalog displays 1/3 filled
        $this->get(route('mahasiswa.companies.index'))
            ->assertOk()
            ->assertSee('Terisi 1/3');
    }

    public function test_group_application_uses_authenticated_leader_and_requires_registered_member_accounts(): void
    {
        $user = $this->createStudentUser('2417051034');
        $this->actingAs($user);

        $response = $this->get(route('mahasiswa.applications.create'));

        $response->assertOk()
            ->assertSee('Formulir Anggota Kelompok KP')
            ->assertSee('id="leader_npm"', false)
            ->assertSee('readonly', false)
            ->assertDontSee('name="leader_npm"', false)
            ->assertSee('name="members[0][npm]"', false)
            ->assertDontSee('name="members[0][name]"', false)
            ->assertDontSee('name="members[0][major]"', false)
            ->assertSee('sudah mendaftarkan akun SIMPUL atas namanya sendiri');
    }

    public function test_student_can_submit_group_application_with_registered_members(): void
    {
        Storage::fake('public');

        $user = $this->createStudentUser('2417051034');
        $existingMember = $this->createStudentUser('2417051088');
        $secondMember = $this->createStudentUser('2417051077');
        $existingMember->update(['name' => 'Profil Asli Anggota']);
        $existingMember->student->update(['major' => 'Prodi Asli']);
        $this->actingAs($user);
        $admin = User::query()->create([
            'name' => 'Admin Notifikasi',
            'email' => 'admin-notifikasi@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $payload = [
            'type' => 'group',
            'company_name' => 'PT Teknologi Masa Depan',
            'company_city' => 'Bandar Lampung',
            'company_address' => 'Jl. ZA Pagar Alam No. 99',
            'company_contact' => 'HR Team',
            'title' => 'KP Tim Pengembang Aplikasi Web',
            'start_date' => Carbon::now()->addDays(5)->format('Y-m-d'),
            'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
            'krs_file' => UploadedFile::fake()->create('krs.pdf', 120, 'application/pdf'),
            'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 150, 'application/pdf'),
            'leader_npm' => '2417051099',
            'leader_name' => 'Ketua Palsu dari Request',
            'members' => [
                ['npm' => '2417051088'],
                ['npm' => '2417051077'],
            ],
        ];

        $response = $this->post(route('mahasiswa.applications.store'), $payload);

        $response->assertRedirect(route('mahasiswa.dashboard'));

        $internship = DB::table('internships')->orderByDesc('id')->first();
        $this->assertNotNull($internship);
        $expectedCode = ApplicationCode::format((int) $internship->id);
        $this->assertSame($expectedCode, $internship->application_code);

        $response->assertSessionHas('success', function (string $message) use ($expectedCode): bool {
            return str_contains($message, $expectedCode);
        });

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title' => 'Pengajuan Surat Pengantar KP Baru',
            'is_read' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('Pengajuan Surat Pengantar KP Baru')
            ->assertSee('notification-read-all', false);

        $this->assertDatabaseHas('internship_groups', [
            'id' => $internship->group_id,
            'name' => null,
        ]);

        $this->actingAs($user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('ID Pengajuan: '.$expectedCode);

        $this->assertDatabaseHas('internship_groups', [
            'id' => $internship->group_id,
            'leader_id' => $user->student->id,
        ]);

        $this->assertDatabaseHas('students', [
            'npm' => '2417051088',
            'major' => 'Prodi Asli',
        ]);
        $this->assertSame('Profil Asli Anggota', $existingMember->fresh()->name);
        $this->assertDatabaseHas('students', [
            'npm' => $secondMember->student->npm,
        ]);

        $this->assertDatabaseHas('internship_group_members', [
            'group_id' => $internship->group_id,
            'student_id' => $user->student->id,
        ]);
        $this->assertDatabaseHas('internship_group_members', [
            'group_id' => $internship->group_id,
            'student_id' => $existingMember->student->id,
        ]);
        $this->assertDatabaseHas('internship_group_members', [
            'group_id' => $internship->group_id,
            'student_id' => $secondMember->student->id,
        ]);
    }

    public function test_group_application_rejects_members_without_an_active_registered_account(): void
    {
        Storage::fake('public');
        $user = $this->createStudentUser('2417051034');

        $response = $this->actingAs($user)
            ->from(route('mahasiswa.applications.create'))
            ->post(route('mahasiswa.applications.store'), [
                'type' => 'group',
                'company_name' => 'PT Akun Anggota',
                'company_city' => 'Bandar Lampung',
                'start_date' => Carbon::now()->addDays(5)->format('Y-m-d'),
                'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
                'krs_file' => UploadedFile::fake()->create('krs.pdf', 120, 'application/pdf'),
                'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 150, 'application/pdf'),
                'members' => [
                    ['npm' => '2417051999'],
                ],
            ]);

        $response->assertRedirect(route('mahasiswa.applications.create'))
            ->assertSessionHasErrors('members');

        $this->assertDatabaseCount('internships', 0);
        $this->assertDatabaseMissing('students', ['npm' => '2417051999']);
    }

    public function test_group_application_rejects_an_inactive_member_account(): void
    {
        Storage::fake('public');
        $user = $this->createStudentUser('2417051034');
        $inactiveMember = $this->createStudentUser('2417051088');
        $inactiveMember->update(['is_active' => false]);

        $this->actingAs($user)
            ->from(route('mahasiswa.applications.create'))
            ->post(route('mahasiswa.applications.store'), [
                'type' => 'group',
                'company_name' => 'PT Akun Nonaktif',
                'company_city' => 'Bandar Lampung',
                'start_date' => Carbon::now()->addDays(5)->format('Y-m-d'),
                'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
                'krs_file' => UploadedFile::fake()->create('krs.pdf', 120, 'application/pdf'),
                'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 150, 'application/pdf'),
                'members' => [
                    ['npm' => '2417051088'],
                ],
            ])
            ->assertRedirect(route('mahasiswa.applications.create'))
            ->assertSessionHasErrors('members');

        $this->assertDatabaseCount('internships', 0);
    }

    public function test_individual_application_receives_and_displays_application_code(): void
    {
        Storage::fake('public');

        $user = $this->createStudentUser('2417051034');
        $this->actingAs($user);

        $payload = [
            'type' => 'individual',
            'company_name' => 'PT Solusi Cerdas',
            'company_city' => 'Bandar Lampung',
            'company_address' => 'Jl. Teuku Umar No. 1',
            'start_date' => Carbon::now()->addDays(5)->format('Y-m-d'),
            'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
            'krs_file' => UploadedFile::fake()->create('krs.pdf', 120, 'application/pdf'),
            'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 150, 'application/pdf'),
        ];

        $response = $this->post(route('mahasiswa.applications.store'), $payload);

        $response->assertRedirect(route('mahasiswa.dashboard'));

        $internship = DB::table('internships')->orderByDesc('id')->first();
        $this->assertNotNull($internship);
        $expectedCode = ApplicationCode::format((int) $internship->id);
        $this->assertSame($expectedCode, $internship->application_code);

        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('ID Pengajuan: '.$expectedCode);
    }

    public function test_student_can_submit_a_detailed_logbook_with_uploaded_documentation(): void
    {
        Storage::fake('public');

        $user = $this->createStudentUser();
        $internshipId = $this->createActiveInternshipFor($user);

        $this->actingAs($user)
            ->from(route('mahasiswa.logbook.index'))
            ->post(route('mahasiswa.logbook.store'), array_merge($this->validLogbookPayload(), [
                'documentation_file' => UploadedFile::fake()->image('bukti-kegiatan.png'),
            ]))
            ->assertRedirect(route('mahasiswa.logbook.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('internship_logs', [
            'internship_id' => $internshipId,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'activity' => 'Uji endpoint',
            'description' => 'Cek API.',
            'output' => '2 API aktif',
            'obstacle' => null,
            'solution' => null,
            'status' => 'submitted',
        ]);

        $log = DB::table('internship_logs')->where('internship_id', $internshipId)->first();
        $this->assertSame(Carbon::today()->format('Y-m-d'), Carbon::parse($log->date)->format('Y-m-d'));
        $this->assertNotNull($log->documentation_path);
        Storage::disk('public')->assertExists($log->documentation_path);

        $this->get(route('mahasiswa.logbook.index'))
            ->assertOk()
            ->assertSee('2 API aktif')
            ->assertSee('Lihat file dokumentasi')
            ->assertSee('08.00–16.00 WIB');
    }

    public function test_student_can_logbook_for_an_approved_internship_after_its_start_date(): void
    {
        $user = $this->createStudentUser();
        $internshipId = $this->createActiveInternshipFor($user, 'approved', Carbon::today());

        $this->actingAs($user)
            ->get(route('mahasiswa.logbook.index'))
            ->assertOk()
            ->assertSee('Tambah Catatan Kegiatan Harian');

        $this->post(route('mahasiswa.logbook.store'), array_merge($this->validLogbookPayload(), [
            'documentation_url' => 'https://example.test/bukti-kegiatan',
        ]))
            ->assertRedirect(route('mahasiswa.logbook.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'in_progress',
        ]);

        $this->assertDatabaseHas('internship_logs', [
            'internship_id' => $internshipId,
            'documentation_url' => 'https://example.test/bukti-kegiatan',
        ]);

        $this->get(route('mahasiswa.logbook.index'))
            ->assertOk()
            ->assertSee('Buka tautan dokumentasi');
    }

    public function test_approved_logbook_history_displays_the_indonesian_status_label(): void
    {
        $user = $this->createStudentUser();
        $internshipId = $this->createActiveInternshipFor($user);
        $this->insertApprovedLogbook($internshipId);

        $this->actingAs($user)
            ->get(route('mahasiswa.logbook.index'))
            ->assertSee('Disetujui')
            ->assertDontSee('APPROVED');
    }

    public function test_approved_internship_starting_today_in_jakarta_is_available_before_utc_midnight(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 20:00:00', 'UTC'));
        $user = $this->createStudentUser();
        $this->createActiveInternshipFor(
            $user,
            'approved',
            Carbon::parse('2026-12-03 00:00:00', 'UTC')
        );

        $this->actingAs($user)
            ->get(route('mahasiswa.logbook.index'))
            ->assertOk()
            ->assertSee('Tambah Catatan Kegiatan Harian');
    }

    public function test_student_cannot_start_logbook_before_approved_internship_start_date(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 20:00:00', 'UTC'));
        $user = $this->createStudentUser();
        $this->createActiveInternshipFor(
            $user,
            'approved',
            Carbon::parse('2026-12-04 00:00:00', 'UTC')
        );

        $this->actingAs($user)
            ->get(route('mahasiswa.logbook.index'))
            ->assertOk()
            ->assertSee('Logbook Belum Tersedia')
            ->assertDontSee('Tambah Catatan Kegiatan Harian');
    }

    public function test_student_must_provide_a_documentation_file_or_url(): void
    {
        $user = $this->createStudentUser();
        $this->createActiveInternshipFor($user);

        $this->actingAs($user)
            ->from(route('mahasiswa.logbook.index'))
            ->post(route('mahasiswa.logbook.store'), $this->validLogbookPayload())
            ->assertRedirect(route('mahasiswa.logbook.index'))
            ->assertSessionHasErrors([
                'documentation_file' => 'Unggah dokumentasi atau isi tautan dokumentasi.',
            ]);

        $this->assertDatabaseCount('internship_logs', 0);
    }

    public function test_student_cannot_submit_a_non_http_documentation_url(): void
    {
        $user = $this->createStudentUser();
        $this->createActiveInternshipFor($user);

        $this->actingAs($user)
            ->from(route('mahasiswa.logbook.index'))
            ->post(route('mahasiswa.logbook.store'), array_merge($this->validLogbookPayload(), [
                'documentation_url' => 'javascript:alert(1)',
            ]))
            ->assertRedirect(route('mahasiswa.logbook.index'))
            ->assertSessionHasErrors([
                'documentation_url' => 'Tautan dokumentasi harus menggunakan alamat HTTP atau HTTPS yang valid.',
            ]);

        $this->assertDatabaseCount('internship_logs', 0);
    }

    public function test_student_cannot_submit_an_unsupported_documentation_file(): void
    {
        $user = $this->createStudentUser();
        $this->createActiveInternshipFor($user);

        $this->actingAs($user)
            ->from(route('mahasiswa.logbook.index'))
            ->post(route('mahasiswa.logbook.store'), array_merge($this->validLogbookPayload(), [
                'documentation_file' => UploadedFile::fake()->create('catatan.html', 100, 'text/html'),
            ]))
            ->assertRedirect(route('mahasiswa.logbook.index'))
            ->assertSessionHasErrors([
                'documentation_file' => 'Dokumentasi harus berupa gambar JPG/PNG atau file PDF.',
            ]);

        $this->assertDatabaseCount('internship_logs', 0);
    }

    public function test_student_must_provide_an_output_for_each_logbook_entry(): void
    {
        $user = $this->createStudentUser();
        $this->createActiveInternshipFor($user);

        $this->actingAs($user)
            ->from(route('mahasiswa.logbook.index'))
            ->post(route('mahasiswa.logbook.store'), array_merge($this->validLogbookPayload(), [
                'output' => '',
                'documentation_url' => 'https://example.test/bukti-kegiatan',
            ]))
            ->assertRedirect(route('mahasiswa.logbook.index'))
            ->assertSessionHasErrors([
                'output' => 'Output atau hasil yang dicapai wajib diisi.',
            ]);

        $this->assertDatabaseCount('internship_logs', 0);
    }

    public function test_student_can_resubmit_revised_logbook_fields_for_review(): void
    {
        $user = $this->createStudentUser('2417058091');
        $internshipId = $this->createActiveInternshipFor($user);
        $logId = DB::table('internship_logs')->insertGetId([
            'internship_id' => $internshipId,
            'date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'activity' => 'Aktivitas lama',
            'description' => 'Deskripsi lama',
            'output' => 'Hasil lama',
            'status' => 'revision',
            'supervisor_note' => 'Jelaskan hasil kegiatan dengan lebih rinci.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('mahasiswa.logbook.index'))
            ->assertOk()
            ->assertSee('Perbaiki Logbook')
            ->assertSee('Jelaskan hasil kegiatan dengan lebih rinci.')
            ->assertSee('class="logbook-control"', false)
            ->assertSee('box-sizing: border-box;', false)
            ->assertSee('name="description" class="logbook-control"', false);

        $this->put(route('mahasiswa.logbook.update', $logId), [
            'date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '16:00',
            'activity' => 'Aktivitas diperbaiki',
            'description' => 'Deskripsi sudah diperjelas',
            'output' => 'Hasil diperbarui',
        ])->assertRedirect();

        $this->assertDatabaseHas('internship_logs', [
            'id' => $logId,
            'activity' => 'Aktivitas diperbaiki',
            'status' => 'submitted',
            'supervisor_note' => null,
        ]);
    }

    public function test_sidang_submission_requires_approved_logbook_and_report(): void
    {
        $this->travelTo('2026-11-05 09:00:00');
        $user = $this->createStudentUser('2417058092');
        $this->createActiveInternshipFor($user);

        $this->actingAs($user)
            ->post(route('mahasiswa.sidang.store'), [
                'proposed_date' => '2026-11-12T10:00',
                'proposed_room' => 'Ruang Seminar A',
            ])
            ->assertSessionHas('error');

        $this->get(route('mahasiswa.sidang.index'))
            ->assertOk()
            ->assertSee('Belum semua disetujui')
            ->assertSee('Belum disetujui')
            ->assertSee('class="btn-brand sidang-submit-button"', false)
            ->assertSee('disabled aria-disabled="true"', false);

        $this->get(route('mahasiswa.sidang.index'))
            ->assertSee('.sidang-submit-button:disabled:hover', false)
            ->assertSee('cursor: not-allowed;', false)
            ->assertSee('background: #e2e8f0;', false);

        $this->assertDatabaseCount('sidang_kps', 0);
    }

    public function test_sidang_submission_rejects_logbooks_waiting_for_supervisor_approval(): void
    {
        $this->travelTo('2026-11-05 09:00:00');
        $user = $this->createStudentUser('2417058094');
        $internshipId = $this->createActiveInternshipFor($user);
        DB::table('internship_logs')->insert([
            'internship_id' => $internshipId,
            'date' => Carbon::today()->format('Y-m-d'),
            'activity' => 'Logbook menunggu pemeriksaan',
            'description' => 'Rincian kegiatan.',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_reports')->insert([
            'internship_id' => $internshipId,
            'title' => 'Laporan disetujui',
            'file_path' => 'reports/laporan.pdf',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.sidang.store'), [
                'proposed_date' => '2026-11-12T10:00',
                'proposed_room' => 'Ruang Seminar A',
            ])
            ->assertSessionHas('error', 'Pengajuan sidang dapat dilakukan setelah seluruh logbook dan laporan akhir disetujui dosen pembimbing.');

        $this->assertDatabaseCount('sidang_kps', 0);
    }

    public function test_sidang_submission_rejects_logbooks_with_requested_revisions(): void
    {
        $this->travelTo('2026-11-05 09:00:00');
        $user = $this->createStudentUser('2417058097');
        $internshipId = $this->createActiveInternshipFor($user);
        DB::table('internship_logs')->insert([
            'internship_id' => $internshipId,
            'date' => Carbon::today()->format('Y-m-d'),
            'activity' => 'Logbook perlu revisi',
            'description' => 'Rincian kegiatan.',
            'status' => 'revision',
            'supervisor_note' => 'Tambahkan rincian hasil kegiatan.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_reports')->insert([
            'internship_id' => $internshipId,
            'title' => 'Laporan disetujui',
            'file_path' => 'reports/laporan.pdf',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.sidang.store'), [
                'proposed_date' => '2026-11-12T10:00',
                'proposed_room' => 'Ruang Seminar A',
            ])
            ->assertSessionHas('error', 'Pengajuan sidang dapat dilakukan setelah seluruh logbook dan laporan akhir disetujui dosen pembimbing.');

        $this->assertDatabaseCount('sidang_kps', 0);
    }

    public function test_sidang_submission_rejects_a_report_that_is_not_approved(): void
    {
        $this->travelTo('2026-11-05 09:00:00');
        $user = $this->createStudentUser('2417058095');
        $internshipId = $this->createActiveInternshipFor($user);
        $this->insertApprovedLogbook($internshipId);
        DB::table('internship_reports')->insert([
            'internship_id' => $internshipId,
            'title' => 'Laporan menunggu pemeriksaan',
            'file_path' => 'reports/laporan.pdf',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.sidang.store'), [
                'proposed_date' => '2026-11-12T10:00',
                'proposed_room' => 'Ruang Seminar A',
            ])
            ->assertSessionHas('error', 'Pengajuan sidang dapat dilakukan setelah seluruh logbook dan laporan akhir disetujui dosen pembimbing.');

        $this->assertDatabaseCount('sidang_kps', 0);
    }

    public function test_new_unapproved_report_invalidates_an_older_approved_report_for_sidang(): void
    {
        $this->travelTo('2026-11-05 09:00:00');
        $user = $this->createStudentUser('2417058096');
        $internshipId = $this->createActiveInternshipFor($user);
        $this->insertApprovedLogbook($internshipId);
        DB::table('internship_reports')->insert([
            [
                'internship_id' => $internshipId,
                'title' => 'Laporan lama disetujui',
                'file_path' => 'reports/laporan-lama.pdf',
                'status' => 'approved',
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ],
            [
                'internship_id' => $internshipId,
                'title' => 'Laporan terbaru perlu revisi',
                'file_path' => 'reports/laporan-terbaru.pdf',
                'status' => 'revision',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.sidang.store'), [
                'proposed_date' => '2026-11-12T10:00',
                'proposed_room' => 'Ruang Seminar A',
            ])
            ->assertSessionHas('error', 'Pengajuan sidang dapat dilakukan setelah seluruh logbook dan laporan akhir disetujui dosen pembimbing.');

        $this->assertDatabaseCount('sidang_kps', 0);
    }

    public function test_student_cannot_submit_a_logbook_with_end_time_before_start_time(): void
    {
        $user = $this->createStudentUser();
        $this->createActiveInternshipFor($user);

        $this->actingAs($user)
            ->from(route('mahasiswa.logbook.index'))
            ->post(route('mahasiswa.logbook.store'), array_merge($this->validLogbookPayload(), [
                'start_time' => '16:00',
                'end_time' => '08:00',
                'documentation_url' => 'https://example.test/bukti-kegiatan',
            ]))
            ->assertRedirect(route('mahasiswa.logbook.index'))
            ->assertSessionHasErrors([
                'end_time' => 'Jam selesai harus setelah jam mulai.',
            ]);

        $this->assertDatabaseCount('internship_logs', 0);
    }

    public function test_student_experience_is_hidden_until_admin_approval_and_can_be_unpublished(): void
    {
        $student = $this->createStudentUser('2417051021');
        $internshipId = $this->createActiveInternshipFor($student, 'completed');
        $reviewText = 'Ulasan khusus yang perlu ditinjau admin';

        $this->actingAs($student)
            ->post(route('mahasiswa.experiences.store'), [
                'position' => 'Web Developer',
                'selection_process' => 'Wawancara dan tes teknis.',
                'skills_used' => 'Laravel, PHP',
                'experience_review' => $reviewText,
            ])
            ->assertRedirect(route('mahasiswa.experiences.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('internship_experiences', [
            'internship_id' => $internshipId,
            'experience_review' => $reviewText,
            'is_validated' => false,
        ]);

        $this->get(route('mahasiswa.experiences.index'))
            ->assertOk()
            ->assertDontSee($reviewText)
            ->assertSee('menunggu persetujuan admin');

        $experienceId = DB::table('internship_experiences')
            ->where('internship_id', $internshipId)
            ->value('id');
        $admin = User::query()->create([
            'name' => 'Admin Moderasi',
            'email' => 'admin-moderasi@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.experiences.show', $experienceId))
            ->assertOk()
            ->assertSee('Belum disetujui · tidak tayang')
            ->assertSee($reviewText);

        $this->patch(route('admin.experiences.moderate', $experienceId), [
            'decision' => 'publish',
        ])
            ->assertRedirect(route('admin.experiences.show', $experienceId))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('internship_experiences', [
            'id' => $experienceId,
            'is_validated' => true,
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.experiences.index'))
            ->assertSee($reviewText);

        $this->actingAs($admin)
            ->patch(route('admin.experiences.moderate', $experienceId), [
                'decision' => 'unpublish',
            ])
            ->assertRedirect(route('admin.experiences.show', $experienceId))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('internship_experiences', [
            'id' => $experienceId,
            'is_validated' => false,
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.experiences.index'))
            ->assertDontSee($reviewText);
    }

    private function createActiveInternshipFor(
        User $user,
        string $status = 'in_progress',
        ?Carbon $startDate = null
    ): int {
        $company = Company::create([
            'name' => 'PT Logbook Test',
            'address' => 'Jl. Contoh',
            'city' => 'Bandar Lampung',
        ]);

        return DB::table('internships')->insertGetId([
            'student_id' => $user->student->id,
            'company_id' => $company->id,
            'group_id' => null,
            'supervisor_id' => null,
            'type' => 'individual',
            'title' => 'Pengujian logbook',
            'start_date' => ($startDate ?? Carbon::today()->subDay())->format('Y-m-d'),
            'end_date' => Carbon::today()->addMonth()->format('Y-m-d'),
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertApprovedLogbook(int $internshipId): void
    {
        DB::table('internship_logs')->insert([
            'internship_id' => $internshipId,
            'date' => Carbon::today()->format('Y-m-d'),
            'activity' => 'Kegiatan disetujui',
            'description' => 'Rincian kegiatan.',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function validLogbookPayload(): array
    {
        return [
            'date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '16:00',
            'activity' => 'Uji endpoint',
            'description' => 'Cek API.',
            'output' => '2 API aktif',
        ];
    }

    public function test_student_subpages_render_inline_back_button_without_background(): void
    {
        $user = $this->createStudentUser();
        $company = Company::create([
            'name' => 'PT Uji Back Button',
            'address' => 'Jl. Contoh',
            'city' => 'Bandar Lampung',
        ]);

        $this->actingAs($user);

        foreach ([
            route('mahasiswa.companies.index'),
            route('mahasiswa.companies.show', $company),
            route('mahasiswa.applications.create'),
            route('mahasiswa.logbook.index'),
            route('mahasiswa.reports.index'),
            route('mahasiswa.sidang.index'),
            route('mahasiswa.experiences.index'),
            route('mahasiswa.experiences.create'),
            route('mahasiswa.notifications.index'),
            route('mahasiswa.profile.index'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="student-back-button"', false);
        }
    }

    public function test_student_can_upload_and_remove_profile_photo(): void
    {
        Storage::fake('public');
        $user = $this->createStudentUser();

        $file = UploadedFile::fake()->image('mahasiswa.jpg', 200, 200);

        $this->actingAs($user)
            ->put(route('mahasiswa.profile.update'), [
                'name' => 'Mahasiswa Foto Baru',
                'phone' => '081234567899',
                'avatar' => $file,
            ])
            ->assertRedirect();

        $freshUser = $user->fresh();
        $this->assertSame('Mahasiswa Foto Baru', $freshUser->name);
        $this->assertNotNull($freshUser->avatar_path);
        Storage::disk('public')->assertExists($freshUser->avatar_path);

        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($freshUser->avatar_path), false);

        $oldPath = $freshUser->avatar_path;

        $this->put(route('mahasiswa.profile.update'), [
            'name' => 'Mahasiswa Foto Baru',
            'phone' => '081234567899',
            'remove_avatar' => '1',
        ])->assertRedirect();

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_student_can_submit_application_with_academic_year_and_kp_period(): void
    {
        Storage::fake('public');

        $user = $this->createStudentUser('2417059001');

        $this->actingAs($user)
            ->get(route('mahasiswa.applications.create'))
            ->assertOk()
            ->assertSee('name="academic_year"', false)
            ->assertSee('name="kp_period"', false);

        $this->post(route('mahasiswa.applications.store'), [
            'company_name' => 'PT Periode KP Test',
            'company_city' => 'Bandar Lampung',
            'type' => 'individual',
            'title' => 'Sistem KP Periode Dua',
            'academic_year' => '2026/2027',
            'kp_period' => 2,
            'start_date' => '2027-06-01',
            'end_date' => '2027-08-31',
            'krs_file' => UploadedFile::fake()->create('krs.pdf', 120, 'application/pdf'),
            'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 150, 'application/pdf'),
        ])->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertDatabaseHas('internships', [
            'student_id' => $user->student->id,
            'academic_year' => '2026/2027',
            'kp_period' => 2,
        ]);

        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('TA 2026/2027 · Periode 2 (Jun–Agu)');
    }

    public function test_student_sidang_shows_room_availability_and_blocks_booked_slots(): void
    {
        $this->travelTo('2026-11-05 09:00:00');

        $bookedUser = $this->createStudentUser('2417058001');
        $bookedInternshipId = $this->createActiveInternshipFor($bookedUser);
        DB::table('sidang_kps')->insert([
            'internship_id' => $bookedInternshipId,
            'proposed_date' => '2026-11-10 10:00:00',
            'proposed_room' => 'Ruang Seminar A',
            'sidang_date' => '2026-11-10 10:00:00',
            'room' => 'Ruang Seminar A',
            'status' => 'scheduled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = $this->createStudentUser('2417058002');
        $internshipId = $this->createActiveInternshipFor($user);
        DB::table('internship_logs')->insert([
            'internship_id' => $internshipId, 'date' => Carbon::today()->format('Y-m-d'),
            'activity' => 'Kegiatan disetujui', 'description' => 'Rincian kegiatan.', 'status' => 'approved',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('internship_reports')->insert([
            'internship_id' => $internshipId, 'title' => 'Laporan disetujui', 'file_path' => 'reports/laporan.pdf',
            'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('mahasiswa.sidang.index'))
            ->assertOk()
            ->assertSee('Disetujui pembimbing')
            ->assertSee('class="btn-brand sidang-submit-button"', false)
            ->assertDontSee('disabled aria-disabled="true"', false)
            ->assertSee('Ruang Seminar A')
            ->assertSee('Ruang Seminar B')
            ->assertSee('Ruang Seminar C')
            ->assertSee('Ruang Seminar D')
            ->assertSee('1 Terbooking');

        // Mencoba ajukan pada waktu & ruangan yang sudah terbooking harus ditolak
        $this->post(route('mahasiswa.sidang.store'), [
            'proposed_date' => '2026-11-10T10:30',
            'proposed_room' => 'Ruang Seminar A',
        ])->assertSessionHasErrors('proposed_room');

        // Mengajukan pada ruangan lain yang kosong berhasil
        $this->post(route('mahasiswa.sidang.store'), [
            'proposed_date' => '2026-11-10T10:30',
            'proposed_room' => 'Ruang Seminar B',
        ])->assertRedirect();

        $this->assertDatabaseHas('sidang_kps', [
            'internship_id' => $internshipId,
            'proposed_room' => 'Ruang Seminar B',
            'status' => 'submitted',
        ]);
    }

    public function test_student_can_use_pencil_avatar_crop_and_delete_endpoints(): void
    {
        Storage::fake('public');
        $user = $this->createStudentUser();

        $this->actingAs($user)
            ->get(route('mahasiswa.profile.index'))
            ->assertOk()
            ->assertSee('id="simpulAvatarPencilBtn"', false)
            ->assertSee('id="simpulAvatarCropModal"', false)
            ->assertSee('id="simpulZoomSlider"', false)
            ->assertSee('id="simpulAvatarConfirmModal"', false);

        $file = UploadedFile::fake()->image('crop-student.jpg', 300, 300);

        $this->post(route('mahasiswa.profile.avatar'), [
            'avatar' => $file,
        ])->assertRedirect();

        $avatarPath = $user->fresh()->avatar_path;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        $this->get(route('mahasiswa.profile.index'))
            ->assertOk()
            ->assertSee('Ganti / Upload Foto Baru')
            ->assertDontSee('Sesuaikan Crop Foto')
            ->assertSee('Hapus Foto Profil');

        $this->delete(route('mahasiswa.profile.avatar.destroy'))
            ->assertRedirect();

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($avatarPath);
    }

    public function test_student_dashboard_adapts_actions_across_applying_in_progress_post_kp_and_completed(): void
    {
        $u1 = $this->createStudentUser('2417057001');
        $this->createActiveInternshipFor($u1, 'pending', Carbon::today()->addDays(7));
        $this->actingAs($u1)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Mengajukan KP')
            ->assertDontSee('Isi Logbook Harian Kerja');

        $u2 = $this->createStudentUser('2417057002');
        $this->createActiveInternshipFor($u2, 'in_progress', Carbon::today()->subDays(10));
        $this->actingAs($u2)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Sedang Berjalan')
            ->assertSee('Isi Logbook Harian Kerja')
            ->assertDontSee('Berikan Testimoni Ulasan Alumni');

        $u3 = $this->createStudentUser('2417057003');
        $i3 = $this->createActiveInternshipFor($u3, 'in_progress', Carbon::today()->subMonths(3));
        DB::table('internships')->where('id', $i3)->update(['end_date' => Carbon::today()->subDays(2)->format('Y-m-d')]);
        $this->actingAs($u3)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Fokus laporan &amp; sidang', false)
            ->assertSee('Unggah Laporan Akhir')
            ->assertSee('Ajukan / Pantau Sidang KP');

        $u4 = $this->createStudentUser('2417057004');
        $this->createActiveInternshipFor($u4, 'completed', Carbon::today()->subMonths(4));
        $this->actingAs($u4)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Berikan Testimoni Ulasan Alumni');
    }

    public function test_uploading_report_syncs_internship_title_and_prefills_sidang_form(): void
    {
        Storage::fake('public');
        $this->travelTo('2026-11-05 09:00:00');

        $user = $this->createStudentUser('2417057010');
        $internshipId = $this->createActiveInternshipFor($user, 'in_progress', Carbon::today()->subMonths(2));
        DB::table('internships')->where('id', $internshipId)->update([
            'title' => 'Kuliah Praktik di PT Logbook Test',
        ]);

        $this->actingAs($user)
            ->get(route('mahasiswa.reports.index'))
            ->assertOk()
            ->assertSee('Judul Laporan Akhir KP')
            ->assertDontSee('Draf Laporan Akhir KP - Revisi Bab 1 s/d 4');

        $this->post(route('mahasiswa.reports.store'), [
            'title' => 'Sistem Monitoring Antrean Layanan Publik Berbasis Web',
            'report_file' => UploadedFile::fake()->create('laporan-akhir.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        DB::table('internship_logs')->insert([
            'internship_id' => $internshipId, 'date' => Carbon::today()->format('Y-m-d'),
            'activity' => 'Kegiatan disetujui', 'description' => 'Rincian kegiatan.', 'status' => 'approved',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('internship_reports')->where('internship_id', $internshipId)->update(['status' => 'approved']);

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'title' => 'Sistem Monitoring Antrean Layanan Publik Berbasis Web',
        ]);

        $this->get(route('mahasiswa.sidang.index'))
            ->assertOk()
            ->assertSee('Sistem Monitoring Antrean Layanan Publik Berbasis Web')
            ->assertSee('name="internship_title"', false);

        $this->post(route('mahasiswa.sidang.store'), [
            'internship_title' => 'Sistem Monitoring Antrean Layanan Publik Berbasis Web (Edisi Final)',
            'proposed_date' => '2026-11-12T10:00',
            'proposed_room' => 'Ruang Seminar C',
        ])->assertRedirect();

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'title' => 'Sistem Monitoring Antrean Layanan Publik Berbasis Web (Edisi Final)',
        ]);
    }

    public function test_rejected_application_displays_history_note_and_allows_reapply_with_new_id(): void
    {
        Storage::fake('public');

        $user = $this->createStudentUser('2417059101');
        $admin = User::query()->create([
            'name' => 'Admin Jurusan',
            'email' => 'admin-reject@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.applications.store'), [
                'type' => 'individual',
                'company_name' => 'PT Pengajuan Awal',
                'company_city' => 'Bandar Lampung',
                'company_address' => 'Jl. Raden Intan No. 10',
                'title' => 'Pengembangan Sistem Informasi',
                'start_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
                'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
                'krs_file' => UploadedFile::fake()->create('krs-lama.pdf', 100, 'application/pdf'),
                'transcript_file' => UploadedFile::fake()->create('transkrip-lama.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));

        $firstInternship = DB::table('internships')->where('student_id', $user->student->id)->first();
        $this->assertNotNull($firstInternship);

        $this->actingAs($admin)
            ->post(route('admin.applications.review', $firstInternship->id), [
                'decision' => 'rejected',
                'admin_note' => 'KRS harus TTD dosen PA.',
            ])
            ->assertRedirect(route('admin.applications.index'));

        $this->actingAs($user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('KRS harus TTD dosen PA.')
            ->assertSee('Ajukan Kembali (ID Baru)');

        $this->get(route('mahasiswa.applications.create'))
            ->assertOk()
            ->assertSee('Riwayat Pengajuan Sebelumnya')
            ->assertSee($firstInternship->application_code)
            ->assertSee('KRS harus TTD dosen PA.');

        $this->post(route('mahasiswa.applications.store'), [
            'type' => 'individual',
            'company_name' => 'PT Pengajuan Awal',
            'company_city' => 'Bandar Lampung',
            'company_address' => 'Jl. Raden Intan No. 10',
            'title' => 'Pengembangan Sistem Informasi Revisi',
            'start_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
            'krs_file' => UploadedFile::fake()->create('krs-ttd.pdf', 120, 'application/pdf'),
            'transcript_file' => UploadedFile::fake()->create('transkrip-baru.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('mahasiswa.dashboard'));

        $internships = DB::table('internships')
            ->where('student_id', $user->student->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $internships);
        $this->assertNotSame($internships[0]->application_code, $internships[1]->application_code);
        $this->assertSame('rejected', $internships[0]->status);
        $this->assertSame('pending', $internships[1]->status);
    }

    public function test_student_must_provide_reason_and_letter_before_confirming_company_rejection(): void
    {
        $student = $this->createStudentUser('2417059110');
        $admin = User::query()->create([
            'name' => 'Admin Penolakan',
            'email' => 'admin-penolakan@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);
        $internshipId = $this->createActiveInternshipFor($student, 'letter_issued');

        $this->actingAs($student)
            ->from(route('mahasiswa.applications.confirm-rejection.show', $internshipId))
            ->post(route('mahasiswa.applications.confirm-rejection', $internshipId))
            ->assertRedirect(route('mahasiswa.applications.confirm-rejection.show', $internshipId))
            ->assertSessionHasErrors([
                'rejection_reason' => 'Tuliskan alasan penolakan dari instansi sebelum mengonfirmasi status ditolak.',
                'confirmation_letter_file' => 'Surat penolakan dari instansi wajib diunggah.',
            ]);

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'letter_issued',
            'student_rejection_reason' => null,
            'company_confirmation_status' => null,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $admin->id,
            'title' => 'Verifikasi Konfirmasi Penolakan Instansi',
        ]);
    }

    public function test_group_rejection_requires_admin_verification_before_opening_new_application(): void
    {
        Storage::fake('public');

        $leader = $this->createStudentUser('2417059111');
        $member = $this->createStudentUser('2417059112');
        $outsider = $this->createStudentUser('2417059113');
        $admin = User::query()->create([
            'name' => 'Admin KP',
            'email' => 'admin-kp-rejection@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);
        $internshipId = $this->createActiveInternshipFor($leader, 'letter_issued');
        $companyId = DB::table('internships')->where('id', $internshipId)->value('company_id');
        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => 'Kelompok Penolakan',
            'leader_id' => $leader->student->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            [
                'group_id' => $groupId,
                'student_id' => $leader->student->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'group_id' => $groupId,
                'student_id' => $member->student->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('internships')->where('id', $internshipId)->update([
            'group_id' => $groupId,
            'type' => 'group',
        ]);
        $reason = 'Instansi membatalkan penerimaan karena kuota internal tidak tersedia.';

        $this->actingAs($outsider)
            ->post(route('mahasiswa.applications.confirm-rejection', $internshipId), [
                'rejection_reason' => $reason,
                'confirmation_letter_file' => UploadedFile::fake()->create('surat-tolak.pdf', 120, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($member)
            ->post(route('mahasiswa.applications.confirm-rejection', $internshipId), [
                'rejection_reason' => $reason,
                'confirmation_letter_file' => UploadedFile::fake()->create('surat-tolak.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('success');

        // Status belum berubah menjadi rejected sebelum diverifikasi Admin
        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'letter_issued',
            'company_confirmation_type' => 'rejected',
            'company_confirmation_status' => 'pending',
            'student_rejection_reason' => $reason,
        ]);
        $confirmationPath = DB::table('internships')->where('id', $internshipId)->value('company_confirmation_letter_path');
        $this->assertNotNull($confirmationPath);
        Storage::disk('public')->assertExists($confirmationPath);

        foreach ([$leader, $member] as $groupStudent) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $groupStudent->id,
                'title' => 'Konfirmasi Penolakan KP Dikirim',
            ]);
        }
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title' => 'Verifikasi Konfirmasi Penolakan Instansi',
        ]);

        // Mahasiswa tetap di Langkah 1 dan belum bisa buat pengajuan baru sebelum diverifikasi Admin
        $this->actingAs($member)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Langkah 1 dari 5')
            ->assertSee('Konfirmasi Penolakan Dikirim')
            ->assertSee('Lihat Surat Penolakan');

        $this->get(route('mahasiswa.applications.create'))
            ->assertRedirect(route('mahasiswa.dashboard'));

        // Admin membaca file penolakan dan menyetujui konfirmasi penolakan
        $this->actingAs($admin)
            ->get(route('admin.applications.document', [$internshipId, 'confirmation']))
            ->assertOk();

        $this->get(route('admin.applications.edit', $internshipId))
            ->assertOk()
            ->assertSee('Konfirmasi Pengumuman dari Mahasiswa')
            ->assertSee($reason)
            ->assertSee('Setujui Konfirmasi Ditolak');

        $this->post(route('admin.applications.verify-confirmation', $internshipId), [
            'decision' => 'approve',
        ])->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'rejected',
            'company_confirmation_status' => 'approved',
            'student_rejection_reason' => $reason,
        ]);

        foreach ([$leader, $member] as $groupStudent) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $groupStudent->id,
                'title' => 'Pengajuan KP Ditolak oleh Instansi',
            ]);
        }

        $this->actingAs($member)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan Ditolak')
            ->assertSee('Alasan penolakan dari instansi:')
            ->assertSee($reason)
            ->assertSee('Ajukan Kembali (ID Baru)');

        $this->get(route('mahasiswa.applications.create'))
            ->assertOk()
            ->assertSee('Riwayat Pengajuan Sebelumnya (Ditolak)')
            ->assertSee($reason);

        $this->actingAs($admin)
            ->get(route('admin.companies.show', $companyId))
            ->assertOk()
            ->assertSee('Pengajuan Ditolak')
            ->assertSee('Alasan penolakan dari mahasiswa')
            ->assertDontSee('Perlu perbaikan')
            ->assertSee($reason);

        $this->get(route('admin.applications.edit', $internshipId))
            ->assertOk()
            ->assertSee('Pengajuan Ditolak')
            ->assertSee('Pengajuan telah resmi ditolak oleh instansi berdasarkan konfirmasi mahasiswa.')
            ->assertDontSee('name="decision"', false);

        $this->post(route('admin.applications.review', $internshipId), [
            'decision' => 'letter_issued',
        ])
            ->assertRedirect(route('admin.applications.edit', $internshipId))
            ->assertSessionHas('error', 'Pengajuan sudah ditolak oleh instansi dan tidak dapat diterbitkan ulang.');

        $this->actingAs($member)
            ->post(route('mahasiswa.applications.store'), [
                'type' => 'individual',
                'company_name' => 'PT Pengajuan Ulang',
                'company_city' => 'Bandar Lampung',
                'company_address' => 'Jl. Raden Intan No. 10',
                'title' => 'Pengajuan Setelah Penolakan',
                'start_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
                'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
                'krs_file' => UploadedFile::fake()->create('krs-baru.pdf', 100, 'application/pdf'),
                'transcript_file' => UploadedFile::fake()->create('transkrip-baru.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertDatabaseHas('internships', [
            'student_id' => $member->student->id,
            'title' => 'Pengajuan Setelah Penolakan',
            'status' => 'pending',
        ]);
    }

    public function test_two_step_kp_flow_with_confirmation_upload_and_admin_verification_unlocks_supervisor_step(): void
    {
        Storage::fake('public');

        $user = $this->createStudentUser('2417059102');
        $admin = User::query()->create([
            'name' => 'Admin Rekomendasi',
            'email' => 'admin-surat@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);
        $supervisorUser = User::query()->create([
            'name' => 'Dosen Pembimbing Test',
            'email' => 'dosen-pembimbing-flow@simpul.test',
            'password' => 'secret123',
            'role' => 'supervisor',
        ]);
        $supervisorId = DB::table('supervisors')->insertGetId([
            'user_id' => $supervisorUser->id,
            'nip' => '198001012010011001',
            'department' => 'Ilmu Komputer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.applications.store'), [
                'type' => 'individual',
                'company_name' => 'PT Nusantara Teknologi',
                'company_city' => 'Bandar Lampung',
                'company_address' => 'Jl. Soekarno Hatta No. 55',
                'title' => 'Implementasi Dashboard Analitik',
                'start_date' => '2027-01-10',
                'end_date' => '2027-03-10',
                'krs_file' => UploadedFile::fake()->create('krs.pdf', 120, 'application/pdf'),
                'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 150, 'application/pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));

        $internship = DB::table('internships')->where('student_id', $user->student->id)->first();
        $this->assertNotNull($internship);
        $this->assertSame('pending', $internship->status);

        // Mahasiswa belum dapat mengonfirmasi diterima sebelum Admin menerbitkan surat rekomendasi
        $this->post(route('mahasiswa.applications.confirm-acceptance', $internship->id), [
            'confirmation_letter_file' => UploadedFile::fake()->create('balasan.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('internships', ['id' => $internship->id, 'status' => 'pending']);

        // Admin memverifikasi dokumen dan menerbitkan surat rekomendasi
        $this->actingAs($admin)
            ->post(route('admin.applications.review', $internship->id), [
                'decision' => 'letter_issued',
                'letter_number' => '108/UN26.17/KP/2026',
                'recommendation_letter_file' => UploadedFile::fake()->create('surat-rekomendasi.pdf', 150, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internship->id,
            'status' => 'letter_issued',
            'letter_number' => '108/UN26.17/KP/2026',
        ]);
        $recommendationLetterPath = DB::table('internships')
            ->where('id', $internship->id)
            ->value('recommendation_letter_path');
        Storage::disk('public')->assertExists($recommendationLetterPath);

        // Mahasiswa mengunduh surat rekomendasi lalu membuka halaman konfirmasi diterima dan mengunggah surat balasan
        $this->actingAs($user)
            ->get(route('mahasiswa.applications.recommendation-letter', $internship->id))
            ->assertOk();

        $this->get(route('mahasiswa.applications.confirm-acceptance.show', $internship->id))
            ->assertOk()
            ->assertSee('Upload Surat Balasan Penerimaan dari Perusahaan');

        $this->post(route('mahasiswa.applications.confirm-acceptance', $internship->id), [
            'confirmation_letter_file' => UploadedFile::fake()->create('surat-balasan-pt.pdf', 160, 'application/pdf'),
        ])
            ->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('success');

        // Status mahasiswa & KP BELUM berubah menjadi approved / kp_aktif sebelum Admin memverifikasi
        $this->assertDatabaseHas('internships', [
            'id' => $internship->id,
            'status' => 'letter_issued',
            'company_confirmation_type' => 'accepted',
            'company_confirmation_status' => 'pending',
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $user->student->id,
            'status' => 'belum_kp',
        ]);

        // Mahasiswa tetap di Langkah 1 dan belum masuk ke daftar penetapan pembimbing
        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Langkah 1 dari 5')
            ->assertSee('Konfirmasi Diterima Dikirim')
            ->assertSee('Lihat Surat Balasan');

        $this->get(route('mahasiswa.applications.confirmation-letter', $internship->id))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.groups.index'))
            ->assertOk()
            ->assertDontSee('Implementasi Dashboard Analitik');

        // Admin membaca file balasan dan memverifikasi konfirmasi diterima
        $this->get(route('admin.applications.document', [$internship->id, 'confirmation']))
            ->assertOk();

        $this->get(route('admin.applications.edit', $internship->id))
            ->assertOk()
            ->assertSee('Diterima di Instansi')
            ->assertSee('Setujui Konfirmasi Diterima (Lanjut ke Pembimbing)');

        $this->post(route('admin.applications.verify-confirmation', $internship->id), [
            'decision' => 'approve',
        ])->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internship->id,
            'status' => 'approved',
            'company_confirmation_status' => 'approved',
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $user->student->id,
            'status' => 'kp_aktif',
        ]);

        // Sekarang mahasiswa masuk ke Langkah 2 (Diterima & Pembimbing) dan muncul di Kelompok & Pembimbing Admin
        $this->actingAs($user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Langkah 2 dari 5');

        $this->actingAs($admin)
            ->get(route('admin.groups.index'))
            ->assertOk()
            ->assertSee('Implementasi Dashboard Analitik');

        $this->post(route('admin.groups.assign-supervisor', $internship->id), [
            'supervisor_id' => $supervisorId,
        ])->assertRedirect(route('admin.groups.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internship->id,
            'supervisor_id' => $supervisorId,
        ]);
    }

    public function test_student_can_resubmit_sidang_after_admin_rejection(): void
    {
        $this->travelTo('2026-11-05 09:00:00');

        $user = $this->createStudentUser('2417059103');
        $internshipId = $this->createActiveInternshipFor($user, 'in_progress', Carbon::today()->subMonths(2));

        DB::table('internship_logs')->insert([
            'internship_id' => $internshipId,
            'date' => Carbon::today()->format('Y-m-d'),
            'activity' => 'Implementasi fitur',
            'description' => 'Menyelesaikan modul backend.',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('internship_reports')->insert([
            'internship_id' => $internshipId,
            'title' => 'Laporan Akhir KP Revisi',
            'file_path' => 'reports/laporan.pdf',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $internshipId,
            'proposed_date' => '2026-11-10 10:00:00',
            'proposed_room' => 'Ruang Seminar A',
            'status' => 'rejected',
            'notes' => 'Jadwal bentrok dengan seminar lain.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('mahasiswa.sidang.index'))
            ->assertOk()
            ->assertSee('Jadwal bentrok dengan seminar lain.')
            ->assertSee(route('mahasiswa.sidang.store'), false)
            ->assertSee('Ajukan Ulang Pendaftaran Sidang');

        $this->post(route('mahasiswa.sidang.store'), [
            'internship_title' => 'Laporan Akhir KP Revisi Final',
            'proposed_date' => '2026-11-15T13:00',
            'proposed_room' => 'Ruang Seminar B',
        ])->assertRedirect(route('mahasiswa.sidang.index'));

        $this->assertDatabaseHas('sidang_kps', [
            'id' => $sidangId,
            'proposed_room' => 'Ruang Seminar B',
            'status' => 'submitted',
            'notes' => null,
        ]);
    }

    public function test_completed_internship_locks_logbook_and_report_creation_while_keeping_history_visible(): void
    {
        Storage::fake('public');

        $user = $this->createStudentUser('2417059201');
        $internshipId = $this->createActiveInternshipFor($user, 'completed', Carbon::today()->subMonths(3));

        DB::table('internships')->where('id', $internshipId)->update([
            'title' => 'Judul Final Terkunci',
        ]);

        $logId = DB::table('internship_logs')->insertGetId([
            'internship_id' => $internshipId,
            'date' => Carbon::today()->subMonth()->format('Y-m-d'),
            'activity' => 'Logbook historis',
            'description' => 'Catatan sebelum lulus.',
            'status' => 'revision',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('internship_reports')->insert([
            'internship_id' => $internshipId,
            'title' => 'Judul Final Terkunci',
            'file_path' => 'reports/final.pdf',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('mahasiswa.logbook.index'))
            ->assertOk()
            ->assertSee('Logbook historis')
            ->assertSee('Logbook Ditutup (KP Selesai / Lulus Sidang)')
            ->assertDontSee('Tambah Catatan Kegiatan Harian')
            ->assertDontSee('Perbaiki Logbook');

        $this->post(route('mahasiswa.logbook.store'), array_merge($this->validLogbookPayload(), [
            'activity' => 'Percobaan tambah logbook pasca lulus',
            'documentation_url' => 'https://example.com/doc.pdf',
        ]))->assertSessionHas('error');

        $this->assertDatabaseCount('internship_logs', 1);

        $this->put(route('mahasiswa.logbook.update', $logId), [
            'date' => Carbon::today()->format('Y-m-d'),
            'activity' => 'Ubah paksa',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'description' => 'Coba ubah',
            'output' => 'Output',
        ])->assertSessionHas('error');

        $this->get(route('mahasiswa.reports.index'))
            ->assertOk()
            ->assertSee('Judul Final Terkunci')
            ->assertSee('Laporan Akhir Dikunci (KP Selesai)')
            ->assertDontSee('Unggah Naskah Laporan KP');

        $this->post(route('mahasiswa.reports.store'), [
            'title' => 'Judul Baru Ilegal',
            'report_file' => UploadedFile::fake()->create('illegal.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('internship_reports', 1);
        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'title' => 'Judul Final Terkunci',
        ]);
    }

    public function test_company_quota_info_accessor_only_counts_current_kp_period(): void
    {
        $this->travelTo('2026-12-10 10:00:00'); // TA 2026/2027 Periode 1

        $company = Company::create([
            'name' => 'PT Kuota Periode Aktif Saja',
            'address' => 'Jl. Cut Nyak Dien',
            'city' => 'Bandar Lampung',
        ]);

        // 3 mahasiswa dari periode LALU (2025/2026 Periode 2) masih approved/in_progress
        for ($i = 1; $i <= 3; $i++) {
            $oldUser = $this->createStudentUser('241705930'.$i);
            DB::table('internships')->insert([
                'student_id' => $oldUser->student->id,
                'company_id' => $company->id,
                'type' => 'individual',
                'title' => 'KP Periode Sebelumnya',
                'start_date' => '2026-06-01',
                'end_date' => '2026-08-31',
                'academic_year' => '2025/2026',
                'kp_period' => 2,
                'status' => 'in_progress',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $quota = $company->fresh()->quota_info;
        $this->assertFalse($quota['is_full']);
        $this->assertSame(0, $quota['individual_count']);
        $this->assertSame(3, $quota['remaining_individual']);

        $student = $this->createStudentUser('2417059399');
        $this->actingAs($student)
            ->get(route('mahasiswa.companies.index'))
            ->assertOk()
            ->assertSee('PT Kuota Periode Aktif Saja')
            ->assertDontSee('Tempat Terisi Penuh');
    }

    public function test_uploading_report_and_submitting_experience_create_cross_role_notifications(): void
    {
        Storage::fake('public');

        $admin = User::query()->create([
            'name' => 'Admin Notif Experience',
            'email' => 'admin-exp-notif@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);
        $supervisorUser = User::query()->create([
            'name' => 'Dosen Pembimbing Laporan',
            'email' => 'dosen-lap@simpul.test',
            'password' => 'secret123',
            'role' => 'supervisor',
        ]);
        $supervisorId = DB::table('supervisors')->insertGetId([
            'user_id' => $supervisorUser->id,
            'nip' => '198001012008011009',
            'department' => 'Ilmu Komputer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = $this->createStudentUser('2417059401');
        $internshipId = $this->createActiveInternshipFor($user, 'in_progress', Carbon::today()->subMonths(2));
        DB::table('internships')->where('id', $internshipId)->update(['supervisor_id' => $supervisorId]);

        $this->actingAs($user)
            ->post(route('mahasiswa.reports.store'), [
                'title' => 'Laporan Sistem Monitoring Berbasis Web',
                'report_file' => UploadedFile::fake()->create('laporan.pdf', 150, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $supervisorUser->id,
            'title' => 'Laporan Akhir KP Diunggah',
            'is_read' => false,
        ]);

        DB::table('internships')->where('id', $internshipId)->update(['status' => 'completed']);

        $this->post(route('mahasiswa.experiences.store'), [
            'position' => 'Backend Developer',
            'selection_process' => 'Wawancara teknis dan live coding',
            'skills_used' => 'Laravel, PostgreSQL',
            'experience_review' => 'Mentor sangat membantu selama pelaksanaan KP.',
        ])->assertRedirect(route('mahasiswa.experiences.index'));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title' => 'Ulasan Alumni KP Baru',
            'is_read' => false,
        ]);
    }

    public function test_group_internship_experience_relation_only_returns_logged_in_students_own_experience(): void
    {
        $leader = $this->createStudentUser('2417059501');
        $member = $this->createStudentUser('2417059502');

        $company = Company::create([
            'name' => 'PT Kelompok Experience',
            'address' => 'Jl. Jenderal Sudirman',
            'city' => 'Bandar Lampung',
        ]);

        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => null,
            'leader_id' => $leader->student->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('internship_group_members')->insert([
            ['group_id' => $groupId, 'student_id' => $leader->student->id, 'created_at' => now(), 'updated_at' => now()],
            ['group_id' => $groupId, 'student_id' => $member->student->id, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $internshipId = DB::table('internships')->insertGetId([
            'student_id' => $leader->student->id,
            'company_id' => $company->id,
            'group_id' => $groupId,
            'type' => 'group',
            'title' => 'KP Kelompok Selesai',
            'start_date' => Carbon::today()->subMonths(3)->format('Y-m-d'),
            'end_date' => Carbon::today()->subDays(5)->format('Y-m-d'),
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('internship_experiences')->insert([
            'internship_id' => $internshipId,
            'student_id' => $leader->student->id,
            'company_id' => $company->id,
            'position' => 'Ketua Backend',
            'selection_process' => 'Interview',
            'skills_used' => 'Laravel',
            'experience_review' => 'Ulasan khusus milik ketua kelompok.',
            'is_validated' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($leader)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Perbarui Testimoni Ulasan Alumni');

        $this->actingAs($member)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Berikan Testimoni Ulasan Alumni')
            ->assertDontSee('Perbarui Testimoni Ulasan Alumni');

        $this->get(route('mahasiswa.experiences.create'))
            ->assertOk()
            ->assertDontSee('Ulasan khusus milik ketua kelompok.');
    }

    public function test_company_description_is_fillable_and_shown_on_student_company_detail(): void
    {
        $student = $this->createStudentUser('2417059503');
        $company = Company::create([
            'name' => 'PT Deskripsi Lengkap',
            'address' => 'Jl. Pagar Alam No. 12',
            'city' => 'Bandar Lampung',
            'description' => 'Perusahaan konsultan cloud dan pengembangan aplikasi enterprise.',
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.companies.show', $company))
            ->assertOk()
            ->assertSee('Perusahaan konsultan cloud dan pengembangan aplikasi enterprise.');
    }

    public function test_upload_storage_fallback_route_and_unique_constraints(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/sample.txt', 'hello-simpul');

        $this->get('/storage/avatars/sample.txt')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get('/storage/../.env')->assertNotFound();

        $studentUser = $this->createStudentUser('2417059504');
        $supervisorUser = User::query()->create([
            'name' => 'Dosen Unique Test',
            'email' => 'dosen-uniq@simpul.test',
            'password' => 'secret123',
            'role' => 'supervisor',
        ]);
        $supervisorId = DB::table('supervisors')->insertGetId([
            'user_id' => $supervisorUser->id,
            'nip' => '198203032010011001',
            'department' => 'Ilmu Komputer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $company = Company::create([
            'name' => 'PT Unique Test',
            'address' => 'Jl. Unique',
            'city' => 'Bandar Lampung',
        ]);
        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => null,
            'leader_id' => $studentUser->student->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            'group_id' => $groupId,
            'student_id' => $studentUser->student->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $internshipId = DB::table('internships')->insertGetId([
            'student_id' => $studentUser->student->id,
            'company_id' => $company->id,
            'supervisor_id' => $supervisorId,
            'group_id' => $groupId,
            'type' => 'group',
            'title' => 'KP Unique Test',
            'start_date' => '2026-10-01',
            'end_date' => '2026-12-01',
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('sidang_kps')->insert([
            'internship_id' => $internshipId,
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_experiences')->insert([
            'internship_id' => $internshipId,
            'student_id' => $studentUser->student->id,
            'company_id' => $company->id,
            'position' => 'Dev',
            'selection_process' => 'Tes',
            'skills_used' => 'PHP',
            'experience_review' => 'Bagus',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $duplicateChecks = [
            fn () => DB::table('students')->insert([
                'user_id' => $studentUser->id,
                'npm' => '2417059505',
                'major' => 'S1 Ilmu Komputer',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            fn () => DB::table('supervisors')->insert([
                'user_id' => $supervisorUser->id,
                'nip' => '198203032010011002',
                'department' => 'Ilmu Komputer',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            fn () => DB::table('sidang_kps')->insert([
                'internship_id' => $internshipId,
                'status' => 'submitted',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            fn () => DB::table('internship_group_members')->insert([
                'group_id' => $groupId,
                'student_id' => $studentUser->student->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            fn () => DB::table('internship_experiences')->insert([
                'internship_id' => $internshipId,
                'student_id' => $studentUser->student->id,
                'company_id' => $company->id,
                'position' => 'Dev 2',
                'selection_process' => 'Tes 2',
                'skills_used' => 'PHP',
                'experience_review' => 'Duplikat',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
        ];

        foreach ($duplicateChecks as $insertDuplicate) {
            $threw = false;
            try {
                $insertDuplicate();
            } catch (QueryException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'Expected unique constraint QueryException was not thrown.');
        }
    }
}
