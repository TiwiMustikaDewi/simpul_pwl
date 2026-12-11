<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManagesUserAvatar;
use App\Http\Controllers\Concerns\ManagesUserPassword;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use ManagesUserAvatar, ManagesUserPassword;

    public function index(): View
    {
        return view('admin.profile.index', [
            'user' => Auth::user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate(array_merge([
            'name' => ['required', 'string', 'max:255'],
        ], $this->avatarValidationRules()));

        $avatarPath = $this->resolveUpdatedAvatarPath($request, $user);

        $user->update([
            'name' => trim($validated['name']),
            'avatar_path' => $avatarPath,
        ]);

        return back()->with('success', 'Profil admin berhasil diperbarui.');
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
