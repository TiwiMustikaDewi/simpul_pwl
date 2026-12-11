<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\PeopleController as AdminPeopleController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\WorkflowController as AdminWorkflowController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dosen\BimbinganController as DosenBimbinganController;
use App\Http\Controllers\Dosen\DashboardController as DosenDashboardController;
use App\Http\Controllers\Dosen\LogbookController as DosenLogbookController;
use App\Http\Controllers\Dosen\NotificationController as DosenNotificationController;
use App\Http\Controllers\Dosen\ProfileController as DosenProfileController;
use App\Http\Controllers\Dosen\ReportController as DosenReportController;
use App\Http\Controllers\Dosen\SidangController as DosenSidangController;
use App\Http\Controllers\Student\ApplicationController as StudentApplicationController;
use App\Http\Controllers\Student\CompanyController as StudentCompanyController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ExperienceController as StudentExperienceController;
use App\Http\Controllers\Student\LogbookController as StudentLogbookController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\ReportController as StudentReportController;
use App\Http\Controllers\Student\SidangController as StudentSidangController;
use App\Support\UploadStorage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.process');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])
        ->name('password.request');

    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])
        ->name('password.reset');

    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])
        ->name('dashboard');

    Route::get('/notifications/unread-count', function () {
        return response()->json([
            'count' => auth()->user()->notifications()->where('is_read', false)->count(),
        ]);
    })->name('notifications.unread-count');

    Route::post('/session/heartbeat', function () {
        return response()->noContent();
    })->name('session.heartbeat');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/notifikasi', [AdminNotificationController::class, 'index'])
            ->name('notifications.index');
        Route::patch('/notifikasi/{notification}/baca', [AdminNotificationController::class, 'markAsRead'])
            ->whereNumber('notification')
            ->name('notifications.read');
        Route::post('/notifikasi/baca-semua', [AdminNotificationController::class, 'markAllAsRead'])
            ->name('notifications.read-all');
        Route::delete('/notifikasi/{notification}', [AdminNotificationController::class, 'destroy'])
            ->whereNumber('notification')
            ->name('notifications.destroy');

        Route::get('/pengguna', [AdminPeopleController::class, 'index'])
            ->name('pengguna.index');
        Route::get('/pengguna/tambah/{role}', [AdminPeopleController::class, 'create'])
            ->whereIn('role', ['student', 'supervisor'])
            ->name('pengguna.create');
        Route::post('/pengguna', [AdminPeopleController::class, 'store'])
            ->name('pengguna.store');
        Route::get('/pengguna/{person}/edit', [AdminPeopleController::class, 'edit'])
            ->name('pengguna.edit');
        Route::put('/pengguna/{person}', [AdminPeopleController::class, 'update'])
            ->name('pengguna.update');
        Route::delete('/pengguna/{person}', [AdminPeopleController::class, 'destroy'])
            ->name('pengguna.destroy');

        Route::get('/perusahaan', [AdminWorkflowController::class, 'companies'])
            ->name('companies.index');
        Route::get('/perusahaan/{company}', [AdminWorkflowController::class, 'showCompany'])
            ->whereNumber('company')
            ->name('companies.show');
        Route::get('/perusahaan/{company}/edit', [AdminWorkflowController::class, 'editCompany'])
            ->whereNumber('company')
            ->name('companies.edit');
        Route::post('/perusahaan', [AdminWorkflowController::class, 'storeCompany'])
            ->name('companies.store');
        Route::put('/perusahaan/{company}', [AdminWorkflowController::class, 'updateCompany'])
            ->whereNumber('company')
            ->name('companies.update');

        Route::get('/pengajuan', [AdminWorkflowController::class, 'applications'])
            ->name('applications.index');
        Route::get('/pengajuan/{internship}/edit', [AdminWorkflowController::class, 'editApplication'])
            ->whereNumber('internship')
            ->name('applications.edit');
        Route::get('/pengajuan/{internship}/dokumen/{document}', [AdminWorkflowController::class, 'downloadApplicationDocument'])
            ->whereNumber('internship')
            ->whereIn('document', ['krs', 'transcript', 'letter', 'confirmation'])
            ->name('applications.document');
        Route::post('/pengajuan/{internship}/verifikasi', [AdminWorkflowController::class, 'reviewApplication'])
            ->whereNumber('internship')
            ->name('applications.review');
        Route::post('/pengajuan/{internship}/verifikasi-konfirmasi', [AdminWorkflowController::class, 'verifyConfirmation'])
            ->whereNumber('internship')
            ->name('applications.verify-confirmation');

        Route::get('/kelompok', [AdminWorkflowController::class, 'groups'])
            ->name('groups.index');
        Route::post('/kelompok/{internship}/pembimbing', [AdminWorkflowController::class, 'assignSupervisor'])
            ->whereNumber('internship')
            ->name('groups.assign-supervisor');

        Route::get('/monitoring', [AdminWorkflowController::class, 'monitoring'])
            ->name('monitoring.index');
        Route::get('/monitoring/{internship}/logbook', [AdminWorkflowController::class, 'showMonitoringLogbook'])
            ->whereNumber('internship')
            ->name('monitoring.logbook');
        Route::get('/monitoring/{internship}/reports', [AdminWorkflowController::class, 'showMonitoringReports'])
            ->whereNumber('internship')
            ->name('monitoring.reports');
        Route::get('/monitoring/{internship}/reports/{report}/download', [AdminWorkflowController::class, 'downloadMonitoringReport'])
            ->whereNumber('internship')
            ->whereNumber('report')
            ->name('monitoring.reports.download');
        Route::get('/monitoring/{internship}/status', [AdminWorkflowController::class, 'editMonitoringStatus'])
            ->whereNumber('internship')
            ->name('monitoring.status.edit');
        Route::patch('/monitoring/{internship}/status', [AdminWorkflowController::class, 'updateMonitoringStatus'])
            ->whereNumber('internship')
            ->name('monitoring.status.update');

        Route::get('/sidang', [AdminWorkflowController::class, 'sidang'])
            ->name('sidang.index');
        Route::put('/sidang/{sidang}/jadwal', [AdminWorkflowController::class, 'scheduleSidang'])
            ->whereNumber('sidang')
            ->name('sidang.schedule');
        Route::patch('/sidang/{sidang}/tolak', [AdminWorkflowController::class, 'rejectSidang'])
            ->whereNumber('sidang')
            ->name('sidang.reject');

        Route::get('/pengalaman', [AdminWorkflowController::class, 'experiences'])
            ->name('experiences.index');
        Route::get('/pengalaman/{experience}', [AdminWorkflowController::class, 'showExperience'])
            ->whereNumber('experience')
            ->name('experiences.show');
        Route::patch('/pengalaman/{experience}/moderasi', [AdminWorkflowController::class, 'moderateExperience'])
            ->whereNumber('experience')
            ->name('experiences.moderate');
        Route::patch('/pengalaman/{experience}/validasi', [AdminWorkflowController::class, 'validateExperience'])
            ->whereNumber('experience')
            ->name('experiences.validate');

        // Profil Admin
        Route::get('/profil', [AdminProfileController::class, 'index'])
            ->name('profile.index');
        Route::put('/profil', [AdminProfileController::class, 'update'])
            ->name('profile.update');
        Route::put('/profil/password', [AdminProfileController::class, 'updatePassword'])
            ->name('profile.password');
        Route::post('/profil/foto', [AdminProfileController::class, 'updateAvatar'])
            ->name('profile.avatar');
        Route::delete('/profil/foto', [AdminProfileController::class, 'destroyAvatar'])
            ->name('profile.avatar.destroy');
    });

Route::middleware(['auth', 'role:student'])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');

        // Eksplorasi Perusahaan & Rekam Jejak Alumni
        Route::get('/perusahaan', [StudentCompanyController::class, 'index'])->name('companies.index');
        Route::get('/perusahaan/{company}', [StudentCompanyController::class, 'show'])
            ->whereNumber('company')
            ->name('companies.show');

        // Pengajuan Kesiapan KP
        Route::get('/pengajuan', [StudentApplicationController::class, 'create'])->name('applications.create');
        Route::post('/pengajuan', [StudentApplicationController::class, 'store'])->name('applications.store');
        Route::get('/pengajuan/{internship}/ubah', [StudentApplicationController::class, 'edit'])
            ->whereNumber('internship')
            ->name('applications.edit');
        Route::put('/pengajuan/{internship}', [StudentApplicationController::class, 'update'])
            ->whereNumber('internship')
            ->name('applications.update');
        Route::get('/pengajuan/{internship}/surat-rekomendasi', [StudentApplicationController::class, 'downloadRecommendationLetter'])
            ->whereNumber('internship')
            ->name('applications.recommendation-letter');
        Route::get('/pengajuan/{internship}/surat-balasan', [StudentApplicationController::class, 'downloadConfirmationLetter'])
            ->whereNumber('internship')
            ->name('applications.confirmation-letter');
        Route::get('/pengajuan/{internship}/konfirmasi-diterima', [StudentApplicationController::class, 'showConfirmAcceptance'])
            ->whereNumber('internship')
            ->name('applications.confirm-acceptance.show');
        Route::post('/pengajuan/{internship}/konfirmasi-diterima', [StudentApplicationController::class, 'confirmAcceptance'])
            ->whereNumber('internship')
            ->name('applications.confirm-acceptance');
        Route::get('/pengajuan/{internship}/konfirmasi-ditolak', [StudentApplicationController::class, 'showConfirmRejection'])
            ->whereNumber('internship')
            ->name('applications.confirm-rejection.show');
        Route::post('/pengajuan/{internship}/konfirmasi-ditolak', [StudentApplicationController::class, 'confirmRejection'])
            ->whereNumber('internship')
            ->name('applications.confirm-rejection');
        Route::post('/pengajuan/{internship}/batal', [StudentApplicationController::class, 'cancel'])
            ->whereNumber('internship')
            ->name('applications.cancel');

        // Logbook Harian
        Route::get('/logbook', [StudentLogbookController::class, 'index'])->name('logbook.index');
        Route::post('/logbook', [StudentLogbookController::class, 'store'])->name('logbook.store');
        Route::put('/logbook/{log}', [StudentLogbookController::class, 'update'])
            ->whereNumber('log')
            ->name('logbook.update');

        // Laporan Akhir KP
        Route::get('/laporan', [StudentReportController::class, 'index'])->name('reports.index');
        Route::post('/laporan', [StudentReportController::class, 'store'])->name('reports.store');

        // Pendaftaran Sidang KP
        Route::get('/sidang', [StudentSidangController::class, 'index'])->name('sidang.index');
        Route::post('/sidang', [StudentSidangController::class, 'store'])->name('sidang.store');

        // Ulasan Pengalaman Alumni
        Route::get('/pengalaman', [StudentExperienceController::class, 'index'])->name('experiences.index');
        Route::get('/pengalaman/tulis', [StudentExperienceController::class, 'create'])->name('experiences.create');
        Route::post('/pengalaman', [StudentExperienceController::class, 'store'])->name('experiences.store');

        // Pusat Notifikasi Mahasiswa
        Route::get('/notifikasi', [StudentNotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifikasi/{notification}/baca', [StudentNotificationController::class, 'markAsRead'])
            ->whereNumber('notification')
            ->name('notifications.read');
        Route::post('/notifikasi/baca-semua', [StudentNotificationController::class, 'markAllAsRead'])
            ->name('notifications.read-all');
        Route::delete('/notifikasi/{notification}', [StudentNotificationController::class, 'destroy'])
            ->whereNumber('notification')
            ->name('notifications.destroy');

        // Profil Mahasiswa
        Route::get('/profil', [StudentProfileController::class, 'index'])->name('profile.index');
        Route::put('/profil', [StudentProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/password', [StudentProfileController::class, 'updatePassword'])->name('profile.password');
        Route::post('/profil/foto', [StudentProfileController::class, 'updateAvatar'])->name('profile.avatar');
        Route::delete('/profil/foto', [StudentProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    });

Route::middleware(['auth', 'role:supervisor'])
    ->prefix('dosen')
    ->name('dosen.')
    ->group(function () {
        Route::get('/dashboard', [DosenDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/notifikasi', [DosenNotificationController::class, 'index'])
            ->name('notifications.index');
        Route::patch('/notifikasi/{notification}/baca', [DosenNotificationController::class, 'markAsRead'])
            ->whereNumber('notification')
            ->name('notifications.read');
        Route::post('/notifikasi/baca-semua', [DosenNotificationController::class, 'markAllAsRead'])
            ->name('notifications.read-all');
        Route::delete('/notifikasi/{notification}', [DosenNotificationController::class, 'destroy'])
            ->whereNumber('notification')
            ->name('notifications.destroy');

        // Mahasiswa Bimbingan
        Route::get('/bimbingan', [DosenBimbinganController::class, 'index'])
            ->name('students.index');
        Route::get('/bimbingan/{internship}', [DosenBimbinganController::class, 'show'])
            ->whereNumber('internship')
            ->name('students.show');
        Route::get('/bimbingan/{internship}/logbook', [DosenBimbinganController::class, 'logbook'])
            ->whereNumber('internship')
            ->name('students.logbook');
        Route::get('/bimbingan/{internship}/laporan', [DosenBimbinganController::class, 'reports'])
            ->whereNumber('internship')
            ->name('students.reports');
        Route::get('/bimbingan/{internship}/sidang', [DosenBimbinganController::class, 'sidang'])
            ->whereNumber('internship')
            ->name('students.sidang');

        // Logbook
        Route::get('/logbook', [DosenLogbookController::class, 'index'])
            ->name('logs.index');
        Route::post('/logbook/{log}/review', [DosenLogbookController::class, 'review'])
            ->whereNumber('log')
            ->name('logs.review');

        // Laporan Akhir
        Route::get('/laporan', [DosenReportController::class, 'index'])
            ->name('reports.index');
        Route::post('/laporan/{report}/review', [DosenReportController::class, 'review'])
            ->whereNumber('report')
            ->name('reports.review');
        Route::get('/laporan/{report}/download', [DosenReportController::class, 'download'])
            ->whereNumber('report')
            ->name('reports.download');

        // Sidang & Penilaian
        Route::get('/sidang', [DosenSidangController::class, 'index'])
            ->name('sidang.index');
        Route::post('/sidang/{sidang}/nilai', [DosenSidangController::class, 'grade'])
            ->whereNumber('sidang')
            ->name('sidang.grade');

        // Profil Dosen
        Route::get('/profil', [DosenProfileController::class, 'index'])
            ->name('profile.index');
        Route::put('/profil', [DosenProfileController::class, 'update'])
            ->name('profile.update');
        Route::put('/profil/password', [DosenProfileController::class, 'updatePassword'])
            ->name('profile.password');
        Route::post('/profil/foto', [DosenProfileController::class, 'updateAvatar'])
            ->name('profile.avatar');
        Route::delete('/profil/foto', [DosenProfileController::class, 'destroyAvatar'])
            ->name('profile.avatar.destroy');
    });

Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
    abort_if($cleanPath === '' || str_contains($cleanPath, '..'), 404);

    $disk = UploadStorage::resolveDiskWithFile($cleanPath);
    abort_if($disk === null, 404);

    if ($disk instanceof FilesystemAdapter) {
        return $disk->response($cleanPath, basename($cleanPath), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    abort(404);
})->where('path', '.*')->name('storage.fallback');
