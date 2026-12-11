<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dosen\Concerns\ResolvesSupervisor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SidangController extends Controller
{
    use ResolvesSupervisor;

    public function index(Request $request): View
    {
        $supervisor = $this->getSupervisor();

        $allowedStatuses = ['all', 'scheduled', 'submitted', 'completed'];
        $requestedStatus = (string) $request->query('status', 'all');
        $statusFilter = in_array($requestedStatus, $allowedStatuses, true) ? $requestedStatus : 'all';
        $studentFilter = $request->filled('student_id') ? (int) $request->query('student_id') : null;
        $search = trim((string) $request->query('q', ''));

        $baseRecordQuery = fn () => DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->join('companies', 'companies.id', '=', 'internships.company_id')
            ->where('internships.supervisor_id', $supervisor->id)
            ->select([
                'sidang_kps.*',
                'internships.id as internship_id',
                'internships.title as internship_title',
                'internships.type as internship_type',
                'users.name as student_name',
                'students.npm',
                'students.major',
                'companies.name as company_name',
            ]);

        $selectedSidang = null;
        if ($studentFilter !== null) {
            $selectedSidang = $baseRecordQuery()
                ->where('internships.id', $studentFilter)
                ->orderByDesc('sidang_kps.id')
                ->first();
        }

        $baseQuery = DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->where('internships.supervisor_id', $supervisor->id);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'scheduled' => (clone $baseQuery)->where('sidang_kps.status', 'scheduled')->count(),
            'submitted' => (clone $baseQuery)->where('sidang_kps.status', 'submitted')->count(),
            'completed' => (clone $baseQuery)->where('sidang_kps.status', 'completed')->count(),
        ];

        $sidangList = null;
        if ($selectedSidang === null) {
            $query = $baseRecordQuery();

            if ($statusFilter !== 'all') {
                $query->where('sidang_kps.status', $statusFilter);
            }

            if ($search !== '') {
                $searchTerm = "%{$search}%";
                $query->where(function ($q) use ($searchTerm): void {
                    $q->whereRaw('LOWER(users.name) LIKE LOWER(?)', [$searchTerm])
                        ->orWhereRaw('LOWER(students.npm) LIKE LOWER(?)', [$searchTerm])
                        ->orWhereRaw("LOWER(COALESCE(internships.title, '')) LIKE LOWER(?)", [$searchTerm])
                        ->orWhereRaw("LOWER(COALESCE(sidang_kps.room, '')) LIKE LOWER(?)", [$searchTerm]);
                });
            }

            $sidangList = $query
                ->orderByRaw("CASE sidang_kps.status WHEN 'scheduled' THEN 0 WHEN 'submitted' THEN 1 ELSE 2 END")
                ->orderBy('sidang_kps.sidang_date')
                ->orderBy('users.name')
                ->paginate(10)
                ->withQueryString();
        }

        return view('dosen.sidang.index', compact(
            'selectedSidang',
            'sidangList',
            'statusFilter',
            'search',
            'counts'
        ));
    }

    public function grade(Request $request, int $sidangId): RedirectResponse
    {
        $supervisor = $this->getSupervisor();

        $validated = $request->validate([
            'grade' => [
                'required',
                'string',
                'max:10',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = strtoupper(trim((string) $value));
                    $allowedLetterGrades = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'];

                    if (in_array($normalized, $allowedLetterGrades, true)) {
                        return;
                    }

                    if (is_numeric($normalized) && (float) $normalized >= 0 && (float) $normalized <= 100) {
                        return;
                    }

                    $fail('Masukkan predikat huruf yang valid (A, A-, B+, B, B-, C+, C, D, E) atau nilai angka 0–100.');
                },
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $sidang = DB::table('sidang_kps')
            ->join('internships', 'internships.id', '=', 'sidang_kps.internship_id')
            ->join('students', 'students.id', '=', 'internships.student_id')
            ->where('sidang_kps.id', $sidangId)
            ->where('internships.supervisor_id', $supervisor->id)
            ->select('sidang_kps.*', 'internships.id as internship_id', 'internships.group_id', 'students.user_id as student_user_id')
            ->first();

        abort_if(! $sidang, 404, 'Data sidang KP tidak ditemukan atau bukan bimbingan Anda.');

        if (! in_array($sidang->status, ['scheduled', 'completed'], true)) {
            return back()->with('error', 'Sidang KP belum dijadwalkan oleh Admin Jurusan sehingga belum dapat dinilai.');
        }

        $normalizedGrade = strtoupper(trim($validated['grade']));
        $notes = trim((string) ($validated['notes'] ?? ''));

        DB::transaction(function () use ($sidangId, $sidang, $normalizedGrade, $notes): void {
            DB::table('sidang_kps')
                ->where('id', $sidangId)
                ->update([
                    'grade' => $normalizedGrade,
                    'notes' => $notes !== '' ? $notes : null,
                    'status' => 'completed',
                    'updated_at' => now(),
                ]);

            DB::table('internships')
                ->where('id', $sidang->internship_id)
                ->update([
                    'status' => 'completed',
                    'updated_at' => now(),
                ]);

            $studentIds = collect([(int) DB::table('internships')->where('id', $sidang->internship_id)->value('student_id')]);
            if ($sidang->group_id) {
                $studentIds = $studentIds->merge(
                    DB::table('internship_group_members')
                        ->where('group_id', $sidang->group_id)
                        ->pluck('student_id')
                        ->map(fn ($id): int => (int) $id)
                );
            }
            DB::table('students')
                ->whereIn('id', $studentIds->filter()->unique()->values())
                ->update([
                    'status' => 'alumni',
                    'updated_at' => now(),
                ]);

            $notesMsg = $notes !== '' ? "\nCatatan: ".$notes : '';
            $recipientIds = $this->resolveInternshipRecipientUserIds(
                (int) $sidang->student_user_id,
                $sidang->group_id ? (int) $sidang->group_id : null
            );
            $now = now();

            DB::table('notifications')->insert(
                $recipientIds->map(fn (int $recipientId): array => [
                    'user_id' => $recipientId,
                    'title' => 'Nilai Sidang KP Diberikan',
                    'message' => "Sidang Kuliah Praktik Anda telah dinilai oleh Dosen Pembimbing. Nilai Akhir: {$normalizedGrade}.{$notesMsg}",
                    'is_read' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            );
        });

        return back()->with('success', 'Nilai dan evaluasi sidang KP berhasil disimpan. Status KP kini dinyatakan Selesai.');
    }
}
