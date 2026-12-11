<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Models\Notification;
use App\Models\SidangKp;
use App\Models\User;
use App\Support\SidangSchedule;
use App\Support\UploadStorage;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SidangController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $student = $user->student;

        $internship = null;
        $sidang = null;
        $displayTitle = null;
        if ($student) {
            $internship = Internship::with([
                'company',
                'supervisor.user',
                'reports' => fn ($q) => $q->orderByDesc('created_at')->orderByDesc('id'),
                'logs',
                'sidang',
            ])
                ->where(function ($q) use ($student): void {
                    $q->where('student_id', $student->id)
                        ->orWhereHas('group.members', fn ($sub) => $sub->where('student_id', $student->id));
                })
                ->whereIn('status', ['in_progress', 'completed'])
                ->first();

            $sidang = $internship?->sidang;
            if ($internship) {
                $preferredReport = $internship->reports->firstWhere('status', 'approved')
                    ?? $internship->reports->first();
                $displayTitle = $preferredReport?->title ?: $internship->title;
            }
        }

        $requirements = $internship
            ? $this->sidangRequirements($internship)
            : ['logs_approved' => false, 'report_approved' => false];
        $requirementsMet = $requirements['logs_approved'] && $requirements['report_approved'];

        $rooms = SidangSchedule::rooms();
        $upcomingBookings = SidangSchedule::upcomingBookings($sidang?->id);
        $bookedSlots = $upcomingBookings->map(fn (object $booking): array => [
            'room' => (string) $booking->room,
            'timestamp' => Carbon::parse($booking->sidang_date)->timestamp * 1000,
            'formatted' => Carbon::parse($booking->sidang_date)->locale('id')->translatedFormat('d M Y, H:i').' WIB',
        ])->values()->all();

        return view('student.sidang.index', [
            'internship' => $internship,
            'sidang' => $sidang,
            'displayTitle' => $displayTitle,
            'requirements' => $requirements,
            'requirementsMet' => $requirementsMet,
            'rooms' => $rooms,
            'upcomingBookings' => $upcomingBookings,
            'bookedSlots' => $bookedSlots,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        $internship = Internship::where(function ($q) use ($student): void {
            $q->where('student_id', $student->id)
                ->orWhereHas('group.members', fn ($sub) => $sub->where('student_id', $student->id));
        })
            ->whereIn('status', ['in_progress', 'completed'])
            ->firstOrFail();

        $internship->load([
            'logs',
            'reports' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
        ]);
        $requirements = $this->sidangRequirements($internship);
        $requirementsMet = $requirements['logs_approved'] && $requirements['report_approved'];

        if (! $requirementsMet) {
            return back()->with('error', 'Pengajuan sidang dapat dilakukan setelah seluruh logbook dan laporan akhir disetujui dosen pembimbing.');
        }

        if ($internship->sidang && $internship->sidang->status !== 'rejected') {
            return back()->with('info', 'Pengajuan sidang sudah terdaftar.');
        }

        $validated = $request->validate([
            'internship_title' => ['nullable', 'string', 'max:255'],
            'proposed_date' => ['required', 'date', 'after:now'],
            'proposed_room' => ['required', 'string', Rule::in(SidangSchedule::rooms())],
            'presentation_file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,zip', 'max:20480'],
            'student_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'proposed_room.required' => 'Pilih salah satu ruang seminar yang tersedia.',
            'proposed_room.in' => 'Ruang seminar yang dipilih tidak valid.',
        ]);

        $finalTitle = trim((string) ($validated['internship_title'] ?? ''));
        if ($finalTitle !== '') {
            if ($internship->group_id !== null) {
                Internship::where('group_id', $internship->group_id)->update(['title' => $finalTitle]);
            } else {
                $internship->update(['title' => $finalTitle]);
            }
        }

        if (SidangSchedule::hasConflict($validated['proposed_date'], $validated['proposed_room'], $internship->sidang?->id)) {
            return back()
                ->withInput()
                ->withErrors([
                    'proposed_room' => "Jadwal pada waktu tersebut di {$validated['proposed_room']} sudah dibooking mahasiswa lain. Silakan pilih ruang atau waktu lain.",
                ]);
        }

        $filePath = $internship->sidang?->presentation_file;
        if ($request->hasFile('presentation_file')) {
            $filePath = UploadStorage::store($request->file('presentation_file'), 'presentation_slides');
        }

        $payload = [
            'proposed_date' => Carbon::parse($validated['proposed_date']),
            'proposed_room' => $validated['proposed_room'],
            'presentation_file' => $filePath,
            'student_notes' => $validated['student_notes'] ?? null,
            'sidang_date' => null,
            'room' => null,
            'status' => 'submitted',
            'grade' => null,
            'notes' => null,
        ];

        if ($internship->sidang) {
            $internship->sidang->update($payload);
        } else {
            SidangKp::create([
                'internship_id' => $internship->id,
                ...$payload,
            ]);
        }

        $formattedProposal = Carbon::parse($validated['proposed_date'])->locale('id')->translatedFormat('d M Y, H:i').' WIB';
        User::where('role', 'admin')->get()->each(function (User $admin) use ($user, $validated, $formattedProposal): void {
            Notification::create([
                'user_id' => $admin->id,
                'title' => 'Pengajuan Jadwal Sidang KP Baru',
                'message' => "{$user->name} mengajukan sidang KP di {$validated['proposed_room']} pada {$formattedProposal}. Menunggu ACC Admin.",
                'is_read' => false,
            ]);
        });

        return back()->with('success', 'Pendaftaran sidang KP berhasil diajukan! Usulan jadwal & ruang seminar Anda telah dikirim ke Admin Jurusan untuk di-ACC.');
    }

    /**
     * @return array{logs_approved: bool, report_approved: bool}
     */
    private function sidangRequirements(Internship $internship): array
    {
        return [
            'logs_approved' => $internship->logs->isNotEmpty()
                && $internship->logs->every(fn ($log): bool => $log->status === 'approved'),
            'report_approved' => $internship->reports->first()?->status === 'approved',
        ];
    }
}
