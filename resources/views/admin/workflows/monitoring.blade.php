@include('partials.monthly-logbook-chart', [
    'monthlyLogTrend' => $monthlyLogTrend,
    'logSummary' => $logSummary,
    'chartId' => 'adminMonitoringTrend',
    'chartWide' => true,
    'chartTitle' => 'Grafik Aktivitas Logbook Mahasiswa (6 Bulan)',
    'chartSubtitle' => 'Ringkasan aktivitas logbook bulanan seluruh mahasiswa pada periode yang dipilih.',
    'extraSummaryPill' => [
        'label' => 'Mahasiswa Aktif Terdaftar',
        'value' => number_format($activeStudentCount ?? 0).' orang',
    ],
])

<section class="panel workflow-panel">
    <div class="panel-title">
        <h2>Pelaksanaan KP mahasiswa</h2>
        <span class="small-badge">{{ $internships->total() }} KP</span>
    </div>

    <div class="filter-bar" style="margin-bottom: 14px;">
        <div class="filter-group">
            <a href="{{ route('admin.monitoring.index', ['classification' => 'all', 'search' => $search ?? '', 'academic_year' => $yearFilter ?? 'all', 'kp_period' => $periodFilter ?? 'all']) }}" class="filter-pill {{ ($classificationFilter ?? 'all') === 'all' ? 'active' : '' }}">
                Semua <span class="filter-count">{{ $classificationCounts['all'] ?? $internships->total() }}</span>
            </a>
            <a href="{{ route('admin.monitoring.index', ['classification' => 'applying', 'search' => $search ?? '', 'academic_year' => $yearFilter ?? 'all', 'kp_period' => $periodFilter ?? 'all']) }}" class="filter-pill {{ ($classificationFilter ?? 'all') === 'applying' ? 'active' : '' }}">
                Mengajukan KP <span class="filter-count">{{ $classificationCounts['applying'] ?? 0 }}</span>
            </a>
            <a href="{{ route('admin.monitoring.index', ['classification' => 'in_progress', 'search' => $search ?? '', 'academic_year' => $yearFilter ?? 'all', 'kp_period' => $periodFilter ?? 'all']) }}" class="filter-pill {{ ($classificationFilter ?? 'all') === 'in_progress' ? 'active' : '' }}">
                Sedang Berjalan <span class="filter-count">{{ $classificationCounts['in_progress'] ?? 0 }}</span>
            </a>
            <a href="{{ route('admin.monitoring.index', ['classification' => 'completed', 'search' => $search ?? '', 'academic_year' => $yearFilter ?? 'all', 'kp_period' => $periodFilter ?? 'all']) }}" class="filter-pill {{ ($classificationFilter ?? 'all') === 'completed' ? 'active' : '' }}">
                Selesai <span class="filter-count">{{ $classificationCounts['completed'] ?? 0 }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('admin.monitoring.index') }}" class="dosen-filter-form" style="justify-content: flex-start; gap: 10px;">
            <input type="hidden" name="classification" value="{{ $classificationFilter ?? 'all' }}">
            <input
                type="search"
                name="search"
                value="{{ $search ?? '' }}"
                class="form-control"
                style="width: auto; min-width: 220px;"
                placeholder="Cari nama, NPM, judul, atau instansi..."
                aria-label="Cari Monitoring KP"
            >
            <select name="academic_year" class="form-control" style="width: auto; min-width: 150px;" aria-label="Filter Tahun Pelajaran">
                <option value="all" {{ ($yearFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                @foreach (($academicYearOptions ?? []) as $yearOption)
                    <option value="{{ $yearOption }}" {{ ($yearFilter ?? 'all') === $yearOption ? 'selected' : '' }}>
                        TA {{ $yearOption }}
                    </option>
                @endforeach
            </select>
            <select name="kp_period" class="form-control" style="width: auto; min-width: 195px;" aria-label="Filter Periode KP">
                <option value="all" {{ ($periodFilter ?? null) === null ? 'selected' : '' }}>Semua Periode</option>
                @foreach (($periodOptions ?? []) as $periodNum => $periodText)
                    <option value="{{ $periodNum }}" {{ ($periodFilter ?? null) === (int) $periodNum ? 'selected' : '' }}>
                        {{ $periodText }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            @if (($search ?? '') !== '' || ($classificationFilter ?? 'all') !== 'all' || ($yearFilter ?? 'all') !== 'all' || ($periodFilter ?? null) !== null)
                <a href="{{ route('admin.monitoring.index') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>
    <div class="workflow-table-wrap">
        <table class="workflow-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Perusahaan</th>
                    <th>Periode</th>
                    <th>Pembimbing</th>
                    <th>Status</th>
                    <th>Logbook</th>
                    <th>Laporan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($internships as $internship)
                    <tr>
                        <td data-label="Mahasiswa">
                            {{ $internship->student_name }}
                            <small>{{ $internship->npm }} · {{ $internship->title }}</small>
                        </td>
                        <td data-label="Perusahaan">{{ $internship->company_name }}</td>
                        <td data-label="Periode">
                            {{ \App\Support\KpPeriod::formatLabel($internship->academic_year ?? null, isset($internship->kp_period) ? (int) $internship->kp_period : null, $internship->start_date) }}
                            <small>{{ $internship->start_date }} – {{ $internship->end_date }}</small>
                        </td>
                        <td data-label="Pembimbing">{{ $internship->supervisor_name ?? 'Belum ditetapkan' }}</td>
                        <td data-label="Status">
                            <span class="status-pill {{ $internship->classification['pill_class'] ?? $internship->status }}">
                                {{ $internship->classification['label'] ?? str_replace('_', ' ', ucfirst($internship->status)) }}
                            </span>
                            @if (isset($internship->classification['detail_label']))
                                <small>{{ $internship->classification['detail_label'] }}</small>
                            @endif
                        </td>
                        <td data-label="Logbook">
                            <strong>{{ $internship->log_count }} aktivitas</strong>
                            @if ($internship->log_count > 0)
                                <a
                                    href="{{ route('admin.monitoring.logbook', $internship->id) }}"
                                    style="display: inline-block; margin-top: 6px; color: var(--brand-primary); font-size: 11px; font-weight: 600;"
                                >Lihat rincian kegiatan</a>
                            @endif
                        </td>
                        <td data-label="Laporan">
                            @if ($internship->report_count > 0)
                                <a
                                    href="{{ route('admin.monitoring.reports', $internship->id) }}"
                                    class="btn btn-outline btn-sm"
                                    aria-label="Buka {{ $internship->report_count }} laporan {{ $internship->student_name }}"
                                >{{ $internship->report_count }} laporan</a>
                            @else
                                0 laporan
                            @endif
                        </td>
                        <td data-label="Aksi">
                            @if (in_array($internship->status, ['approved', 'in_progress'], true))
                                <a
                                    href="{{ route('admin.monitoring.status.edit', $internship->id) }}"
                                    class="btn btn-outline btn-sm"
                                    aria-label="Ubah status KP {{ $internship->student_name }}"
                                    title="Ubah status KP"
                                >
                                    <iconify-icon icon="lucide:pencil" width="16" height="16" aria-hidden="true"></iconify-icon>
                                </a>
                            @elseif ($internship->status === 'completed')
                                <span class="small-badge">Status final</span>
                            @else
                                <a
                                    href="{{ route('admin.applications.edit', $internship->id) }}"
                                    class="btn btn-outline btn-sm"
                                    aria-label="Kelola pengajuan {{ $internship->student_name }}"
                                >Verifikasi</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="table-empty">Belum ada data pelaksanaan KP.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($internships->hasPages())
        <div class="company-pagination">{{ $internships->links() }}</div>
    @endif
</section>
