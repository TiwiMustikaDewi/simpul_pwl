<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Concerns\ManagesUserAvatar;
use App\Http\Controllers\Concerns\ManagesUserPassword;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Dosen\Concerns\ResolvesSupervisor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use ManagesUserAvatar, ManagesUserPassword, ResolvesSupervisor;

    public function index(): View
    {
        $user = Auth::user();
        $supervisor = $this->getSupervisor();

        $stats = [
            'total_students' => DB::table('internships')->where('supervisor_id', $supervisor->id)->count(),
            'active_students' => DB::table('internships')->where('supervisor_id', $supervisor->id)->whereIn('status', ['approved', 'in_progress'])->count(),
            'completed_students' => DB::table('internships')->where('supervisor_id', $supervisor->id)->where('status', 'completed')->count(),
            'reviewed_logs' => DB::table('internship_logs')
                ->join('internships', 'internships.id', '=', 'internship_logs.internship_id')
                ->where('internships.supervisor_id', $supervisor->id)
                ->whereIn('internship_logs.status', ['approved', 'revision'])
                ->count(),
            'reviewed_reports' => DB::table('internship_reports')
                ->join('internships', 'internships.id', '=', 'internship_reports.internship_id')
                ->where('internships.supervisor_id', $supervisor->id)
                ->whereIn('internship_reports.status', ['approved', 'revision'])
                ->count(),
        ];

        return view('dosen.profile.index', compact('user', 'supervisor', 'stats'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $supervisor = $this->getSupervisor();

        $validated = $request->validate(array_merge([
            'name' => ['required', 'string', 'max:255'],
            'nip' => [
                'required',
                'string',
                'max:50',
                Rule::unique('supervisors', 'nip')->ignore($supervisor->id),
            ],
            'department' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ], $this->avatarValidationRules()));

        $phone = trim((string) ($validated['phone'] ?? ''));
        $avatarPath = $this->resolveUpdatedAvatarPath($request, $user);

        DB::transaction(function () use ($user, $supervisor, $validated, $phone, $avatarPath): void {
            $user->update([
                'name' => trim($validated['name']),
                'avatar_path' => $avatarPath,
            ]);

            DB::table('supervisors')
                ->where('id', $supervisor->id)
                ->update([
                    'nip' => trim($validated['nip']),
                    'department' => trim($validated['department']),
                    'phone' => $phone !== '' ? $phone : null,
                    'updated_at' => now(),
                ]);
        });

        return back()->with('success', 'Data profil dosen berhasil diperbarui.');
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
