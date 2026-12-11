@extends('layouts.student')

@section('title', 'Logbook Kegiatan Harian KP')

@push('styles')
<style>
    .logbook-input-grid {
        display: grid;
        grid-template-columns: 220px 1fr;
        gap: 16px;
        margin-bottom: 14px;
    }

    .logbook-input-grid > div {
        min-width: 0;
    }

    @media (max-width: 640px) {
        .logbook-input-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }

    .logbook-control {
        width: 100%;
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
        padding: 10px 12px;
        border: 1px solid var(--border);
        border-radius: 8px;
        font-size: 13px;
        background: #ffffff;
        color: var(--text);
        transition: border-color .15s ease, box-shadow .15s ease;
    }

    .logbook-control:focus {
        outline: none;
        border-color: var(--brand-primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .logbook-revision-row td {
        padding: 0 14px 16px;
        background: #fffbeb;
        border-bottom: 1px solid var(--border);
    }

    .logbook-revision-panel {
        border: 1px solid #fde68a;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
    }

    .logbook-revision-summary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 700;
        color: #1d4ed8;
        list-style: none;
    }

    .logbook-revision-summary::-webkit-details-marker {
        display: none;
    }

    .logbook-revision-body {
        padding: 16px 18px 18px;
        border-top: 1px dashed #fde68a;
        background: #f8fbff;
    }

    .logbook-field-label {
        display: block;
        font-weight: 600;
        font-size: 12.5px;
        color: #334155;
        margin-bottom: 5px;
    }
</style>
@endpush

@section('content')
<div class="student-page-header-inline" style="margin-bottom: 24px;">
    <a href="{{ route('mahasiswa.dashboard') }}" class="student-back-button" aria-label="Kembali ke Dashboard">
        <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
    </a>
    <div>
        <h2 style="font-size: clamp(19px, 4.5vw, 22px); font-weight: 700; color: var(--text); margin: 0; line-height: 1.3;">Logbook Kegiatan Harian Kuliah Praktik</h2>
        <p style="font-size: 13px; color: var(--muted); margin-top: 4px; margin-bottom: 0;">
            Catat aktivitas kerja harian selama KP agar dapat dipantau dan divalidasi oleh dosen pembimbing.
        </p>
    </div>
</div>

@if (! $internship)
    <div class="panel" style="text-align: center; padding: 40px;">
        <div style="margin-bottom: 14px;">
            <iconify-icon icon="lucide:clipboard-list" width="42" height="42" style="color: #94a3b8;"></iconify-icon>
        </div>
        <h3 style="font-size: 16px; font-weight: 700;">Logbook Belum Tersedia</h3>
        <p style="font-size: 13px; color: var(--muted); max-width: 480px; margin: 4px auto 16px;">
            Logbook dapat diisi setelah pengajuan KP disetujui dan tanggal mulai KP tercapai. Pastikan Dosen Pembimbing telah ditetapkan agar catatan dapat ditinjau.
        </p>
        <a href="{{ route('mahasiswa.dashboard') }}" class="btn-brand">
            Lihat Status KP
        </a>
    </div>
@else
    <!-- HEADER RINGKASAN KP AKTIF -->
    <div class="panel" style="margin-bottom: 24px; background: #f8fbff; border-left: 4px solid var(--brand-primary);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <div style="font-size: 11px; font-weight: 600; color: var(--muted);">INSTANSI TEMPAT KP:</div>
                <div style="font-size: 16px; font-weight: 700; color: var(--brand-dark);">{{ $internship->company->name }}</div>
                <div style="font-size: 12.5px; color: var(--text); margin-top: 2px;">
                    Dosen Pembimbing: <strong>{{ $internship->supervisor?->user?->name ?? 'Menunggu penetapan' }}</strong>
                </div>
            </div>

            <div style="text-align: right;">
                <div style="font-size: 11px; color: var(--muted);">TOTAL LOGBOOK:</div>
                <div style="font-size: 20px; font-weight: 800; color: var(--brand-primary);">{{ $logs->count() }} Kegiatan</div>
            </div>
        </div>
    </div>

    <!-- FORM INPUT LOGBOOK HARIAN -->
    @if ($internship->status === 'completed')
        <div class="panel" style="margin-bottom: 24px; background: #ecfdf5; border: 1px solid #a7f3d0;">
            <h3 style="font-size: 15px; font-weight: 700; color: #065f46; margin-bottom: 6px; display: flex; align-items: center; gap: 8px;">
                <iconify-icon icon="lucide:lock" width="17" height="17"></iconify-icon>
                <span>Logbook Ditutup (KP Selesai / Lulus Sidang)</span>
            </h3>
            <p style="font-size: 13px; color: #047857; margin: 0;">
                Pelaksanaan KP Anda sudah berstatus selesai. Anda tetap dapat melihat arsip catatan logbook di bawah ini, namun logbook baru atau perubahan catatan tidak dapat dilakukan lagi.
            </p>
        </div>
    @else
    <div class="panel" style="margin-bottom: 24px;">
        <h3 style="font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
            <iconify-icon icon="lucide:pen-line" width="17" height="17" style="color: var(--brand-primary);"></iconify-icon>
            <span>Tambah Catatan Kegiatan Harian</span>
        </h3>

        <form action="{{ route('mahasiswa.logbook.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            @if ($errors->any())
                <div role="alert" style="margin-bottom: 16px; padding: 12px 14px; border: 1px solid #fecaca; border-radius: 8px; background: #fef2f2; color: #991b1b; font-size: 12.5px;">
                    <strong>Periksa kembali catatan kegiatan:</strong>
                    <ul style="padding-left: 18px; margin-top: 6px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="logbook-input-grid">
                <div>
                    <label for="date" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                        Hari &amp; Tanggal <span style="color: #ef4444; font-weight: 700;">*</span>
                    </label>
                    <input
                        type="date"
                        name="date"
                        id="date"
                        value="{{ old('date', date('Y-m-d')) }}"
                        required
                        style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                    >
                </div>

                <div>
                    <label for="activity" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                        Ringkasan Kegiatan / Judul Aktivitas <span style="color: #ef4444; font-weight: 700;">*</span>
                    </label>
                    <input
                        type="text"
                        name="activity"
                        id="activity"
                        value="{{ old('activity') }}"
                        required
                        placeholder="Contoh: Analisis kebutuhan fungsional dan perancangan database PostgreSQL"
                        style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                    >
                </div>
            </div>

            <div class="logbook-input-grid">
                <div>
                    <label for="start_time" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                        Jam Mulai (WIB) <span style="color: #ef4444; font-weight: 700;">*</span>
                    </label>
                    <input
                        type="time"
                        name="start_time"
                        id="start_time"
                        value="{{ old('start_time') }}"
                        required
                        style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                    >
                </div>

                <div>
                    <label for="end_time" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                        Jam Selesai (WIB) <span style="color: #ef4444; font-weight: 700;">*</span>
                    </label>
                    <input
                        type="time"
                        name="end_time"
                        id="end_time"
                        value="{{ old('end_time') }}"
                        required
                        style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                    >
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label for="description" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                    Deskripsi Aktivitas <span style="color: #ef4444; font-weight: 700;">*</span>
                </label>
                <textarea
                    name="description"
                    id="description"
                    rows="3"
                    required
                    maxlength="5000"
                    placeholder="Jelaskan bagian spesifik yang dikerjakan. Contoh: merancang alur autentikasi dan menguji validasi form login."
                    style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                >{{ old('description') }}</textarea>
            </div>

            <div style="margin-bottom: 16px;">
                <label for="output" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                    Output / Hasil yang Dicapai <span style="color: #ef4444; font-weight: 700;">*</span>
                </label>
                <textarea
                    name="output"
                    id="output"
                    rows="2"
                    required
                    maxlength="5000"
                    placeholder="Contoh: wireframe halaman beranda selesai atau 2 endpoint API berhasil diuji."
                    style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                >{{ old('output') }}</textarea>
            </div>

            <div class="logbook-input-grid">
                <div>
                    <label for="obstacle" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                        Kendala <span style="color: var(--muted);">(Opsional)</span>
                    </label>
                    <textarea
                        name="obstacle"
                        id="obstacle"
                        rows="2"
                        maxlength="5000"
                        placeholder="Jelaskan kendala yang ditemui, jika ada."
                        style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                    >{{ old('obstacle') }}</textarea>
                </div>

                <div>
                    <label for="solution" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                        Solusi <span style="color: var(--muted);">(Opsional)</span>
                    </label>
                    <textarea
                        name="solution"
                        id="solution"
                        rows="2"
                        maxlength="5000"
                        placeholder="Jelaskan cara mengatasi kendala tersebut, jika ada."
                        style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                    >{{ old('solution') }}</textarea>
                </div>
            </div>

            <div class="logbook-input-grid">
                <div>
                    <label for="documentation_file" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                        Dokumentasi / Paraf <span style="color: #ef4444; font-weight: 700;">*</span>
                    </label>
                    <input
                        type="file"
                        name="documentation_file"
                        id="documentation_file"
                        accept=".jpg,.jpeg,.png,.pdf"
                        style="width: 100%; padding: 8px; border: 1px solid var(--border); border-radius: 8px; font-size: 12px;"
                    >
                    <small style="display: block; color: var(--muted); margin-top: 4px;">JPG, PNG, atau PDF; maksimal 10 MB.</small>
                </div>

                <div>
                    <label for="documentation_url" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                        atau Tautan Dokumentasi
                    </label>
                    <input
                        type="url"
                        name="documentation_url"
                        id="documentation_url"
                        value="{{ old('documentation_url') }}"
                        maxlength="2048"
                        placeholder="https://..."
                        style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                    >
                    <small style="display: block; color: var(--muted); margin-top: 4px;">Unggah file atau isi tautan; minimal salah satu wajib.</small>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end;">
                <button type="submit" class="btn-brand">
                    Simpan &amp; Kirim ke Pembimbing
                </button>
            </div>
        </form>
    </div>
    @endif

    <!-- DAFTAR LOGBOOK -->
    <div class="panel">
        <h3 style="font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
            <iconify-icon icon="lucide:history" width="18" height="18" style="color: var(--brand-primary);"></iconify-icon>
            <span>Riwayat Logbook Kegiatan</span>
        </h3>

        @if ($logs->isNotEmpty())
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="background: #f8fbff; border-bottom: 2px solid var(--border); text-align: left;">
                            <th style="padding: 12px 14px;">Hari &amp; Tanggal</th>
                            <th style="padding: 12px 14px;">Jam Kerja</th>
                            <th style="padding: 12px 14px;">Aktivitas</th>
                            <th style="padding: 12px 14px;">Rincian Kegiatan</th>
                            <th style="padding: 12px 14px;">Status Validasi</th>
                            <th style="padding: 12px 14px;">Catatan Dosen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 12px 14px; white-space: nowrap; font-weight: 600; color: #475569;">
                                    {{ $log->date->locale('id')->translatedFormat('l, d F Y') }}
                                </td>
                                <td style="padding: 12px 14px; white-space: nowrap; color: #475569;">
                                    @if ($log->start_time && $log->end_time)
                                        {{ \Carbon\Carbon::parse($log->start_time)->format('H.i') }}–{{ \Carbon\Carbon::parse($log->end_time)->format('H.i') }} WIB
                                    @else
                                        Belum dicatat
                                    @endif
                                </td>
                                <td style="padding: 12px 14px; font-weight: 600; color: var(--text);">
                                    {{ $log->activity }}
                                </td>
                                <td style="padding: 12px 14px; color: #334155; line-height: 1.4;">
                                    <details>
                                        <summary style="cursor: pointer; color: var(--brand-primary); font-weight: 600;">Lihat detail kegiatan</summary>
                                        <div style="min-width: 240px; padding-top: 8px; white-space: pre-line;">
                                            <strong>Deskripsi aktivitas</strong>
                                            <p>{{ $log->description }}</p>
                                            <strong>Output / hasil</strong>
                                            <p>{{ $log->output ?? 'Belum dicatat' }}</p>
                                            @if ($log->obstacle)
                                                <strong>Kendala</strong>
                                                <p>{{ $log->obstacle }}</p>
                                            @endif
                                            @if ($log->solution)
                                                <strong>Solusi</strong>
                                                <p>{{ $log->solution }}</p>
                                            @endif
                                            @if ($log->documentation_path)
                                                <a href="{{ \App\Support\UploadStorage::url($log->documentation_path) }}" target="_blank" rel="noopener noreferrer">Lihat file dokumentasi</a>
                                            @endif
                                            @if ($log->documentation_url)
                                                <a href="{{ $log->documentation_url }}" target="_blank" rel="noopener noreferrer">Buka tautan dokumentasi</a>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                                <td style="padding: 12px 14px; white-space: nowrap;">
                                    <span class="badge-quota {{ $log->status === 'approved' ? 'success' : ($log->status === 'revision' ? 'danger' : 'warning') }}">
                                        {{ [
                                            'submitted' => 'Menunggu',
                                            'approved' => 'Disetujui',
                                            'revision' => 'Perlu Perbaikan',
                                        ][$log->status] ?? strtoupper($log->status) }}
                                    </span>
                                </td>
                                <td style="padding: 12px 14px; font-size: 12px; color: {{ $log->supervisor_note ? '#b45309' : '#94a3b8' }};">
                                    {{ $log->supervisor_note ?? 'Belum ada catatan' }}
                                    @if ($log->status === 'revision' && $internship->status !== 'completed')
                                        <div style="margin-top: 6px;">
                                            <span style="display: inline-block; font-size: 11px; font-weight: 600; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 2px 8px; border-radius: 999px;">
                                                Perlu diperbaiki di bawah
                                            </span>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                            @if ($log->status === 'revision' && $internship->status !== 'completed')
                                <tr class="logbook-revision-row">
                                    <td colspan="6">
                                        <details class="logbook-revision-panel" @if ($errors->any()) open @endif>
                                            <summary class="logbook-revision-summary">
                                                <iconify-icon icon="lucide:edit-3" width="15" height="15"></iconify-icon>
                                                <span>Perbaiki Logbook ({{ $log->date->locale('id')->translatedFormat('d M Y') }} · {{ $log->activity }})</span>
                                            </summary>
                                            <div class="logbook-revision-body">
                                                <form action="{{ route('mahasiswa.logbook.update', $log) }}" method="POST" enctype="multipart/form-data">
                                                    @csrf
                                                    @method('PUT')

                                                    <div class="logbook-input-grid">
                                                        <div>
                                                            <label for="rev-date-{{ $log->id }}" class="logbook-field-label">Hari &amp; Tanggal <span style="color: #ef4444;">*</span></label>
                                                            <input id="rev-date-{{ $log->id }}" type="date" name="date" class="logbook-control" value="{{ old('date', $log->date->format('Y-m-d')) }}" required>
                                                        </div>
                                                        <div>
                                                            <label for="rev-activity-{{ $log->id }}" class="logbook-field-label">Ringkasan Kegiatan / Judul Aktivitas <span style="color: #ef4444;">*</span></label>
                                                            <input id="rev-activity-{{ $log->id }}" type="text" name="activity" class="logbook-control" value="{{ old('activity', $log->activity) }}" maxlength="255" required>
                                                        </div>
                                                    </div>

                                                    <div class="logbook-input-grid">
                                                        <div>
                                                            <label for="rev-start-{{ $log->id }}" class="logbook-field-label">Jam Mulai (WIB) <span style="color: #ef4444;">*</span></label>
                                                            <input id="rev-start-{{ $log->id }}" type="time" name="start_time" class="logbook-control" value="{{ old('start_time', $log->start_time ? \Carbon\Carbon::parse($log->start_time)->format('H:i') : '') }}" required>
                                                        </div>
                                                        <div>
                                                            <label for="rev-end-{{ $log->id }}" class="logbook-field-label">Jam Selesai (WIB) <span style="color: #ef4444;">*</span></label>
                                                            <input id="rev-end-{{ $log->id }}" type="time" name="end_time" class="logbook-control" value="{{ old('end_time', $log->end_time ? \Carbon\Carbon::parse($log->end_time)->format('H:i') : '') }}" required>
                                                        </div>
                                                    </div>

                                                    <div style="margin-bottom: 14px;">
                                                        <label for="rev-desc-{{ $log->id }}" class="logbook-field-label">Deskripsi Aktivitas <span style="color: #ef4444;">*</span></label>
                                                        <textarea id="rev-desc-{{ $log->id }}" name="description" class="logbook-control" rows="3" maxlength="5000" required>{{ old('description', $log->description) }}</textarea>
                                                    </div>

                                                    <div style="margin-bottom: 14px;">
                                                        <label for="rev-output-{{ $log->id }}" class="logbook-field-label">Output / Hasil yang Dicapai <span style="color: #ef4444;">*</span></label>
                                                        <textarea id="rev-output-{{ $log->id }}" name="output" class="logbook-control" rows="2" maxlength="5000" required>{{ old('output', $log->output) }}</textarea>
                                                    </div>

                                                    <div class="logbook-input-grid">
                                                        <div>
                                                            <label for="rev-obstacle-{{ $log->id }}" class="logbook-field-label">Kendala <span style="color: var(--muted);">(Opsional)</span></label>
                                                            <textarea id="rev-obstacle-{{ $log->id }}" name="obstacle" class="logbook-control" rows="2" maxlength="5000">{{ old('obstacle', $log->obstacle) }}</textarea>
                                                        </div>
                                                        <div>
                                                            <label for="rev-solution-{{ $log->id }}" class="logbook-field-label">Solusi <span style="color: var(--muted);">(Opsional)</span></label>
                                                            <textarea id="rev-solution-{{ $log->id }}" name="solution" class="logbook-control" rows="2" maxlength="5000">{{ old('solution', $log->solution) }}</textarea>
                                                        </div>
                                                    </div>

                                                    <div class="logbook-input-grid">
                                                        <div>
                                                            <label for="rev-doc-{{ $log->id }}" class="logbook-field-label">Dokumentasi Baru (Opsional)</label>
                                                            <input id="rev-doc-{{ $log->id }}" type="file" name="documentation_file" class="logbook-control" accept=".jpg,.jpeg,.png,.pdf">
                                                            <small style="display: block; color: var(--muted); margin-top: 4px;">JPG, PNG, atau PDF; maksimal 10 MB.</small>
                                                        </div>
                                                        <div>
                                                            <label for="rev-url-{{ $log->id }}" class="logbook-field-label">Tautan Dokumentasi</label>
                                                            <input id="rev-url-{{ $log->id }}" type="url" name="documentation_url" class="logbook-control" value="{{ old('documentation_url', $log->documentation_url) }}" maxlength="2048" placeholder="https://...">
                                                        </div>
                                                    </div>

                                                    <div style="display: flex; justify-content: flex-end; margin-top: 8px;">
                                                        <button type="submit" class="btn-brand">Kirim Perbaikan Logbook</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="text-align: center; color: var(--muted); padding: 30px;">
                Belum ada catatan kegiatan harian yang disimpan. Isi formulir di atas untuk memulai logbook pertamamu!
            </div>
        @endif
    </div>
@endif
@endsection
