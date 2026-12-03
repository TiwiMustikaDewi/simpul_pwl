@extends('layouts.dosen')

@section('title', 'Dashboard Dosen Pembimbing')

@section('content')

    @php
        $statusMeta = [
            'in_progress' => ['label' => 'Sedang berjalan', 'color' => '#2563eb'],
            'approved'    => ['label' => 'Disetujui', 'color' => '#18a875'],
            'completed'   => ['label' => 'Selesai', 'color' => '#10b981'],
            'pending'     => ['label' => 'Menunggu', 'color' => '#f5a623'],
            'rejected'    => ['label' => 'Ditolak', 'color' => '#f05b5b'],
        ];
        $rawTotalKp = array_sum($statusCounts);
        $totalKp = max($rawTotalKp, 1);
        $circumference = 2 * pi() * 42;
        $donutOffset = 0.0;
    @endphp

    <div class="page-top">
        <div>
            <h1>Dashboard Dosen Pembimbing</h1>
            <p>Monitoring bimbingan mahasiswa, verifikasi logbook harian, review laporan, dan evaluasi sidang KP.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="notice notice-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="dashboard-grid">

        <!-- KOLOM UTAMA -->
        <div class="main-column">

            <!-- WELCOME BANNER -->
            <section class="welcome-banner">
                <h2>
                    Selamat datang, <span>{{ auth()->user()->name }}!</span>
                </h2>

                <div class="form-actions" style="margin-top: 14px;">
                    <a href="{{ route('dosen.logs.index', ['status' => 'submitted']) }}" class="btn btn-primary btn-sm">
                        Tinjau Logbook
                        @if ($stats['pending_logs'] > 0)
                            <span class="count-chip">{{ $stats['pending_logs'] }}</span>
                        @endif
                    </a>
                </div>
            </section>

            <!-- STATISTIK RINGKASAN -->
            <section>
                <div class="section-heading">
                    <div>
                        <h2>Ringkasan Bimbingan</h2>
                        <p>Aktivitas dan tanggung jawab bimbingan Kuliah Praktik Anda.</p>
                    </div>
                </div>

                <div class="stat-grid">
                    <a href="{{ route('dosen.students.index') }}" class="stat-card blue searchable-card">
                        <div class="service-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="8.5" cy="7" r="4"></circle>
                                <polyline points="17 11 19 13 23 9"></polyline>
                            </svg>
                        </div>
                        <div class="stat-number">{{ number_format($stats['active_students']) }}</div>
                        <div class="stat-label">Mahasiswa Aktif</div>
                        <div class="stat-hint">Dari {{ $stats['total_students'] }} total bimbingan</div>
                    </a>

                    <a href="{{ route('dosen.logs.index', ['status' => 'submitted']) }}" class="stat-card yellow searchable-card">
                        <div class="service-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                        </div>
                        <div class="stat-number">{{ number_format($stats['pending_logs']) }}</div>
                        <div class="stat-label">Logbook Menunggu</div>
                        <div class="stat-hint">Perlu verifikasi dosen</div>
                    </a>

                    <a href="{{ route('dosen.reports.index', ['status' => 'submitted']) }}" class="stat-card red searchable-card">
                        <div class="service-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                        </div>
                        <div class="stat-number">{{ number_format($stats['pending_reports']) }}</div>
                        <div class="stat-label">Laporan Akhir</div>
                        <div class="stat-hint">Menunggu umpan balik</div>
                    </a>

                    <a href="{{ route('dosen.sidang.index') }}" class="stat-card green searchable-card">
                        <div class="service-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                        </div>
                        <div class="stat-number">{{ number_format($stats['scheduled_sidang']) }}</div>
                        <div class="stat-label">Sidang Terjadwal</div>
                        <div class="stat-hint">Siap dinilai &amp; dievaluasi</div>
                    </a>
                </div>
            </section>

            <!-- GRAFIK TREN LOGBOOK BIMBINGAN -->
            @include('partials.monthly-logbook-chart', [
                'monthlyLogTrend' => $monthlyLogTrend,
                'logSummary' => $logSummary,
                'chartId' => 'dosen',
                'chartTitle' => 'Tren Logbook Mahasiswa Bimbingan (6 Bulan)',
                'chartSubtitle' => 'Ringkasan aktivitas logbook masuk dan disetujui dari mahasiswa bimbingan Anda.',
                'chartPanelStyle' => 'margin-bottom: 0;',
            ])

            <!-- LOGBOOK PERLU TINDAKAN -->
            <section id="perlu-tindakan">
                <div class="section-heading">
                    <div>
                        <h2>Logbook Perlu Ditinjau</h2>
                        <p>Catatan kegiatan mahasiswa yang baru diajukan dan membutuhkan respon Anda.</p>
                    </div>
                    <a href="{{ route('dosen.logs.index', ['status' => 'submitted']) }}" class="text-link">Lihat Semua ({{ $stats['pending_logs'] }}) &gt;</a>
                </div>

                <div class="panel">
                    @forelse ($pendingLogs as $log)
                        <div class="list-row searchable-card">
                            <div class="mini-avatar">
                                {{ strtoupper(mb_substr($log->student_name, 0, 1)) }}
                            </div>

                            <div class="row-body">
                                <div class="row-title">{{ $log->student_name }} ({{ $log->npm }})</div>
                                <div class="row-meta">
                                    {{ \Carbon\Carbon::parse($log->date)->locale('id')->translatedFormat('d M Y') }}
                                    · {{ $log->activity }}
                                </div>
                            </div>

                            <a href="{{ route('dosen.logs.index', ['student_id' => $log->internship_id]) }}" class="btn btn-primary btn-sm">Periksa</a>
                        </div>
                    @empty
                        <div class="empty-state">
                            <strong>Tidak ada logbook menunggu</strong>
                            Semua logbook kegiatan mahasiswa bimbingan telah ditinjau dengan baik.
                        </div>
                    @endforelse
                </div>
            </section>

        </div>

        <!-- KOLOM KANAN -->
        <aside class="right-column">

            <!-- DISTRIBUSI STATUS -->
            <section class="panel">
                <div class="panel-title">
                    <h2>Status Mahasiswa</h2>
                    <span class="small-badge">{{ $stats['total_students'] }} Mahasiswa</span>
                </div>

                @if ($rawTotalKp === 0)
                    <div class="empty-state">
                        <strong>Belum ada mahasiswa bimbingan</strong>
                        Admin jurusan akan menetapkan Anda sebagai pembimbing pada kelompok atau mahasiswa KP.
                    </div>
                @else
                    <div class="kp-donut-wrap" style="margin-bottom: 0;">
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
                                <span class="kp-donut-label">Mahasiswa</span>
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
                @endif
            </section>

            <!-- LAPORAN MENUNGGU TINJAUAN -->
            <section class="panel">
                <div class="panel-title">
                    <h2>Laporan Menunggu</h2>
                    <a href="{{ route('dosen.reports.index') }}" class="text-link">Kelola &gt;</a>
                </div>

                @forelse ($pendingReports as $report)
                    <div class="list-row searchable-card">
                        <div class="mini-avatar">
                            {{ strtoupper(mb_substr($report->student_name, 0, 1)) }}
                        </div>

                        <div class="row-body">
                            <div class="row-title">{{ $report->student_name }}</div>
                            <div class="row-meta">{{ $report->title }}</div>
                        </div>

                        <a href="{{ route('dosen.reports.index') }}" class="btn btn-outline btn-sm">Review</a>
                    </div>
                @empty
                    <div class="empty-state">
                        <strong>Tidak ada laporan pending</strong>
                        Laporan akhir yang diunggah mahasiswa bimbingan akan muncul di sini.
                    </div>
                @endforelse
            </section>

            <!-- JADWAL SIDANG MENDATANG -->
            <section class="panel">
                <div class="panel-title">
                    <h2>Jadwal Sidang KP</h2>
                    <a href="{{ route('dosen.sidang.index') }}" class="text-link">Lihat &gt;</a>
                </div>

                @forelse ($upcomingSidang as $sidang)
                    <div class="list-row searchable-card">
                        <div class="mini-avatar">
                            {{ strtoupper(mb_substr($sidang->student_name, 0, 1)) }}
                        </div>

                        <div class="row-body">
                            <div class="row-title">{{ $sidang->student_name }} ({{ $sidang->npm }})</div>
                            <div class="row-meta">
                                @if ($sidang->sidang_date)
                                    {{ \Carbon\Carbon::parse($sidang->sidang_date)->locale('id')->translatedFormat('d M Y, H:i') }}
                                    · {{ $sidang->room ?? 'Ruang TBA' }}
                                @else
                                    Jadwal belum ditentukan admin
                                @endif
                            </div>
                        </div>

                        <span class="status-pill {{ $sidang->status }}">
                            {{ ['scheduled' => 'Terjadwal', 'submitted' => 'Diajukan', 'completed' => 'Selesai'][$sidang->status] ?? $sidang->status }}
                        </span>
                    </div>
                @empty
                    <div class="empty-state">
                        <strong>Belum ada jadwal sidang</strong>
                        Sidang mahasiswa bimbingan yang dijadwalkan admin akan tampil di sini.
                    </div>
                @endforelse
            </section>

        </aside>

    </div>

@endsection
