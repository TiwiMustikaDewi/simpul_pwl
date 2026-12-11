<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Models\InternshipReport;
use App\Models\Notification;
use App\Support\UploadStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $student = $user->student;

        $internship = null;
        if ($student) {
            $internship = Internship::with(['company', 'supervisor.user', 'reports' => fn ($q) => $q->latest()])
                ->where(function ($q) use ($student) {
                    $q->where('student_id', $student->id)
                        ->orWhereHas('group.members', fn ($sub) => $sub->where('student_id', $student->id));
                })
                ->whereIn('status', ['in_progress', 'completed'])
                ->first();
        }

        return view('student.reports.index', [
            'internship' => $internship,
            'reports' => $internship?->reports ?? collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        $baseQuery = Internship::query()
            ->where(function ($q) use ($student): void {
                $q->where('student_id', $student->id)
                    ->orWhereHas('group.members', fn ($sub) => $sub->where('student_id', $student->id));
            });

        $internship = (clone $baseQuery)
            ->with('supervisor.user')
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();

        if (! $internship) {
            if ((clone $baseQuery)->where('status', 'completed')->exists()) {
                return back()->with('error', 'KP sudah selesai (lulus sidang). Naskah laporan baru tidak dapat diunggah dan judul KP sudah dikunci.');
            }

            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'report_file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        $reportTitle = trim($validated['title']);
        $path = UploadStorage::store($request->file('report_file'), 'reports');

        DB::transaction(function () use ($internship, $reportTitle, $path, $user): void {
            InternshipReport::create([
                'internship_id' => $internship->id,
                'title' => $reportTitle,
                'file_path' => $path,
                'status' => 'submitted',
                'feedback' => null,
            ]);

            if ($internship->group_id !== null) {
                Internship::where('group_id', $internship->group_id)->update([
                    'title' => $reportTitle,
                ]);
            } else {
                $internship->update([
                    'title' => $reportTitle,
                ]);
            }

            if ($internship->supervisor?->user) {
                Notification::create([
                    'user_id' => $internship->supervisor->user->id,
                    'title' => 'Laporan Akhir KP Diunggah',
                    'message' => "{$user->name} mengunggah naskah laporan akhir \"{$reportTitle}\" untuk ditinjau.",
                    'is_read' => false,
                ]);
            }
        });

        return back()->with('success', 'Naskah laporan akhir berhasil diunggah dan judul KP telah disinkronkan.');
    }
}
