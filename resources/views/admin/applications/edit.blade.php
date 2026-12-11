@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('admin.applications.index') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Verifikasi Pengajuan"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>{{ $title }}</h1>
                <p>Tinjau detail pengajuan dan perbarui keputusan verifikasi.</p>
            </div>
        </div>
    </div>

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Keputusan belum dapat disimpan:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel workflow-panel application-edit-panel">
        <div class="workflow-card-heading">
            <div>
                <h2>{{ $application->title }}</h2>
                <p>{{ $application->student_name }} · {{ $application->npm }}</p>
            </div>
            <span class="status-pill {{ $application->status }}">
                {{ [
                    'pending' => 'Menunggu verifikasi',
                    'letter_issued' => 'Surat rekomendasi terbit',
                    'approved' => 'Diterima instansi',
                    'rejected' => 'Pengajuan Ditolak',
                    'in_progress' => 'Sedang berjalan',
                    'completed' => 'Selesai',
                ][$application->status] ?? $application->status }}
            </span>
        </div>

        <div class="workflow-meta">
            <span>ID Pengajuan: {{ \App\Support\ApplicationCode::format((int) $application->id, $application->application_code) }}</span>
            <span>Perusahaan: {{ $application->company_name }}@if (! empty($application->company_city)) ({{ $application->company_city }})@endif</span>
            <span>{{ $application->type === 'group' ? 'Kelompok' : 'Individu' }}</span>
            <span>{{ \App\Support\KpPeriod::formatLabel($application->academic_year ?? null, isset($application->kp_period) ? (int) $application->kp_period : null, $application->start_date) }} · {{ $application->start_date }} – {{ $application->end_date }}</span>
            <span>Pembimbing: {{ $application->supervisor_name ?? 'Belum ditetapkan' }}</span>
            <span>Email mahasiswa: {{ $application->student_email }}</span>
            @if (! empty($application->student_phone))
                <span>Telepon mahasiswa: {{ $application->student_phone }}</span>
            @endif
            @if (! empty($application->student_faculty))
                <span>Fakultas: {{ $application->student_faculty }}</span>
            @endif
            @if (! empty($application->student_major))
                <span>Program studi: {{ $application->student_major }}</span>
            @endif
        </div>

        @if (! empty($application->company_address))
            <div class="review-note" style="margin-top: 10px;">
                <strong>Alamat instansi tujuan:</strong> {{ $application->company_address }}
            </div>
        @endif

        @if ($application->type === 'group' && isset($groupMembers) && $groupMembers->isNotEmpty())
            <div class="review-note" style="margin-top: 10px;">
                <strong>Anggota Kelompok ({{ $groupMembers->count() }} mahasiswa):</strong>
                <ul style="margin: 6px 0 0 18px; padding: 0;">
                    @foreach ($groupMembers as $member)
                        <li>
                            {{ $member->student_name }} ({{ $member->npm }})
                            @if ($member->role === 'leader')
                                · Ketua
                            @else
                                · Anggota
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="review-note" style="margin-top: 10px;">
            <strong>Dokumen Persyaratan Mahasiswa:</strong>
            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px;">
                @if (! empty($application->krs_path))
                    <a href="{{ route('admin.applications.document', [$application->id, 'krs']) }}" target="_blank" class="btn btn-outline btn-sm">
                        Unduh / Lihat KRS Semester Terakhir
                    </a>
                @else
                    <span class="status-pill rejected">KRS belum diunggah</span>
                @endif

                @if (! empty($application->transcript_path))
                    <a href="{{ route('admin.applications.document', [$application->id, 'transcript']) }}" target="_blank" class="btn btn-outline btn-sm">
                        Unduh / Lihat Transkrip Nilai
                    </a>
                @else
                    <span class="status-pill rejected">Transkrip belum diunggah</span>
                @endif

                @if (! empty($application->recommendation_letter_path))
                    <a href="{{ route('admin.applications.document', [$application->id, 'letter']) }}" target="_blank" class="btn btn-outline btn-sm">
                        Unduh File Surat Rekomendasi
                    </a>
                @else
                    <span class="status-pill rejected">Surat rekomendasi belum diunggah</span>
                @endif
            </div>
            @if (! empty($application->letter_number))
                <p style="margin: 8px 0 0; font-size: 0.9rem;">
                    <strong>Nomor Surat Rekomendasi:</strong> {{ $application->letter_number }}
                    @if (! empty($application->letter_issued_at))
                        · Diterbitkan {{ \Illuminate\Support\Carbon::parse($application->letter_issued_at)->format('d M Y H:i') }}
                    @endif
                </p>
            @endif
        </div>

        @if ($application->admin_note)
            <div class="review-note"><strong>Catatan admin:</strong> {{ $application->admin_note }}</div>
        @endif
        @if ($application->student_rejection_reason)
            <div class="review-note"><strong>Alasan penolakan dari mahasiswa:</strong> {{ $application->student_rejection_reason }}</div>
        @endif

        @if ($canChangeDecision)
            <form action="{{ route('admin.applications.review', $application->id) }}" method="POST" enctype="multipart/form-data" class="workflow-form">
                @csrf

                <label class="form-field">
                    <span>Nomor Surat Rekomendasi (opsional, dibuat otomatis bila dikosongkan)</span>
                    <input
                        class="form-control"
                        type="text"
                        name="letter_number"
                        maxlength="120"
                        value="{{ old('letter_number', $application->letter_number ?? '') }}"
                        placeholder="Contoh: 045/TI-KP/XII/2026"
                    >
                </label>

                <label class="form-field">
                    <span>File Surat Rekomendasi (wajib tersedia saat menyetujui; PDF/DOC/DOCX maks. 5 MB)</span>
                    <input
                        class="form-control"
                        type="file"
                        name="recommendation_letter_file"
                        accept=".pdf,.doc,.docx"
                    >
                </label>

                <label class="form-field">
                    <span>Catatan / Alasan Penolakan (wajib saat menolak agar mahasiswa mengetahui bagian yang perlu diperbaiki)</span>
                    <textarea class="form-control" name="admin_note" rows="3" maxlength="5000" placeholder="Contoh: KRS harus ditandatangani Dosen PA. Silakan lengkapi lalu ajukan kembali.">{{ old('admin_note', $application->admin_note) }}</textarea>
                </label>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit" name="decision" value="letter_issued">
                        {{ $application->status === 'letter_issued' ? 'Perbarui Surat Rekomendasi' : 'Setujui & Terbitkan Surat Rekomendasi' }}
                    </button>
                    @if (in_array($application->status, ['pending', 'letter_issued'], true))
                        <button class="btn btn-danger" type="submit" name="decision" value="rejected">
                            {{ $application->status === 'letter_issued' ? 'Batalkan Surat & Tolak Pengajuan' : 'Tidak setuju (Tolak)' }}
                        </button>
                    @endif
                </div>
            </form>
        @else
            <div class="notice section-gap" role="status">
                @if ($application->status === 'rejected' && $application->student_rejection_reason)
                    Pengajuan telah resmi ditolak oleh instansi berdasarkan konfirmasi mahasiswa.
                @else
                    Keputusan tidak dapat diubah setelah mahasiswa mengonfirmasi diterima instansi atau KP berjalan/selesai.
                @endif
            </div>
        @endif
    </section>
@endsection
