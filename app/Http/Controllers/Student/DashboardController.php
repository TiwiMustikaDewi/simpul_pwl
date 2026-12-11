<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Internship;
use App\Models\Notification;
use App\Support\KpClassification;
use App\Support\KpPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $student = $user->student;

        // Active / latest internship for this student
        $internship = null;
        $rejectedApplications = collect();
        if ($student) {
            $studentScope = function ($query) use ($student): void {
                $query->where('student_id', $student->id)
                    ->orWhereHas('group.members', function ($q) use ($student): void {
                        $q->where('student_id', $student->id);
                    });
            };

            $internship = Internship::with([
                'company',
                'supervisor.user',
                'group.members.student.user',
                'logs' => fn ($q) => $q->orderByDesc('date')->limit(5),
                'reports' => fn ($q) => $q->latest()->limit(3),
                'sidang',
                'experience',
            ])
                ->where($studentScope)
                ->latest()
                ->first();

            $rejectedApplications = Internship::with('company')
                ->where($studentScope)
                ->where('status', 'rejected')
                ->latest()
                ->get();
        }

        // Determine actual classification & step from database state
        $classification = $internship ? KpClassification::forModel($internship) : null;
        $currentStep = 1;
        if ($internship && $classification) {
            if (in_array($classification['substage'], ['pending_verification', 'letter_issued', 'confirmation_pending'], true)) {
                $currentStep = 1;
            } elseif ($classification['substage'] === 'approved_prep') {
                $currentStep = 2;
            } elseif ($classification['substage'] === 'field_work') {
                $currentStep = 3;
            } elseif ($classification['substage'] === 'post_kp') {
                $currentStep = 4;
            } elseif ($classification['substage'] === 'completed_all') {
                $currentStep = 5;
            }
        }

        // Available companies count & preview
        $companies = Company::with(['internships.group', 'internships.student.user'])
            ->orderByDesc('created_at')
            ->orderBy('name')
            ->limit(4)
            ->get();

        // Recent notifications
        $notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('student.dashboard', [
            'user' => $user,
            'student' => $student,
            'internship' => $internship,
            'rejectedApplications' => $rejectedApplications,
            'classification' => $classification,
            'companies' => $companies,
            'notifications' => $notifications,
            'currentStep' => $currentStep,
            'currentPeriod' => KpPeriod::current(),
        ]);
    }
}
