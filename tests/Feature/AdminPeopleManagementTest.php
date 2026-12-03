<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPeopleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_student_with_a_manual_status(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->post(route('admin.pengguna.store'), [
                'role' => 'student',
                'name' => 'Mahasiswa Baru',
                'email' => 'mahasiswa.baru@simpul.test',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'npm' => '2417059999',
                'faculty' => 'Fakultas Teknik',
                'major' => 'S1 Ilmu Komputer',
                'phone' => '081234567890',
                'status' => 'kp_aktif',
            ])
            ->assertRedirect(route('admin.pengguna.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'mahasiswa.baru@simpul.test',
            'role' => 'student',
        ]);
        $this->assertDatabaseHas('students', [
            'npm' => '2417059999',
            'faculty' => 'Fakultas Teknik',
            'status' => 'kp_aktif',
        ]);
        $this->assertTrue(Hash::check(
            'Password123!',
            User::query()->where('email', 'mahasiswa.baru@simpul.test')->value('password')
        ));
    }

    public function test_admin_can_create_a_supervisor(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->post(route('admin.pengguna.store'), [
                'role' => 'supervisor',
                'name' => 'Dosen Baru',
                'email' => 'dosen.baru@simpul.test',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'nip' => '198201012010011001',
                'department' => 'S1 Ilmu Komputer',
                'phone' => '081234567891',
            ])
            ->assertRedirect(route('admin.pengguna.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'dosen.baru@simpul.test',
            'role' => 'supervisor',
        ]);
        $this->assertDatabaseHas('supervisors', [
            'nip' => '198201012010011001',
            'department' => 'S1 Ilmu Komputer',
        ]);
    }

    public function test_admin_can_open_the_edit_page_and_update_a_student_status(): void
    {
        $admin = $this->createUser('admin');
        $studentUser = $this->createUser('student', [
            'email' => 'mahasiswa@simpul.test',
            'password' => 'Password123!',
        ]);
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'npm' => '2417051000',
            'faculty' => 'Fakultas Teknik',
            'major' => 'S1 Ilmu Komputer',
            'phone' => '081234567890',
            'status' => 'belum_kp',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pengguna.index'))
            ->assertSee(route('admin.pengguna.edit', $studentUser), false)
            ->assertSee('icon="lucide:pencil"', false)
            ->assertSee('<th style="width: 48px;">No</th>', false)
            ->assertDontSee('<th>Periode KP</th>', false)
            ->assertDontSee('<th>Email</th>', false)
            ->assertDontSee('icon="lucide:user-round-x"', false);

        $this->actingAs($admin)
            ->get(route('admin.pengguna.edit', $studentUser))
            ->assertOk()
            ->assertSee('Edit Mahasiswa')
            ->assertSee('name="status"', false)
            ->assertSee(route('admin.pengguna.destroy', $studentUser), false)
            ->assertSee('data-simpul-confirm', false)
            ->assertSee('Nonaktifkan Akun');

        $this->put(route('admin.pengguna.update', $studentUser), [
            'name' => 'Mahasiswa Diperbarui',
            'email' => 'mahasiswa@simpul.test',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
            'npm' => $student->npm,
            'faculty' => 'Fakultas Teknik',
            'major' => 'S1 Informatika',
            'phone' => '081234567890',
            'status' => 'alumni',
        ])->assertRedirect(route('admin.pengguna.index'));

        $this->assertDatabaseHas('users', [
            'id' => $studentUser->id,
            'name' => 'Mahasiswa Diperbarui',
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'major' => 'S1 Informatika',
            'status' => 'alumni',
        ]);
        $this->assertTrue(Hash::check(
            'Password123!',
            $studentUser->fresh()->password
        ));
    }

    public function test_people_page_aligns_its_title_with_the_back_button(): void
    {
        $admin = $this->createUser('admin');
        $studentUser = $this->createUser('student');

        $this->actingAs($admin)
            ->get(route('admin.pengguna.index'))
            ->assertOk()
            ->assertSee('class="workflow-page-header workflow-page-header-inline"', false)
            ->assertSee('<h1>Data Mahasiswa &amp; Dosen</h1>', false);

        $this->actingAs($admin)
            ->get(route('admin.pengguna.edit', $studentUser))
            ->assertOk()
            ->assertSee('class="workflow-page-header workflow-page-header-inline"', false)
            ->assertSee('<h1>Edit Mahasiswa</h1>', false);
    }

    public function test_invalid_student_status_is_rejected_without_changing_the_profile(): void
    {
        $admin = $this->createUser('admin');
        $studentUser = $this->createUser('student');
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'npm' => '2417051001',
            'faculty' => 'Fakultas Teknik',
            'major' => 'S1 Ilmu Komputer',
            'status' => 'belum_kp',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.pengguna.update', $studentUser), [
                'name' => $studentUser->name,
                'email' => $studentUser->email,
                'is_active' => '1',
                'npm' => $student->npm,
                'faculty' => 'Fakultas Teknik',
                'major' => 'S1 Ilmu Komputer',
                'status' => 'unknown',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'status' => 'belum_kp',
        ]);
    }

    public function test_deactivating_a_student_preserves_their_kp_history(): void
    {
        $admin = $this->createUser('admin');
        $studentUser = $this->createUser('student', [
            'password' => 'Password123!',
        ]);
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'npm' => '2417051002',
            'faculty' => 'Fakultas Teknik',
            'major' => 'S1 Ilmu Komputer',
        ]);
        $companyId = DB::table('companies')->insertGetId([
            'name' => 'PT Contoh',
            'address' => 'Jl. Pendidikan',
            'city' => 'Bandar Lampung',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $internshipId = DB::table('internships')->insertGetId([
            'student_id' => $student->id,
            'company_id' => $companyId,
            'type' => 'individual',
            'title' => 'Praktik Sistem Informasi',
            'start_date' => '2026-11-01',
            'end_date' => '2027-01-01',
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.pengguna.destroy', $studentUser))
            ->assertRedirect(route('admin.pengguna.index'));

        $this->assertDatabaseHas('users', [
            'id' => $studentUser->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
        $this->assertDatabaseHas('internships', [
            'id' => $internshipId,
            'student_id' => $student->id,
        ]);
    }

    public function test_inactive_users_cannot_log_in_with_their_valid_password(): void
    {
        $user = $this->createUser('student', [
            'is_active' => false,
            'password' => 'Password123!',
        ]);

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'Password123!',
            'role' => 'student',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_students_cannot_create_managed_users(): void
    {
        $student = $this->createUser('student');

        $this->actingAs($student)
            ->post(route('admin.pengguna.store'), [])
            ->assertForbidden();
    }

    public function test_admin_can_filter_people_by_kp_join_academic_year_and_period(): void
    {
        $admin = $this->createUser('admin');
        $companyId = DB::table('companies')->insertGetId([
            'name' => 'PT Filter Periode',
            'address' => 'Jl. Filter',
            'city' => 'Bandar Lampung',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentOneUser = $this->createUser('student', ['name' => 'Peserta Join Periode 1']);
        $studentOne = Student::query()->create([
            'user_id' => $studentOneUser->id,
            'npm' => '2417056001',
            'faculty' => 'FMIPA',
            'major' => 'S1 Ilmu Komputer',
        ]);
        DB::table('internships')->insert([
            'student_id' => $studentOne->id,
            'company_id' => $companyId,
            'type' => 'individual',
            'title' => 'KP Periode 1',
            'start_date' => '2026-12-01',
            'end_date' => '2027-02-28',
            'academic_year' => '2026/2027',
            'kp_period' => 1,
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentTwoUser = $this->createUser('student', ['name' => 'Alumni Join Periode 2']);
        $studentTwo = Student::query()->create([
            'user_id' => $studentTwoUser->id,
            'npm' => '2317056002',
            'faculty' => 'FMIPA',
            'major' => 'S1 Ilmu Komputer',
        ]);
        DB::table('internships')->insert([
            'student_id' => $studentTwo->id,
            'company_id' => $companyId,
            'type' => 'individual',
            'title' => 'KP Periode 2',
            'start_date' => '2026-06-01',
            'end_date' => '2026-08-31',
            'academic_year' => '2025/2026',
            'kp_period' => 2,
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pengguna.index', ['academic_year' => '2026/2027', 'kp_period' => 1]))
            ->assertOk()
            ->assertSee('Peserta Join Periode 1')
            ->assertDontSee('Alumni Join Periode 2');

        $this->actingAs($admin)
            ->get(route('admin.pengguna.index', ['academic_year' => '2025/2026', 'kp_period' => 2]))
            ->assertOk()
            ->assertSee('Alumni Join Periode 2')
            ->assertDontSee('Peserta Join Periode 1');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(string $role, array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'Password123!',
            'role' => $role,
        ], $attributes));
    }
}
