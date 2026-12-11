<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use App\Support\ApplicationCode;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_sidebar_destinations_render_their_workflow_pages(): void
    {
        $this->actingAs($this->createUser('admin'));

        $pages = [
            'admin.dashboard' => 'Ringkasan Data',
            'admin.pengguna.index' => 'Data Mahasiswa & Dosen',
            'admin.companies.index' => 'Tambah perusahaan',
            'admin.applications.index' => 'Verifikasi Pengajuan',
            'admin.groups.index' => 'Tetapkan dosen pembimbing',
            'admin.monitoring.index' => 'Monitoring KP',
            'admin.sidang.index' => 'Sidang KP',
            'admin.experiences.index' => 'Validasi Pengalaman',
        ];

        foreach ($pages as $route => $content) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee($content)
                ->assertSee('id="sessionTimeoutModal"', false)
                ->assertSee('data-unread-notification-link', false)
                ->assertSee('js/unread-notifications.js', false);
        }
    }

    public function test_admin_dashboard_and_workflow_pages_render_without_breadcrumbs(): void
    {
        $this->actingAs($this->createUser('admin'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Data')
            ->assertDontSee('Dashboard Admin Jurusan')
            ->assertDontSee('class="breadcrumb"', false)
            ->assertDontSee('SIMPUL / Dashboard Admin');

        $this->get(route('admin.companies.index'))
            ->assertOk()
            ->assertSee('Data Perusahaan')
            ->assertSee('<div class="workflow-page-header workflow-page-header-inline">', false)
            ->assertDontSee('class="breadcrumb"', false)
            ->assertDontSee('SIMPUL / Admin / Data Perusahaan');
    }

    public function test_admin_applications_header_aligns_title_with_icon_only_back_button(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee('<div class="workflow-page-header workflow-page-header-inline">', false)
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('class="workflow-back-button"', false)
            ->assertSee('aria-label="Kembali ke Dashboard"', false)
            ->assertSee('<iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>', false)
            ->assertDontSee('← Dashboard')
            ->assertSee('<h1>Verifikasi Pengajuan</h1>', false);
    }

    public function test_admin_groups_header_aligns_title_with_icon_only_back_button(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.groups.index'))
            ->assertOk()
            ->assertSee('<div class="workflow-page-header workflow-page-header-inline">', false)
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('class="workflow-back-button"', false)
            ->assertSee('aria-label="Kembali ke Dashboard"', false);
    }

    public function test_admin_monitoring_sidang_and_experiences_headers_align_with_back_button(): void
    {
        $this->actingAs($this->createUser('admin'));

        foreach ([
            'admin.monitoring.index',
            'admin.sidang.index',
            'admin.experiences.index',
        ] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('<div class="workflow-page-header workflow-page-header-inline">', false)
                ->assertSee('class="workflow-back-button"', false);
        }
    }

    public function test_admin_header_matches_student_brand_and_profile_layout(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Portal Admin · Universitas Lampung')
            ->assertSee('id="adminSidebarToggle"', false)
            ->assertSee('aria-label="Buka Menu Navigasi"', false)
            ->assertSee('id="adminSidebar"', false)
            ->assertSee('id="adminSidebarBackdrop"', false)
            ->assertSee('href="'.route('admin.notifications.index').'"', false)
            ->assertSee('<iconify-icon icon="lucide:bell" width="20" height="20" aria-hidden="true"></iconify-icon>', false)
            ->assertSee('<div class="header-avatar">'.strtoupper(substr($admin->name, 0, 1)).'</div>', false)
            ->assertSee('class="header-profile"', false)
            ->assertDontSee('class="sidebar-profile"', false)
            ->assertSee($admin->name)
            ->assertSee('Admin Jurusan')
            ->assertDontSee('dashboardSearch')
            ->assertDontSee('Cari mahasiswa, perusahaan, atau pengajuan');
    }

    public function test_admin_notification_center_shows_owned_notifications_and_unread_count(): void
    {
        $admin = $this->createUser('admin');
        $notification = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Pengajuan KP Baru',
            'message' => 'Mahasiswa mengajukan permohonan KP.',
            'is_read' => false,
        ]);
        DB::table('notifications')
            ->where('id', $notification->id)
            ->update(['created_at' => '2026-11-26 05:24:00']);
        Notification::create([
            'user_id' => $this->createUser('admin')->id,
            'title' => 'Notifikasi Milik Admin Lain',
            'message' => 'Konten privat.',
            'is_read' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('Pusat Notifikasi &amp; Pemberitahuan', false)
            ->assertSee('Pengajuan KP Baru')
            ->assertSee('Mahasiswa mengajukan permohonan KP.')
            ->assertSee('26 Nov 2026, 12:24 WIB')
            ->assertSee('notification-tab-count is-unread', false)
            ->assertDontSee('Notifikasi Milik Admin Lain')
            ->assertSee('class="header-icon admin-notification-btn is-active"', false)
            ->assertSee('notification-read-all', false);
    }

    public function test_admin_notifications_header_aligns_title_with_icon_only_back_button(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('<div class="workflow-page-header workflow-page-header-inline notification-heading">', false)
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('class="workflow-back-button"', false)
            ->assertSee('<iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>', false)
            ->assertDontSee('notification-breadcrumb')
            ->assertSee('<h1 class="notification-title">Pusat Notifikasi &amp; Pemberitahuan</h1>', false);
    }

    public function test_admin_can_filter_notifications_and_mark_all_as_read(): void
    {
        $admin = $this->createUser('admin');
        Notification::create([
            'user_id' => $admin->id,
            'title' => 'Notifikasi Belum Dibaca',
            'message' => 'Pengajuan baru.',
            'is_read' => false,
        ]);
        Notification::create([
            'user_id' => $admin->id,
            'title' => 'Notifikasi Sudah Dibaca',
            'message' => 'Pengajuan sebelumnya.',
            'is_read' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('Notifikasi Belum Dibaca')
            ->assertDontSee('Notifikasi Sudah Dibaca');

        $this->post(route('admin.notifications.read-all'))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title' => 'Notifikasi Belum Dibaca',
            'is_read' => true,
        ]);
    }

    public function test_admin_can_mark_owned_notification_as_read_and_delete_it(): void
    {
        $admin = $this->createUser('admin');
        $notification = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Pengajuan KP Baru',
            'message' => 'Mahasiswa mengajukan permohonan KP.',
            'is_read' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.notifications.read', $notification))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'is_read' => true,
        ]);

        $this->delete(route('admin.notifications.destroy', $notification))
            ->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    public function test_admin_cannot_access_another_users_notification(): void
    {
        $admin = $this->createUser('admin');
        $otherUser = $this->createUser('admin');
        $notification = Notification::create([
            'user_id' => $otherUser->id,
            'title' => 'Notifikasi Pribadi',
            'message' => 'Tidak boleh diakses admin lain.',
            'is_read' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.notifications.read', $notification))
            ->assertNotFound();

        $this->delete(route('admin.notifications.destroy', $notification))
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $otherUser->id,
            'is_read' => false,
        ]);
    }

    public function test_student_cannot_access_admin_notification_center(): void
    {
        $this->actingAs($this->createUser('student'))
            ->get(route('admin.notifications.index'))
            ->assertForbidden();
    }

    public function test_admin_guide_is_removed_from_the_dashboard_content(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('<section class="panel admin-guide">', false)
            ->assertDontSee('Panduan Admin')
            ->assertSee('Status KP')
            ->assertSee('Sidang KP')
            ->assertDontSee('<div class="sidebar-note">', false);
    }

    public function test_admin_dashboard_does_not_render_pending_action_section(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('id="perlu-tindakan"', false)
            ->assertDontSee('Perlu Tindakan')
            ->assertDontSee('Belum ada pengajuan')
            ->assertSee('Menunggu Verifikasi');
    }

    public function test_admin_service_cards_section_is_removed_from_the_dashboard(): void
    {
        $student = $this->createStudent('2417051090');
        $companyId = $this->createCompany();
        $this->createInternship($student, $companyId, 'in_progress');

        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('<section class="service-section">', false)
            ->assertDontSee('id="adminServiceTrack"', false)
            ->assertDontSee('Kelola Layanan')
            ->assertSee('Tren Aktivitas Logbook (6 Bulan)')
            ->assertSee('Sebaran KP per Instansi')
            ->assertSee('class="company-column-chart-svg"', false)
            ->assertSee('Instansi Terisi');
    }

    public function test_admin_welcome_banner_does_not_render_the_review_button(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<section class="welcome-banner">', false)
            ->assertSee('Selamat datang <span>'.$admin->name.'!</span>', false)
            ->assertDontSee('ADMIN JURUSAN · UNIVERSITAS LAMPUNG')
            ->assertDontSee('class="period-badge"', false)
            ->assertDontSee('Tinjau Pengajuan');
    }

    public function test_admin_company_sections_use_the_company_group_icon(): void
    {
        $response = $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'icon="uix-sharp:company-group"'));
    }

    public function test_admin_verification_sections_use_the_receipt_verification_icon(): void
    {
        $response = $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Verifikasi Pengajuan')
            ->assertSee('Menunggu Verifikasi');

        $this->assertSame(2, substr_count($response->getContent(), 'icon="carbon:receipt-verification"'));
    }

    public function test_admin_group_menu_uses_the_users_three_icon(): void
    {
        $response = $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kelompok & Pembimbing');

        $this->assertSame(1, substr_count($response->getContent(), 'icon="uix-sharp:users-three"'));
    }

    public function test_admin_sidang_menu_uses_the_calendar_clock_icon(): void
    {
        $response = $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Sidang KP')
            ->assertDontSee('<h2>Sidang KP</h2>', false);

        $this->assertSame(1, substr_count($response->getContent(), 'icon="lucide:calendar-clock"'));
    }

    public function test_admin_monitoring_menu_uses_the_heart_rate_monitor_icon(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(
                '<iconify-icon icon="tabler:heart-rate-monitor" width="18" height="18" aria-hidden="true"></iconify-icon>',
                false
            )
            ->assertSee('Monitoring KP');
    }

    public function test_admin_experience_validation_menu_uses_the_list_check_icon(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(
                '<iconify-icon icon="tabler:list-check" width="18" height="18" aria-hidden="true"></iconify-icon>',
                false
            )
            ->assertSee('Validasi Pengalaman');
    }

    public function test_admin_student_and_supervisor_menu_uses_the_document_search_icon(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(
                '<iconify-icon icon="icon-park-outline:doc-search-two" width="18" height="18" aria-hidden="true"></iconify-icon>',
                false
            )
            ->assertSee('Data Mahasiswa & Dosen');
    }

    public function test_admin_supervisor_summary_uses_the_classroom_icon(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(
                '<iconify-icon icon="uix-sharp:classroom" width="24" height="24" aria-hidden="true"></iconify-icon>',
                false
            )
            ->assertSee('Dosen Pembimbing');
    }

    public function test_admin_student_summary_uses_the_graduation_cap_icon(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(
                '<iconify-icon icon="lucide:graduation-cap" width="24" height="24" aria-hidden="true"></iconify-icon>',
                false
            )
            ->assertSee('Mahasiswa');
    }

    public function test_admin_logout_form_is_in_the_sidebar_instead_of_the_topbar(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<div class="sidebar-footer">', false)
            ->assertDontSee('id="profil"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('class="sidebar-logout-form"', false)
            ->assertSee('id="adminLogoutModal"', false)
            ->assertSee('Konfirmasi Keluar Akun')
            ->assertSee('Anda harus login kembali untuk mengakses portal admin.')
            ->assertDontSee('return confirm(', false)
            ->assertSee('<button type="submit" class="sidebar-logout-btn">', false)
            ->assertSee('class="header-icon admin-notification-btn"', false)
            ->assertDontSee('<button type="submit" class="btn btn-outline">Logout</button>', false);
    }

    public function test_student_cannot_open_admin_workflow_pages(): void
    {
        $this->actingAs($this->createUser('student'))
            ->get(route('admin.applications.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_and_update_a_company(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        $this->post(route('admin.companies.store'), [
            'name' => 'PT Contoh',
            'address' => 'Jl. Merdeka No. 1',
            'description' => 'Perusahaan bidang teknologi.',
            'city' => 'Bandar Lampung',
            'contact_person' => 'Ayu',
            'phone' => '08123456789',
        ])->assertRedirect(route('admin.companies.index'));

        $companyId = DB::table('companies')->where('name', 'PT Contoh')->value('id');
        $this->assertNotNull($companyId);

        $this->put(route('admin.companies.update', $companyId), [
            'name' => 'PT Contoh Baru',
            'address' => 'Jl. Diponegoro No. 2',
            'description' => 'Perusahaan teknologi dan konsultasi.',
            'city' => 'Metro',
            'contact_person' => 'Dina',
            'phone' => '08111111111',
        ])->assertRedirect(route('admin.companies.index'));

        $this->assertDatabaseHas('companies', [
            'id' => $companyId,
            'name' => 'PT Contoh Baru',
            'city' => 'Metro',
            'description' => 'Perusahaan teknologi dan konsultasi.',
        ]);

        $this->get(route('admin.companies.index'))
            ->assertOk()
            ->assertSee('PT Contoh Baru');
    }

    public function test_company_edit_link_opens_a_page_with_all_company_details(): void
    {
        $this->actingAs($this->createUser('admin'));
        $companyId = DB::table('companies')->insertGetId([
            'name' => 'PT Contoh Lengkap',
            'address' => 'Jl. Merdeka No. 1',
            'description' => 'Mitra praktik bidang teknologi.',
            'city' => 'Bandar Lampung',
            'contact_person' => 'Ayu',
            'phone' => '08123456789',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $studentId = $this->createStudent('2417051099');
        $this->createInternship($studentId, $companyId);

        $this->get(route('admin.companies.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.companies.edit', $companyId).'"', false)
            ->assertSee('aria-label="Edit perusahaan PT Contoh Lengkap"', false)
            ->assertSee('icon="lucide:pencil"', false)
            ->assertSee('href="'.route('admin.companies.show', $companyId).'"', false)
            ->assertSee('aria-label="Lihat detail perusahaan PT Contoh Lengkap"', false)
            ->assertSee('icon="lucide:eye"', false)
            ->assertDontSee('<details class="workflow-card">', false);

        $this->get(route('admin.companies.edit', $companyId))
            ->assertOk()
            ->assertSee('<h1>Edit Data Perusahaan</h1>', false)
            ->assertSee('value="PT Contoh Lengkap"', false)
            ->assertSee('value="Bandar Lampung"', false)
            ->assertSee('Jl. Merdeka No. 1')
            ->assertSee('Mitra praktik bidang teknologi.')
            ->assertSee('value="Ayu"', false)
            ->assertSee('value="08123456789"', false)
            ->assertSee('1 pengajuan KP');
    }

    public function test_admin_can_search_companies_by_name_or_city(): void
    {
        $this->actingAs($this->createUser('admin'));
        $companyByName = $this->createCompany();
        $companyByCity = $this->createCompany();
        DB::table('companies')->where('id', $companyByName)->update([
            'name' => 'PT Cahaya Andalas',
            'city' => 'Bandar Lampung',
        ]);
        DB::table('companies')->where('id', $companyByCity)->update([
            'name' => 'CV Maju Jaya',
            'city' => 'Surabaya',
        ]);

        $this->get(route('admin.companies.index', ['search' => 'cAhAyA']))
            ->assertOk()
            ->assertSee('name="search"', false)
            ->assertSee('PT Cahaya Andalas')
            ->assertDontSee('CV Maju Jaya');

        $this->get(route('admin.companies.index', ['search' => 'SURABAYA']))
            ->assertOk()
            ->assertSee('CV Maju Jaya')
            ->assertDontSee('PT Cahaya Andalas');
    }

    public function test_company_detail_page_shows_company_and_group_applications(): void
    {
        $this->actingAs($this->createUser('admin'));
        $companyId = $this->createCompany();
        DB::table('companies')->where('id', $companyId)->update([
            'description' => 'Mitra untuk praktik pengembangan perangkat lunak.',
        ]);

        $leaderId = $this->createStudent('2417051098');
        $memberId = $this->createStudent('2417051097');
        $leaderUserId = DB::table('students')->where('id', $leaderId)->value('user_id');
        $memberUserId = DB::table('students')->where('id', $memberId)->value('user_id');
        DB::table('users')->where('id', $leaderUserId)->update([
            'name' => 'Ketua Kelompok Contoh',
            'email' => 'ketua.contoh@simpul.test',
        ]);
        DB::table('users')->where('id', $memberUserId)->update([
            'name' => 'Anggota Kelompok Contoh',
            'email' => 'anggota.contoh@simpul.test',
        ]);
        DB::table('students')->where('id', $memberId)->update([
            'faculty' => 'FMIPA',
            'phone' => '081234560001',
        ]);

        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => 'Nama Grup Rahasia',
            'leader_id' => $leaderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            [
                'group_id' => $groupId,
                'student_id' => $leaderId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'group_id' => $groupId,
                'student_id' => $memberId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $groupInternshipId = $this->createInternship($leaderId, $companyId);
        DB::table('internships')->where('id', $groupInternshipId)->update([
            'group_id' => $groupId,
            'type' => 'group',
            'title' => 'Pengembangan Aplikasi Kelompok',
            'status' => 'rejected',
            'admin_note' => 'Konfirmasi tidak diterima oleh instansi / Pengajuan dibatalkan oleh mahasiswa.',
        ]);
        $memberGroupInternshipId = $this->createInternship($memberId, $companyId);
        DB::table('internships')->where('id', $memberGroupInternshipId)->update([
            'group_id' => $groupId,
            'type' => 'group',
            'title' => 'Judul Duplikat Anggota Kelompok',
        ]);

        $individualStudentId = $this->createStudent('2417051096');
        $individualUserId = DB::table('students')->where('id', $individualStudentId)->value('user_id');
        DB::table('users')->where('id', $individualUserId)->update([
            'name' => 'Mahasiswa Individu Contoh',
            'email' => 'individu.contoh@simpul.test',
        ]);
        DB::table('students')->where('id', $individualStudentId)->update([
            'faculty' => 'FMIPA',
            'phone' => '081234560002',
        ]);
        $individualInternshipId = $this->createInternship($individualStudentId, $companyId);
        DB::table('internships')->where('id', $individualInternshipId)->update([
            'title' => 'Pengajuan Individu',
        ]);

        $expectedGroupCode = ApplicationCode::format($groupInternshipId);
        $expectedIndividualCode = ApplicationCode::format($individualInternshipId);

        $this->get(route('admin.companies.show', $companyId))
            ->assertOk()
            ->assertSee('PT SIMPUL')
            ->assertSee('Jl. Pendidikan')
            ->assertSee('Mitra untuk praktik pengembangan perangkat lunak.')
            ->assertSee('Bandar Lampung')
            ->assertSee('2 pengajuan KP')
            ->assertSee('ID Pengajuan: '.$expectedGroupCode)
            ->assertSee('ID Pengajuan: '.$expectedIndividualCode)
            ->assertDontSee('Nama Grup Rahasia')
            ->assertSee('Ketua: Ketua Kelompok Contoh (2417051098)')
            ->assertSee('Identitas Anggota Kelompok')
            ->assertSee('Anggota Kelompok Contoh')
            ->assertSee('2417051097')
            ->assertSee('anggota.contoh@simpul.test')
            ->assertSee('081234560001')
            ->assertSee('Pengembangan Aplikasi Kelompok')
            ->assertSee('Pengajuan Ditolak')
            ->assertDontSee('Perlu perbaikan')
            ->assertDontSee('Judul Duplikat Anggota Kelompok')
            ->assertSee('Mahasiswa Individu Contoh')
            ->assertSee('Identitas Mahasiswa')
            ->assertSee('individu.contoh@simpul.test')
            ->assertSee('081234560002')
            ->assertSee('Pengajuan Individu')
            ->assertSee('Menunggu verifikasi')
            ->assertDontSee('Edit data perusahaan');
    }

    public function test_company_detail_translates_letter_issued_status_for_admins(): void
    {
        $this->actingAs($this->createUser('admin'));
        $studentId = $this->createStudent('2417051099');
        $companyId = $this->createCompany();
        $this->createInternship($studentId, $companyId, 'letter_issued');

        $this->get(route('admin.companies.show', $companyId))
            ->assertOk()
            ->assertSee('Surat Rekomendasi Terbit');
    }

    public function test_admin_can_reject_a_pending_application_with_a_reason(): void
    {
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051001');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId);

        $this->post(route('admin.applications.review', $internshipId), [
            'decision' => 'rejected',
            'admin_note' => 'Mohon lengkapi surat pengantar.',
        ])->assertRedirect(route('admin.applications.index'));

        $studentUserId = DB::table('students')->where('id', $student)->value('user_id');
        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'rejected',
            'admin_note' => 'Mohon lengkapi surat pengantar.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $studentUserId,
            'title' => 'Pengajuan KP Tidak Disetujui',
            'is_read' => false,
        ]);

        $this->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee('Mohon lengkapi surat pengantar.');
    }

    public function test_admin_can_change_a_letter_issued_application_to_rejected_and_back(): void
    {
        Storage::fake('public');

        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051013');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'letter_issued');

        $this->post(route('admin.applications.review', $internshipId), [
            'decision' => 'rejected',
            'admin_note' => 'KRS harus ditandatangani Dosen PA.',
        ])->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'rejected',
            'admin_note' => 'KRS harus ditandatangani Dosen PA.',
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $student,
            'status' => 'belum_kp',
        ]);

        $this->post(route('admin.applications.review', $internshipId), [
            'decision' => 'letter_issued',
            'recommendation_letter_file' => UploadedFile::fake()->create('surat-rekomendasi.pdf', 180, 'application/pdf'),
        ])->assertRedirect(route('admin.applications.index'));

        $studentUserId = DB::table('students')->where('id', $student)->value('user_id');
        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'letter_issued',
            'admin_note' => null,
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $student,
            'status' => 'belum_kp',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $studentUserId,
            'title' => 'Berkas Disetujui & Surat Rekomendasi Terbit',
            'is_read' => false,
        ]);
    }

    public function test_admin_cannot_mark_application_issued_without_an_actual_recommendation_file(): void
    {
        Storage::fake('public');

        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051017');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'letter_issued');
        DB::table('internships')->where('id', $internshipId)->update([
            'letter_number' => '008/UN26.17.07/KP/2026',
            'letter_issued_at' => now(),
        ]);
        $studentUserId = DB::table('students')->where('id', $student)->value('user_id');

        $this->from(route('admin.applications.edit', $internshipId))
            ->post(route('admin.applications.review', $internshipId), [
                'decision' => 'letter_issued',
            ])
            ->assertRedirect(route('admin.applications.edit', $internshipId))
            ->assertSessionHasErrors([
                'recommendation_letter_file' => 'Unggah file surat rekomendasi sebelum menyetujui pengajuan.',
            ]);

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'letter_issued',
            'recommendation_letter_path' => null,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $studentUserId,
            'title' => 'Berkas Disetujui & Surat Rekomendasi Terbit',
        ]);
    }

    public function test_admin_approval_is_rejected_when_the_company_quota_is_full(): void
    {
        Storage::fake('public');

        $this->actingAs($this->createUser('admin'));
        $companyId = $this->createCompany();
        $student = $this->createStudent('2417051020');
        $internshipId = $this->createInternship($student, $companyId);

        foreach (['2417051021', '2417051022', '2417051023'] as $npm) {
            $acceptedStudent = $this->createStudent($npm);
            $acceptedInternshipId = $this->createInternship($acceptedStudent, $companyId, 'approved');
            DB::table('internships')
                ->where('id', $acceptedInternshipId)
                ->update([
                    'academic_year' => '2026/2027',
                    'kp_period' => 1,
                ]);
        }

        $studentUserId = DB::table('students')->where('id', $student)->value('user_id');
        $this->from(route('admin.applications.index'))
            ->post(route('admin.applications.review', $internshipId), [
                'decision' => 'letter_issued',
                'recommendation_letter_file' => UploadedFile::fake()->create('surat-rekomendasi.pdf', 180, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.applications.index'))
            ->assertSessionHas('error', 'Kuota instansi pada periode pengajuan ini sudah penuh.');

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $student,
            'status' => 'belum_kp',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $studentUserId,
            'title' => 'Berkas Disetujui & Surat Rekomendasi Terbit',
        ]);
    }

    public function test_admin_approval_updates_and_notifies_every_group_member(): void
    {
        Storage::fake('public');

        $this->actingAs($this->createUser('admin'));
        $leaderId = $this->createStudent('2417051024');
        $memberId = $this->createStudent('2417051025');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($leaderId, $companyId);
        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => null,
            'leader_id' => $leaderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            [
                'group_id' => $groupId,
                'student_id' => $leaderId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'group_id' => $groupId,
                'student_id' => $memberId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('internships')
            ->where('id', $internshipId)
            ->update([
                'group_id' => $groupId,
                'type' => 'group',
            ]);

        $this->post(route('admin.applications.review', $internshipId), [
            'decision' => 'letter_issued',
            'recommendation_letter_file' => UploadedFile::fake()->create('surat-rekomendasi.pdf', 180, 'application/pdf'),
        ])->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'letter_issued',
        ]);
        foreach ([$leaderId, $memberId] as $studentId) {
            $this->assertDatabaseHas('students', [
                'id' => $studentId,
                'status' => 'belum_kp',
            ]);
            $this->assertDatabaseHas('notifications', [
                'user_id' => DB::table('students')->where('id', $studentId)->value('user_id'),
                'title' => 'Berkas Disetujui & Surat Rekomendasi Terbit',
                'is_read' => false,
            ]);
        }
    }

    public function test_admin_cannot_approve_a_group_when_individuals_already_occupy_the_company_quota(): void
    {
        Storage::fake('public');

        $this->actingAs($this->createUser('admin'));
        $companyId = $this->createCompany();
        $leaderId = $this->createStudent('2417051028');
        $internshipId = $this->createInternship($leaderId, $companyId);
        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => null,
            'leader_id' => $leaderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            'group_id' => $groupId,
            'student_id' => $leaderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internships')
            ->where('id', $internshipId)
            ->update([
                'group_id' => $groupId,
                'type' => 'group',
            ]);

        $acceptedStudentId = $this->createStudent('2417051029');
        $acceptedInternshipId = $this->createInternship($acceptedStudentId, $companyId, 'approved');
        DB::table('internships')
            ->where('id', $acceptedInternshipId)
            ->update([
                'academic_year' => '2026/2027',
                'kp_period' => 1,
            ]);

        $this->from(route('admin.applications.index'))
            ->post(route('admin.applications.review', $internshipId), [
                'decision' => 'letter_issued',
                'recommendation_letter_file' => UploadedFile::fake()->create('surat-rekomendasi.pdf', 180, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.applications.index'))
            ->assertSessionHas('error', 'Kuota instansi pada periode pengajuan ini sudah penuh.');

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'pending',
        ]);
    }

    public function test_application_table_uses_details_links_instead_of_decision_actions(): void
    {
        $this->actingAs($this->createUser('admin'));
        $companyId = $this->createCompany();
        $pendingStudent = $this->createStudent('2417051013');
        $letterStudent = $this->createStudent('2417051014');
        $rejectedStudent = $this->createStudent('2417051015');
        $approvedStudent = $this->createStudent('2417051016');
        $pendingInternshipId = $this->createInternship($pendingStudent, $companyId);
        $letterInternshipId = $this->createInternship($letterStudent, $companyId, 'letter_issued');
        $rejectedInternshipId = $this->createInternship($rejectedStudent, $companyId, 'rejected');
        $approvedInternshipId = $this->createInternship($approvedStudent, $companyId, 'approved');

        $this->get(route('admin.applications.index'))
            ->assertOk()
            ->assertDontSee('<th>Disetujui</th>', false)
            ->assertDontSee('<th>Tidak Disetujui</th>', false)
            ->assertSee('<th>Aksi</th>', false)
            ->assertSee('icon="lucide:eye"', false)
            ->assertDontSee('icon="lucide:pencil"', false)
            ->assertDontSee('name="decision"', false)
            ->assertSee('href="'.route('admin.applications.edit', $approvedInternshipId).'"', false)
            ->assertSee('href="'.route('admin.applications.edit', $pendingInternshipId).'"', false)
            ->assertSee('href="'.route('admin.applications.edit', $letterInternshipId).'"', false)
            ->assertSee('href="'.route('admin.applications.edit', $rejectedInternshipId).'"', false)
            ->assertSee('Surat rekomendasi terbit');
    }

    public function test_application_details_page_shows_application_information_and_decision_actions(): void
    {
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051018');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'letter_issued');

        $this->get(route('admin.applications.edit', $internshipId))
            ->assertOk()
            ->assertSee('Detail Pengajuan KP')
            ->assertSee('Praktik Pengembangan Sistem')
            ->assertSee('PT SIMPUL')
            ->assertSee('Email mahasiswa:')
            ->assertSee('Program studi: Informatika')
            ->assertSee('Surat rekomendasi belum diunggah')
            ->assertSee('Catatan / Alasan Penolakan')
            ->assertSee('Batalkan Surat &amp; Tolak Pengajuan', false)
            ->assertSee(route('admin.applications.review', $internshipId));
    }

    public function test_group_application_details_show_the_leader_and_members(): void
    {
        $this->actingAs($this->createUser('admin'));
        $companyId = $this->createCompany();
        $leaderId = $this->createStudent('2417051019');
        $memberId = $this->createStudent('2417051020');
        $leaderUserId = DB::table('students')->where('id', $leaderId)->value('user_id');
        $memberUserId = DB::table('students')->where('id', $memberId)->value('user_id');
        DB::table('users')->where('id', $leaderUserId)->update(['name' => 'Ketua Detail']);
        DB::table('users')->where('id', $memberUserId)->update(['name' => 'Anggota Detail']);

        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => 'Kelompok Detail',
            'leader_id' => $leaderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            ['group_id' => $groupId, 'student_id' => $leaderId, 'created_at' => now(), 'updated_at' => now()],
            ['group_id' => $groupId, 'student_id' => $memberId, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $internshipId = $this->createInternship($leaderId, $companyId);
        DB::table('internships')->where('id', $internshipId)->update([
            'group_id' => $groupId,
            'type' => 'group',
        ]);

        $this->get(route('admin.applications.edit', $internshipId))
            ->assertOk()
            ->assertSee('Anggota Kelompok (2 mahasiswa)')
            ->assertSee('Ketua Detail (2417051019)')
            ->assertSee('· Ketua')
            ->assertSee('Anggota Detail (2417051020)')
            ->assertSee('· Anggota');
    }

    public function test_admin_cannot_change_decision_after_internship_has_been_confirmed_started_or_completed(): void
    {
        $this->actingAs($this->createUser('admin'));
        $companyId = $this->createCompany();

        foreach ([
            ['npm' => '2417051015', 'status' => 'approved'],
            ['npm' => '2417051016', 'status' => 'in_progress'],
            ['npm' => '2417051017', 'status' => 'completed'],
        ] as $application) {
            $studentId = $this->createStudent($application['npm']);
            $internshipId = $this->createInternship($studentId, $companyId, $application['status']);

            $this->from(route('admin.applications.index'))
                ->post(route('admin.applications.review', $internshipId), [
                    'decision' => 'rejected',
                    'admin_note' => 'Tidak dapat mengubah keputusan pada tahap ini.',
                ])
                ->assertRedirect(route('admin.applications.index'))
                ->assertSessionHas('error', 'Keputusan tidak dapat diubah setelah mahasiswa diterima instansi, KP berjalan, atau selesai.');

            $this->assertDatabaseHas('internships', [
                'id' => $internshipId,
                'status' => $application['status'],
            ]);
        }
    }

    public function test_admin_note_is_required_when_rejecting_an_application(): void
    {
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051002');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId);

        $this->from(route('admin.applications.index'))
            ->post(route('admin.applications.review', $internshipId), [
                'decision' => 'rejected',
            ])
            ->assertRedirect(route('admin.applications.index'))
            ->assertSessionHasErrors([
                'admin_note' => 'Catatan wajib diisi saat pengajuan ditolak.',
            ]);

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'pending',
            'admin_note' => null,
        ]);
    }

    public function test_admin_can_assign_a_supervisor_to_student_submitted_group(): void
    {
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051003');
        $groupMember = $this->createStudent('2417051006');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'approved');
        $groupMemberInternshipId = $this->createInternship($groupMember, $companyId, 'approved');
        $supervisor = $this->createUser('supervisor');
        $supervisorId = DB::table('supervisors')->insertGetId([
            'user_id' => $supervisor->id,
            'nip' => '1980010100000001',
            'department' => 'Informatika',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => null,
            'leader_id' => $student,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            [
                'group_id' => $groupId,
                'student_id' => $student,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'group_id' => $groupId,
                'student_id' => $groupMember,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $expectedGroupCode = ApplicationCode::format($internshipId);
        DB::table('internships')
            ->whereIn('id', [$internshipId, $groupMemberInternshipId])
            ->update([
                'group_id' => $groupId,
                'type' => 'group',
                'application_code' => $expectedGroupCode,
                'supervisor_name' => 'Nama Pembimbing Sebelumnya',
            ]);

        $this->get(route('admin.groups.index'))
            ->assertOk()
            ->assertDontSee('Bentuk kelompok KP')
            ->assertDontSee('Buat kelompok')
            ->assertDontSee('Nama kelompok')
            ->assertSee('Tetapkan dosen pembimbing')
            ->assertSee($expectedGroupCode)
            ->assertSee('name="supervisor_id"', false)
            ->assertSee('value="'.$supervisorId.'"', false);

        $this->post(route('admin.groups.assign-supervisor', $internshipId), [
            'supervisor_id' => $supervisorId,
        ])->assertRedirect(route('admin.groups.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'supervisor_id' => $supervisorId,
            'supervisor_name' => null,
        ]);
        $this->assertDatabaseHas('internships', [
            'id' => $groupMemberInternshipId,
            'supervisor_id' => $supervisorId,
            'supervisor_name' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $supervisor->id,
            'title' => 'Penugasan Pembimbing KP',
            'is_read' => false,
        ]);
        foreach ([$student, $groupMember] as $studentId) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => DB::table('students')->where('id', $studentId)->value('user_id'),
                'title' => 'Pembimbing KP Ditetapkan',
                'is_read' => false,
            ]);
        }
        $notificationMessage = DB::table('notifications')
            ->where('user_id', $supervisor->id)
            ->value('message');
        $this->assertStringContainsString($expectedGroupCode, $notificationMessage);
        $this->assertStringContainsString('Praktik Pengembangan Sistem', $notificationMessage);

        $this->get(route('admin.groups.index'))
            ->assertOk()
            ->assertSee('ID Pengajuan: '.$expectedGroupCode)
            ->assertSee($supervisor->name);
        $this->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee($supervisor->name);
        $this->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertSee('viewBox="0 0 960 235"', false)
            ->assertSee('Praktik Pengembangan Sistem')
            ->assertSee($supervisor->name);
    }

    public function test_admin_monitoring_displays_detailed_logbook_entries_safely(): void
    {
        $admin = $this->createUser('admin');
        $studentId = $this->createStudent('2417051012');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($studentId, $companyId, 'in_progress');

        DB::table('internship_logs')->insert([
            'internship_id' => $internshipId,
            'date' => '2026-12-03',
            'start_time' => '08:30',
            'end_time' => '16:00',
            'activity' => 'Pembersihan data',
            'description' => 'Memeriksa konsistensi data pelanggan.',
            'output' => '<script>alert(1)</script>',
            'obstacle' => 'Format tanggal sumber tidak seragam.',
            'solution' => 'Menormalisasi tanggal ke format ISO.',
            'documentation_url' => 'https://example.test/bukti',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertSee('Lihat rincian kegiatan')
            ->assertSee('href="'.route('admin.monitoring.logbook', $internshipId).'"', false)
            ->assertDontSee('Format tanggal sumber tidak seragam.');

        $this->get(route('admin.monitoring.logbook', $internshipId))
            ->assertOk()
            ->assertSee('Kembali ke Monitoring KP')
            ->assertSee('Pembersihan data')
            ->assertSee('08.30–16.00 WIB')
            ->assertSee('Format tanggal sumber tidak seragam.')
            ->assertSee('Menormalisasi tanggal ke format ISO.')
            ->assertSee('Buka tautan dokumentasi')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_admin_can_update_status_from_monitoring(): void
    {
        $admin = $this->createUser('admin');
        $studentId = $this->createStudent('2417051013');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($studentId, $companyId, 'approved');

        $this->actingAs($admin)
            ->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertSee(route('admin.monitoring.status.edit', $internshipId), false)
            ->assertSee('aria-label="Ubah status KP', false);

        $this->get(route('admin.monitoring.status.edit', $internshipId))
            ->assertOk()
            ->assertSee('Ubah Status KP')
            ->assertSee('Sedang berjalan')
            ->assertSee('Status Selesai bersifat final');

        $this->patch(route('admin.monitoring.status.update', $internshipId), [
            'status' => 'in_progress',
        ])
            ->assertRedirect(route('admin.monitoring.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'in_progress',
        ]);
    }

    public function test_admin_can_open_an_internship_report_from_monitoring(): void
    {
        Storage::fake('public');

        $admin = $this->createUser('admin');
        $studentId = $this->createStudent('2417051016');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($studentId, $companyId, 'in_progress');
        $filePath = 'reports/laporan-akhir.pdf';

        Storage::disk('public')->put($filePath, "%PDF-1.4\n%%EOF");

        $reportId = DB::table('internship_reports')->insertGetId([
            'internship_id' => $internshipId,
            'title' => 'Laporan Akhir KP',
            'file_path' => $filePath,
            'status' => 'submitted',
            'feedback' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.monitoring.reports', $internshipId).'"', false)
            ->assertSee('1 laporan');

        $this->get(route('admin.monitoring.reports', $internshipId))
            ->assertOk()
            ->assertSee('Laporan Akhir KP')
            ->assertSee('Buka / Unduh laporan')
            ->assertSee(route('admin.monitoring.reports.download', [$internshipId, $reportId]), false);

        $this->get(route('admin.monitoring.reports.download', [$internshipId, $reportId]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $otherStudentId = $this->createStudent('2417051017');
        $otherInternshipId = $this->createInternship($otherStudentId, $companyId, 'in_progress');

        $this->get(route('admin.monitoring.reports.download', [$otherInternshipId, $reportId]))
            ->assertNotFound();
    }

    public function test_admin_sees_an_error_when_a_report_file_is_missing(): void
    {
        Storage::fake('public');

        $admin = $this->createUser('admin');
        $studentId = $this->createStudent('2417051018');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($studentId, $companyId, 'in_progress');
        $reportId = DB::table('internship_reports')->insertGetId([
            'internship_id' => $internshipId,
            'title' => 'Laporan tidak tersedia',
            'file_path' => 'reports/missing.pdf',
            'status' => 'submitted',
            'feedback' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring.reports.download', [$internshipId, $reportId]))
            ->assertRedirect(route('admin.monitoring.reports', $internshipId))
            ->assertSessionHas('error', 'Berkas laporan tidak ditemukan di penyimpanan server.');
    }

    public function test_completed_monitoring_status_is_final_and_invalid_statuses_are_rejected(): void
    {
        $admin = $this->createUser('admin');
        $studentId = $this->createStudent('2417051014');
        $companyId = $this->createCompany();
        $completedInternshipId = $this->createInternship($studentId, $companyId, 'completed');
        $activeStudentId = $this->createStudent('2417051015');
        $activeInternshipId = $this->createInternship($activeStudentId, $companyId, 'approved');

        $this->actingAs($admin)
            ->get(route('admin.monitoring.status.edit', $completedInternshipId))
            ->assertOk()
            ->assertSee('Status Selesai bersifat final dan tidak dapat diubah kembali.')
            ->assertDontSee('name="status"', false);

        $this->patch(route('admin.monitoring.status.update', $completedInternshipId), [
            'status' => 'in_progress',
        ])
            ->assertRedirect(route('admin.monitoring.status.edit', $completedInternshipId))
            ->assertSessionHas('error');

        $this->from(route('admin.monitoring.status.edit', $activeInternshipId))
            ->patch(route('admin.monitoring.status.update', $activeInternshipId), [
                'status' => 'rejected',
            ])
            ->assertRedirect(route('admin.monitoring.status.edit', $activeInternshipId))
            ->assertSessionHasErrors([
                'status' => 'Pilih status KP yang tersedia.',
            ]);

        $this->assertDatabaseHas('internships', [
            'id' => $completedInternshipId,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('internships', [
            'id' => $activeInternshipId,
            'status' => 'approved',
        ]);
    }

    public function test_admin_can_schedule_a_submitted_sidang(): void
    {
        $this->travelTo('2026-11-05 09:00:00');
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051004');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'approved');
        $sidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $internshipId,
            'proposed_date' => '2026-11-07 10:30:00',
            'proposed_room' => 'Ruang Seminar A',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->put(route('admin.sidang.schedule', $sidangId), [
            'sidang_date' => '2026-11-07T10:30',
            'room' => 'Ruang Seminar A',
        ])->assertRedirect(route('admin.sidang.index'));

        $this->assertDatabaseHas('sidang_kps', [
            'id' => $sidangId,
            'sidang_date' => '2026-11-07 10:30:00',
            'room' => 'Ruang Seminar A',
            'status' => 'scheduled',
        ]);

        // Mahasiswa lain tidak dapat membooking waktu & ruangan yang sama
        $otherStudent = $this->createStudent('2417051009');
        $otherInternshipId = $this->createInternship($otherStudent, $companyId, 'in_progress');
        $otherSidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $otherInternshipId,
            'proposed_date' => '2026-11-07 10:45:00',
            'proposed_room' => 'Ruang Seminar A',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->put(route('admin.sidang.schedule', $otherSidangId), [
            'sidang_date' => '2026-11-07T10:45',
            'room' => 'Ruang Seminar A',
        ])->assertSessionHasErrors('room');

        $this->assertDatabaseHas('sidang_kps', [
            'id' => $otherSidangId,
            'status' => 'submitted',
        ]);

        $this->get(route('admin.sidang.index'))
            ->assertOk()
            ->assertSee('Ruang Seminar A')
            ->assertSee('Ruang Seminar B');
    }

    public function test_admin_can_reject_a_submitted_sidang_with_a_reason(): void
    {
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051026');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'in_progress');
        $sidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $internshipId,
            'proposed_date' => '2027-01-15 10:00:00',
            'proposed_room' => 'Ruang Seminar A',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('admin.sidang.index'))
            ->assertOk()
            ->assertSee(route('admin.sidang.reject', $sidangId))
            ->assertSee('Catatan penolakan');

        $this->patch(route('admin.sidang.reject', $sidangId), [
            'notes' => 'Mohon unggah kembali slide presentasi.',
        ])->assertRedirect(route('admin.sidang.index'));

        $this->assertDatabaseHas('sidang_kps', [
            'id' => $sidangId,
            'status' => 'rejected',
            'notes' => 'Mohon unggah kembali slide presentasi.',
            'sidang_date' => null,
            'room' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => DB::table('students')->where('id', $student)->value('user_id'),
            'title' => 'Pengajuan Sidang KP Ditolak',
            'is_read' => false,
        ]);

        $this->get(route('admin.sidang.index', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('Mohon unggah kembali slide presentasi.')
            ->assertSee('Ditolak');
    }

    public function test_admin_cannot_reject_a_submitted_sidang_without_a_reason(): void
    {
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051027');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'in_progress');
        $sidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $internshipId,
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->from(route('admin.sidang.index'))
            ->patch(route('admin.sidang.reject', $sidangId), [])
            ->assertRedirect(route('admin.sidang.index'))
            ->assertSessionHasErrors([
                'notes' => 'Catatan wajib diisi saat pengajuan sidang ditolak.',
            ]);

        $this->assertDatabaseHas('sidang_kps', [
            'id' => $sidangId,
            'status' => 'submitted',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => DB::table('students')->where('id', $student)->value('user_id'),
            'title' => 'Pengajuan Sidang KP Ditolak',
        ]);
    }

    public function test_admin_cannot_reject_a_sidang_that_has_already_been_processed(): void
    {
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051030');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'in_progress');
        $sidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $internshipId,
            'status' => 'scheduled',
            'sidang_date' => '2027-01-15 10:00:00',
            'room' => 'Ruang Seminar A',
            'notes' => 'Jadwal telah disetujui.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->from(route('admin.sidang.index'))
            ->patch(route('admin.sidang.reject', $sidangId), [
                'notes' => 'Catatan penolakan baru.',
            ])
            ->assertRedirect(route('admin.sidang.index'))
            ->assertSessionHas('error', 'Pengajuan sidang ini sudah diproses.');

        $this->assertDatabaseHas('sidang_kps', [
            'id' => $sidangId,
            'status' => 'scheduled',
            'notes' => 'Jadwal telah disetujui.',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => DB::table('students')->where('id', $student)->value('user_id'),
            'title' => 'Pengajuan Sidang KP Ditolak',
        ]);
    }

    public function test_admin_can_validate_a_student_experience(): void
    {
        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051005');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'completed');
        $experienceId = DB::table('internship_experiences')->insertGetId([
            'internship_id' => $internshipId,
            'student_id' => $student,
            'company_id' => $companyId,
            'position' => 'Web Developer',
            'selection_process' => 'Tes teknis',
            'skills_used' => 'Laravel',
            'experience_review' => 'Pengalaman yang baik.',
            'is_validated' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->patch(route('admin.experiences.validate', $experienceId))
            ->assertRedirect(route('admin.experiences.index'));

        $this->assertDatabaseHas('internship_experiences', [
            'id' => $experienceId,
            'is_validated' => true,
        ]);

        $this->get(route('admin.experiences.index'))
            ->assertOk()
            ->assertDontSee('<select class="form-control" name="status">', false)
            ->assertSee('Menunggu Validasi')
            ->assertSee('Tervalidasi')
            ->assertSee('Web Developer')
            ->assertSee('Disetujui · tayang')
            ->assertDontSee('Pengalaman yang baik.');

        $this->get(route('admin.experiences.show', $experienceId))
            ->assertOk()
            ->assertSee('Pengalaman yang baik.');
    }

    public function test_admin_can_filter_experiences_by_status_and_search_text(): void
    {
        $admin = $this->createUser('admin');
        $companyId = $this->createCompany();
        $pendingStudentId = $this->createStudent('2417051019');
        $approvedStudentId = $this->createStudent('2417051020');
        $pendingInternshipId = $this->createInternship($pendingStudentId, $companyId, 'completed');
        $approvedInternshipId = $this->createInternship($approvedStudentId, $companyId, 'completed');

        DB::table('internship_experiences')->insert([
            [
                'internship_id' => $pendingInternshipId,
                'student_id' => $pendingStudentId,
                'company_id' => $companyId,
                'position' => 'Mahasiswa Magang',
                'selection_process' => 'Wawancara',
                'skills_used' => 'Laravel',
                'experience_review' => 'Ulasan SARA perlu ditinjau.',
                'is_validated' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'internship_id' => $approvedInternshipId,
                'student_id' => $approvedStudentId,
                'company_id' => $companyId,
                'position' => 'Web Developer',
                'selection_process' => 'Tes teknis',
                'skills_used' => 'PHP',
                'experience_review' => 'Ulasan yang sudah tayang.',
                'is_validated' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.experiences.index', [
                'status' => 'pending',
                'search' => 'SARA',
            ]))
            ->assertOk()
            ->assertSee('Mahasiswa Magang')
            ->assertDontSee('Web Developer')
            ->assertDontSee('Ulasan SARA perlu ditinjau.');

        $this->get(route('admin.experiences.index', [
            'status' => 'approved',
            'search' => 'tayang',
        ]))
            ->assertOk()
            ->assertSee('Web Developer')
            ->assertDontSee('Mahasiswa Magang')
            ->assertDontSee('Ulasan yang sudah tayang.');
    }

    public function test_admin_monitoring_displays_logbook_progress_chart_for_registered_students(): void
    {
        $admin = $this->createUser('admin');
        $companyId = $this->createCompany();

        $activeStudentUser = User::query()->create([
            'name' => 'Mahasiswa Aktif Logbook',
            'email' => 'aktif.logbook@simpul.test',
            'password' => 'password',
            'role' => 'student',
            'is_active' => true,
        ]);
        $activeStudentId = DB::table('students')->insertGetId([
            'user_id' => $activeStudentUser->id,
            'npm' => '2417052001',
            'major' => 'Ilmu Komputer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $internshipId = $this->createInternship($activeStudentId, $companyId, 'in_progress');
        DB::table('internship_logs')->insert([
            'internship_id' => $internshipId,
            'date' => now()->format('Y-m-d'),
            'activity' => 'Audit database',
            'description' => 'Memeriksa indeks.',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $newStudentUser = User::query()->create([
            'name' => 'Mahasiswa Baru Terdaftar',
            'email' => 'baru.daftar@simpul.test',
            'password' => 'password',
            'role' => 'student',
            'is_active' => true,
        ]);
        DB::table('students')->insert([
            'user_id' => $newStudentUser->id,
            'npm' => '2417052002',
            'major' => 'Ilmu Komputer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertSee('Grafik Aktivitas Logbook Mahasiswa (6 Bulan)')
            ->assertSee('class="monthly-log-chart-svg"', false)
            ->assertSee('Mahasiswa Aktif Terdaftar')
            ->assertSee('2 orang')
            ->assertSee('Mahasiswa Aktif Logbook')
            ->assertSee('name="academic_year"', false)
            ->assertSee('name="kp_period"', false);
    }

    public function test_admin_monitoring_filters_internships_by_academic_year_and_kp_period(): void
    {
        $admin = $this->createUser('admin');
        $companyId = $this->createCompany();

        $studentOneId = $this->createStudent('2417053001');
        DB::table('internships')->insert([
            'student_id' => $studentOneId,
            'company_id' => $companyId,
            'type' => 'individual',
            'title' => 'KP Periode Des-Feb',
            'start_date' => '2026-12-01',
            'end_date' => '2027-02-28',
            'academic_year' => '2026/2027',
            'kp_period' => 1,
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentTwoId = $this->createStudent('2417053002');
        DB::table('internships')->insert([
            'student_id' => $studentTwoId,
            'company_id' => $companyId,
            'type' => 'individual',
            'title' => 'KP Periode Jun-Agu',
            'start_date' => '2027-06-01',
            'end_date' => '2027-08-31',
            'academic_year' => '2026/2027',
            'kp_period' => 2,
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring.index', ['academic_year' => '2026/2027', 'kp_period' => 2]))
            ->assertOk()
            ->assertSee('KP Periode Jun-Agu')
            ->assertDontSee('KP Periode Des-Feb')
            ->assertSee('TA 2026/2027 · Periode 2 (Jun–Agu)');
    }

    private function createStudent(string $npm): int
    {
        $user = $this->createUser('student');

        return DB::table('students')->insertGetId([
            'user_id' => $user->id,
            'npm' => $npm,
            'major' => 'Informatika',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCompany(): int
    {
        return DB::table('companies')->insertGetId([
            'name' => 'PT SIMPUL',
            'address' => 'Jl. Pendidikan',
            'city' => 'Bandar Lampung',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_admin_can_manage_profile_and_crop_delete_avatar(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.profile.index'))
            ->assertOk()
            ->assertSee('Profil Admin Jurusan')
            ->assertSee('id="simpulAvatarPencilBtn"', false)
            ->assertSee('id="simpulAvatarCropModal"', false)
            ->assertSee('id="simpulZoomSlider"', false)
            ->assertSee('id="simpulZoomOutBtn"', false)
            ->assertSee('id="simpulZoomInBtn"', false)
            ->assertSee('id="simpulAvatarConfirmModal"', false);

        $this->put(route('admin.profile.update'), [
            'name' => 'Admin Jurusan Baru',
        ])->assertRedirect();

        $this->assertSame('Admin Jurusan Baru', $admin->fresh()->name);

        $file = UploadedFile::fake()->image('admin-avatar.jpg', 400, 400);

        $this->post(route('admin.profile.avatar'), [
            'avatar' => $file,
        ])->assertRedirect();

        $avatarPath = $admin->fresh()->avatar_path;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($avatarPath), false);

        $this->get(route('admin.profile.index'))
            ->assertOk()
            ->assertSee('Ganti / Upload Foto Baru')
            ->assertDontSee('Sesuaikan Crop Foto')
            ->assertSee('Hapus Foto Profil');

        $this->delete(route('admin.profile.avatar.destroy'))
            ->assertRedirect();

        $this->assertNull($admin->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($avatarPath);
    }

    public function test_admin_monitoring_filters_students_by_three_kp_classifications(): void
    {
        $admin = $this->createUser('admin');
        $companyId = $this->createCompany();

        $s1 = $this->createStudent('2417056001');
        $s2 = $this->createStudent('2417056002');
        $s3 = $this->createStudent('2417056003');

        DB::table('internships')->insert([
            [
                'student_id' => $s1,
                'company_id' => $companyId,
                'type' => 'individual',
                'title' => 'Monitoring Mengajukan',
                'start_date' => now()->addDays(10)->format('Y-m-d'),
                'end_date' => now()->addMonths(2)->format('Y-m-d'),
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'student_id' => $s2,
                'company_id' => $companyId,
                'type' => 'individual',
                'title' => 'Monitoring Berjalan',
                'start_date' => now()->subDays(10)->format('Y-m-d'),
                'end_date' => now()->addDays(40)->format('Y-m-d'),
                'status' => 'in_progress',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'student_id' => $s3,
                'company_id' => $companyId,
                'type' => 'individual',
                'title' => 'Monitoring Selesai',
                'start_date' => now()->subMonths(3)->format('Y-m-d'),
                'end_date' => now()->subDays(10)->format('Y-m-d'),
                'status' => 'completed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.monitoring.index', ['classification' => 'applying']))
            ->assertOk()
            ->assertSee('Monitoring Mengajukan')
            ->assertDontSee('Monitoring Berjalan')
            ->assertDontSee('Monitoring Selesai');

        $this->get(route('admin.monitoring.index', ['classification' => 'in_progress']))
            ->assertOk()
            ->assertSee('Monitoring Berjalan')
            ->assertDontSee('Monitoring Mengajukan')
            ->assertDontSee('Monitoring Selesai');

        $this->get(route('admin.monitoring.index', ['classification' => 'completed']))
            ->assertOk()
            ->assertSee('Monitoring Selesai')
            ->assertDontSee('Monitoring Mengajukan')
            ->assertDontSee('Monitoring Berjalan');
    }

    public function test_admin_application_monitoring_and_sidang_lists_are_paginated_and_searchable(): void
    {
        $admin = $this->createUser('admin');
        $companyId = $this->createCompany();

        for ($index = 1; $index <= 16; $index++) {
            $studentId = $this->createStudent(sprintf('2417057%04d', $index));
            $userId = DB::table('students')->where('id', $studentId)->value('user_id');
            DB::table('users')->where('id', $userId)->update([
                'name' => sprintf('Pagination Student %02d', $index),
            ]);

            $timestamp = now()->addSeconds($index);
            $internshipId = DB::table('internships')->insertGetId([
                'student_id' => $studentId,
                'company_id' => $companyId,
                'type' => 'individual',
                'title' => sprintf('Pagination KP %02d', $index),
                'start_date' => '2026-11-01',
                'end_date' => '2027-02-01',
                'status' => 'pending',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

            DB::table('sidang_kps')->insert([
                'internship_id' => $internshipId,
                'status' => 'submitted',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        $this->actingAs($admin);

        $this->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee('Pagination Student 16')
            ->assertDontSee('Pagination Student 01')
            ->assertSee('page=2', false);

        $this->get(route('admin.applications.index', ['search' => '24170570001']))
            ->assertOk()
            ->assertSee('Pagination Student 01')
            ->assertDontSee('Pagination Student 16');

        $this->get(route('admin.applications.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Pagination Student 01')
            ->assertDontSee('Pagination Student 16');

        $this->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertSee('Pagination Student 16')
            ->assertDontSee('Pagination Student 01')
            ->assertSee('page=2', false);

        $this->get(route('admin.monitoring.index', ['search' => '24170570001']))
            ->assertOk()
            ->assertSee('Pagination Student 01')
            ->assertDontSee('Pagination Student 16');

        $this->get(route('admin.monitoring.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Pagination Student 01')
            ->assertDontSee('Pagination Student 16');

        $this->get(route('admin.sidang.index'))
            ->assertOk()
            ->assertSee('Pagination Student 16')
            ->assertDontSee('Pagination Student 01')
            ->assertSee('page=2', false);

        $this->get(route('admin.sidang.index', ['search' => '24170570001']))
            ->assertOk()
            ->assertSee('Pagination Student 01')
            ->assertDontSee('Pagination Student 16');

        $this->get(route('admin.sidang.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Pagination Student 01')
            ->assertDontSee('Pagination Student 16');
    }

    private function createUser(string $role): User
    {
        return User::query()->create([
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function createInternship(int $studentId, int $companyId, string $status = 'pending'): int
    {
        return DB::table('internships')->insertGetId([
            'student_id' => $studentId,
            'company_id' => $companyId,
            'type' => 'individual',
            'title' => 'Praktik Pengembangan Sistem',
            'start_date' => '2026-11-10',
            'end_date' => '2027-01-10',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_admin_can_download_student_krs_transcript_and_upload_recommendation_letter(): void
    {
        Storage::fake('public');

        $this->actingAs($this->createUser('admin'));
        $student = $this->createStudent('2417051095');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($student, $companyId, 'pending');

        Storage::disk('public')->put('applications/krs/sample-krs.pdf', 'dummy krs');
        Storage::disk('public')->put('applications/transcripts/sample-transcript.pdf', 'dummy transcript');

        DB::table('internships')
            ->where('id', $internshipId)
            ->update([
                'krs_path' => 'applications/krs/sample-krs.pdf',
                'transcript_path' => 'applications/transcripts/sample-transcript.pdf',
            ]);

        $this->get(route('admin.applications.document', [$internshipId, 'krs']))
            ->assertOk();
        $this->get(route('admin.applications.document', [$internshipId, 'transcript']))
            ->assertOk();

        $this->post(route('admin.applications.review', $internshipId), [
            'decision' => 'letter_issued',
            'letter_number' => '099/UN26.17/KP/2026',
            'recommendation_letter_file' => UploadedFile::fake()->create('surat-rekomendasi.pdf', 180, 'application/pdf'),
        ])->assertRedirect(route('admin.applications.index'));

        $updated = DB::table('internships')->where('id', $internshipId)->first();
        $this->assertSame('letter_issued', $updated->status);
        $this->assertSame('099/UN26.17/KP/2026', $updated->letter_number);
        $this->assertNotNull($updated->recommendation_letter_path);
        Storage::disk('public')->assertExists($updated->recommendation_letter_path);

        $this->get(route('admin.applications.document', [$internshipId, 'letter']))
            ->assertOk();
    }

    public function test_admin_schedule_and_reject_sidang_notify_group_members_and_supervisor(): void
    {
        $this->travelTo('2026-11-05 09:00:00');
        $this->actingAs($this->createUser('admin'));

        $supervisorUser = $this->createUser('supervisor');
        $supervisorId = DB::table('supervisors')->insertGetId([
            'user_id' => $supervisorUser->id,
            'nip' => '198102022009011005',
            'department' => 'Ilmu Komputer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $leaderId = $this->createStudent('2417051096');
        $memberId = $this->createStudent('2417051097');
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($leaderId, $companyId, 'in_progress');
        $groupId = DB::table('internship_groups')->insertGetId([
            'name' => null,
            'leader_id' => $leaderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            ['group_id' => $groupId, 'student_id' => $leaderId, 'created_at' => now(), 'updated_at' => now()],
            ['group_id' => $groupId, 'student_id' => $memberId, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('internships')
            ->where('id', $internshipId)
            ->update([
                'type' => 'group',
                'group_id' => $groupId,
                'supervisor_id' => $supervisorId,
            ]);

        $sidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $internshipId,
            'proposed_date' => '2026-11-12 10:00:00',
            'proposed_room' => 'Ruang Seminar A',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->put(route('admin.sidang.schedule', $sidangId), [
            'sidang_date' => '2026-11-12T10:00',
            'room' => 'Ruang Seminar A',
        ])->assertRedirect(route('admin.sidang.index'));

        foreach ([$leaderId, $memberId] as $studentId) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => DB::table('students')->where('id', $studentId)->value('user_id'),
                'title' => 'Jadwal Sidang KP Disetujui',
                'is_read' => false,
            ]);
        }
        $this->assertDatabaseHas('notifications', [
            'user_id' => $supervisorUser->id,
            'title' => 'Jadwal Sidang KP Bimbingan',
            'is_read' => false,
        ]);

        // Uji penolakan sidang pada pengajuan kelompok lainnya juga mengirim ke semua anggota & dosen
        $secondGroupId = DB::table('internship_groups')->insertGetId([
            'name' => null,
            'leader_id' => $leaderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('internship_group_members')->insert([
            ['group_id' => $secondGroupId, 'student_id' => $leaderId, 'created_at' => now(), 'updated_at' => now()],
            ['group_id' => $secondGroupId, 'student_id' => $memberId, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $secondInternshipId = $this->createInternship($leaderId, $companyId, 'in_progress');
        DB::table('internships')
            ->where('id', $secondInternshipId)
            ->update([
                'type' => 'group',
                'group_id' => $secondGroupId,
                'supervisor_id' => $supervisorId,
            ]);

        $otherSidangId = DB::table('sidang_kps')->insertGetId([
            'internship_id' => $secondInternshipId,
            'proposed_date' => '2026-11-18 13:00:00',
            'proposed_room' => 'Ruang Seminar B',
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->patch(route('admin.sidang.reject', $otherSidangId), [
            'notes' => 'Slide presentasi belum lengkap.',
        ])->assertRedirect(route('admin.sidang.index'));

        foreach ([$leaderId, $memberId] as $studentId) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => DB::table('students')->where('id', $studentId)->value('user_id'),
                'title' => 'Pengajuan Sidang KP Ditolak',
                'is_read' => false,
            ]);
        }
        $this->assertDatabaseHas('notifications', [
            'user_id' => $supervisorUser->id,
            'title' => 'Pengajuan Sidang KP Ditolak Admin',
            'is_read' => false,
        ]);
    }

    public function test_admin_can_reject_student_confirmation_proof_and_student_can_resubmit(): void
    {
        Storage::fake('public');

        $admin = $this->createUser('admin');
        $studentId = $this->createStudent('2417051098');
        $studentUser = User::findOrFail(DB::table('students')->where('id', $studentId)->value('user_id'));
        $companyId = $this->createCompany();
        $internshipId = $this->createInternship($studentId, $companyId, 'letter_issued');

        $this->actingAs($studentUser)
            ->post(route('mahasiswa.applications.confirm-acceptance', $internshipId), [
                'confirmation_letter_file' => UploadedFile::fake()->create('buram.jpg', 100, 'image/jpeg'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));

        $this->actingAs($admin)
            ->from(route('admin.applications.edit', $internshipId))
            ->post(route('admin.applications.verify-confirmation', $internshipId), [
                'decision' => 'reject',
            ])
            ->assertRedirect(route('admin.applications.edit', $internshipId))
            ->assertSessionHasErrors('admin_note');

        $this->post(route('admin.applications.verify-confirmation', $internshipId), [
            'decision' => 'reject',
            'admin_note' => 'Lampiran surat balasan buram dan tidak terbaca. Mohon unggah ulang.',
        ])->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'letter_issued',
            'company_confirmation_status' => 'rejected',
            'admin_note' => 'Lampiran surat balasan buram dan tidak terbaca. Mohon unggah ulang.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $studentUser->id,
            'title' => 'Verifikasi Konfirmasi Instansi Ditolak',
        ]);

        $this->actingAs($studentUser)
            ->get(route('mahasiswa.applications.confirm-acceptance.show', $internshipId))
            ->assertOk()
            ->assertSee('Konfirmasi Sebelumnya Ditolak Admin')
            ->assertSee('Lampiran surat balasan buram dan tidak terbaca. Mohon unggah ulang.');

        $this->post(route('mahasiswa.applications.confirm-acceptance', $internshipId), [
            'confirmation_letter_file' => UploadedFile::fake()->create('surat-resmi-jelas.pdf', 150, 'application/pdf'),
        ])->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'status' => 'letter_issued',
            'company_confirmation_status' => 'pending',
        ]);
    }
}
