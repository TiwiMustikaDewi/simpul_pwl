<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Concerns\ManagesUserAvatar;
use App\Http\Controllers\Concerns\ManagesUserPassword;
use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use ManagesUserAvatar, ManagesUserPassword;

    public function index(): View
    {
        $user = Auth::user();
        $student = $user->student;

        return view('student.profile.index', [
            'user' => $user,
            'student' => $student,
            'statusLabels' => Student::STATUSES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        $validated = $request->validate(array_merge([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], $this->avatarValidationRules()));

        $phone = trim((string) ($validated['phone'] ?? ''));
        $avatarPath = $this->resolveUpdatedAvatarPath($request, $user);

        DB::transaction(function () use ($user, $student, $validated, $phone, $avatarPath): void {
            $user->update([
                'name' => trim($validated['name']),
                'avatar_path' => $avatarPath,
            ]);

            if ($student) {
                $student->update([
                    'phone' => $phone !== '' ? $phone : null,
                ]);
            }
        });

        return back()->with('success', 'Profil mahasiswa berhasil diperbarui.');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $this->storeAvatarUpload($request, Auth::user());

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function destroyAvatar(): RedirectResponse
    {
        $this->clearUserAvatar(Auth::user());

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $this->updateUserPassword($request, Auth::user());

        return back()->with('success', 'Password akun berhasil diperbarui.');
    }
}
