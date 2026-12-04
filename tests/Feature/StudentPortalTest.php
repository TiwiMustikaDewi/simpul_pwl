<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Internship;
use App\Models\Student;
use App\Models\User;
use App\Support\ApplicationCode;
use Carbon\Carbon;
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
            ->assertSee('Tahapan Pelaksanaan KP Kamu');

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
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($applicant)
            ->post(route('mahasiswa.applications.confirm-acceptance', $internshipId))
            ->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('internships', ['id' => $internshipId, 'status' => 'approved']);
    }

    public function test_student_dashboard_uses_confirmation_and_feedback_modals(): void
    {
        $user = $this->createStudentUser();
        $company = Company::create([
            'name' => 'PT Konfirmasi Test',
            'address' => 'Jl. Contoh',
            'city' => 'Bandar Lampung',
        ]);

        DB::table('internships')->insert([
            'student_id' => $user->student->id,
            'company_id' => $company->id,
            'group_id' => null,
            'supervisor_id' => null,
            'type' => 'individual',
            'title' => 'Pengujian dialog konfirmasi',
            'start_date' => Carbon::today()->format('Y-m-d'),
            'end_date' => Carbon::today()->addMonths(2)->format('Y-m-d'),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->withSession(['success' => 'Data berhasil disimpan.'])
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('id="simpulFeedbackModal"', false)
            ->assertSee('id="simpulConfirmModal"', false)
            ->assertSee('data-simpul-confirm-title="Konfirmasi Penerimaan KP"', false)
            ->assertSee('data-simpul-confirm-title="Batalkan Pengajuan KP"', false);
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

    public function test_student_can_view_application_form_with_editable_group_inputs(): void
    {
        $user = $this->createStudentUser('2417051034');
        $this->actingAs($user);

        $response = $this->get(route('mahasiswa.applications.create'));

        $response->assertOk()
            ->assertSee('Formulir Anggota Kelompok KP')
            ->assertSee('name="leader_name"', false)
            ->assertSee('name="leader_npm"', false)
            ->assertSee('name="leader_major"', false)
            ->assertSee('name="members[0][name]"', false)
            ->assertSee('name="members[0][npm]"', false)
            ->assertSee('name="members[0][major]"', false);
    }

    public function test_student_can_submit_group_application_with_custom_leader_and_members(): void
    {
        $user = $this->createStudentUser('2417051034');
        $existingMember = $this->createStudentUser('2417051088');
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
            'leader_name' => 'Ahmad Ketua',
            'leader_npm' => '2417051099',
            'leader_major' => 'S1 Ilmu Komputer',
            'members' => [
                [
                    'name' => 'Nama Palsu dari Form',
                    'npm' => '2417051088',
                    'major' => 'Prodi Palsu',
                ],
                [
                    'name' => 'Cici Anggota Dua',
                    'npm' => '2417051077',
                    'major' => 'D3 Manajemen Informatika',
                ],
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

        $this->assertDatabaseHas('users', [
            'name' => 'Ahmad Ketua',
        ]);
        $this->assertDatabaseHas('students', [
            'npm' => '2417051099',
            'major' => 'S1 Ilmu Komputer',
        ]);

        $this->assertDatabaseHas('students', [
            'npm' => '2417051088',
            'major' => 'Prodi Asli',
        ]);
        $this->assertSame('Profil Asli Anggota', $existingMember->fresh()->name);
        $this->assertDatabaseHas('students', [
            'npm' => '2417051077',
            'major' => 'D3 Manajemen Informatika',
        ]);
    }

    public function test_individual_application_receives_and_displays_application_code(): void
    {
        $user = $this->createStudentUser('2417051034');
        $this->actingAs($user);

        $payload = [
            'type' => 'individual',
            'company_name' => 'PT Solusi Cerdas',
            'company_city' => 'Bandar Lampung',
            'company_address' => 'Jl. Teuku Umar No. 1',
            'start_date' => Carbon::now()->addDays(5)->format('Y-m-d'),
            'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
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
            ->assertSee('Jelaskan hasil kegiatan dengan lebih rinci.');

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
}
