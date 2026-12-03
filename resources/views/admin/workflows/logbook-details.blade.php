@extends('layouts.admin')

@section('title', 'Rincian Kegiatan Logbook')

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
                <h1>Rincian Kegiatan Logbook</h1>
                <p>Detail aktivitas harian mahasiswa selama pelaksanaan KP.</p>
            </div>
        </div>
    </div>

    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>Informasi KP</h2>
            <span class="status-pill {{ $internship->status }}">
                {{ str_replace('_', ' ', ucfirst($internship->status)) }}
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
            <div>
                <dt>Periode KP</dt>
                <dd>{{ $internship->start_date?->format('d M Y') ?? 'Belum ditentukan' }} – {{ $internship->end_date?->format('d M Y') ?? 'Belum ditentukan' }}</dd>
            </div>
        </dl>
    </section>

    <section class="panel workflow-panel section-gap">
        <div class="panel-title">
            <h2>Aktivitas Logbook</h2>
            <span class="small-badge">{{ $logs->count() }} aktivitas</span>
        </div>

        @if ($logs->isNotEmpty())
            @php
                $detailTotal = $logs->count();
                $detailApproved = $logs->where('status', 'approved')->count();
                $detailSubmitted = $logs->where('status', 'submitted')->count();
                $detailRevision = $logs->where('status', 'revision')->count();
                $detailPct = (int) round(($detailApproved / $detailTotal) * 100);
            @endphp
            <div style="margin-bottom: 18px; padding: 14px 16px; border: 1px solid var(--border); border-radius: 12px; background: #fbfdff;">
                <div class="logbook-chart-meta" style="margin-bottom: 8px;">
                    <span class="logbook-chart-student">Progress Logbook Mahasiswa</span>
                    <span class="logbook-chart-stats">{{ $detailApproved }}/{{ $detailTotal }} disetujui ({{ $detailPct }}%)</span>
                </div>
                <div class="logbook-chart-track" role="img" aria-label="Progress logbook: {{ $detailApproved }} disetujui dari {{ $detailTotal }}">
                    @if ($detailApproved > 0)
                        <div class="logbook-chart-seg approved" style="width: {{ round(($detailApproved / $detailTotal) * 100, 2) }}%;"></div>
                    @endif
                    @if ($detailSubmitted > 0)
                        <div class="logbook-chart-seg submitted" style="width: {{ round(($detailSubmitted / $detailTotal) * 100, 2) }}%;"></div>
                    @endif
                    @if ($detailRevision > 0)
                        <div class="logbook-chart-seg revision" style="width: {{ round(($detailRevision / $detailTotal) * 100, 2) }}%;"></div>
                    @endif
                </div>
            </div>
        @endif

        @forelse ($logs as $log)
            <article class="workflow-card">
                <div class="workflow-card-heading">
                    <div>
                        <h2>{{ $log->activity }}</h2>
                        <p>{{ $log->date?->locale('id')->translatedFormat('l, d F Y') ?? 'Tanggal belum dicatat' }}</p>
                    </div>
                </div>

                <p class="section-gap">
                    <strong>Jam kerja:</strong>
                    @if ($log->start_time && $log->end_time)
                        {{ \Carbon\Carbon::parse($log->start_time)->format('H.i') }}–{{ \Carbon\Carbon::parse($log->end_time)->format('H.i') }} WIB
                    @else
                        Belum dicatat
                    @endif
                </p>
                <p><strong>Deskripsi:</strong> {{ $log->description }}</p>
                <p><strong>Output / hasil:</strong> {{ $log->output ?? 'Belum dicatat' }}</p>

                @if ($log->obstacle)
                    <p><strong>Kendala:</strong> {{ $log->obstacle }}</p>
                @endif

                @if ($log->solution)
                    <p><strong>Solusi:</strong> {{ $log->solution }}</p>
                @endif

                @if ($log->documentation_path || $log->documentation_url)
                    <p>
                        <strong>Dokumentasi:</strong>
                        @if ($log->documentation_path)
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($log->documentation_path) }}" target="_blank" rel="noopener noreferrer">Lihat file dokumentasi</a>
                        @endif
                        @if ($log->documentation_path && $log->documentation_url)
                            ·
                        @endif
                        @if ($log->documentation_url)
                            <a href="{{ $log->documentation_url }}" target="_blank" rel="noopener noreferrer">Buka tautan dokumentasi</a>
                        @endif
                    </p>
                @else
                    <p><strong>Dokumentasi:</strong> Belum tersedia</p>
                @endif
            </article>
        @empty
            <div class="empty-state">Belum ada aktivitas logbook untuk KP ini.</div>
        @endforelse
    </section>
@endsection
