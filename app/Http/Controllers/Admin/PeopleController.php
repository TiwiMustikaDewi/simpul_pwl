<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Support\KpPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeopleController extends Controller
{
    private const MANAGED_ROLES = ['student', 'supervisor'];

    public function index(Request $request): View
    {
        $existingYears = DB::table('internships')
            ->whereNotNull('academic_year')
            ->distinct()
            ->pluck('academic_year');
        $academicYearOptions = KpPeriod::academicYearOptions($existingYears);
        $periodOptions = KpPeriod::periodOptions();

        $requestedYear = trim((string) $request->query('academic_year', 'all'));
        $yearFilter = ($requestedYear !== 'all' && preg_match('/^\d{4}\/\d{4}$/', $requestedYear) === 1)
            ? $requestedYear
            : 'all';

        $requestedPeriod = (string) $request->query('kp_period', 'all');
        $periodFilter = in_array($requestedPeriod, ['1', '2'], true) ? (int) $requestedPeriod : null;

        $requestedRole = (string) $request->query('role', 'all');
        $roleFilter = in_array($requestedRole, ['all', ...self::MANAGED_ROLES], true) ? $requestedRole : 'all';

        $search = trim((string) $request->query('q', ''));

        $peopleQuery = User::query()
            ->with(['student', 'supervisor'])
            ->whereIn('role', self::MANAGED_ROLES);

        if ($roleFilter !== 'all') {
            $peopleQuery->where('role', $roleFilter);
        }

        if ($search !== '') {
            $searchTerm = '%'.$search.'%';
            $peopleQuery->where(function ($q) use ($searchTerm): void {
                $q->whereRaw('LOWER(users.name) LIKE LOWER(?)', [$searchTerm])
                    ->orWhereHas('student', fn ($sq) => $sq->whereRaw('LOWER(npm) LIKE LOWER(?)', [$searchTerm]))
                    ->orWhereHas('supervisor', fn ($supq) => $supq->whereRaw('LOWER(nip) LIKE LOWER(?)', [$searchTerm]));
            });
        }

        if ($yearFilter !== 'all' || $periodFilter !== null) {
            $peopleQuery->where(function ($q) use ($yearFilter, $periodFilter): void {
                $q->whereHas('student.internships', function ($iq) use ($yearFilter, $periodFilter): void {
                    if ($yearFilter !== 'all') {
                        $iq->where('academic_year', $yearFilter);
                    }
                    if ($periodFilter !== null) {
                        $iq->where('kp_period', $periodFilter);
                    }
                })->orWhereHas('student.memberGroups.internships', function ($iq) use ($yearFilter, $periodFilter): void {
                    if ($yearFilter !== 'all') {
                        $iq->where('academic_year', $yearFilter);
                    }
                    if ($periodFilter !== null) {
                        $iq->where('kp_period', $periodFilter);
                    }
                })->orWhereHas('supervisor.internships', function ($iq) use ($yearFilter, $periodFilter): void {
                    if ($yearFilter !== 'all') {
                        $iq->where('academic_year', $yearFilter);
                    }
                    if ($periodFilter !== null) {
                        $iq->where('kp_period', $periodFilter);
                    }
                });
            });
        }

        $people = $peopleQuery
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('admin.workflow', [
            'section' => 'people',
            'title' => 'Data Mahasiswa & Dosen',
            'description' => 'Kelola profil, status KP, dan akses akun mahasiswa serta dosen pembimbing.',
            'people' => $people,
            'studentStatuses' => Student::STATUSES,
            'academicYearOptions' => $academicYearOptions,
            'periodOptions' => $periodOptions,
            'yearFilter' => $yearFilter,
            'periodFilter' => $periodFilter,
            'roleFilter' => $roleFilter,
            'search' => $search,
        ]);
    }

    public function create(string $role): View
    {
        abort_unless(in_array($role, self::MANAGED_ROLES, true), 404);

        return view('admin.people.form', [
            'person' => null,
            'role' => $role,
            'studentStatuses' => Student::STATUSES,
            'title' => $role === 'student' ? 'Tambah Mahasiswa' : 'Tambah Dosen Pembimbing',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $role = $request->validate([
            'role' => ['required', Rule::in(self::MANAGED_ROLES)],
        ])['role'];
        $validated = $this->validatePerson($request, $role);

        DB::transaction(function () use ($validated, $role): void {
            $person = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $role,
            ]);

            $this->saveProfile($person, $role, $validated);
        });

        return to_route('admin.pengguna.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $person): View
    {
        $this->ensureManagedUser($person);
        $person->load(['student', 'supervisor']);

        return view('admin.people.form', [
            'person' => $person,
            'role' => $person->role,
            'studentStatuses' => Student::STATUSES,
            'title' => 'Edit '.($person->role === 'student' ? 'Mahasiswa' : 'Dosen Pembimbing'),
        ]);
    }

    public function update(Request $request, User $person): RedirectResponse
    {
        $this->ensureManagedUser($person);
        $validated = $this->validatePerson($request, $person->role, $person);

        DB::transaction(function () use ($person, $validated): void {
            $attributes = Arr::only($validated, ['name', 'email', 'is_active']);

            if (filled($validated['password'] ?? null)) {
                $attributes['password'] = Hash::make($validated['password']);
            }

            $person->update($attributes);
            $this->saveProfile($person, $person->role, $validated);
        });

        if (! $person->is_active) {
            $this->invalidateDatabaseSessions($person);
        }

        return to_route('admin.pengguna.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $person): RedirectResponse
    {
        $this->ensureManagedUser($person);

        $person->update(['is_active' => false]);
        $this->invalidateDatabaseSessions($person);

        return to_route('admin.pengguna.index')
            ->with('success', 'Akun dinonaktifkan. Riwayat KP tetap tersimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePerson(Request $request, string $role, ?User $person = null): array
    {
        $emailRule = Rule::unique('users', 'email');

        if ($person !== null) {
            $emailRule->ignore($person->id);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $emailRule],
            'password' => $person === null
                ? ['required', 'string', 'min:8', 'confirmed']
                : ['nullable', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:50'],
        ];

        if ($person !== null) {
            $rules['is_active'] = ['required', 'boolean'];
        }

        if ($role === 'student') {
            $npmRule = Rule::unique('students', 'npm');

            if ($person?->student !== null) {
                $npmRule->ignore($person->student->id);
            }

            $rules += [
                'npm' => ['required', 'string', 'max:255', $npmRule],
                'faculty' => ['required', 'string', 'max:255'],
                'major' => ['required', 'string', 'max:255'],
                'status' => ['required', Rule::in(array_keys(Student::STATUSES))],
            ];
        } else {
            $nipRule = Rule::unique('supervisors', 'nip');

            if ($person?->supervisor !== null) {
                $nipRule->ignore($person->supervisor->id);
            }

            $rules += [
                'nip' => ['required', 'string', 'max:255', $nipRule],
                'department' => ['required', 'string', 'max:255'],
            ];
        }

        return $request->validate($rules);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function saveProfile(User $person, string $role, array $validated): void
    {
        if ($role === 'student') {
            $person->student()->updateOrCreate(
                [],
                Arr::only($validated, ['npm', 'faculty', 'major', 'phone', 'status'])
            );

            return;
        }

        $person->supervisor()->updateOrCreate(
            [],
            Arr::only($validated, ['nip', 'department', 'phone'])
        );
    }

    private function ensureManagedUser(User $person): void
    {
        abort_unless(in_array($person->role, self::MANAGED_ROLES, true), 404);
    }

    private function invalidateDatabaseSessions(User $person): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $person->id)
                ->delete();
        }
    }
}
