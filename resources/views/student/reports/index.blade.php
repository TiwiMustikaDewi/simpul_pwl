@extends('layouts.student')

@section('title', 'Laporan Akhir Kuliah Praktik')

@push('styles')
<style>
    .reports-layout {
        display: grid;
        grid-template-columns: 1.2fr 1.8fr;
        gap: 24px;
    }

    @media (max-width: 1024px) {
        .reports-layout {
            grid-template-columns: 1fr;
            gap: 20px;
        }
    }
</style>
@endpush

@section('content')
<div class="student-page-header-inline" style="margin-bottom: 24px;">
    <a href="{{ route('mahasiswa.dashboard') }}" class="student-back-button" aria-label="Kembali ke Dashboard">
        <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
    </a>
    <div>
        <h2 style="font-size: clamp(19px, 4.5vw, 22px); font-weight: 700; color: var(--text); margin: 0; line-height: 1.3;">Laporan Akhir Kuliah Praktik</h2>
        <p style="font-size: 13px; color: var(--muted); margin-top: 4px; margin-bottom: 0;">
            Unggah naskah laporan akhir KP dalam format PDF atau Word untuk ditinjau dosen pembimbing.
        </p>
    </div>
</div>

@if (! $internship)
    <div class="panel" style="text-align: center; padding: 40px 20px;">
        <div style="margin-bottom: 14px;">
            <iconify-icon icon="lucide:folder-closed" width="42" height="42" style="color: #94a3b8;"></iconify-icon>
        </div>
        <h3 style="font-size: 16px; font-weight: 700;">Belum Memasuki Tahap Laporan Akhir</h3>
        <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">
            Anda masih berada pada tahap Mengajukan KP atau belum memulai pelaksanaan KP lapangan. Fokuskan terlebih dahulu pada pengurusan administrasi dan pengisian logbook harian setelah KP berjalan.
        </p>
    </div>
@else
    @php
        $reportStage = \App\Support\KpClassification::forModel($internship);
    @endphp
    @if ($reportStage['substage'] === 'field_work')
        <div class="alert-box warning" style="margin-bottom: 18px;">
            <iconify-icon icon="lucide:clock" width="18" height="18" aria-hidden="true"></iconify-icon>
            <div>
                <strong>Tahap Aktif Saat Ini: Sedang Berjalan (Logbook Harian Kerja)</strong> — Masa KP lapangan Anda dijadwalkan hingga {{ $internship->end_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}. Utamakan pengisian logbook harian terlebih dahulu sebelum menyelesaikan naskah laporan akhir.
            </div>
        </div>
    @endif
    <div class="reports-layout">

        <!-- FORM UNGGAH LAPORAN -->
        <div class="panel">
            @if ($internship->status === 'completed')
                <h3 style="font-size: 15px; font-weight: 700; color: #065f46; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                    <iconify-icon icon="lucide:lock" width="18" height="18"></iconify-icon>
                    <span>Laporan Akhir Dikunci (KP Selesai)</span>
                </h3>
                <div class="alert-box success" style="margin: 0; font-size: 12.5px;">
                    <iconify-icon icon="lucide:check-circle-2" width="18" height="18" aria-hidden="true"></iconify-icon>
                    <div>
                        KP Anda sudah dinyatakan selesai (lulus sidang). Judul KP (<strong>{{ $internship->title }}</strong>) dan arsip naskah laporan akhir tidak dapat diubah atau diunggah ulang.
                    </div>
                </div>
            @else
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                    <iconify-icon icon="lucide:upload-cloud" width="18" height="18" style="color: var(--brand-primary);"></iconify-icon>
                    <span>Unggah Naskah Laporan KP</span>
                </h3>

                <form action="{{ route('mahasiswa.reports.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    @php
                        $defaultReportTitle = $reports->first()?->title
                            ?? (str_starts_with((string) $internship->title, 'Kuliah Praktik di ') ? '' : $internship->title);
                    @endphp

                    <div style="margin-bottom: 14px;">
                        <label for="title" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                            Judul Laporan Akhir KP <span style="color: #ef4444; font-weight: 700;">*</span>
                        </label>
                        <input
                            type="text"
                            name="title"
                            id="title"
                            value="{{ old('title', $defaultReportTitle) }}"
                            required
                            placeholder="Contoh: Pengembangan Sistem Informasi Pelayanan Publik Berbasis Web"
                            style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;"
                        >
                        <small style="display: block; margin-top: 5px; font-size: 11.5px; color: var(--muted);">
                            Judul ini otomatis digunakan sebagai judul KP yang diujikan saat pendaftaran sidang.
                        </small>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label for="report_file" style="font-weight: 600; font-size: 12.5px; display: block; margin-bottom: 5px;">
                            Berkas Naskah (PDF, DOC, DOCX - Maks. 10MB) <span style="color: #ef4444; font-weight: 700;">*</span>
                        </label>
                        <input
                            type="file"
                            name="report_file"
                            id="report_file"
                            required
                            accept=".pdf,.doc,.docx"
                            style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; background: #f8fbff;"
                        >
                    </div>

                    <button type="submit" class="btn-brand" style="width: 100%; justify-content: center;">
                        Unggah Naskah Laporan
                    </button>
                </form>
            @endif
        </div>

        <!-- RIWAYAT LAPORAN & CATATAN DOSEN -->
        <div class="panel">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                <iconify-icon icon="lucide:file-text" width="18" height="18" style="color: var(--brand-primary);"></iconify-icon>
                <span>Riwayat Unggahan &amp; Catatan Pembimbing</span>
            </h3>

            @forelse ($reports as $report)
                <div style="padding: 14px; background: #ffffff; border: 1px solid var(--border); border-radius: 10px; margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 8px;">
                        <div>
                            <div style="font-size: 11px; color: var(--muted);">{{ $report->created_at->format('d M Y, H:i') }} WIB</div>
                            <div style="font-weight: 700; font-size: 14px; color: var(--brand-dark);">{{ $report->title }}</div>
                        </div>

                        <span class="badge-quota {{ $report->status === 'approved' ? 'success' : ($report->status === 'revision' ? 'danger' : 'warning') }}">
                            {{ strtoupper($report->status) }}
                        </span>
                    </div>

                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--border); font-size: 12px;">
                        <span style="color: var(--muted);">Umpan Balik Dosen Pembimbing:</span>
                        <div style="color: {{ $report->feedback ? '#b45309' : '#94a3b8' }}; margin-top: 2px;">
                            {{ $report->feedback ?? 'Belum ada catatan umpan balik dari Dosen Pembimbing.' }}
                        </div>
                    </div>
                </div>
            @empty
                <div style="text-align: center; color: var(--muted); padding: 30px;">
                    Belum ada naskah laporan yang diunggah. Silakan unggah draf laporan pertamamu pada formulir di sebelah kiri.
                </div>
            @endforelse
        </div>

    </div>
@endif
@endsection
