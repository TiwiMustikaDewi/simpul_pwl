@extends('layouts.dosen')

@section('title', 'Mahasiswa Bimbingan')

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
                <h1>Mahasiswa Bimbingan KP</h1>
                <p>Daftar seluruh mahasiswa Kuliah Praktik yang menjadi tanggung jawab bimbingan Anda.</p>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="notice notice-success" role="status">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    <!-- RINGKASAN METRIK BIMBINGAN -->
    <div class="stat-grid" style="margin-bottom: 20px;">
        <div class="stat-card blue">
            <div class="stat-number">{{ number_format($counts['all']) }}</div>
            <div class="stat-label">Total Mahasiswa</div>
            <div class="stat-hint">Keseluruhan bimbingan Anda</div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-number">{{ number_format($counts['applying']) }}</div>
            <div class="stat-label">Mengajukan KP</div>
            <div class="stat-hint">Administrasi hingga diterima</div>
        </div>
        <div class="stat-card green">
            <div class="stat-number">{{ number_format($counts['in_progress']) }}</div>
            <div class="stat-label">Sedang Berjalan</div>
            <div class="stat-hint">Pelaksanaan KP &amp; logbook</div>
        </div>
        <div class="stat-card green" style="background: #eafaf3; border-color: #bcebd7;">
            <div class="stat-number" style="color: var(--green);">{{ number_format($counts['completed']) }}</div>
            <div class="stat-label">Selesai</div>
            <div class="stat-hint">Laporan, sidang &amp; ulasan</div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="filter-bar">
        <div class="filter-group">
            <a href="{{ route('dosen.students.index', ['status' => 'all', 'academic_year' => $yearFilter, 'kp_period' => $periodFilter ?? 'all', 'q' => $search]) }}" class="filter-pill {{ $statusFilter === 'all' ? 'active' : '' }}">
                Semua <span class="filter-count">{{ $counts['all'] }}</span>
            </a>
            <a href="{{ route('dosen.students.index', ['status' => 'applying', 'academic_year' => $yearFilter, 'kp_period' => $periodFilter ?? 'all', 'q' => $search]) }}" class="filter-pill {{ $statusFilter === 'applying' ? 'active' : '' }}">
                Mengajukan KP <span class="filter-count">{{ $counts['applying'] }}</span>
            </a>
            <a href="{{ route('dosen.students.index', ['status' => 'in_progress', 'academic_year' => $yearFilter, 'kp_period' => $periodFilter ?? 'all', 'q' => $search]) }}" class="filter-pill {{ $statusFilter === 'in_progress' ? 'active' : '' }}">
                Sedang Berjalan <span class="filter-count">{{ $counts['in_progress'] }}</span>
            </a>
            <a href="{{ route('dosen.students.index', ['status' => 'completed', 'academic_year' => $yearFilter, 'kp_period' => $periodFilter ?? 'all', 'q' => $search]) }}" class="filter-pill {{ $statusFilter === 'completed' ? 'active' : '' }}">
                Selesai <span class="filter-count">{{ $counts['completed'] }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('dosen.students.index') }}" class="dosen-filter-form" style="flex-wrap: wrap;">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <select name="academic_year" class="form-control" style="width: auto; min-width: 145px;" aria-label="Filter Tahun Pelajaran">
                <option value="all" {{ $yearFilter === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                @foreach ($academicYearOptions as $yearOption)
                    <option value="{{ $yearOption }}" {{ $yearFilter === $yearOption ? 'selected' : '' }}>
                        TA {{ $yearOption }}
                    </option>
                @endforeach
            </select>
            <select name="kp_period" class="form-control" style="width: auto; min-width: 185px;" aria-label="Filter Periode KP">
                <option value="all" {{ $periodFilter === null ? 'selected' : '' }}>Semua Periode</option>
                @foreach ($periodOptions as $periodNum => $periodText)
                    <option value="{{ $periodNum }}" {{ $periodFilter === (int) $periodNum ? 'selected' : '' }}>
                        {{ $periodText }}
                    </option>
                @endforeach
            </select>
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama, NPM, perusahaan..."
                class="form-control"
            >
            <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            @if ($search || $yearFilter !== 'all' || $periodFilter !== null)
                <a href="{{ route('dosen.students.index', ['status' => $statusFilter]) }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <!-- TABEL MAHASISWA BIMBINGAN -->
    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>Daftar Bimbingan Kuliah Praktik</h2>
            <span class="small-badge">{{ $internships->count() }} Mahasiswa Ditemukan</span>
        </div>

        <div class="workflow-table-wrap">
            <table class="workflow-table">
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Perusahaan</th>
                        <th>Periode</th>
                        <th>Status KP</th>
                        <th>Progres Logbook</th>
                        <th>Laporan Akhir</th>
                        <th>Sidang KP</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($internships as $item)
                        @php
                            $logPct = $item->total_logs > 0 ? round(($item->approved_logs / $item->total_logs) * 100) : 0;
                            $studentInitials = strtoupper(mb_substr($item->student_name, 0, 1));
                        @endphp
                        <tr class="searchable-card">
                            <td data-label="Mahasiswa">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="mini-avatar">
                                        {{ $studentInitials }}
                                    </div>
                                    <div>
                                        <strong style="color: #0f172a; font-size: 13.5px;">{{ $item->student_name }}</strong>
                                        <small>{{ $item->npm }} · {{ $item->major }}</small>
                                        <small style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px;">
                                            <span class="count-chip" style="font-size: 11px; background: #eff6ff; color: #1d4ed8; padding: 2px 8px;">
                                                {{ \App\Support\ApplicationCode::format((int) $item->id, $item->application_code) }}
                                            </span>
                                            <span class="count-chip" style="font-size: 11px; background: {{ $item->type === 'group' ? '#e0efff' : '#f1f5f9' }}; color: {{ $item->type === 'group' ? 'var(--blue-dark)' : '#475569' }}; padding: 2px 8px;">
                                                {{ $item->type === 'group' ? 'Kelompok' : 'Individu' }}
                                            </span>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Perusahaan">
                                <strong>{{ $item->company_name }}</strong>
                                <small>{{ $item->company_city }}</small>
                            </td>
                            <td data-label="Periode">
                                <strong style="display: block; font-size: 12px; color: #1e40af; font-weight: 600;">
                                    {{ \App\Support\KpPeriod::formatLabel($item->academic_year ?? null, isset($item->kp_period) ? (int) $item->kp_period : null, $item->start_date) }}
                                </strong>
                                @if ($item->start_date && $item->end_date)
                                    <small>{{ \Carbon\Carbon::parse($item->start_date)->locale('id')->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($item->end_date)->locale('id')->translatedFormat('d M Y') }}</small>
                                @endif
                            </td>
                            <td data-label="Status KP">
                                <span class="status-pill {{ $item->classification['pill_class'] }}">
                                    {{ $item->classification['label'] }}
                                </span>
                                <small style="display: block; margin-top: 3px;">{{ $item->classification['detail_label'] }}</small>
                            </td>
                            <td data-label="Progres Logbook">
                                <div class="mini-progress-wrap">
                                    <div class="mini-progress-bar" title="{{ $logPct }}% disetujui">
                                        <div class="mini-progress-fill" style="width: {{ $logPct }}%;"></div>
                                    </div>
                                    <strong style="font-size: 12.5px;">{{ $item->approved_logs }}/{{ $item->total_logs }}</strong>
                                </div>
                                @if ($item->pending_logs > 0)
                                    <small style="color: #b25e00; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; margin-top: 3px;">
                                        <iconify-icon icon="lucide:clock" width="13" height="13" aria-hidden="true"></iconify-icon>
                                        <span>{{ $item->pending_logs }} menunggu review</span>
                                    </small>
                                @endif
                            </td>
                            <td data-label="Laporan Akhir">
                                @if ($item->total_reports > 0)
                                    <span class="status-pill {{ $item->latest_report_status }}">
                                        {{ ['submitted' => 'Menunggu review', 'approved' => 'Disetujui', 'revision' => 'Revisi'][$item->latest_report_status] ?? $item->latest_report_status }}
                                    </span>
                                @else
                                    <small style="color: var(--muted); font-style: italic;">Belum unggah</small>
                                @endif
                            </td>
                            <td data-label="Sidang KP">
                                @if ($item->sidang_status)
                                    <span class="status-pill {{ $item->sidang_status }}">
                                        {{ ['scheduled' => 'Terjadwal', 'submitted' => 'Diajukan', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$item->sidang_status] ?? $item->sidang_status }}
                                    </span>
                                    @if ($item->sidang_grade)
                                        <small style="display: block; margin-top: 2px;">
                                            <strong style="color: var(--green);">Nilai: {{ $item->sidang_grade }}</strong>
                                        </small>
                                    @endif
                                @else
                                    <small style="color: var(--muted);">-</small>
                                @endif
                            </td>
                            <td data-label="Aksi">
                                <a href="{{ route('dosen.students.show', $item->id) }}" class="btn btn-outline btn-sm">
                                    Detail Bimbingan
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="table-empty">
                                <div style="padding: 20px 0;">
                                    <div style="margin-bottom: 8px; color: #94a3b8;">
                                        <iconify-icon icon="lucide:folder-open" width="28" height="28" aria-hidden="true"></iconify-icon>
                                    </div>
                                    <strong>Tidak ada mahasiswa bimbingan yang sesuai</strong>
                                    <p style="margin-top: 4px; font-size: 13px; color: var(--muted);">Coba ubah filter status atau kata kunci pencarian Anda.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
