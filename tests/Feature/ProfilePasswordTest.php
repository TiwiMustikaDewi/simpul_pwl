<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilePasswordTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_each_role_can_change_password_from_its_profile(): void
    {
        $profiles = [
            [
                'role' => 'student',
                'profile_route' => 'mahasiswa.profile.index',
                'password_route' => 'mahasiswa.profile.password',
            ],
            [
                'role' => 'supervisor',
                'profile_route' => 'dosen.profile.index',
                'password_route' => 'dosen.profile.password',
            ],
            [
                'role' => 'admin',
                'profile_route' => 'admin.profile.index',
                'password_route' => 'admin.profile.password',
            ],
        ];

        foreach ($profiles as $index => $profile) {
            $user = User::query()->create([
                'name' => 'User '.$profile['role'],
                'email' => $profile['role'].'-profile@simpul.test',
                'password' => 'CurrentPassword123!',
                'role' => $profile['role'],
            ]);

            if ($profile['role'] === 'student') {
                Student::query()->create([
                    'user_id' => $user->id,
                    'npm' => '24170510'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                    'major' => 'S1 Ilmu Komputer',
                ]);
            }

            if ($profile['role'] === 'supervisor') {
                Supervisor::query()->create([
                    'user_id' => $user->id,
                    'nip' => '19790510200501100'.$index,
                    'department' => 'Ilmu Komputer',
                ]);
            }

            $this->actingAs($user)
                ->get(route($profile['profile_route']))
                ->assertOk()
                ->assertSee('Password Baru');

            $this->put(route($profile['password_route']), [
                'current_password' => 'CurrentPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
                ->assertRedirect()
                ->assertSessionHas('success', 'Password akun berhasil diperbarui.');

            $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
            $this->assertFalse(Hash::check('CurrentPassword123!', $user->fresh()->password));
        }
    }

    public function test_password_change_rejects_an_incorrect_current_password_without_updating_the_account(): void
    {
        $user = User::query()->create([
            'name' => 'Mahasiswa Password',
            'email' => 'password-student@simpul.test',
            'password' => 'CurrentPassword123!',
            'role' => 'student',
        ]);
        Student::query()->create([
            'user_id' => $user->id,
            'npm' => '2417051099',
            'major' => 'S1 Ilmu Komputer',
        ]);

        $this->actingAs($user)
            ->from(route('mahasiswa.profile.index'))
            ->put(route('mahasiswa.profile.password'), [
                'current_password' => 'WrongPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('mahasiswa.profile.index'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('CurrentPassword123!', $user->fresh()->password));
    }
}
