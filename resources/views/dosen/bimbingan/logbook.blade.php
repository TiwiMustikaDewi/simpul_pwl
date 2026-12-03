@extends('layouts.dosen')

@section('title', 'Logbook Harian: ' . $internship->student_name)

@section('content')
    @include('dosen.bimbingan.partials.header-stepper')

    <section class="stage-gate-banner {{ $stages['reports']['unlocked'] ? 'is-ready' : 'is-pending' }}" style="margin-bottom: 18px;">
        <div>
            @if ($stages['reports']['unlocked'])
                <strong>Tahap Logbook Harian Selesai</strong>
                <p>Seluruh logbook harian mahasiswa sudah disetujui. Tahap Laporan Akhir sekarang sudah dapat diakses.</p>
            @else
                <strong>Tahap Berikutnya (Laporan Akhir) Masih Terkunci</strong>
                <p>{{ $stages['reports']['lock_reason'] }}</p>
            @endif
        </div>
        @if ($stages['reports']['unlocked'])
            <a href="{{ route('dosen.students.reports', $internship->id) }}" class="btn btn-primary btn-sm">
                <span>Lanjut ke Laporan Akhir</span>
                <iconify-icon icon="lucide:arrow-right" width="15" height="15" aria-hidden="true"></iconify-icon>
            </a>
        @endif
    </section>

    <section class="panel workflow-panel">
        <div class="panel-title">
            <div>
                <h2>Logbook Harian Mahasiswa</h2>
                <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                    Daftar diringkas per tanggal dan diprioritaskan pada entri yang menunggu tinjauan. Klik baris logbook untuk melihat rincian dan memberi keputusan.
                </p>
            </div>
            <span class="small-badge">{{ $logCounts['all'] }} Kegiatan Dicatat</span>
        </div>

        @include('partials.dosen-logbook-list', [
            'logs' => $logs,
            'logCounts' => $logCounts,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'filterAction' => route('dosen.students.logbook', $internship->id),
            'extraQueryParams' => [],
        ])
    </section>
@endsection
