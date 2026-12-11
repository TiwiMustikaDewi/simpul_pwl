@extends('layouts.admin')

@section('title', $title)

@push('styles')
<style>
    .app-detail-shell {
        display: grid;
        gap: 18px;
    }

    .app-hero-card {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        padding: 20px 24px;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        border: 1px solid var(--border);
        border-radius: 16px;
    }

    .app-hero-title {
        margin: 6px 0 4px;
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.35;
    }

    .app-hero-sub {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        font-size: 13px;
        color: var(--muted);
    }

    .app-code-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
        font-size: 11.5px;
        font-weight: 700;
    }

    .app-detail-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(320px, 0.95fr);
        gap: 18px;
        align-items: start;
    }

    .app-detail-col {
        display: grid;
        gap: 18px;
        min-width: 0;
    }

    .app-card {
        padding: 20px 22px;
        background: #ffffff;
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .app-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }

    .app-card-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
    }

    .app-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .app-info-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        min-width: 0;
    }

    .app-info-item.is-wide {
        grid-column: 1 / -1;
    }

    .app-info-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: #eff6ff;
        color: #2563eb;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .app-info-content {
        min-width: 0;
        font-size: 12.5px;
        line-height: 1.45;
        color: #334155;
        overflow-wrap: anywhere;
    }

    .app-info-label {
        display: block;
        font-size: 10.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin-bottom: 2px;
    }

    .app-doc-list {
        display: grid;
        gap: 10px;
    }

    .app-doc-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }

    .app-doc-info {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .app-doc-info strong {
        display: block;
        font-size: 13px;
        color: #0f172a;
    }

    .app-doc-info small {
        display: block;
        font-size: 11.5px;
        color: #64748b;
    }

    .app-preview-box {
        margin-top: 12px;
        padding: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        text-align: center;
    }

    .app-preview-box img {
        display: block;
        margin: 0 auto;
        max-width: 100%;
        max-height: 300px;
        object-fit: contain;
        border-radius: 8px;
    }

    .app-preview-box iframe {
        width: 100%;
        height: 340px;
        border: 0;
        border-radius: 8px;
        background: #ffffff;
    }

    .app-hint {
        display: block;
        margin-top: 3px;
        font-size: 11.5px;
        font-weight: 400;
        color: #64748b;
    }

    .app-note-box {
        padding: 12px 14px;
        border-radius: 11px;
        font-size: 12.5px;
        line-height: 1.5;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #334155;
    }

    .app-note-box.is-info {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1e3a8a;
    }

    .app-note-box.is-danger {
        background: #fef2f2;
        border-color: #fecaca;
        color: #7f1d1d;
    }

    .app-member-chips {
        display: grid;
        gap: 8px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .app-member-chips li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 12px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 12.5px;
        color: #0f172a;
    }

    @media (max-width: 1024px) {
        .app-detail-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {
        .app-info-grid {
            grid-template-columns: 1fr;
        }

        .app-hero-card,
        .app-card {
            padding: 16px;
        }
    }
</style>
@endpush

@section('content')
    @php
        $appCode = \App\Support\ApplicationCode::format((int) $application->id, $application->application_code);
        $periodLabel = \App\Support\KpPeriod::formatLabel(
            $application->academic_year ?? null,
            isset($application->kp_period) ? (int) $application->kp_period : null,
            $application->start_date
        );
        $isConfirmationPending = $application->status === 'letter_issued'
            && ($application->company_confirmation_status ?? null) === 'pending';
        $statusLabel = $isConfirmationPending
            ? (($application->company_confirmation_type ?? null) === 'rejected' ? 'Verifikasi Konfirmasi Ditolak' : 'Verifikasi Konfirmasi Diterima')
            : ([
                'pending' => 'Menunggu verifikasi',
                'letter_issued' => 'Surat rekomendasi terbit',
                'approved' => 'Diterima instansi',
                'rejected' => 'Pengajuan Ditolak',
                'in_progress' => 'Sedang berjalan',
                'completed' => 'Selesai',
            ][$application->status] ?? $application->status);
    @endphp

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
                <p>Periksa ringkasan berkas dan verifikasi hasil pengajuan KP.</p>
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

    <div class="app-detail-shell">
        <!-- HEADER SUMMARY CARD -->
        <section class="app-hero-card">
            <div style="min-width: 0; flex: 1;">
                <span class="app-code-chip">{{ $appCode }} · {{ $application->type === 'group' ? 'Kelompok' : 'Individu' }}</span>
                <h2 class="app-hero-title">{{ $application->title }}</h2>
                <div class="app-hero-sub">
                    <strong>{{ $application->student_name }}</strong>
                    <span>·</span>
                    <span>NPM {{ $application->npm }}</span>
                    <span>·</span>
                    <span>{{ $application->company_name }}</span>
                </div>
            </div>
            <span class="status-pill {{ $isConfirmationPending ? 'pending' : $application->status }}">
                {{ $statusLabel }}
            </span>
        </section>

        <div class="app-detail-grid">
            <!-- LEFT COLUMN: INFORMASI & BERKAS -->
            <div class="app-detail-col">
                <section class="app-card">
                    <div class="app-card-head">
                        <h3 class="app-card-title">
                            <iconify-icon icon="lucide:user-round" width="17" height="17" style="color: #2563eb;"></iconify-icon>
                            <span>Informasi Pengajuan &amp; Mahasiswa</span>
                        </h3>
                    </div>

                    <div class="app-info-grid">
                        <div class="app-info-item">
                            <div class="app-info-icon"><iconify-icon icon="lucide:building-2" width="16" height="16"></iconify-icon></div>
                            <div class="app-info-content">
                                <span class="app-info-label">Instansi</span>
                                {{ $application->company_name }}@if (! empty($application->company_city)) ({{ $application->company_city }})@endif
                            </div>
                        </div>

                        <div class="app-info-item">
                            <div class="app-info-icon"><iconify-icon icon="lucide:calendar-range" width="16" height="16"></iconify-icon></div>
                            <div class="app-info-content">
                                <span class="app-info-label">Periode KP</span>
                                {{ $periodLabel }}<br>
                                <span style="color: #64748b;">{{ $application->start_date }} – {{ $application->end_date }}</span>
                            </div>
                        </div>

                        <div class="app-info-item">
                            <div class="app-info-icon"><iconify-icon icon="lucide:graduation-cap" width="16" height="16"></iconify-icon></div>
                            <div class="app-info-content">
                                <span class="app-info-label">Pembimbing</span>
                                {{ $application->supervisor_name ?? 'Belum ditetapkan' }}
                            </div>
                        </div>

                        <div class="app-info-item">
                            <div class="app-info-icon"><iconify-icon icon="lucide:mail" width="16" height="16"></iconify-icon></div>
                            <div class="app-info-content">
                                <span class="app-info-label">Kontak Mahasiswa</span>
                                <span>Email mahasiswa: {{ $application->student_email }}</span>
                                @if (! empty($application->student_phone))
                                    <br><span style="color: #64748b;">{{ $application->student_phone }}</span>
                                @endif
                            </div>
                        </div>

                        @if (! empty($application->student_faculty) || ! empty($application->student_major))
                            <div class="app-info-item is-wide">
                                <div class="app-info-icon"><iconify-icon icon="lucide:book-open" width="16" height="16"></iconify-icon></div>
                                <div class="app-info-content">
                                    <span class="app-info-label">Akademik</span>
                                    @if (! empty($application->student_major))
                                        <span>Program studi: {{ $application->student_major }}</span>
                                    @endif
                                    @if (! empty($application->student_faculty))
                                        <br><span style="color: #64748b;">{{ $application->student_faculty }}</span>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if (! empty($application->company_address))
                            <div class="app-info-item is-wide">
                                <div class="app-info-icon"><iconify-icon icon="lucide:map-pin" width="16" height="16"></iconify-icon></div>
                                <div class="app-info-content">
                                    <span class="app-info-label">Alamat Instansi</span>
                                    {{ $application->company_address }}
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                @if ($application->type === 'group' && isset($groupMembers) && $groupMembers->isNotEmpty())
                    <section class="app-card">
                        <div class="app-card-head">
                            <h3 class="app-card-title">
                                <iconify-icon icon="lucide:users" width="17" height="17" style="color: #2563eb;"></iconify-icon>
                                <span>Anggota Kelompok ({{ $groupMembers->count() }} mahasiswa)</span>
                            </h3>
                        </div>
                        <ul class="app-member-chips">
                            @foreach ($groupMembers as $member)
                                <li>
                                    <span>{{ $member->student_name }} ({{ $member->npm }})</span>
                                    <span class="small-badge">{{ $member->role === 'leader' ? '· Ketua' : '· Anggota' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="app-card">
                    <div class="app-card-head">
                        <h3 class="app-card-title">
                            <iconify-icon icon="lucide:folder-open" width="17" height="17" style="color: #2563eb;"></iconify-icon>
                            <span>Berkas Persyaratan</span>
                        </h3>
                    </div>

                    <div class="app-doc-list">
                        <div class="app-doc-row">
                            <div class="app-doc-info">
                                <div class="app-info-icon"><iconify-icon icon="lucide:file-text" width="16" height="16"></iconify-icon></div>
                                <div>
                                    <strong>KRS Semester Terakhir</strong>
                                    <small>{{ ! empty($application->krs_path) ? 'Berkas tersedia' : 'Belum diunggah' }}</small>
                                </div>
                            </div>
                            @if (! empty($application->krs_path))
                                <a href="{{ route('admin.applications.document', [$application->id, 'krs']) }}" target="_blank" class="btn btn-outline btn-sm">Lihat</a>
                            @else
                                <span class="status-pill rejected">Kosong</span>
                            @endif
                        </div>

                        <div class="app-doc-row">
                            <div class="app-doc-info">
                                <div class="app-info-icon"><iconify-icon icon="lucide:file-spreadsheet" width="16" height="16"></iconify-icon></div>
                                <div>
                                    <strong>Transkrip Nilai</strong>
                                    <small>{{ ! empty($application->transcript_path) ? 'Berkas tersedia' : 'Belum diunggah' }}</small>
                                </div>
                            </div>
                            @if (! empty($application->transcript_path))
                                <a href="{{ route('admin.applications.document', [$application->id, 'transcript']) }}" target="_blank" class="btn btn-outline btn-sm">Lihat</a>
                            @else
                                <span class="status-pill rejected">Kosong</span>
                            @endif
                        </div>

                        <div class="app-doc-row">
                            <div class="app-doc-info">
                                <div class="app-info-icon"><iconify-icon icon="lucide:file-check-2" width="16" height="16"></iconify-icon></div>
                                <div>
                                    <strong>Surat Rekomendasi KP</strong>
                                    <small>
                                        @if (! empty($application->letter_number))
                                            No: {{ $application->letter_number }}
                                            @if (! empty($application->letter_issued_at))
                                                · {{ \Illuminate\Support\Carbon::parse($application->letter_issued_at)->format('d M Y') }}
                                            @endif
                                        @else
                                            Belum diterbitkan
                                        @endif
                                    </small>
                                </div>
                            </div>
                            @if (! empty($application->recommendation_letter_path))
                                <a href="{{ route('admin.applications.document', [$application->id, 'letter']) }}" target="_blank" class="btn btn-outline btn-sm">Lihat</a>
                            @else
                                <span class="status-pill rejected">Surat rekomendasi belum diunggah</span>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            <!-- RIGHT COLUMN: KONFIRMASI & AKSI VERIFIKASI -->
            <div class="app-detail-col">
                @if (! empty($application->company_confirmation_type))
                    <section class="app-card">
                        <div class="app-card-head">
                            <h3 class="app-card-title">
                                <iconify-icon icon="lucide:file-badge" width="17" height="17" style="color: #2563eb;"></iconify-icon>
                                <span>Konfirmasi Pengumuman dari Mahasiswa</span>
                            </h3>
                            <span class="status-pill {{ ($application->company_confirmation_status ?? null) === 'approved' ? 'approved' : (($application->company_confirmation_status ?? null) === 'rejected' ? 'rejected' : 'pending') }}">
                                {{ [
                                    'pending' => 'Menunggu Verifikasi',
                                    'approved' => 'Diverifikasi Admin',
                                    'rejected' => 'Perlu Unggah Ulang',
                                ][$application->company_confirmation_status ?? 'pending'] ?? 'Menunggu Verifikasi' }}
                            </span>
                        </div>

                        <div class="app-info-grid" style="grid-template-columns: 1fr;">
                            <div class="app-info-item">
                                <div class="app-info-icon" style="background: {{ $application->company_confirmation_type === 'accepted' ? '#ecfdf5' : '#fef2f2' }}; color: {{ $application->company_confirmation_type === 'accepted' ? '#15803d' : '#b91c1c' }};">
                                    <iconify-icon icon="{{ $application->company_confirmation_type === 'accepted' ? 'lucide:check-circle-2' : 'lucide:x-circle' }}" width="16" height="16"></iconify-icon>
                                </div>
                                <div class="app-info-content">
                                    <span class="app-info-label">Hasil dari Instansi</span>
                                    <strong style="color: {{ $application->company_confirmation_type === 'accepted' ? '#15803d' : '#b91c1c' }};">
                                        {{ $application->company_confirmation_type === 'accepted' ? 'Diterima di Instansi' : 'Pengajuan Ditolak Instansi' }}
                                    </strong>
                                    @if (! empty($application->company_confirmed_at))
                                        <br><span style="color: #64748b;">Dikirim {{ \Illuminate\Support\Carbon::parse($application->company_confirmed_at)->format('d M Y, H:i') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($application->student_rejection_reason)
                            <div class="app-note-box is-danger" style="margin-top: 10px;">
                                <strong>Alasan Penolakan:</strong> {{ $application->student_rejection_reason }}
                            </div>
                        @endif

                        @if (! empty($application->company_confirmation_letter_path))
                            <div style="margin-top: 12px;">
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                                    <strong style="font-size: 12.5px; color: #0f172a;">
                                        {{ $application->company_confirmation_type === 'rejected' ? 'Surat Penolakan Instansi' : 'Surat Balasan Instansi' }}
                                    </strong>
                                    <a href="{{ route('admin.applications.document', [$application->id, 'confirmation']) }}" target="_blank" class="btn btn-outline btn-sm">
                                        Buka di Tab Baru
                                    </a>
                                </div>

                                @if ($confirmationExtension === 'pdf')
                                    <div class="app-preview-box">
                                        <iframe
                                            src="{{ route('admin.applications.document', [$application->id, 'confirmation']) }}"
                                            title="Pratinjau Surat Balasan Instansi"
                                        ></iframe>
                                    </div>
                                @elseif (in_array($confirmationExtension, ['jpg', 'jpeg', 'png'], true))
                                    <div class="app-preview-box">
                                        <img
                                            src="{{ route('admin.applications.document', [$application->id, 'confirmation']) }}"
                                            alt="Pratinjau Surat Balasan Instansi"
                                        >
                                    </div>
                                @endif
                            </div>
                        @endif
                    </section>
                @endif

                <section class="app-card">
                    <div class="app-card-head">
                        <h3 class="app-card-title">
                            <iconify-icon icon="lucide:shield-check" width="17" height="17" style="color: #2563eb;"></iconify-icon>
                            <span>Keputusan &amp; Catatan</span>
                        </h3>
                    </div>

                    @if ($application->admin_note)
                        <div class="app-note-box is-info" style="margin-bottom: 12px;">
                            <strong>Catatan Admin:</strong> {{ $application->admin_note }}
                        </div>
                    @endif

                    @if ($application->student_rejection_reason && empty($application->company_confirmation_type))
                        <div class="app-note-box is-danger" style="margin-bottom: 12px;">
                            <strong>Alasan Penolakan:</strong> {{ $application->student_rejection_reason }}
                        </div>
                    @endif

                    @if ($canVerifyConfirmation)
                        <form action="{{ route('admin.applications.verify-confirmation', $application->id) }}" method="POST" class="workflow-form">
                            @csrf

                            <div class="app-note-box is-info">
                                @if ($application->company_confirmation_type === 'accepted')
                                    Setujui jika surat balasan valid agar status menjadi <strong>Diterima Instansi</strong> dan lanjut ke penetapan dosen pembimbing.
                                @else
                                    Setujui jika surat penolakan valid agar mahasiswa dapat mengajukan KP ke instansi lain.
                                @endif
                            </div>

                            <label class="form-field">
                                <span>
                                    Catatan Verifikasi
                                    <small class="app-hint">Opsional saat menyetujui; wajib diisi jika menolak bukti.</small>
                                </span>
                                <textarea class="form-control" name="admin_note" rows="3" maxlength="5000" placeholder="Tuliskan catatan untuk mahasiswa...">{{ old('admin_note') }}</textarea>
                            </label>

                            <div class="form-actions">
                                <button class="btn btn-primary" type="submit" name="decision" value="approve">
                                    {{ $application->company_confirmation_type === 'accepted' ? 'Setujui Konfirmasi Diterima (Lanjut ke Pembimbing)' : 'Setujui Konfirmasi Ditolak' }}
                                </button>
                                <button class="btn btn-danger" type="submit" name="decision" value="reject">
                                    Tolak Bukti &amp; Minta Unggah Ulang
                                </button>
                            </div>
                        </form>
                    @elseif ($canChangeDecision)
                        <form action="{{ route('admin.applications.review', $application->id) }}" method="POST" enctype="multipart/form-data" class="workflow-form">
                            @csrf

                            <label class="form-field">
                                <span>
                                    Nomor Surat Rekomendasi
                                    <small class="app-hint">Opsional, dibuat otomatis bila dikosongkan.</small>
                                </span>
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
                                <span>
                                    File Surat Rekomendasi
                                    <small class="app-hint">Wajib saat menyetujui · PDF/DOC/DOCX maks. 5 MB.</small>
                                </span>
                                <input
                                    class="form-control"
                                    type="file"
                                    name="recommendation_letter_file"
                                    accept=".pdf,.doc,.docx"
                                >
                            </label>

                            <label class="form-field">
                                <span>
                                    Catatan / Alasan Penolakan
                                    <small class="app-hint">Wajib diisi saat menolak pengajuan.</small>
                                </span>
                                <textarea class="form-control" name="admin_note" rows="3" maxlength="5000" placeholder="Contoh: KRS harus ditandatangani Dosen PA.">{{ old('admin_note', $application->admin_note) }}</textarea>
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
                        <div class="app-note-box" role="status">
                            @if ($application->status === 'rejected' && $application->student_rejection_reason)
                                Pengajuan telah resmi ditolak oleh instansi berdasarkan konfirmasi mahasiswa.
                            @elseif ($application->status === 'approved' && empty($application->supervisor_name))
                                Status sudah diterima instansi. Lanjutkan penetapan dosen pembimbing di menu <strong>Kelompok &amp; Pembimbing</strong>.
                                <div style="margin-top: 10px;">
                                    <a href="{{ route('admin.groups.index') }}" class="btn btn-primary btn-sm">Tetapkan Dosen Pembimbing</a>
                                </div>
                            @else
                                Keputusan terkunci karena KP sudah berjalan atau selesai.
                            @endif
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
