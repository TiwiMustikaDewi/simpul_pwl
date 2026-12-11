<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ApplicationCode;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DosenWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function createDosenUser(): array
    {
        $user = User::create([
            'name' => 'Dr. Budi Santoso, M.Kom.',
            'email' => 'budi@simpul.test',
            'password' => 'password123',
            'role' => 'supervisor',
        ]);

        $supervisorId = DB::table('supervisors')->insertGetId([
            'user_id' => $user->id,
            'nip' => '197905102005011003',
            'department' => 'Ilmu Komputer',
            'phone' => '081234567890',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $supervisorId];
    }

    protected function createStudentWithInternship(int $supervisorId): array
    {
        $studentUser = User::create([
            'name' => 'Fajar Pratama',
            'email' => 'fajar@simpul.test',
            'password' => 'password123',
            'role' => 'student',
        ]);

        $studentId = DB::table('students')->insertGetId([
            'user_id' => $studentUser->id,
            'npm' => '2417051999',
            'major' => 'Ilmu Komputer',
            'phone' => '089988776655',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'name' => 'PT Solusi Digital',
            'address' => 'Jl. Kartini No. 10',
            'city' => 'Bandar Lampung',
            'contact_person' => 'Dewi',
            'phone' => '0721-123456',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $internshipId = DB::table('internships')->insertGetId([
            'student_id' => $studentId,
            'company_id' => $companyId,
            'supervisor_id' => $supervisorId,
            'group_id' => null,
            'type' => 'individual',
            'title' => 'Rancang Bangun Sistem Pemantauan IoT',
            'start_date' => now()->subMonths(1)->format('Y-m-d'),
            'end_date' => now()->addMonth()->format('Y-m-d'),
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$studentUser, $studentId, $internshipId];
    }

    public function test_supervisor_can_access_dosen_pages(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [$studentUser, $studentId, $internshipId] = $this->createStudentWithInternship($supervisorId);

        $this->actingAs($dosen);

        $pages = [
            'dosen.dashboard' => 'Dashboard Dosen Pembimbing',
            'dosen.students.index' => 'Mahasiswa Bimbingan KP',
            'dosen.logs.index' => 'Pemeriksaan Logbook Kegiatan',
            'dosen.reports.index' => 'Laporan Akhir Kuliah Praktik',
            'dosen.sidang.index' => 'Sidang Kuliah Praktik & Penilaian',
            'dosen.profile.index' => 'Profil Dosen Pembimbing',
        ];

        foreach ($pages as $route => $text) {
            $this->get(route($route))->assertOk()->assertSee($text);
        }

        $this->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertDontSee('<div class="sidebar-note">', false)
            ->assertDontSee('Bimbingan KP')
            ->assertDontSee('DOSEN PEMBIMBING · UNIVERSITAS LAMPUNG')
            ->assertDontSee('Departemen:')
            ->assertDontSee('class="period-badge"', false)
            ->assertDontSee('Mahasiswa Bimbingan Terbaru')
            ->assertDontSee('Tips Pembimbingan KP')
            ->assertDontSee('Cek Logbook Terbaru')
            ->assertSee('Tren Logbook Mahasiswa Bimbingan (6 Bulan)')
            ->assertSee('class="kp-donut-wrap"', false);

        $expectedCode = ApplicationCode::format($internshipId);

        // Detail show
        $this->get(route('dosen.students.show', $internshipId))
            ->assertOk()
            ->assertSee('Rancang Bangun Sistem Pemantauan IoT')
            ->assertSee('ID Pengajuan: '.$expectedCode);

        $this->get(route('dosen.students.index'))
            ->assertOk()
            ->assertSee($expectedCode);
    }

    public function test_student_cannot_access_dosen_pages(): void
    {
        $studentUser = User::create([
            'name' => 'Siswa Test',
            'email' => 'siswa@simpul.test',
            'password' => 'password123',
            'role' => 'student',
        ]);

        $this->actingAs($studentUser)
            ->get(route('dosen.dashboard'))
            ->assertForbidden();
    }

    public function test_supervisor_views_display_detailed_logbook_entries(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [, , $internshipId] = $this->createStudentWithInternship($supervisorId);

        $logId = DB::table('internship_logs')->insertGetId([
            'internship_id' => $internshipId,
            'date' => now()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '15:30',
            'activity' => 'Pembuatan integrasi API',
            'description' => 'Menghubungkan dua modul menggunakan endpoint terverifikasi.',
            'output' => '<script>alert(1)</script>',
            'obstacle' => 'Server pengujian sempat tidak tersedia.',
            'solution' => 'Pengujian dilanjutkan menggunakan server lokal.',
            'documentation_url' => 'https://example.test/dokumentasi',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosen)
            ->get(route('dosen.logs.index'))
            ->assertOk()
            ->assertSee('Pilih Mahasiswa untuk Memeriksa Logbook')
            ->assertSee('id="studentComboboxSearch"', false)
            ->assertDontSee('Cari aktivitas/kegiatan...')
            ->assertDontSee('Server pengujian sempat tidak tersedia.');

        $this->actingAs($dosen)
            ->get(route('dosen.logs.index', ['student_id' => $internshipId]))
            ->assertOk()
            ->assertDontSee('Menampilkan catatan logbook milik')
            ->assertDontSee('Ganti Mahasiswa')
            ->assertDontSee('id="dosenStudentLogbookForm"', false)
            ->assertSeeInOrder(['Fajar Pratama', 'Grafik Aktivitas Logbook Mahasiswa Bimbingan (6 Bulan)'])
            ->assertSee('<details class="logbook-entry-card searchable-card">', false)
            ->assertDontSee('<details class="logbook-entry-card searchable-card" open', false)
            ->assertSee('09.00–15.30 WIB')
            ->assertSee('Server pengujian sempat tidak tersedia.')
            ->assertSee('Pengujian dilanjutkan menggunakan server lokal.')
            ->assertSee('Buka tautan dokumentasi')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get(route('dosen.students.logbook', $internshipId))
            ->assertOk()
            ->assertSee('09.00–15.30 WIB')
            ->assertSee('https://example.test/dokumentasi', false)
            ->assertSee($logId);
    }

    public function test_dosen_can_manage_only_their_own_notifications(): void
    {
        [$dosen] = $this->createDosenUser();
        $otherUser = User::create([
            'name' => 'Dosen Lain',
            'email' => 'dosen-lain@simpul.test',
            'password' => 'password123',
            'role' => 'supervisor',
        ]);

        $ownNotificationId = DB::table('notifications')->insertGetId([
            'user_id' => $dosen->id,
            'title' => 'Penugasan Pembimbing KP',
            'message' => 'Admin menetapkan satu KP untuk Anda.',
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ownSecondNotificationId = DB::table('notifications')->insertGetId([
            'user_id' => $dosen->id,
            'title' => 'Notifikasi kedua',
            'message' => 'Pemberitahuan untuk Anda.',
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherNotificationId = DB::table('notifications')->insertGetId([
            'user_id' => $otherUser->id,
            'title' => 'Notifikasi milik dosen lain',
            'message' => 'Informasi privat.',
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $notificationRoute = route('dosen.notifications.index');

        $this->actingAs($dosen)
            ->get(route('dosen.notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('Penugasan Pembimbing KP')
            ->assertDontSee('Notifikasi milik dosen lain');

        $this->from($notificationRoute)
            ->patch(route('dosen.notifications.read', $ownNotificationId))
            ->assertRedirect($notificationRoute);

        $this->from($notificationRoute)
            ->post(route('dosen.notifications.read-all'))
            ->assertRedirect($notificationRoute);

        $this->assertDatabaseHas('notifications', [
            'id' => $ownNotificationId,
            'is_read' => true,
        ]);
        $this->assertDatabaseHas('notifications', [
            'id' => $ownSecondNotificationId,
            'is_read' => true,
        ]);

        $this->from($notificationRoute)
            ->delete(route('dosen.notifications.destroy', $otherNotificationId))
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $otherNotificationId,
            'is_read' => false,
        ]);
    }

    public function test_general_dashboard_redirects_supervisor_to_dosen_dashboard(): void
    {
        [$dosen] = $this->createDosenUser();

        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertRedirect(route('dosen.dashboard'));

        $this->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('id="sessionTimeoutModal"', false)
            ->assertSee('data-unread-notification-link', false)
            ->assertSee('js/unread-notifications.js', false);
    }

    public function test_supervisor_can_review_logbook_with_note(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [$studentUser, $studentId, $internshipId] = $this->createStudentWithInternship($supervisorId);

        $logId = DB::table('internship_logs')->insertGetId([
            'internship_id' => $internshipId,
            'date' => now()->format('Y-m-d'),
            'activity' => 'Konfigurasi Broker MQTT',
            'description' => 'Melakukan setting server broker Mosquitto untuk menerima sinyal telemetri sensor.',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosen);

        $this->post(route('dosen.logs.review', $logId), [
            'status' => 'approved',
            'supervisor_note' => 'Bagus, pastikan enkripsi TLS sudah aktif.',
        ])->assertRedirect();

        $this->assertDatabaseHas('internship_logs', [
            'id' => $logId,
            'status' => 'approved',
            'supervisor_note' => 'Bagus, pastikan enkripsi TLS sudah aktif.',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $studentUser->id,
            'title' => 'Logbook Disetujui',
        ]);
    }

    public function test_supervisor_can_review_report_with_feedback(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [$studentUser, $studentId, $internshipId] = $this->createStudentWithInternship($supervisorId);

        $reportId = DB::table('internship_reports')->insertGetId([
            'internship_id' => $internshipId,
            'title' => 'Laporan Akhir KP Fajar',
            'file_path' => 'reports/test_report.pdf',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosen);

        $this->post(route('dosen.reports.review', $reportId), [
            'status' => 'revision',
            'feedback' => 'Perbaiki penulisan daftar pustaka dengan format IEEE.',
        ])->assertRedirect();

        $this->assertDatabaseHas('internship_reports', [
            'id' => $reportId,
            'status' => 'revision',
            'feedback' => 'Perbaiki penulisan daftar pustaka dengan format IEEE.',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $studentUser->id,
            'title' => 'Laporan Akhir KP Perlu Revisi',
        ]);
    }

    public function test_supervisor_can_grade_sidang_kp(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [$studentUser, $studentId, $internshipId] = $this->createStudentWithInternship($supervisorId);

        $sidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $internshipId,
            'sidang_date' => now()->addDay()->format('Y-m-d H:i:s'),
            'room' => 'Ruang 3 FMIPA',
            'status' => 'scheduled',
            'grade' => null,
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosen);

        $this->post(route('dosen.sidang.grade', $sidangId), [
            'grade' => 'A',
            'notes' => 'Penguasaan materi sangat memuaskan, prototipe berfungsi baik.',
        ])->assertRedirect();

        $this->assertDatabaseHas('sidang_kps', [
            'id' => $sidangId,
            'grade' => 'A',
            'status' => 'completed',
        ]);

        // Status internship harus diubah ke completed dan mahasiswa menjadi alumni
        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $studentId,
            'status' => 'alumni',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $studentUser->id,
            'title' => 'Nilai Sidang KP Diberikan',
        ]);
    }

    public function test_supervisor_can_update_profile(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();

        $this->actingAs($dosen);

        $this->put(route('dosen.profile.update'), [
            'name' => 'Prof. Dr. Budi Santoso, M.Kom.',
            'nip' => '197905102005011003',
            'department' => 'S1 Ilmu Komputer & Sistem Informasi',
            'phone' => '081299998888',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $dosen->id,
            'name' => 'Prof. Dr. Budi Santoso, M.Kom.',
        ]);

        $this->assertDatabaseHas('supervisors', [
            'id' => $supervisorId,
            'department' => 'S1 Ilmu Komputer & Sistem Informasi',
            'phone' => '081299998888',
        ]);
    }

    public function test_supervisor_can_download_report_stored_on_public_disk_with_real_extension(): void
    {
        Storage::fake('public');
        [$dosen, $supervisorId] = $this->createDosenUser();
        [, , $internshipId] = $this->createStudentWithInternship($supervisorId);

        Storage::disk('public')->put('reports/naskah-kp.docx', 'dummy-docx-content');

        $reportId = DB::table('internship_reports')->insertGetId([
            'internship_id' => $internshipId,
            'title' => 'Laporan Akhir / KP',
            'file_path' => 'reports/naskah-kp.docx',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosen)
            ->get(route('dosen.reports.download', $reportId))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=laporan-akhir-kp.docx');
    }

    public function test_bimbingan_list_uses_most_recent_report_status_instead_of_max_alphabetical(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [, , $internshipId] = $this->createStudentWithInternship($supervisorId);

        DB::table('internship_reports')->insert([
            [
                'internship_id' => $internshipId,
                'title' => 'Draf Awal',
                'file_path' => 'reports/awal.pdf',
                'status' => 'submitted',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ],
            [
                'internship_id' => $internshipId,
                'title' => 'Draf Final',
                'file_path' => 'reports/final.pdf',
                'status' => 'approved',
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ],
        ]);

        $this->actingAs($dosen)
            ->get(route('dosen.students.index'))
            ->assertOk()
            ->assertSee('Disetujui')
            ->assertDontSee('Menunggu review');
    }

    public function test_supervisor_cannot_grade_unscheduled_sidang_or_submit_invalid_grade(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [, , $internshipId] = $this->createStudentWithInternship($supervisorId);

        $sidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $internshipId,
            'sidang_date' => null,
            'room' => null,
            'status' => 'submitted',
            'grade' => null,
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosen)
            ->post(route('dosen.sidang.grade', $sidangId), [
                'grade' => 'A',
                'notes' => 'Coba nilai sebelum jadwal ditetapkan.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sidang_kps', [
            'id' => $sidangId,
            'status' => 'submitted',
            'grade' => null,
        ]);

        DB::table('sidang_kps')->where('id', $sidangId)->update([
            'sidang_date' => now()->addDay()->format('Y-m-d H:i:s'),
            'room' => 'Ruang Seminar',
            'status' => 'scheduled',
        ]);

        $this->actingAs($dosen)
            ->post(route('dosen.sidang.grade', $sidangId), [
                'grade' => 'XYZ',
            ])
            ->assertSessionHasErrors('grade');
    }

    public function test_dosen_layout_uses_mobile_drawer_topbar_profile_and_inline_back_buttons(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        $this->createStudentWithInternship($supervisorId);

        $this->actingAs($dosen)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('id="dosenSidebarToggle"', false)
            ->assertSee('id="dosenSidebar"', false)
            ->assertSee('id="dosenSidebarBackdrop"', false)
            ->assertSee('class="dosen-header-profile"', false)
            ->assertSee('class="sidebar-logout-btn"', false)
            ->assertDontSee('Semua Mahasiswa Bimbingan')
            ->assertDontSee('Menu Layanan Pembimbing')
            ->assertDontSee('→')
            ->assertDontSee('id="dashboardSearch"', false);

        $this->actingAs($dosen)
            ->get(route('dosen.students.index'))
            ->assertOk()
            ->assertSee('class="workflow-page-header workflow-page-header-inline"', false)
            ->assertSee('class="workflow-back-button"', false);
    }

    public function test_dosen_logbook_page_renders_real_student_progress_chart(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [$studentUser, , $internshipId] = $this->createStudentWithInternship($supervisorId);

        DB::table('internship_logs')->insert([
            [
                'internship_id' => $internshipId,
                'date' => now()->subDay()->format('Y-m-d'),
                'activity' => 'Implementasi modul',
                'description' => 'Membuat endpoint.',
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'internship_id' => $internshipId,
                'date' => now()->format('Y-m-d'),
                'activity' => 'Pengujian API',
                'description' => 'Menulis test integrasi.',
                'status' => 'submitted',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($dosen)
            ->get(route('dosen.logs.index'))
            ->assertOk()
            ->assertSee('Grafik Aktivitas Logbook Mahasiswa Bimbingan (6 Bulan)')
            ->assertSee('class="monthly-log-chart-svg"', false)
            ->assertSee($studentUser->name)
            ->assertSee('2 logbook')
            ->assertSee('1 disetujui')
            ->assertSee('1 orang');
    }

    public function test_supervisor_can_filter_supervised_students_by_academic_year_and_kp_period(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        $companyId = DB::table('companies')->insertGetId([
            'name' => 'PT Periode Test',
            'address' => 'Jl. Test',
            'city' => 'Bandar Lampung',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentOneUser = User::create([
            'name' => 'Mahasiswa Periode Satu',
            'email' => 'periode1@simpul.test',
            'password' => 'password123',
            'role' => 'student',
        ]);
        $studentOneId = DB::table('students')->insertGetId([
            'user_id' => $studentOneUser->id,
            'npm' => '2417054001',
            'major' => 'Ilmu Komputer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internships')->insert([
            'student_id' => $studentOneId,
            'company_id' => $companyId,
            'supervisor_id' => $supervisorId,
            'type' => 'individual',
            'title' => 'Sistem KP Periode 1',
            'start_date' => '2026-12-01',
            'end_date' => '2027-02-28',
            'academic_year' => '2026/2027',
            'kp_period' => 1,
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentTwoUser = User::create([
            'name' => 'Mahasiswa Periode Dua',
            'email' => 'periode2@simpul.test',
            'password' => 'password123',
            'role' => 'student',
        ]);
        $studentTwoId = DB::table('students')->insertGetId([
            'user_id' => $studentTwoUser->id,
            'npm' => '2317054002',
            'major' => 'Ilmu Komputer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internships')->insert([
            'student_id' => $studentTwoId,
            'company_id' => $companyId,
            'supervisor_id' => $supervisorId,
            'type' => 'individual',
            'title' => 'Sistem KP Periode 2',
            'start_date' => '2026-06-01',
            'end_date' => '2026-08-31',
            'academic_year' => '2025/2026',
            'kp_period' => 2,
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosen)
            ->get(route('dosen.students.index', ['academic_year' => '2026/2027', 'kp_period' => 1]))
            ->assertOk()
            ->assertSee('Mahasiswa Periode Satu')
            ->assertDontSee('Mahasiswa Periode Dua')
            ->assertSee('TA 2026/2027 · Periode 1 (Des–Feb)');

        $this->actingAs($dosen)
            ->get(route('dosen.students.index', ['academic_year' => '2025/2026', 'kp_period' => 2]))
            ->assertOk()
            ->assertSee('Mahasiswa Periode Dua')
            ->assertDontSee('Mahasiswa Periode Satu')
            ->assertSee('TA 2025/2026 · Periode 2 (Jun–Agu)');
    }

    public function test_supervisor_can_upload_and_remove_profile_photo_with_stacked_cards(): void
    {
        Storage::fake('public');
        [$dosen] = $this->createDosenUser();

        $this->actingAs($dosen)
            ->get(route('dosen.profile.index'))
            ->assertOk()
            ->assertDontSee('class="workflow-grid"', false)
            ->assertSee('name="avatar"', false);

        $file = UploadedFile::fake()->image('dosen.png', 200, 200);

        $this->put(route('dosen.profile.update'), [
            'name' => $dosen->name,
            'nip' => '197905102005011003',
            'department' => 'Ilmu Komputer',
            'phone' => '081234567890',
            'avatar' => $file,
        ])->assertRedirect();

        $avatarPath = $dosen->fresh()->avatar_path;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        $this->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($avatarPath), false);

        $this->put(route('dosen.profile.update'), [
            'name' => $dosen->name,
            'nip' => '197905102005011003',
            'department' => 'Ilmu Komputer',
            'phone' => '081234567890',
            'remove_avatar' => '1',
        ])->assertRedirect();

        $this->assertNull($dosen->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($avatarPath);
    }

    public function test_bimbingan_stages_are_sequentially_gated_and_logbook_is_paginated(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();
        [, , $internshipId] = $this->createStudentWithInternship($supervisorId);

        $this->actingAs($dosen);

        // Tahap 1 terbuka, tahap 3 & 4 masih terkunci karena logbook belum ada/disetujui
        $this->get(route('dosen.students.show', $internshipId))
            ->assertOk()
            ->assertSee('1. Informasi Pelaksanaan')
            ->assertSee('Lanjut ke Logbook Harian')
            ->assertSee('stage-pill is-locked', false);

        $this->get(route('dosen.students.reports', $internshipId))
            ->assertRedirect(route('dosen.students.logbook', $internshipId))
            ->assertSessionHas('error');

        $this->get(route('dosen.students.sidang', $internshipId))
            ->assertRedirect(route('dosen.students.logbook', $internshipId))
            ->assertSessionHas('error');

        // Buat 12 logbook (11 approved, 1 submitted) untuk uji pagination + gating
        for ($i = 1; $i <= 11; $i++) {
            DB::table('internship_logs')->insert([
                'internship_id' => $internshipId,
                'date' => now()->subDays($i)->format('Y-m-d'),
                'activity' => "Aktivitas Harian Ke-{$i}",
                'description' => "Deskripsi pekerjaan terstruktur hari ke-{$i}.",
                'output' => "Output ke-{$i}",
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $pendingLogId = DB::table('internship_logs')->insertGetId([
            'internship_id' => $internshipId,
            'date' => now()->format('Y-m-d'),
            'activity' => 'Aktivitas Prioritas Menunggu Review',
            'description' => 'Catatan terbaru yang harus ditinjau dosen.',
            'output' => 'Modul Auth',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Logbook terpaginasi (10 per halaman) & filter status bekerja tanpa kotak pencarian
        $this->get(route('dosen.students.logbook', $internshipId))
            ->assertOk()
            ->assertSee('Aktivitas Prioritas Menunggu Review')
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Menampilkan 1–10 dari 12 logbook')
            ->assertDontSee('Cari judul aktivitas');

        $this->get(route('dosen.students.logbook', ['internship' => $internshipId, 'status' => 'submitted']))
            ->assertOk()
            ->assertSee('Aktivitas Prioritas Menunggu Review')
            ->assertDontSee('Aktivitas Harian Ke-1');

        // Masih terkunci ke Laporan Akhir karena 1 logbook masih submitted
        $this->get(route('dosen.students.reports', $internshipId))
            ->assertRedirect(route('dosen.students.logbook', $internshipId));

        // Setujui logbook terakhir -> Tahap 3 (Laporan Akhir) terbuka, Tahap 4 (Sidang) masih terkunci
        DB::table('internship_logs')->where('id', $pendingLogId)->update(['status' => 'approved']);

        $this->get(route('dosen.students.logbook', $internshipId))
            ->assertOk()
            ->assertSee('Lanjut ke Laporan Akhir');

        $this->get(route('dosen.students.reports', $internshipId))
            ->assertOk()
            ->assertSee('Tahap Berikutnya (Sidang &amp; Nilai) Masih Terkunci', false);

        $this->get(route('dosen.students.sidang', $internshipId))
            ->assertRedirect(route('dosen.students.reports', $internshipId))
            ->assertSessionHas('error');

        // Setelah laporan diunggah & disetujui -> Tahap 4 (Sidang & Nilai) terbuka
        DB::table('internship_reports')->insert([
            'internship_id' => $internshipId,
            'title' => 'Laporan Akhir Final',
            'file_path' => 'reports/final.pdf',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('dosen.students.reports', $internshipId))
            ->assertOk()
            ->assertSee('Lanjut ke Sidang &amp; Nilai', false);

        $this->get(route('dosen.students.sidang', $internshipId))
            ->assertOk()
            ->assertSee('Sidang Kuliah Praktik');
    }

    public function test_reports_index_displays_paginated_student_list_first_before_detail(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();

        $companyId = DB::table('companies')->insertGetId([
            'name' => 'PT Nusantara Teknologi',
            'address' => 'Jl. Sudirman No. 1',
            'city' => 'Bandar Lampung',
            'contact_person' => 'Rina',
            'phone' => '0721-555123',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $targetInternshipId = null;

        for ($i = 1; $i <= 12; $i++) {
            $studentUser = User::create([
                'name' => sprintf('Mahasiswa Laporan %02d', $i),
                'email' => "mhs-laporan-{$i}@simpul.test",
                'password' => 'password123',
                'role' => 'student',
            ]);

            $studentId = DB::table('students')->insertGetId([
                'user_id' => $studentUser->id,
                'npm' => sprintf('2417052%03d', $i),
                'major' => 'S1 Ilmu Komputer',
                'phone' => '0812000000',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $internshipId = DB::table('internships')->insertGetId([
                'student_id' => $studentId,
                'company_id' => $companyId,
                'supervisor_id' => $supervisorId,
                'group_id' => null,
                'type' => 'individual',
                'title' => "Topik KP {$i}",
                'start_date' => now()->subMonths(2)->format('Y-m-d'),
                'end_date' => now()->addMonth()->format('Y-m-d'),
                'status' => 'in_progress',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $isTarget = $i === 12;
            if ($isTarget) {
                $targetInternshipId = $internshipId;
            }

            DB::table('internship_reports')->insert([
                'internship_id' => $internshipId,
                'title' => $isTarget ? 'Laporan Khusus Prioritas' : "Naskah Laporan Ke-{$i}",
                'file_path' => "reports/laporan-{$i}.pdf",
                'status' => $isTarget ? 'submitted' : 'approved',
                'created_at' => now()->subDays(12 - $i),
                'updated_at' => now()->subDays(12 - $i),
            ]);
        }

        $this->actingAs($dosen);

        // Halaman utama /dosen/laporan menampilkan daftar nama mahasiswa terpaginasi, bukan isi/form laporan langsung
        $this->get(route('dosen.reports.index'))
            ->assertOk()
            ->assertSee('Daftar Mahasiswa Pengunggah Laporan')
            ->assertSee('Mahasiswa Laporan 12')
            ->assertSee('Detail Laporan')
            ->assertSee('Menampilkan 1–10 dari 12 mahasiswa')
            ->assertSee('Halaman 1 dari 2')
            ->assertDontSee('Unduh Berkas Laporan')
            ->assertDontSee('Simpan Tinjauan Laporan');

        // Filter nama mahasiswa & status bekerja pada daftar mahasiswa
        $this->get(route('dosen.reports.index', ['q' => 'Mahasiswa Laporan 03']))
            ->assertOk()
            ->assertSee('Mahasiswa Laporan 03')
            ->assertDontSee('Mahasiswa Laporan 12');

        $this->get(route('dosen.reports.index', ['status' => 'submitted']))
            ->assertOk()
            ->assertSee('Mahasiswa Laporan 12')
            ->assertDontSee('Mahasiswa Laporan 01');

        // Membuka detail laporan milik mahasiswa tertentu menampilkan berkas dan form tinjauan
        $this->get(route('dosen.reports.index', ['student_id' => $targetInternshipId]))
            ->assertOk()
            ->assertSee('Mahasiswa Laporan 12')
            ->assertSee('Laporan Khusus Prioritas')
            ->assertSee('Unduh Berkas Laporan')
            ->assertSee('Simpan Tinjauan Laporan');
    }

    public function test_sidang_index_displays_paginated_student_list_first_before_detail_and_rubric(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();

        $companyId = DB::table('companies')->insertGetId([
            'name' => 'PT Sinar Inovasi',
            'address' => 'Jl. ZA Pagar Alam No. 9',
            'city' => 'Bandar Lampung',
            'contact_person' => 'Bima',
            'phone' => '0721-888999',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $targetInternshipId = null;

        for ($i = 1; $i <= 12; $i++) {
            $studentUser = User::create([
                'name' => sprintf('Peserta Sidang %02d', $i),
                'email' => "peserta-sidang-{$i}@simpul.test",
                'password' => 'password123',
                'role' => 'student',
            ]);

            $studentId = DB::table('students')->insertGetId([
                'user_id' => $studentUser->id,
                'npm' => sprintf('2417053%03d', $i),
                'major' => 'S1 Ilmu Komputer',
                'phone' => '0813000000',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $internshipId = DB::table('internships')->insertGetId([
                'student_id' => $studentId,
                'company_id' => $companyId,
                'supervisor_id' => $supervisorId,
                'group_id' => null,
                'type' => 'individual',
                'title' => "Judul Sidang {$i}",
                'start_date' => now()->subMonths(3)->format('Y-m-d'),
                'end_date' => now()->subDays(5)->format('Y-m-d'),
                'status' => 'in_progress',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $isTarget = $i === 12;
            if ($isTarget) {
                $targetInternshipId = $internshipId;
            }

            DB::table('sidang_kps')->insert([
                'internship_id' => $internshipId,
                'sidang_date' => $isTarget ? now()->addDays(2)->format('Y-m-d H:i:s') : null,
                'room' => $isTarget ? 'Ruang Seminar A' : null,
                'status' => $isTarget ? 'scheduled' : 'submitted',
                'grade' => null,
                'notes' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($dosen);

        // Halaman utama /dosen/sidang menampilkan daftar mahasiswa terpaginasi tanpa form nilai & pedoman yang menumpuk
        $this->get(route('dosen.sidang.index'))
            ->assertOk()
            ->assertSee('Daftar Mahasiswa Sidang KP')
            ->assertSee('Peserta Sidang 12')
            ->assertSee('Detail &amp; Nilai', false)
            ->assertSee('Menampilkan 1–10 dari 12 mahasiswa')
            ->assertSee('Halaman 1 dari 2')
            ->assertDontSee('Pedoman Penilaian Sidang KP')
            ->assertDontSee('Input / Pembaruan Nilai Sidang Kuliah Praktik');

        // Filter status & pencarian pada daftar sidang
        $this->get(route('dosen.sidang.index', ['status' => 'scheduled']))
            ->assertOk()
            ->assertSee('Peserta Sidang 12')
            ->assertDontSee('Peserta Sidang 01');

        $this->get(route('dosen.sidang.index', ['q' => 'Peserta Sidang 04']))
            ->assertOk()
            ->assertSee('Peserta Sidang 04')
            ->assertDontSee('Peserta Sidang 12');

        // Membuka detail mahasiswa menampilkan jadwal, pedoman nilai ringkas, dan form penilaian
        $this->get(route('dosen.sidang.index', ['student_id' => $targetInternshipId]))
            ->assertOk()
            ->assertSee('Peserta Sidang 12')
            ->assertSee('Ruang Seminar A')
            ->assertSee('Pedoman Penilaian Sidang KP')
            ->assertSee('Input / Pembaruan Nilai Sidang Kuliah Praktik')
            ->assertSee('Simpan Nilai &amp; Selesaikan Sidang', false);
    }

    public function test_dosen_can_use_pencil_avatar_crop_and_delete_endpoints(): void
    {
        Storage::fake('public');
        [$dosen] = $this->createDosenUser();

        $this->actingAs($dosen)
            ->get(route('dosen.profile.index'))
            ->assertOk()
            ->assertSee('id="simpulAvatarPencilBtn"', false)
            ->assertSee('id="simpulAvatarCropModal"', false)
            ->assertSee('id="simpulZoomSlider"', false)
            ->assertSee('id="simpulAvatarConfirmModal"', false);

        $file = UploadedFile::fake()->image('crop-dosen.jpg', 300, 300);

        $this->post(route('dosen.profile.avatar'), [
            'avatar' => $file,
        ])->assertRedirect();

        $avatarPath = $dosen->fresh()->avatar_path;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        $this->get(route('dosen.profile.index'))
            ->assertOk()
            ->assertSee('Ganti / Upload Foto Baru')
            ->assertDontSee('Sesuaikan Crop Foto')
            ->assertSee('Hapus Foto Profil');

        $this->delete(route('dosen.profile.avatar.destroy'))
            ->assertRedirect();

        $this->assertNull($dosen->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($avatarPath);
    }

    public function test_bimbingan_list_focuses_on_company_without_title_and_classifies_three_kp_stages(): void
    {
        [$dosen, $supervisorId] = $this->createDosenUser();

        $companyId = DB::table('companies')->insertGetId([
            'name' => 'PT Klasifikasi KP',
            'address' => 'Jl. Ahmad Yani No. 5',
            'city' => 'Bandar Lampung',
            'contact_person' => 'Santi',
            'phone' => '0721-900100',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. Mengajukan KP (approved, belum berjalan)
        $uApply = User::create(['name' => 'Mhs Mengajukan', 'email' => 'apply@simpul.test', 'password' => 'password123', 'role' => 'student']);
        $sApply = DB::table('students')->insertGetId(['user_id' => $uApply->id, 'npm' => '2417054001', 'major' => 'S1 Ilmu Komputer', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('internships')->insert([
            'student_id' => $sApply,
            'company_id' => $companyId,
            'supervisor_id' => $supervisorId,
            'type' => 'individual',
            'title' => 'Judul Rahasia Pengajuan',
            'start_date' => now()->addDays(5)->format('Y-m-d'),
            'end_date' => now()->addMonths(2)->format('Y-m-d'),
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Sedang Berjalan (in_progress, masih dalam masa KP)
        $uActive = User::create(['name' => 'Mhs Berjalan', 'email' => 'active@simpul.test', 'password' => 'password123', 'role' => 'student']);
        $sActive = DB::table('students')->insertGetId(['user_id' => $uActive->id, 'npm' => '2417054002', 'major' => 'S1 Ilmu Komputer', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('internships')->insert([
            'student_id' => $sActive,
            'company_id' => $companyId,
            'supervisor_id' => $supervisorId,
            'type' => 'individual',
            'title' => 'Judul Rahasia Berjalan',
            'start_date' => now()->subDays(15)->format('Y-m-d'),
            'end_date' => now()->addDays(45)->format('Y-m-d'),
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Selesai Pelaksanaan KP (end_date lewat, fokus laporan & sidang)
        $uPost = User::create(['name' => 'Mhs Pasca KP', 'email' => 'postkp@simpul.test', 'password' => 'password123', 'role' => 'student']);
        $sPost = DB::table('students')->insertGetId(['user_id' => $uPost->id, 'npm' => '2417054003', 'major' => 'S1 Ilmu Komputer', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('internships')->insert([
            'student_id' => $sPost,
            'company_id' => $companyId,
            'supervisor_id' => $supervisorId,
            'type' => 'individual',
            'title' => 'Judul Rahasia Pasca KP',
            'start_date' => now()->subMonths(3)->format('Y-m-d'),
            'end_date' => now()->subDays(3)->format('Y-m-d'),
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosen);

        // Kolom fokus Perusahaan saja (tanpa "& Judul" & tanpa teks judul)
        $this->get(route('dosen.students.index'))
            ->assertOk()
            ->assertSee('<th>Perusahaan</th>', false)
            ->assertDontSee('Perusahaan &amp; Judul', false)
            ->assertDontSee('Judul Rahasia Pengajuan')
            ->assertDontSee('Judul Rahasia Berjalan')
            ->assertDontSee('Judul Rahasia Pasca KP')
            ->assertSee('PT Klasifikasi KP')
            ->assertSee('Mengajukan KP')
            ->assertSee('Sedang Berjalan')
            ->assertSee('Selesai');

        $this->get(route('dosen.students.index', ['status' => 'applying']))
            ->assertOk()
            ->assertSee('Mhs Mengajukan')
            ->assertDontSee('Mhs Berjalan')
            ->assertDontSee('Mhs Pasca KP');

        $this->get(route('dosen.students.index', ['status' => 'in_progress']))
            ->assertOk()
            ->assertSee('Mhs Berjalan')
            ->assertDontSee('Mhs Mengajukan')
            ->assertDontSee('Mhs Pasca KP');

        $this->get(route('dosen.students.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Mhs Pasca KP')
            ->assertDontSee('Mhs Mengajukan')
            ->assertDontSee('Mhs Berjalan');
    }
}
