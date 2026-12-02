@extends('layouts.admin')

@section('title', 'Laporan KP')

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('admin.monitoring.index') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Monitoring KP"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>Laporan KP</h1>
                <p>Lihat dan buka laporan yang diunggah untuk KP ini.</p>
            </div>
        </div>
    </div>

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>Informasi KP</h2>
            <span class="status-pill {{ $internship->status }}">
                {{ [
                    'pending' => 'Menunggu verifikasi',
                    'approved' => 'Disetujui',
                    'rejected' => 'Tidak disetujui',
                    'in_progress' => 'Sedang berjalan',
                    'completed' => 'Selesai',
                ][$internship->status] ?? $internship->status }}
            </span>
        </div>

        <dl class="company-details-grid">
            <div>
                <dt>Mahasiswa</dt>
                <dd>{{ $internship->student?->user?->name ?? 'Data mahasiswa tidak tersedia' }}</dd>
            </div>
            <div>
                <dt>NPM</dt>
                <dd>{{ $internship->student?->npm ?? '—' }}</dd>
            </div>
            <div>
                <dt>Perusahaan</dt>
                <dd>{{ $internship->company?->name ?? 'Data perusahaan tidak tersedia' }}</dd>
            </div>
            <div>
                <dt>Judul KP</dt>
                <dd>{{ $internship->title }}</dd>
            </div>
        </dl>
    </section>

    <section class="panel workflow-panel section-gap">
        <div class="panel-title">
            <h2>Daftar Laporan</h2>
            <span class="small-badge">{{ $reports->count() }} laporan</span>
        </div>

        @forelse ($reports as $report)
            <article class="workflow-card">
                <div class="workflow-card-heading">
                    <div>
                        <h2>{{ $report->title }}</h2>
                        <p>Diunggah: {{ \Carbon\Carbon::parse($report->created_at)->locale('id')->translatedFormat('d F Y, H:i') }}</p>
                    </div>
                    <span class="status-pill {{ $report->status }}">
                        {{ [
                            'submitted' => 'Menunggu review',
                            'approved' => 'Disetujui',
                            'revision' => 'Perlu revisi',
                        ][$report->status] ?? $report->status }}
                    </span>
                </div>

                @if ($report->feedback)
                    <div class="review-note">
                        <strong>Catatan dosen:</strong> {{ $report->feedback }}
                    </div>
                @endif

                <div class="form-actions section-gap">
                    <a
                        href="{{ route('admin.monitoring.reports.download', [$internship->id, $report->id]) }}"
                        class="btn btn-primary btn-sm"
                        target="_blank"
                        rel="noopener noreferrer"
                    >Buka / Unduh laporan</a>
                </div>
            </article>
        @empty
            <div class="empty-state">Belum ada laporan yang diunggah untuk KP ini.</div>
        @endforelse
    </section>
@endsection
