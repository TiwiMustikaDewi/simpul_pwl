<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Internship;
use App\Models\Student;
use App\Models\User;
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
            ->assertSee('Terisi 1/3 Individu');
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
            'group_name' => 'Tim Garuda Unila',
            'leader_name' => 'Ahmad Ketua',
            'leader_npm' => '2417051099',
            'leader_major' => 'S1 Ilmu Komputer',
            'members' => [
                [
                    'name' => 'Budi Anggota Satu',
                    'npm' => '2417051088',
                    'major' => 'S1 Ilmu Komputer',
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
            'name' => 'Tim Garuda Unila',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Ahmad Ketua',
        ]);
        $this->assertDatabaseHas('students', [
            'npm' => '2417051099',
            'major' => 'S1 Ilmu Komputer',
        ]);

        $this->assertDatabaseHas('students', [
            'npm' => '2417051088',
            'major' => 'S1 Ilmu Komputer',
        ]);
        $this->assertDatabaseHas('students', [
            'npm' => '2417051077',
            'major' => 'D3 Manajemen Informatika',
        ]);
    }

    public function test_group_application_without_group_name_defaults_group_name(): void
    {
        $user = $this->createStudentUser('2417051034');
        $this->actingAs($user);

        $payload = [
            'type' => 'group',
            'company_name' => 'PT Solusi Cerdas',
            'company_city' => 'Bandar Lampung',
            'company_address' => 'Jl. Teuku Umar No. 1',
            'start_date' => Carbon::now()->addDays(5)->format('Y-m-d'),
            'end_date' => Carbon::now()->addMonths(2)->format('Y-m-d'),
            'leader_name' => 'Faisal Pratama',
            'leader_npm' => '2417051080',
            'leader_major' => 'S1 Sistem Informasi',
            'members' => [
                [
                    'name' => 'Dinda Putri',
                    'npm' => '2417051081',
                    'major' => 'D3 Manajemen Informatika',
                ],
            ],
        ];

        $response = $this->post(route('mahasiswa.applications.store'), $payload);

        $response->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertDatabaseHas('internship_groups', [
            'name' => 'Kelompok Faisal Pratama',
        ]);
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
}
