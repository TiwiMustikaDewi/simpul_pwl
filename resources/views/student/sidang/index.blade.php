@extends('layouts.student')

@section('title', 'Pendaftaran & Jadwal Sidang KP')

@push('styles')
<style>
    .sidang-main-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(320px, 1fr);
        gap: 28px;
        align-items: start;
    }

    .sidang-steps-3col {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 22px;
    }

    .sidang-grid-2col {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }

    .sidang-submit-button:disabled,
    .sidang-submit-button:disabled:hover {
        background: #e2e8f0;
        color: #64748b !important;
        border: 1px solid #cbd5e1;
        cursor: not-allowed;
        box-shadow: none;
        transform: none;
        opacity: 1;
    }

    @media (max-width: 1024px) {
        .sidang-main-layout {
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .sidang-steps-3col {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    @media (max-width: 640px) {
        .sidang-grid-2col {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }
</style>
@endpush

@section('content')
<div class="student-page-header-inline" style="margin-bottom: 20px;">
    <a href="{{ route('mahasiswa.dashboard') }}" class="student-back-button" aria-label="Kembali ke Dashboard">
        <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
    </a>
    <div>
        <h1 style="font-size: clamp(20px, 4.5vw, 24px); font-weight: 800; color: #0f172a; letter-spacing: -0.5px; line-height: 1.3; margin: 0 0 6px 0;">
            Pendaftaran &amp; Status Sidang Kuliah Praktik
        </h1>
        <p style="font-size: 13px; color: #64748b; margin: 0; line-height: 1.5;">
            Ajukan jadwal sidang KP serta pantau status pelaksanaan dan nilai akhir Anda.
        </p>
    </div>
</div>

@if (! $internship)
    <div class="panel" style="text-align: center; padding: 48px 24px;">
        <div style="width: 48px; height: 48px; margin: 0 auto 14px; background: #f1f5f9; border-radius: 50%; display: grid; place-items: center;">
            <iconify-icon icon="lucide:graduation-cap" width="26" height="26" style="color: #94a3b8;"></iconify-icon>
        </div>
        <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">Belum Memasuki Tahap Sidang KP</h3>
        <p style="font-size: 13.5px; color: #64748b; max-width: 480px; margin: 0 auto 20px; line-height: 1.6;">
            Pendaftaran sidang KP dibuka setelah tahap pengajuan KP selesai, masa pelaksanaan KP lapangan berjalan, dan draf laporan akhir disiapkan untuk disidangkan.
        </p>
        <a href="{{ route('mahasiswa.applications.create') }}" class="btn-brand">
            <iconify-icon icon="lucide:file-plus" width="16" height="16"></iconify-icon>
            <span>Ajukan Kesiapan KP Sekarang</span>
        </a>
    </div>
@else
    @php
        $sidangStage = \App\Support\KpClassification::forModel($internship);
    @endphp
    @if ($sidangStage['substage'] === 'field_work')
        <div class="alert-box warning" style="margin-bottom: 20px;">
            <iconify-icon icon="lucide:clock" width="18" height="18" aria-hidden="true"></iconify-icon>
            <div>
                <strong>Tahap Aktif Saat Ini: Sedang Berjalan (Pelaksanaan KP &amp; Logbook)</strong> — Masa KP Anda berlangsung hingga {{ $internship->end_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}. Selesaikan kegiatan lapangan dan laporan akhir sebelum menjadwalkan sidang KP.
            </div>
        </div>
    @endif
    <!-- LAYOUT DUA KOLOM SEIMBANG (RESPONSIF MOBILE) -->
    <div class="sidang-main-layout">

        <!-- KOLOM KIRI (KOLOM UTAMA) -->
        <div>
            @if ($sidang)
                <!-- TAHAP 2: SUDAH MENDAFTAR (STATUS PENJADWALAN & EVALUASI SIDANG) -->
                @php
                    $statusMap = [
                        'submitted' => [
                            'bg' => '#fef3c7',
                            'text' => '#b45309',
                            'border' => '#fde68a',
                            'icon' => 'lucide:clock',
                            'label' => 'Menunggu Penjadwalan Admin',
                            'step' => 1
                        ],
                        'scheduled' => [
                            'bg' => '#eff6ff',
                            'text' => '#1d4ed8',
                            'border' => '#bfdbfe',
                            'icon' => 'lucide:calendar-check',
                            'label' => 'Jadwal Telah Ditetapkan',
                            'step' => 2
                        ],
                        'completed' => [
                            'bg' => '#dcfce7',
                            'text' => '#15803d',
                            'border' => '#bbf7d0',
                            'icon' => 'lucide:award',
                            'label' => 'Sidang Telah Selesai (Lulus)',
                            'step' => 3
                        ],
                        'rejected' => [
                            'bg' => '#fee2e2',
                            'text' => '#b91c1c',
                            'border' => '#fecaca',
                            'icon' => 'lucide:alert-triangle',
                            'label' => 'Pengajuan Sidang Ditolak',
                            'step' => 1
                        ],
                    ];
                    $st = $statusMap[$sidang->status] ?? [
                        'bg' => '#f1f5f9',
                        'text' => '#475569',
                        'border' => '#e2e8f0',
                        'icon' => 'lucide:info',
                        'label' => 'Status belum tersedia',
                        'step' => 1
                    ];
                @endphp

                <div class="panel">
                    <div class="panel-title">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <iconify-icon icon="lucide:graduation-cap" width="18" height="18" style="color: var(--brand-primary);"></iconify-icon>
                            <span>Status Pendaftaran Sidang KP</span>
                        </div>
                        <span style="background: {{ $st['bg'] }}; color: {{ $st['text'] }}; border: 1px solid {{ $st['border'] }}; padding: 4px 12px; border-radius: 20px; font-size: 11.5px; font-weight: 500; display: inline-flex; align-items: center; gap: 5px;">
                            <iconify-icon icon="{{ $st['icon'] }}" width="13" height="13"></iconify-icon>
                            <span>{{ $st['label'] }}</span>
                        </span>
                    </div>

                    <!-- STEPPER KEMAJUAN SIDANG -->
                    <div class="sidang-steps-3col">
                        <!-- STEP 1 -->
                        <div style="padding: 12px 14px; border-radius: 10px; border: 1px solid {{ $st['step'] >= 1 ? '#86efac' : '#e2e8f0' }}; background: {{ $st['step'] >= 1 ? '#f0fdf4' : '#ffffff' }};">
                            <div style="font-size: 10.5px; font-weight: 600; text-transform: uppercase; color: {{ $st['step'] >= 1 ? '#15803d' : '#94a3b8' }}; margin-bottom: 2px;">
                                Langkah 1
                            </div>
                            <div style="font-size: 12.5px; font-weight: 600; color: {{ $st['step'] >= 1 ? '#166534' : '#475569' }};">
                                Pengajuan Terkirim
                            </div>
                        </div>

                        <!-- STEP 2 -->
                        <div style="padding: 12px 14px; border-radius: 10px; border: 1px solid {{ $st['step'] >= 2 ? '#86efac' : ($st['step'] == 1 ? '#bfdbfe' : '#e2e8f0') }}; background: {{ $st['step'] >= 2 ? '#f0fdf4' : ($st['step'] == 1 ? '#eff6ff' : '#ffffff') }};">
                            <div style="font-size: 10.5px; font-weight: 600; text-transform: uppercase; color: {{ $st['step'] >= 2 ? '#15803d' : ($st['step'] == 1 ? '#2563eb' : '#94a3b8') }}; margin-bottom: 2px;">
                                Langkah 2
                            </div>
                            <div style="font-size: 12.5px; font-weight: 600; color: {{ $st['step'] >= 2 ? '#166534' : ($st['step'] == 1 ? '#1e40af' : '#475569') }};">
                                Penetapan Jadwal
                            </div>
                        </div>

                        <!-- STEP 3 -->
                        <div style="padding: 12px 14px; border-radius: 10px; border: 1px solid {{ $st['step'] >= 3 ? '#86efac' : '#e2e8f0' }}; background: {{ $st['step'] >= 3 ? '#f0fdf4' : '#ffffff' }};">
                            <div style="font-size: 10.5px; font-weight: 600; text-transform: uppercase; color: {{ $st['step'] >= 3 ? '#15803d' : '#94a3b8' }}; margin-bottom: 2px;">
                                Langkah 3
                            </div>
                            <div style="font-size: 12.5px; font-weight: 600; color: {{ $st['step'] >= 3 ? '#166534' : '#475569' }};">
                                Pelaksanaan &amp; Nilai
                            </div>
                        </div>
                    </div>

                    <!-- RINCIAN JUDUL & MITRA -->
                    <div style="background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%); border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px 22px; margin-bottom: 20px;">
                        <div style="font-size: 16px; font-weight: 600; color: #1e3a8a; line-height: 1.45; margin-bottom: 8px;">
                            {{ $internship->title }}
                        </div>
                        <div style="font-size: 12.5px; color: #475569; display: flex; align-items: center; gap: 6px;">
                            <iconify-icon icon="lucide:building-2" width="14" height="14" style="color: #64748b;"></iconify-icon>
                            <span>{{ $internship->company->name }} ({{ $internship->company->city }})</span>
                        </div>
                    </div>

                    <!-- 4 METADATA CARDS (SEPERTI DASHBOARD) -->
                    <div class="sidang-grid-2col">
                        <!-- JADWAL -->
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px;">
                            <div style="width: 36px; height: 36px; border-radius: 10px; background: #fef3c7; color: #d97706; display: grid; place-items: center; flex-shrink: 0;">
                                <iconify-icon icon="lucide:calendar" width="18" height="18"></iconify-icon>
                            </div>
                            <div style="min-width: 0;">
                                <div style="font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 3px;">
                                    Waktu &amp; Tanggal Sidang
                                </div>
                                <div style="font-weight: 600; font-size: 13px; color: #0f172a; line-height: 1.4;">
                                    @if ($sidang->sidang_date)
                                        {{ $sidang->sidang_date->format('d M Y, H:i') }} WIB
                                    @else
                                        <span>Menunggu Penetapan Admin</span>
                                        @if ($sidang->proposed_date)
                                            <div style="font-size: 11px; font-weight: 500; color: #b45309; margin-top: 3px;">
                                                Usulan: {{ $sidang->proposed_date->format('d M Y, H:i') }} WIB
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- RUANGAN -->
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px;">
                            <div style="width: 36px; height: 36px; border-radius: 10px; background: #eff6ff; color: #2563eb; display: grid; place-items: center; flex-shrink: 0;">
                                <iconify-icon icon="lucide:map-pin" width="18" height="18"></iconify-icon>
                            </div>
                            <div style="min-width: 0;">
                                <div style="font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 3px;">
                                    Ruang / Lokasi Sidang
                                </div>
                                <div style="font-weight: 600; font-size: 13px; color: #0f172a; line-height: 1.4;">
                                    @if ($sidang->room)
                                        {{ $sidang->room }}
                                    @elseif ($sidang->proposed_room)
                                        <span>Menunggu ACC Admin</span>
                                        <div style="font-size: 11px; font-weight: 500; color: #b45309; margin-top: 3px;">
                                            Usulan: {{ $sidang->proposed_room }}
                                        </div>
                                    @else
                                        Menunggu penetapan ruangan
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- PEMBIMBING -->
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px;">
                            <div style="width: 36px; height: 36px; border-radius: 10px; background: #f3e8ff; color: #7c3aed; display: grid; place-items: center; flex-shrink: 0;">
                                <iconify-icon icon="lucide:graduation-cap" width="18" height="18"></iconify-icon>
                            </div>
                            <div style="min-width: 0;">
                                <div style="font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 3px;">
                                    Dosen Pembimbing
                                </div>
                                <div style="font-weight: 600; font-size: 13px; color: #2563eb; line-height: 1.4;">
                                    {{ $internship->supervisor?->user?->name ?? 'Belum ditetapkan' }}
                                </div>
                            </div>
                        </div>

                        <!-- NILAI -->
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px;">
                            <div style="width: 36px; height: 36px; border-radius: 10px; background: #ecfdf5; color: #059669; display: grid; place-items: center; flex-shrink: 0;">
                                <iconify-icon icon="lucide:award" width="18" height="18"></iconify-icon>
                            </div>
                            <div style="min-width: 0;">
                                <div style="font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 3px;">
                                    Nilai Akhir Kelulusan
                                </div>
                                <div style="font-weight: 600; font-size: 13px; color: {{ $sidang->grade ? '#15803d' : '#64748b' }}; line-height: 1.4;">
                                    {{ $sidang->grade ?? 'Belum terbit' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BERKAS & CATATAN PENGAJUAN MAHASISWA -->
                    @if ($sidang->presentation_file || $sidang->student_notes)
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; margin-bottom: 18px;">
                            <div style="font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                                <iconify-icon icon="lucide:file-text" width="14" height="14" style="color: var(--brand-primary);"></iconify-icon>
                                <span>Rincian Pengajuan Anda:</span>
                            </div>
                            @if ($sidang->presentation_file)
                                <div style="font-size: 12px; margin-bottom: 4px; display: flex; align-items: center; gap: 6px;">
                                    <span style="color: #64748b;">Slide Materi Presentasi:</span>
                                    <a href="{{ asset('storage/' . $sidang->presentation_file) }}" target="_blank" style="color: #2563eb; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 3px;">
                                        <iconify-icon icon="lucide:download" width="12" height="12"></iconify-icon>
                                        <span>Unduh Slide</span>
                                    </a>
                                </div>
                            @endif
                            @if ($sidang->student_notes)
                                <div style="font-size: 12px; color: #475569; line-height: 1.5;">
                                    <span style="color: #64748b;">Catatan Mahasiswa:</span> &ldquo;{{ $sidang->student_notes }}&rdquo;
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- CATATAN PENGUJI / ADMIN -->
                    @if ($sidang->notes)
                        <div style="padding: 14px 18px; background: {{ $sidang->status === 'rejected' ? '#fef2f2' : '#eff6ff' }}; border: 1px solid {{ $sidang->status === 'rejected' ? '#fecaca' : '#bfdbfe' }}; border-left: 4px solid {{ $sidang->status === 'rejected' ? '#dc2626' : 'var(--brand-primary)' }}; border-radius: 10px; font-size: 13px; line-height: 1.55;">
                            <div style="font-weight: 600; color: {{ $sidang->status === 'rejected' ? '#991b1b' : '#1d4ed8' }}; margin-bottom: 3px;">
                                {{ $sidang->status === 'rejected' ? 'Alasan Penolakan dari Admin Jurusan:' : 'Catatan Dewan Penguji & Admin:' }}
                            </div>
                            <div style="color: #334155;">{{ $sidang->notes }}</div>
                        </div>
                    @endif

                    <!-- TOMBOL ULASAN JIKA SUDAH SELESAI -->
                    @if ($sidang->status === 'completed')
                        <div style="margin-top: 20px; text-align: center; padding-top: 18px; border-top: 1px solid #f1f5f9;">
                            <a href="{{ route('mahasiswa.experiences.create') }}" class="btn-brand" style="background: #15803d;">
                                <iconify-icon icon="lucide:star" width="16" height="16"></iconify-icon>
                                <span>Bagikan Ulasan Pengalaman Alumni</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            @if (! $sidang || $sidang->status === 'rejected')
                <!-- TAHAP 1 / PENGAJUAN ULANG: FORMULIR PENDAFTARAN SIDANG -->
                <div class="panel">
                    <div class="panel-title">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <iconify-icon icon="lucide:clipboard-check" width="18" height="18" style="color: var(--brand-primary);"></iconify-icon>
                            <span>{{ $sidang?->status === 'rejected' ? 'Formulir Pengajuan Ulang Sidang KP' : 'Formulir Pengajuan Sidang KP' }}</span>
                        </div>
                        <span class="badge-status warning">
                            <iconify-icon icon="lucide:clock" width="12" height="12"></iconify-icon>
                            <span>{{ $sidang?->status === 'rejected' ? 'Perlu Diajukan Ulang' : 'Siap Diajukan' }}</span>
                        </span>
                    </div>

                    <!-- RINGKASAN KP YANG AKAN DIUJIKAN -->
                    <div style="background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%); border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px 22px; margin-bottom: 22px;">
                        <div style="font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b; margin-bottom: 6px;">
                            Judul Kuliah Praktik Yang Diujikan
                        </div>
                        <div style="font-size: 16px; font-weight: 600; color: #1e3a8a; line-height: 1.45; margin-bottom: 12px;">
                            {{ $displayTitle ?: $internship->title }}
                        </div>

                        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 12.5px; color: #475569;">
                            <div style="display: inline-flex; align-items: center; gap: 5px;">
                                <iconify-icon icon="lucide:building-2" width="15" height="15" style="color: #64748b;"></iconify-icon>
                                <span>{{ $internship->company->name }}</span>
                            </div>
                            <span style="color: #cbd5e1;">•</span>
                            <div style="display: inline-flex; align-items: center; gap: 5px;">
                                <iconify-icon icon="lucide:graduation-cap" width="15" height="15" style="color: #64748b;"></iconify-icon>
                                <span>Pembimbing: {{ $internship->supervisor?->user?->name ?? 'Belum ditentukan' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- CHECKLIST KELENGKAPAN SYARAT AKADEMIK -->
                    <div style="margin-bottom: 24px;">
                        <h4 style="font-size: 13.5px; font-weight: 600; color: #0f172a; margin: 0 0 12px 0;">
                            Pemeriksaan Kelayakan Berkas Sidang:
                        </h4>

                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <!-- ITEM 1: LOGBOOK -->
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: {{ $requirements['logs_approved'] ? '#f0fdf4' : '#fffbeb' }}; border: 1px solid {{ $requirements['logs_approved'] ? '#bbf7d0' : '#fde68a' }}; border-radius: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <iconify-icon icon="{{ $requirements['logs_approved'] ? 'lucide:check-circle' : 'lucide:clock-3' }}" width="18" height="18" style="color: {{ $requirements['logs_approved'] ? '#16a34a' : '#d97706' }};"></iconify-icon>
                                    <div style="font-size: 13px; font-weight: 600; color: #166534;">Logbook Aktivitas Kerja Harian ({{ $internship->logs->count() }} kegiatan)</div>
                                </div>
                                <span style="font-size: 11px; font-weight: 500; color: {{ $requirements['logs_approved'] ? '#15803d' : '#b45309' }}; background: {{ $requirements['logs_approved'] ? '#dcfce7' : '#fef3c7' }}; padding: 2px 8px; border-radius: 6px;">
                                    {{ $requirements['logs_approved'] ? 'Disetujui pembimbing' : 'Belum semua disetujui' }}
                                </span>
                            </div>

                            <!-- ITEM 2: LAPORAN AKHIR -->
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: {{ $requirements['report_approved'] ? '#f0fdf4' : '#fffbeb' }}; border: 1px solid {{ $requirements['report_approved'] ? '#bbf7d0' : '#fde68a' }}; border-radius: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <iconify-icon icon="{{ $requirements['report_approved'] ? 'lucide:check-circle' : 'lucide:clock-3' }}" width="18" height="18" style="color: {{ $requirements['report_approved'] ? '#16a34a' : '#d97706' }};"></iconify-icon>
                                    <div style="font-size: 13px; font-weight: 600; color: #166534;">Naskah Laporan Akhir KP</div>
                                </div>
                                <span style="font-size: 11px; font-weight: 500; color: {{ $requirements['report_approved'] ? '#15803d' : '#b45309' }}; background: {{ $requirements['report_approved'] ? '#dcfce7' : '#fef3c7' }}; padding: 2px 8px; border-radius: 6px;">
                                    {{ $requirements['report_approved'] ? 'Disetujui pembimbing' : 'Belum disetujui' }}
                                </span>
                            </div>

                            <!-- ITEM 3: PERSETUJUAN PEMBIMBING -->
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <iconify-icon icon="lucide:check-circle" width="18" height="18" style="color: #16a34a;"></iconify-icon>
                                    <div style="font-size: 13px; font-weight: 600; color: #166534;">Validasi Pembimbing Jurusan</div>
                                </div>
                                <span style="font-size: 11px; font-weight: 500; color: {{ $requirements['report_approved'] && $requirements['logs_approved'] ? '#15803d' : '#b45309' }}; background: {{ $requirements['report_approved'] && $requirements['logs_approved'] ? '#dcfce7' : '#fef3c7' }}; padding: 2px 8px; border-radius: 6px;">
                                    {{ $requirements['report_approved'] && $requirements['logs_approved'] ? 'Persyaratan disetujui' : 'Menunggu persetujuan dosen' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- FORM PENDAFTARAN & USULAN JADWAL -->
                    <form action="{{ route('mahasiswa.sidang.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- JUDUL FINAL SIDANG KP -->
                        <div style="margin-bottom: 20px;">
                            <label for="internship_title" style="display: block; margin-bottom: 8px;">
                                <div style="font-size: 13px; font-weight: 600; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                                    <iconify-icon icon="lucide:file-text" width="15" height="15" style="color: var(--brand-primary);"></iconify-icon>
                                    <span>Judul Kuliah Praktik yang Diujikan</span>
                                </div>
                                <div style="font-size: 11.5px; color: #64748b; font-weight: 400; margin-top: 3px; line-height: 1.4;">
                                    Terisi otomatis dari judul laporan akhir yang diunggah. Anda dapat menyesuaikannya jika ada perbaikan redaksi final.
                                </div>
                            </label>
                            <input
                                type="text"
                                name="internship_title"
                                id="internship_title"
                                value="{{ old('internship_title', $displayTitle ?: $internship->title) }}"
                                maxlength="255"
                                style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px;"
                            >
                        </div>

                        <!-- USULAN TANGGAL & WAKTU PELAKSANAAN -->
                        <div style="margin-bottom: 20px;">
                            <label for="proposed_date" style="display: block; margin-bottom: 6px;">
                                <div style="font-size: 13px; font-weight: 600; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                                    <iconify-icon icon="lucide:calendar" width="15" height="15" style="color: var(--brand-primary);"></iconify-icon>
                                    <span>Usulan Rencana Tanggal &amp; Waktu Sidang <span style="color: #ef4444; font-weight: 700;">*</span></span>
                                </div>
                            </label>
                            <input
                                type="datetime-local"
                                name="proposed_date"
                                id="proposed_date"
                                value="{{ old('proposed_date', $sidang?->proposed_date?->format('Y-m-d\TH:i')) }}"
                                required
                                style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px; background: #ffffff; color: #0f172a;"
                            >
                            @error('proposed_date')
                                <div style="font-size: 11.5px; color: #ef4444; margin-top: 4px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- PILIH RUANG SEMINAR & STATUS KETERSEDIAAN -->
                        <div style="margin-bottom: 20px;">
                            <div style="margin-bottom: 8px;">
                                <div style="font-size: 13px; font-weight: 600; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                                    <iconify-icon icon="lucide:door-open" width="15" height="15" style="color: var(--brand-primary);"></iconify-icon>
                                    <span>Pilih Ruang Seminar <span style="color: #ef4444; font-weight: 700;">*</span></span>
                                </div>
                            </div>

                            <div class="sidang-grid-2col" id="studentRoomGrid" style="margin-bottom: 8px;">
                                @foreach ($rooms as $roomName)
                                    @php
                                        $roomBookings = $upcomingBookings->where('room', $roomName);
                                        $isChecked = old('proposed_room', $sidang?->proposed_room) === $roomName;
                                    @endphp
                                    <label
                                        class="student-room-option"
                                        data-room="{{ $roomName }}"
                                        style="display: flex; flex-direction: column; gap: 6px; padding: 13px 14px; border: 1.5px solid {{ $isChecked ? 'var(--brand-primary)' : '#cbd5e1' }}; border-radius: 12px; background: {{ $isChecked ? '#eff6ff' : '#ffffff' }}; cursor: pointer; transition: all .18s ease;"
                                    >
                                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                            <span style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #0f172a;">
                                                <input
                                                    type="radio"
                                                    name="proposed_room"
                                                    value="{{ $roomName }}"
                                                    {{ $isChecked ? 'checked' : '' }}
                                                    required
                                                >
                                                <span>{{ $roomName }}</span>
                                            </span>
                                            <span
                                                class="room-status-badge"
                                                style="font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 20px; background: #ecfdf5; color: #047857;"
                                            >
                                                Tersedia
                                            </span>
                                        </div>
                                        <div style="font-size: 11px; color: #64748b; line-height: 1.4;">
                                            @if ($roomBookings->isEmpty())
                                                Belum ada jadwal terbooking
                                            @else
                                                {{ $roomBookings->count() }} jadwal terbooking
                                            @endif
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            @error('proposed_room')
                                <div style="font-size: 11.5px; color: #ef4444; margin-top: 4px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- UNGGAH SLIDE PRESENTASI -->
                        <div style="margin-bottom: 20px;">
                            <label for="presentation_file" style="display: block; margin-bottom: 6px;">
                                <div style="font-size: 13px; font-weight: 600; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                                    <iconify-icon icon="lucide:presentation" width="15" height="15" style="color: var(--brand-primary);"></iconify-icon>
                                    <span>Unggah Draf Slide Presentasi Sidang</span>
                                    <span style="font-size: 11px; color: #94a3b8; font-weight: 400;">(Opsional)</span>
                                </div>
                                <div style="font-size: 11.5px; color: #64748b; font-weight: 400; margin-top: 3px; line-height: 1.4;">
                                    PDF, PPT, PPTX, atau ZIP (maksimal 20MB){{ $sidang?->presentation_file ? ' · Kosongkan jika masih memakai slide sebelumnya.' : '' }}
                                </div>
                            </label>
                            <input
                                type="file"
                                name="presentation_file"
                                id="presentation_file"
                                accept=".pdf,.ppt,.pptx,.zip"
                                style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 12.5px; background: #f8fafc;"
                            >
                        </div>

                        <!-- CATATAN / KETERANGAN TAMBAHAN -->
                        <div style="margin-bottom: 20px;">
                            <label for="student_notes" style="display: block; margin-bottom: 6px;">
                                <div style="font-size: 13px; font-weight: 600; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                                    <iconify-icon icon="lucide:message-square" width="15" height="15" style="color: var(--brand-primary);"></iconify-icon>
                                    <span>Catatan Tambahan untuk Admin Jurusan</span>
                                    <span style="font-size: 11px; color: #94a3b8; font-weight: 400;">(Opsional)</span>
                                </div>
                            </label>
                            <textarea
                                name="student_notes"
                                id="student_notes"
                                rows="3"
                                style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px; line-height: 1.5; resize: vertical;"
                            >{{ old('student_notes', $sidang?->student_notes) }}</textarea>
                        </div>

                        <!-- PERNYATAAN INTEGRITAS -->
                        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 14px 16px; margin-bottom: 22px;">
                            <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-size: 12.5px; color: #1e40af; line-height: 1.5;">
                                <input type="checkbox" required style="margin-top: 3px; accent-color: var(--brand-primary);">
                                <span>
                                    Saya menyatakan bahwa seluruh kegiatan logbook dan naskah laporan akhir yang diajukan sudah lengkap serta siap diuji dalam Sidang Kuliah Praktik. <span style="color: #ef4444; font-weight: 700;">*</span>
                                </span>
                            </label>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn-brand sidang-submit-button" style="padding: 12px 28px; font-size: 13.5px;" @if (! $requirementsMet) disabled aria-disabled="true" @endif>
                                <iconify-icon icon="lucide:send" width="16" height="16"></iconify-icon>
                                <span>{{ $sidang?->status === 'rejected' ? 'Ajukan Ulang Pendaftaran Sidang' : 'Ajukan Pendaftaran Sidang Sekarang' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        <!-- KOLOM KANAN (SIDEBAR KETERSEDIAAN RUANG & ALUR KELULUSAN) -->
        <div>
            <!-- PANEL KETERSEDIAAN RUANG SEMINAR -->
            <div class="panel">
                <div class="panel-title">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <iconify-icon icon="lucide:calendar-clock" width="18" height="18" style="color: var(--brand-primary);"></iconify-icon>
                        <span>Jadwal &amp; Ruang Seminar</span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    @foreach ($rooms as $roomName)
                        @php
                            $roomSlots = $upcomingBookings->where('room', $roomName);
                        @endphp
                        <div style="padding: 11px 13px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fbfdff;">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: {{ $roomSlots->isEmpty() ? '0' : '6px' }};">
                                <strong style="font-size: 12.5px; color: #0f172a;">{{ $roomName }}</strong>
                                @if ($roomSlots->isEmpty())
                                    <span style="font-size: 11px; font-weight: 600; color: #047857; background: #ecfdf5; padding: 2px 8px; border-radius: 20px;">
                                        Kosong
                                    </span>
                                @else
                                    <span style="font-size: 11px; font-weight: 600; color: #b45309; background: #fef3c7; padding: 2px 8px; border-radius: 20px;">
                                        {{ $roomSlots->count() }} Terbooking
                                    </span>
                                @endif
                            </div>
                            @if ($roomSlots->isNotEmpty())
                                <ul style="margin: 0; padding-left: 16px; font-size: 11.5px; color: #475569; line-height: 1.55;">
                                    @foreach ($roomSlots->take(4) as $slot)
                                        <li>{{ \Carbon\Carbon::parse($slot->sidang_date)->locale('id')->translatedFormat('d M Y, H:i') }} WIB</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- PANEL ALUR SIDANG KP -->
            <div class="panel">
                <div class="panel-title">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <iconify-icon icon="lucide:route" width="18" height="18" style="color: var(--brand-primary);"></iconify-icon>
                        <span>Alur Pelaksanaan Sidang</span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <div style="display: flex; gap: 12px;">
                        <div style="width: 26px; height: 26px; border-radius: 50%; background: #eff6ff; color: #2563eb; font-size: 12px; font-weight: 600; display: grid; place-items: center; flex-shrink: 0;">
                            1
                        </div>
                        <div>
                            <div style="font-weight: 600; font-size: 13px; color: #0f172a; margin-bottom: 2px;">Pengajuan Pendaftaran</div>
                            <div style="font-size: 12px; color: #64748b; line-height: 1.5;">
                                Mahasiswa mengajukan permohonan sidang setelah logbook dan draf laporan disetujui.
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 12px;">
                        <div style="width: 26px; height: 26px; border-radius: 50%; background: #fef3c7; color: #d97706; font-size: 12px; font-weight: 600; display: grid; place-items: center; flex-shrink: 0;">
                            2
                        </div>
                        <div>
                            <div style="font-weight: 600; font-size: 13px; color: #0f172a; margin-bottom: 2px;">Verifikasi &amp; Penjadwalan</div>
                            <div style="font-size: 12px; color: #64748b; line-height: 1.5;">
                                Admin Jurusan menetapkan tanggal, jam, ruangan, serta dosen penguji sidang.
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 12px;">
                        <div style="width: 26px; height: 26px; border-radius: 50%; background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 600; display: grid; place-items: center; flex-shrink: 0;">
                            3
                        </div>
                        <div>
                            <div style="font-weight: 600; font-size: 13px; color: #0f172a; margin-bottom: 2px;">Pelaksanaan Ujian Sidang</div>
                            <div style="font-size: 12px; color: #64748b; line-height: 1.5;">
                                Presentasi hasil kerja praktik (15-20 menit) dan sesi tanya jawab dewan penguji.
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 12px;">
                        <div style="width: 26px; height: 26px; border-radius: 50%; background: #ecfdf5; color: #059669; font-size: 12px; font-weight: 600; display: grid; place-items: center; flex-shrink: 0;">
                            4
                        </div>
                        <div>
                            <div style="font-weight: 600; font-size: 13px; color: #0f172a; margin-bottom: 2px;">Penerbitan Nilai Akhir</div>
                            <div style="font-size: 12px; color: #64748b; line-height: 1.5;">
                                Rekapitulasi nilai pembimbing lapangan, dosen pembimbing, dan dewan penguji.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PANEL KETENTUAN HARI-H -->
            <div class="panel">
                <div class="panel-title">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <iconify-icon icon="lucide:info" width="18" height="18" style="color: var(--brand-primary);"></iconify-icon>
                        <span>Ketentuan Hari-H Sidang</span>
                    </div>
                </div>

                <ul style="margin: 0; padding-left: 18px; font-size: 12.5px; color: #475569; line-height: 1.7;">
                    <li>Mengenakan kemeja putih, bawahan hitam formal, dan <strong>jas almamater Unila</strong>.</li>
                    <li>Menyiapkan slide presentasi materi inti dan ringkasan kontribusi pekerjaan KP.</li>
                    <li>Hadir di lokasi sidang minimal <strong>15 menit</strong> sebelum jadwal dimulai.</li>
                    <li>Membawa naskah laporan cetak atau berkas digital cadangan jika diperlukan penguji.</li>
                </ul>
            </div>
        </div>

    </div>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dateInput = document.getElementById('proposed_date');
        const roomCards = Array.from(document.querySelectorAll('.student-room-option'));
        const bookedSlots = @json($bookedSlots);

        if (!roomCards.length) {
            return;
        }

        function updateRoomAvailability() {
            const selectedMs = dateInput && dateInput.value ? new Date(dateInput.value).getTime() : NaN;
            const hasValidTime = !Number.isNaN(selectedMs);

            roomCards.forEach(function (card) {
                const roomName = card.dataset.room || '';
                const radio = card.querySelector('input[type="radio"]');
                const badge = card.querySelector('.room-status-badge');
                if (!radio || !badge) {
                    return;
                }

                const conflict = hasValidTime && bookedSlots.some(function (slot) {
                    return slot.room.toLowerCase() === roomName.toLowerCase()
                        && Math.abs(slot.timestamp - selectedMs) < 60 * 60 * 1000;
                });

                radio.disabled = conflict;
                if (conflict) {
                    if (radio.checked) {
                        radio.checked = false;
                    }
                    card.style.opacity = '0.65';
                    card.style.cursor = 'not-allowed';
                    card.style.borderColor = '#fecaca';
                    card.style.background = '#fef2f2';
                    badge.textContent = 'Sudah Dibooking';
                    badge.style.background = '#fee2e2';
                    badge.style.color = '#b91c1c';
                } else {
                    card.style.opacity = '1';
                    card.style.cursor = 'pointer';
                    card.style.borderColor = radio.checked ? 'var(--brand-primary)' : '#cbd5e1';
                    card.style.background = radio.checked ? '#eff6ff' : '#ffffff';
                    badge.textContent = 'Tersedia';
                    badge.style.background = '#ecfdf5';
                    badge.style.color = '#047857';
                }
            });
        }

        if (dateInput) {
            dateInput.addEventListener('change', updateRoomAvailability);
            dateInput.addEventListener('input', updateRoomAvailability);
        }

        roomCards.forEach(function (card) {
            const radio = card.querySelector('input[type="radio"]');
            if (radio) {
                radio.addEventListener('change', updateRoomAvailability);
            }
        });

        updateRoomAvailability();
    });
</script>
@endpush
