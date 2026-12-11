@extends('layouts.dosen')

@section('title', 'Profil Dosen')

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('dosen.dashboard') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Dashboard"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>Profil Dosen Pembimbing</h1>
                <p>Kelola foto profil, data identitas akademik, nomor kontak, dan pantau ringkasan rekam bimbingan Anda.</p>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="notice notice-success" role="status">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Terjadi kesalahan validasi:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $cleanName = preg_replace('/^(Dr\.|Prof\.|Ir\.|Drs\.|H\.|Hj\.|Ing\.)\s+/i', '', $user->name);
        $parts = array_values(array_filter(explode(' ', trim($cleanName))));
        $profInitials = count($parts) >= 2 ? strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1)) : strtoupper(substr($cleanName, 0, 2));
    @endphp

    <div style="max-width: 860px; display: grid; gap: 20px;">
        <!-- FORM EDIT PROFIL -->
        <section class="panel workflow-panel">
            <div class="panel-title">
                <h2>Informasi Akun &amp; Identitas Dosen</h2>
                <span class="small-badge">Dosen Pembimbing</span>
            </div>

            @include('partials.avatar-editor', [
                'user' => $user,
                'initials' => $profInitials ?: 'DP',
                'uploadRoute' => route('dosen.profile.avatar'),
                'deleteRoute' => route('dosen.profile.avatar.destroy'),
                'roleLabel' => 'Foto Profil Dosen',
            ])

            <form action="{{ route('dosen.profile.update') }}" method="POST" class="workflow-form form-grid">
                @csrf
                @method('PUT')

                <label class="form-field form-field-wide">
                    <span>Nama Lengkap &amp; Gelar <span class="required-star" aria-hidden="true">*</span></span>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        class="form-control"
                        required
                        maxlength="255"
                    >
                    <small style="color: var(--muted); font-size: 12px;">Sertakan gelar akademik lengkap (contoh: Dr. Budi Santoso, M.Kom.).</small>
                </label>

                <label class="form-field">
                    <span>Alamat Email (Login)</span>
                    <input
                        type="email"
                        value="{{ $user->email }}"
                        class="form-control"
                        disabled
                        style="background: #f1f4f9; cursor: not-allowed;"
                    >
                    <small style="color: var(--muted); font-size: 12px;">Email dikelola oleh akun sistem SSO.</small>
                </label>

                <label class="form-field">
                    <span>Nomor Induk Pegawai (NIP) <span class="required-star" aria-hidden="true">*</span></span>
                    <input
                        type="text"
                        name="nip"
                        value="{{ old('nip', $supervisor->nip) }}"
                        class="form-control"
                        required
                        maxlength="50"
                    >
                    <small style="color: var(--muted); font-size: 12px;">NIP resmi untuk berita acara &amp; penilaian.</small>
                </label>

                <label class="form-field">
                    <span>Jurusan / Program Studi <span class="required-star" aria-hidden="true">*</span></span>
                    <input
                        type="text"
                        name="department"
                        value="{{ old('department', $supervisor->department) }}"
                        class="form-control"
                        required
                        maxlength="255"
                    >
                    <small style="color: var(--muted); font-size: 12px;">Contoh: Ilmu Komputer, Sistem Informasi.</small>
                </label>

                <label class="form-field">
                    <span>Nomor Telepon / WhatsApp</span>
                    <input
                        type="text"
                        name="phone"
                        value="{{ old('phone', $supervisor->phone) }}"
                        class="form-control"
                        placeholder="Contoh: 081234567890"
                        maxlength="50"
                    >
                    <small style="color: var(--muted); font-size: 12px;">Nomor kontak untuk koordinasi bimbingan.</small>
                </label>

                <div class="form-field-wide form-actions" style="margin-top: 8px;">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
                </div>
            </form>
        </section>

        @include('partials.password-change-card', [
            'action' => route('dosen.profile.password'),
        ])

        <!-- KARTU RINGKASAN REKAM BIMBINGAN -->
        <section class="panel workflow-panel">
            <div class="panel-title">
                <h2>Rekapitulasi Bimbingan</h2>
                <span class="small-badge">Statistik Akademik</span>
            </div>

            <div style="display: flex; align-items: center; gap: 14px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
                <div class="avatar" style="width: 52px; height: 52px; font-size: 17px; font-weight: 600; background: linear-gradient(135deg, #e0efff, #cce4fc); color: var(--blue-dark); overflow: hidden; box-shadow: 0 4px 10px #173b6710;">
                    @if ($user->avatarUrl())
                        <img src="{{ $user->avatarUrl() }}" alt="Foto profil {{ $user->name }}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                    @else
                        {{ $profInitials ?: 'DP' }}
                    @endif
                </div>
                <div style="min-width: 0;">
                    <strong style="font-size: 15.5px; font-weight: 600; color: #0f172a; display: block; overflow-wrap: anywhere;">{{ $user->name }}</strong>
                    <span style="font-size: 12.5px; color: var(--muted); font-weight: 400;">NIP: {{ $supervisor->nip }}</span>
                    <span style="font-size: 12.5px; color: var(--blue); font-weight: 500; display: block; margin-top: 2px;">{{ $supervisor->department }}</span>
                </div>
            </div>

            <div class="detail-grid" style="margin-top: 16px;">
                <div class="detail-item">
                    <span class="label">Total Mahasiswa Bimbingan</span>
                    <span class="val">{{ $stats['total_students'] }} Orang</span>
                </div>

                <div class="detail-item">
                    <span class="label">Bimbingan Sedang Aktif</span>
                    <span class="val" style="color: var(--blue);">{{ $stats['active_students'] }} Orang</span>
                </div>

                <div class="detail-item">
                    <span class="label">Bimbingan Selesai / Lulus</span>
                    <span class="val" style="color: var(--green);">{{ $stats['completed_students'] }} Orang</span>
                </div>

                <div class="detail-item">
                    <span class="label">Catatan Logbook Ditinjau</span>
                    <span class="val">{{ $stats['reviewed_logs'] }} Kegiatan</span>
                </div>

                <div class="detail-item">
                    <span class="label">Laporan Akhir Dievaluasi</span>
                    <span class="val">{{ $stats['reviewed_reports'] }} Berkas</span>
                </div>
            </div>

            <div style="margin-top: 16px; padding: 14px 16px; background: var(--blue-light); border-radius: 12px; font-size: 13px; line-height: 1.75; color: var(--text);">
                <div style="display: flex; align-items: center; gap: 7px; color: var(--blue-dark); font-weight: 600; margin-bottom: 6px;">
                    <iconify-icon icon="lucide:clipboard-list" width="16" height="16" aria-hidden="true"></iconify-icon>
                    <span>Panduan Peran Dosen Pembimbing:</span>
                </div>
                <ul style="padding-left: 18px; color: #405779;">
                    <li>Lakukan verifikasi berkala pada catatan kegiatan logbook mahasiswa setiap minggunya.</li>
                    <li>Berikan catatan bimbingan atau instruksi perbaikan bila terdapat aktivitas yang belum sesuai.</li>
                    <li>Periksa berkas draf laporan akhir KP dan berikan persetujuan sebelum mahasiswa melaksanakan sidang.</li>
                    <li>Lakukan evaluasi, berita acara, dan penginputan nilai pada pelaksanaan sidang Kuliah Praktik.</li>
                </ul>
            </div>
        </section>
    </div>
@endsection
