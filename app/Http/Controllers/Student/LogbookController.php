<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Models\InternshipLog;
use App\Models\Student;
use App\Support\UploadStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class LogbookController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $student = $user->student;

        $internship = null;
        if ($student) {
            $internship = $this->logbookEligibleInternshipQuery($student)
                ->with(['company', 'supervisor.user', 'logs' => fn ($q) => $q->orderByDesc('date')])
                ->first();
        }

        return view('student.logbook.index', [
            'internship' => $internship,
            'logs' => $internship?->logs ?? collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        $internship = $student ? $this->logbookEligibleInternshipQuery($student, false)->first() : null;
        if (! $internship) {
            $hasCompleted = $student && $this->logbookEligibleInternshipQuery($student, true)
                ->where('status', 'completed')
                ->exists();

            if ($hasCompleted) {
                return back()->with('error', 'KP sudah selesai (lulus sidang). Logbook baru tidak dapat ditambahkan.');
            }

            abort(404);
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'activity' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'description' => ['required', 'string', 'max:5000'],
            'output' => ['required', 'string', 'max:5000'],
            'obstacle' => ['nullable', 'string', 'max:5000'],
            'solution' => ['nullable', 'string', 'max:5000'],
            'documentation_file' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:10240',
                'required_without:documentation_url',
            ],
            'documentation_url' => [
                'nullable',
                'url:http,https',
                'max:2048',
            ],
        ], [
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'output.required' => 'Output atau hasil yang dicapai wajib diisi.',
            'documentation_file.required_without' => 'Unggah dokumentasi atau isi tautan dokumentasi.',
            'documentation_file.mimes' => 'Dokumentasi harus berupa gambar JPG/PNG atau file PDF.',
            'documentation_file.max' => 'Ukuran dokumentasi maksimal 10 MB.',
            'documentation_url.url' => 'Tautan dokumentasi harus menggunakan alamat HTTP atau HTTPS yang valid.',
        ]);

        $documentationFile = $request->file('documentation_file');
        $documentationPath = $documentationFile ? UploadStorage::store($documentationFile, 'logbooks') : null;

        if ($documentationFile && $documentationPath === false) {
            throw new RuntimeException('Failed to store the uploaded logbook documentation.');
        }

        DB::transaction(function () use ($validated, $internship, $documentationPath): void {
            InternshipLog::create([
                'internship_id' => $internship->id,
                'date' => $validated['date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'activity' => $validated['activity'],
                'description' => $validated['description'],
                'output' => $validated['output'],
                'obstacle' => $validated['obstacle'] ?? null,
                'solution' => $validated['solution'] ?? null,
                'documentation_path' => $documentationPath,
                'documentation_url' => $validated['documentation_url'] ?? null,
                'status' => 'submitted',
                'supervisor_note' => null,
            ]);

            DB::table('internships')
                ->where('id', $internship->id)
                ->where('status', 'approved')
                ->update([
                    'status' => 'in_progress',
                    'updated_at' => now(),
                ]);
        });

        return back()->with('success', 'Catatan logbook berhasil disimpan dan diteruskan ke Dosen Pembimbing.');
    }

    public function update(Request $request, InternshipLog $log): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        // Ensure ownership
        $internship = $log->internship;
        $isOwner = $internship->student_id === $student->id ||
            $internship->group?->members()->where('student_id', $student->id)->exists();

        if (! $isOwner) {
            abort(403);
        }

        if ($internship->status === 'completed') {
            return back()->with('error', 'KP sudah selesai (lulus sidang). Catatan logbook tidak dapat diubah.');
        }

        if ($log->status !== 'revision') {
            return back()->with('error', 'Hanya logbook yang diminta untuk diperbaiki yang dapat diubah.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'activity' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'description' => ['required', 'string', 'max:5000'],
            'output' => ['required', 'string', 'max:5000'],
            'obstacle' => ['nullable', 'string', 'max:5000'],
            'solution' => ['nullable', 'string', 'max:5000'],
            'documentation_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'documentation_url' => ['nullable', 'url:http,https', 'max:2048'],
        ]);

        $documentationPath = $log->documentation_path;
        if ($request->hasFile('documentation_file')) {
            $documentationPath = UploadStorage::store($request->file('documentation_file'), 'logbooks');
        }

        $log->update([
            ...$validated,
            'documentation_path' => $documentationPath,
            'documentation_url' => $validated['documentation_url'] ?? null,
            'status' => 'submitted',
            'supervisor_note' => null,
        ]);

        return back()->with('success', 'Perbaikan catatan logbook berhasil disimpan.');
    }

    private function logbookEligibleInternshipQuery(Student $student, bool $allowCompleted = true): Builder
    {
        $statuses = $allowCompleted ? ['in_progress', 'completed'] : ['in_progress'];

        return Internship::query()
            ->where(function ($query) use ($student): void {
                $query->where('student_id', $student->id)
                    ->orWhereHas('group.members', fn ($sub) => $sub->where('student_id', $student->id));
            })
            ->where(function ($query) use ($statuses): void {
                $query->whereIn('status', $statuses)
                    ->orWhere(function ($query): void {
                        $query->where('status', 'approved')
                            ->whereDate('start_date', '<=', now('Asia/Jakarta')->toDateString());
                    });
            })
            ->latest('id');
    }
}
