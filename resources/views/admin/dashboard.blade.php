@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')

    @php
        $statusMeta = [
            'in_progress'   => ['label' => 'Sedang berjalan', 'color' => '#2563eb'],
            'approved'      => ['label' => 'Diterima instansi', 'color' => '#18a875'],
            'letter_issued' => ['label' => 'Surat rekomendasi terbit', 'color' => '#6366f1'],
            'completed'     => ['label' => 'Selesai', 'color' => '#10b981'],
            'pending'       => ['label' => 'Menunggu verifikasi', 'color' => '#f5a623'],
            'rejected'      => ['label' => 'Ditolak', 'color' => '#f05b5b'],
        ];
        $rawTotalKp = array_sum($statusCounts);
        $totalKp = max($rawTotalKp, 1);
        $circumference = 2 * pi() * 42;
        $donutOffset = 0.0;
    @endphp

    <div class="dashboard-grid">

        <!-- HERO BANNER (FULL WIDTH) -->
        <section class="welcome-banner">
            <div class="welcome-banner-top">
                <div>
                    <h2>
                        Selamat datang <span>{{ auth()->user()->name }}!</span>
                    </h2>

                    <p class="welcome-text">
                        Kelola data mahasiswa, verifikasi pengajuan dan dokumen,
                        tetapkan dosen pembimbing, serta pantau pelaksanaan
                        Kuliah Praktik melalui SIMPUL.
                    </p>
                </div>
            </div>
        </section>

        <!-- RINGKASAN KPI (FULL WIDTH 4 KOLOM) -->
        <section class="dashboard-full-row">
            <div class="section-heading">
                <div>
                    <h2>Ringkasan Data</h2>
                    <p>Gambaran singkat data yang kamu kelola.</p>
                </div>
            </div>

            <div class="stat-grid">
                <div class="stat-card blue searchable-card">
                    <div class="service-icon"><iconify-icon icon="lucide:graduation-cap" width="24" height="24" aria-hidden="true"></iconify-icon></div>
                    <div class="stat-number">{{ number_format($stats['students']) }}</div>
                    <div class="stat-label">Mahasiswa</div>
                    <div class="stat-hint">Terdaftar di sistem</div>
                </div>

                <div class="stat-card red searchable-card">
                    <div class="service-icon"><iconify-icon icon="uix-sharp:classroom" width="24" height="24" aria-hidden="true"></iconify-icon></div>
                    <div class="stat-number">{{ number_format($stats['supervisors']) }}</div>
                    <div class="stat-label">Dosen Pembimbing</div>
                    <div class="stat-hint">{{ $stats['unassigned'] }} KP belum punya pembimbing</div>
                </div>

                <div class="stat-card green searchable-card">
                    <div class="service-icon"><iconify-icon icon="uix-sharp:company-group" width="24" height="24" aria-hidden="true"></iconify-icon></div>
                    <div class="stat-number">{{ number_format($stats['companies']) }}</div>
                    <div class="stat-label">Perusahaan / Instansi</div>
                    <div class="stat-hint">Tempat KP tersedia</div>
                </div>

                <div class="stat-card yellow searchable-card">
                    <div class="service-icon"><iconify-icon icon="carbon:receipt-verification" width="24" height="24" aria-hidden="true"></iconify-icon></div>
                    <div class="stat-number">{{ number_format($stats['pending']) }}</div>
                    <div class="stat-label">Menunggu Verifikasi</div>
                    <div class="stat-hint">Pengajuan perlu ditinjau</div>
                </div>
            </div>
        </section>

        <!-- KOLOM UTAMA (GRAFIK ANALITIK) -->
        <div class="main-column">

            @include('partials.monthly-logbook-chart', [
                'monthlyLogTrend' => $monthlyLogTrend,
                'logSummary' => $logSummary,
                'chartPanelStyle' => 'margin-bottom: 0;',
            ])

            @include('partials.company-distribution-chart', [
                'companyDistribution' => $companyDistribution,
            ])

        </div>

        <!-- KOLOM KANAN (RINGKASAN STATUS & ANTREAN) -->
        <aside class="right-column">

            <section class="panel">
                <div class="panel-title">
                    <h2>Status KP</h2>
                    <span class="small-badge">{{ $period }}</span>
                </div>

                @if ($rawTotalKp === 0)
                    <div class="empty-state">
                        <strong>Belum ada data KP</strong>
                        Distribusi status tampil setelah mahasiswa mengajukan KP.
                    </div>
                @else
                    <div class="kp-donut-wrap">
                        <div class="kp-donut-svg-box">
                            <svg class="kp-donut-svg" viewBox="0 0 108 108" aria-hidden="true">
                                <circle cx="54" cy="54" r="42" fill="none" stroke="#e2e8f0" stroke-width="11"></circle>
                                @foreach ($statusMeta as $key => $meta)
                                    @php
                                        $count = (int) ($statusCounts[$key] ?? 0);
                                        $segmentLen = ($count / $totalKp) * $circumference;
                                    @endphp
                                    @if ($count > 0)
                                        <circle
                                            cx="54"
                                            cy="54"
                                            r="42"
                                            fill="none"
                                            stroke="{{ $meta['color'] }}"
                                            stroke-width="11"
                                            stroke-dasharray="{{ number_format($segmentLen, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                            stroke-dashoffset="-{{ number_format($donutOffset, 2, '.', '') }}"
                                        ></circle>
                                        @php $donutOffset += $segmentLen; @endphp
                                    @endif
                                @endforeach
                            </svg>
                            <div class="kp-donut-center">
                                <span class="kp-donut-value">{{ $rawTotalKp }}</span>
                                <span class="kp-donut-label">Total KP</span>
                            </div>
                        </div>

                        <div class="kp-donut-summary">
                            @foreach ($statusMeta as $key => $meta)
                                @php $count = (int) ($statusCounts[$key] ?? 0); @endphp
                                <div class="kp-donut-summary-item">
                                    <span class="kp-donut-dot-wrap">
                                        <span class="kp-donut-dot" style="background: {{ $meta['color'] }};"></span>
                                        <span>{{ $meta['label'] }}</span>
                                    </span>
                                    <strong>{{ $count }}</strong>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="bar-list">
                        @foreach ($statusMeta as $key => $meta)
                            @php $count = (int) ($statusCounts[$key] ?? 0); @endphp
                            <div>
                                <div class="bar-top">
                                    <span>{{ $meta['label'] }}</span>
                                    <span>{{ round(($count / $totalKp) * 100) }}% ({{ $count }})</span>
                                </div>
                                <div class="bar-track">
                                    <div
                                        class="bar-fill {{ $key }}"
                                        style="width: {{ round($count / $totalKp * 100) }}%"
                                    ></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="panel">
                <div class="panel-title">
                    <h2>Validasi Pengalaman</h2>
                    <a href="{{ route('admin.experiences.index') }}" class="text-link">Kelola &gt;</a>
                </div>

                @forelse ($experiences as $item)
                    <div class="list-row searchable-card">
                        <div class="mini-avatar">
                            {{ strtoupper(mb_substr($item->student_name, 0, 1)) }}
                        </div>

                        <div class="row-body">
                            <div class="row-title">{{ $item->student_name }}</div>
                            <div class="row-meta">{{ $item->position }} · {{ $item->company_name }}</div>
                        </div>

                        <a href="{{ route('admin.experiences.index') }}" class="btn btn-outline btn-sm">Validasi</a>
                    </div>
                @empty
                    <div class="empty-state">
                        <strong>Tidak ada antrean</strong>
                        Pengalaman KP yang dikirim mahasiswa akan muncul di sini sebelum dijadikan referensi.
                    </div>
                @endforelse
            </section>

        </aside>
    </div>

@endsection
