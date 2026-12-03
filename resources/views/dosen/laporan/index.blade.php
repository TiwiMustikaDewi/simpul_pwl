@extends('layouts.dosen')

@section('title', 'Laporan Akhir KP')

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ $selectedStudent ? route('dosen.reports.index') : route('dosen.dashboard') }}"
            class="workflow-back-button"
            aria-label="{{ $selectedStudent ? 'Kembali ke Daftar Mahasiswa' : 'Kembali ke Dashboard' }}"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>Laporan Akhir Kuliah Praktik</h1>
                @if (! $selectedStudent)
                    <p>Pilih nama mahasiswa terlebih dahulu untuk melihat rincian berkas laporan akhir dan memberikan evaluasi.</p>
                @endif
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="notice notice-success" role="status">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Terjadi kesalahan:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($selectedStudent)
        <!-- IDENTITAS MAHASISWA TERPILIH -->
        <section class="panel workflow-panel" style="margin-bottom: 18px; background: #fbfdff;">
            <div class="panel-title" style="margin-bottom: 0;">
                <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                    <div class="mini-avatar">
                        {{ strtoupper(mb_substr($selectedStudent->name, 0, 1)) }}
                    </div>
                    <div style="min-width: 0;">
                        <h2>{{ $selectedStudent->name }} · <span style="color: var(--muted); font-size: 13px; font-weight: 400;">{{ $selectedStudent->npm }}</span></h2>
                        <p style="color: var(--muted); font-size: 12.5px; margin-top: 2px;">
                            {{ $selectedStudent->company_name }} · "{{ $selectedStudent->internship_title ?: 'Judul KP belum diisi' }}"
                        </p>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- RINGKASAN METRIK LAPORAN -->
    <div class="stat-grid" style="margin-bottom: 20px;">
        <div class="stat-card blue">
            <div class="stat-number">{{ number_format($counts['all']) }}</div>
            <div class="stat-label">Total Laporan</div>
            <div class="stat-hint">{{ $selectedStudent ? 'Berkas mahasiswa terpilih' : 'Berkas yang diunggah' }}</div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-number">{{ number_format($counts['submitted']) }}</div>
            <div class="stat-label">Menunggu Review</div>
            <div class="stat-hint">Perlu evaluasi dosen</div>
        </div>
        <div class="stat-card green">
            <div class="stat-number">{{ number_format($counts['approved']) }}</div>
            <div class="stat-label">Disetujui</div>
            <div class="stat-hint">Laporan siap untuk sidang</div>
        </div>
        <div class="stat-card red">
            <div class="stat-number">{{ number_format($counts['revision']) }}</div>
            <div class="stat-label">Perlu Revisi</div>
            <div class="stat-hint">Memerlukan perbaikan</div>
        </div>
    </div>

    @if (! $selectedStudent)
        <!-- FILTER & PENCARIAN NAMA MAHASISWA -->
        <div class="filter-bar">
            <div class="filter-group">
                <a href="{{ route('dosen.reports.index', array_filter(['status' => 'all', 'q' => $search !== '' ? $search : null])) }}" class="filter-pill {{ $statusFilter === 'all' ? 'active' : '' }}">
                    Semua <span class="filter-count">{{ $studentFilterCounts['all'] }}</span>
                </a>
                <a href="{{ route('dosen.reports.index', array_filter(['status' => 'submitted', 'q' => $search !== '' ? $search : null])) }}" class="filter-pill {{ $statusFilter === 'submitted' ? 'active' : '' }}">
                    Menunggu Review <span class="filter-count">{{ $studentFilterCounts['submitted'] }}</span>
                </a>
                <a href="{{ route('dosen.reports.index', array_filter(['status' => 'approved', 'q' => $search !== '' ? $search : null])) }}" class="filter-pill {{ $statusFilter === 'approved' ? 'active' : '' }}">
                    Disetujui <span class="filter-count">{{ $studentFilterCounts['approved'] }}</span>
                </a>
                <a href="{{ route('dosen.reports.index', array_filter(['status' => 'revision', 'q' => $search !== '' ? $search : null])) }}" class="filter-pill {{ $statusFilter === 'revision' ? 'active' : '' }}">
                    Perlu Revisi <span class="filter-count">{{ $studentFilterCounts['revision'] }}</span>
                </a>
            </div>

            <form method="GET" action="{{ route('dosen.reports.index') }}" class="dosen-filter-form">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama, NPM, atau instansi..."
                    class="form-control"
                    aria-label="Cari mahasiswa"
                >
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                @if ($search !== '' || $statusFilter !== 'all')
                    <a href="{{ route('dosen.reports.index') }}" class="btn btn-outline btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <!-- DAFTAR NAMA MAHASISWA -->
        <section class="panel workflow-panel">
            <div class="panel-title">
                <div>
                    <h2>Daftar Mahasiswa Pengunggah Laporan</h2>
                    <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                        Pilih salah satu mahasiswa untuk melihat detail berkas laporan dan memberikan persetujuan atau revisi.
                    </p>
                </div>
                <span class="small-badge">{{ number_format($students->total()) }} mahasiswa</span>
            </div>

            @forelse ($students as $student)
                <div class="list-row" style="flex-wrap: wrap; gap: 14px;">
                    <div class="mini-avatar">
                        {{ strtoupper(mb_substr($student->student_name, 0, 1)) }}
                    </div>

                    <div class="row-body" style="min-width: 220px;">
                        <div class="row-title">
                            {{ $student->student_name }}
                            <span style="color: var(--muted); font-size: 12px; font-weight: 400;">· {{ $student->npm }}</span>
                        </div>
                        <div class="row-meta">
                            {{ $student->company_name }} · "{{ $student->internship_title ?: 'Judul KP belum diisi' }}"
                        </div>
                        @if ($student->latest_report_at)
                            <div class="row-meta" style="margin-top: 2px;">
                                Diunggah terakhir: {{ \Carbon\Carbon::parse($student->latest_report_at)->locale('id')->translatedFormat('d F Y, H:i') }}
                            </div>
                        @endif
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="small-badge">{{ $student->total_reports }} berkas</span>
                        @if ($student->submitted_reports > 0)
                            <span class="status-pill submitted">{{ $student->submitted_reports }} menunggu review</span>
                        @elseif ($student->latest_report_status)
                            <span class="status-pill {{ $student->latest_report_status }}">
                                {{ ['submitted' => 'Menunggu review', 'approved' => 'Disetujui', 'revision' => 'Perlu revisi'][$student->latest_report_status] ?? $student->latest_report_status }}
                            </span>
                        @endif
                        <a
                            href="{{ route('dosen.reports.index', array_filter(['student_id' => $student->internship_id, 'status' => $statusFilter !== 'all' ? $statusFilter : null])) }}"
                            class="btn btn-primary btn-sm"
                        >
                            Detail Laporan
                        </a>
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <div style="margin-bottom: 8px; color: #94a3b8;">
                        <iconify-icon icon="lucide:file-text" width="28" height="28" aria-hidden="true"></iconify-icon>
                    </div>
                    <strong>Tidak ada laporan akhir</strong>
                    Belum ada mahasiswa yang sesuai dengan filter atau mahasiswa bimbingan belum mengunggah laporan.
                </div>
            @endforelse

            @if ($students->hasPages())
                <div class="simpul-pagination">
                    <span class="simpul-pagination-info">
                        Menampilkan {{ $students->firstItem() }}–{{ $students->lastItem() }} dari {{ $students->total() }} mahasiswa
                    </span>
                    <div class="simpul-pagination-controls">
                        @if ($students->onFirstPage())
                            <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Sebelumnya</span>
                        @else
                            <a href="{{ $students->previousPageUrl() }}" class="btn btn-outline btn-sm">Sebelumnya</a>
                        @endif

                        <span class="simpul-pagination-page">
                            Halaman {{ $students->currentPage() }} dari {{ $students->lastPage() }}
                        </span>

                        @if ($students->hasMorePages())
                            <a href="{{ $students->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya</a>
                        @else
                            <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Berikutnya</span>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    @else
        @if ($counts['all'] > 1)
            <!-- FILTER STATUS BERKAS MAHASISWA -->
            <div class="filter-bar">
                <div class="filter-group">
                    <a href="{{ route('dosen.reports.index', ['student_id' => $studentFilter, 'status' => 'all']) }}" class="filter-pill {{ $statusFilter === 'all' ? 'active' : '' }}">
                        Semua <span class="filter-count">{{ $counts['all'] }}</span>
                    </a>
                    <a href="{{ route('dosen.reports.index', ['student_id' => $studentFilter, 'status' => 'submitted']) }}" class="filter-pill {{ $statusFilter === 'submitted' ? 'active' : '' }}">
                        Menunggu Review <span class="filter-count">{{ $counts['submitted'] }}</span>
                    </a>
                    <a href="{{ route('dosen.reports.index', ['student_id' => $studentFilter, 'status' => 'approved']) }}" class="filter-pill {{ $statusFilter === 'approved' ? 'active' : '' }}">
                        Disetujui <span class="filter-count">{{ $counts['approved'] }}</span>
                    </a>
                    <a href="{{ route('dosen.reports.index', ['student_id' => $studentFilter, 'status' => 'revision']) }}" class="filter-pill {{ $statusFilter === 'revision' ? 'active' : '' }}">
                        Perlu Revisi <span class="filter-count">{{ $counts['revision'] }}</span>
                    </a>
                </div>
            </div>
        @endif

        <!-- DETAIL LAPORAN MAHASISWA TERPILIH -->
        <section class="workflow-list">
            @forelse ($reports as $report)
                <article class="panel workflow-panel searchable-card">
                    <div class="workflow-card-heading">
                        <div>
                            <h2>{{ $report->title }}</h2>
                            <small style="color: var(--muted); display: block; margin-top: 4px; font-size: 12px;">
                                Diunggah: {{ \Carbon\Carbon::parse($report->created_at)->locale('id')->translatedFormat('d F Y, H:i') }}
                            </small>
                        </div>
                        <span class="status-pill {{ $report->status }}">
                            {{ ['submitted' => 'Menunggu review', 'approved' => 'Disetujui', 'revision' => 'Perlu revisi'][$report->status] ?? $report->status }}
                        </span>
                    </div>

                    <!-- Kartu Unduhan Berkas -->
                    <div class="doc-file-card">
                        <div class="doc-file-meta">
                            <div class="doc-file-icon">PDF</div>
                            <div>
                                <strong style="color: #0f172a; font-size: 13.5px; display: block;">{{ $report->title }}</strong>
                                <small style="color: var(--muted); font-size: 12px;">Berkas Laporan Akhir Mahasiswa</small>
                            </div>
                        </div>
                        <a href="{{ route('dosen.reports.download', $report->id) }}" class="btn btn-outline btn-sm">
                            <iconify-icon icon="lucide:download" width="15" height="15" aria-hidden="true"></iconify-icon>
                            <span>Unduh Berkas Laporan</span>
                        </a>
                    </div>

                    @if ($report->feedback)
                        <div class="review-note">
                            <strong>Catatan Evaluasi / Feedback Dosen:</strong> {{ $report->feedback }}
                        </div>
                    @endif

                    <form action="{{ route('dosen.reports.review', $report->id) }}" method="POST" class="workflow-form form-grid" style="margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border);">
                        @csrf
                        <label class="form-field">
                            <span>Status Persetujuan Laporan <span class="required-star" aria-hidden="true">*</span></span>
                            <select name="status" class="form-control" required>
                                <option value="approved" {{ $report->status === 'approved' ? 'selected' : '' }}>Setujui Laporan</option>
                                <option value="revision" {{ $report->status === 'revision' ? 'selected' : '' }}>Minta Revisi Laporan</option>
                            </select>
                        </label>

                        <label class="form-field form-field-wide">
                            <span>Catatan Masukan / Uraian Revisi Laporan</span>
                            <textarea name="feedback" rows="3" class="form-control" placeholder="Tuliskan catatan evaluasi isi, format penulisan, atau bab yang perlu diperbaiki...">{{ old('feedback', $report->feedback) }}</textarea>
                        </label>

                        <div class="form-field-wide form-actions">
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Tinjauan Laporan</button>
                        </div>
                    </form>
                </article>
            @empty
                <div class="panel empty-state">
                    <div style="margin-bottom: 8px; color: #94a3b8;">
                        <iconify-icon icon="lucide:file-text" width="28" height="28" aria-hidden="true"></iconify-icon>
                    </div>
                    <strong>Tidak ada laporan akhir</strong>
                    {{ $statusFilter !== 'all'
                        ? 'Tidak ada berkas laporan untuk filter status ini.'
                        : 'Mahasiswa ini belum mengunggah berkas laporan akhir.' }}
                </div>
            @endforelse
        </section>

        @if ($reports->hasPages())
            <div class="simpul-pagination" style="margin-top: 16px;">
                <span class="simpul-pagination-info">
                    Menampilkan {{ $reports->firstItem() }}–{{ $reports->lastItem() }} dari {{ $reports->total() }} berkas
                </span>
                <div class="simpul-pagination-controls">
                    @if ($reports->onFirstPage())
                        <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Sebelumnya</span>
                    @else
                        <a href="{{ $reports->previousPageUrl() }}" class="btn btn-outline btn-sm">Sebelumnya</a>
                    @endif

                    <span class="simpul-pagination-page">
                        Halaman {{ $reports->currentPage() }} dari {{ $reports->lastPage() }}
                    </span>

                    @if ($reports->hasMorePages())
                        <a href="{{ $reports->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya</a>
                    @else
                        <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Berikutnya</span>
                    @endif
                </div>
            </div>
        @endif
    @endif
@endsection
