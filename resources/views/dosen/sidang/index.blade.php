@extends('layouts.dosen')

@section('title', 'Sidang & Penilaian KP')

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ $selectedSidang ? route('dosen.sidang.index') : route('dosen.dashboard') }}"
            class="workflow-back-button"
            aria-label="{{ $selectedSidang ? 'Kembali ke Daftar Sidang' : 'Kembali ke Dashboard' }}"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>Sidang Kuliah Praktik &amp; Penilaian</h1>
                @if (! $selectedSidang)
                    <p>Pilih mahasiswa untuk melihat jadwal pelaksanaan dan mengisi nilai akhir sidang.</p>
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
            <strong>Terjadi kesalahan validasi:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $selectedSidang)
        <!-- RINGKASAN METRIK SIDANG -->
        <div class="stat-grid" style="margin-bottom: 20px;">
            <div class="stat-card blue">
                <div class="stat-number">{{ number_format($counts['all']) }}</div>
                <div class="stat-label">Total Sidang</div>
                <div class="stat-hint">Pengajuan &amp; terjadwal</div>
            </div>
            <div class="stat-card green">
                <div class="stat-number">{{ number_format($counts['scheduled']) }}</div>
                <div class="stat-label">Terjadwal</div>
                <div class="stat-hint">Siap diuji</div>
            </div>
            <div class="stat-card yellow">
                <div class="stat-number">{{ number_format($counts['submitted']) }}</div>
                <div class="stat-label">Menunggu Jadwal</div>
                <div class="stat-hint">Diproses admin</div>
            </div>
            <div class="stat-card green" style="background: #eafaf3; border-color: #bcebd7;">
                <div class="stat-number" style="color: var(--green);">{{ number_format($counts['completed']) }}</div>
                <div class="stat-label">Selesai Dinilai</div>
                <div class="stat-hint">Nilai tersimpan</div>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="filter-bar">
            <div class="filter-group">
                <a href="{{ route('dosen.sidang.index', array_filter(['status' => 'all', 'q' => $search !== '' ? $search : null])) }}" class="filter-pill {{ $statusFilter === 'all' ? 'active' : '' }}">
                    Semua <span class="filter-count">{{ $counts['all'] }}</span>
                </a>
                <a href="{{ route('dosen.sidang.index', array_filter(['status' => 'scheduled', 'q' => $search !== '' ? $search : null])) }}" class="filter-pill {{ $statusFilter === 'scheduled' ? 'active' : '' }}">
                    Terjadwal <span class="filter-count">{{ $counts['scheduled'] }}</span>
                </a>
                <a href="{{ route('dosen.sidang.index', array_filter(['status' => 'submitted', 'q' => $search !== '' ? $search : null])) }}" class="filter-pill {{ $statusFilter === 'submitted' ? 'active' : '' }}">
                    Menunggu Jadwal <span class="filter-count">{{ $counts['submitted'] }}</span>
                </a>
                <a href="{{ route('dosen.sidang.index', array_filter(['status' => 'completed', 'q' => $search !== '' ? $search : null])) }}" class="filter-pill {{ $statusFilter === 'completed' ? 'active' : '' }}">
                    Selesai Dinilai <span class="filter-count">{{ $counts['completed'] }}</span>
                </a>
            </div>

            <form method="GET" action="{{ route('dosen.sidang.index') }}" class="dosen-filter-form">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama, NPM, atau ruang..."
                    class="form-control"
                    aria-label="Cari peserta sidang"
                >
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                @if ($search !== '' || $statusFilter !== 'all')
                    <a href="{{ route('dosen.sidang.index') }}" class="btn btn-outline btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <!-- DAFTAR MAHASISWA SIDANG -->
        <section class="panel workflow-panel">
            <div class="panel-title">
                <div>
                    <h2>Daftar Mahasiswa Sidang KP</h2>
                    <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                        Pilih salah satu mahasiswa untuk melihat rincian jadwal, berkas presentasi, dan form penilaian.
                    </p>
                </div>
                <span class="small-badge">{{ number_format($sidangList->total()) }} mahasiswa</span>
            </div>

            @forelse ($sidangList as $item)
                <div class="list-row" style="flex-wrap: wrap; gap: 14px;">
                    <div class="mini-avatar">
                        {{ strtoupper(mb_substr($item->student_name, 0, 1)) }}
                    </div>

                    <div class="row-body" style="min-width: 220px;">
                        <div class="row-title">
                            {{ $item->student_name }}
                            <span style="color: var(--muted); font-size: 12px; font-weight: 400;">· {{ $item->npm }}</span>
                        </div>
                        <div class="row-meta">
                            {{ $item->company_name }} · "{{ $item->internship_title ?: 'Judul KP belum diisi' }}"
                        </div>
                        <div class="row-meta" style="margin-top: 2px;">
                            @if ($item->sidang_date)
                                {{ \Carbon\Carbon::parse($item->sidang_date)->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                            @else
                                Belum dijadwalkan
                            @endif
                            · {{ $item->room ?? 'Ruang belum ditentukan' }}
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        @if ($item->grade)
                            <span class="small-badge">Nilai: {{ $item->grade }}</span>
                        @endif
                        <span class="status-pill {{ $item->status }}">
                            {{ ['scheduled' => 'Terjadwal', 'submitted' => 'Menunggu Jadwal', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$item->status] ?? $item->status }}
                        </span>
                        <a
                            href="{{ route('dosen.sidang.index', array_filter(['student_id' => $item->internship_id, 'status' => $statusFilter !== 'all' ? $statusFilter : null])) }}"
                            class="btn btn-primary btn-sm"
                        >
                            Detail &amp; Nilai
                        </a>
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <div style="margin-bottom: 8px; color: #94a3b8;">
                        <iconify-icon icon="lucide:graduation-cap" width="28" height="28" aria-hidden="true"></iconify-icon>
                    </div>
                    <strong>Belum ada jadwal sidang KP</strong>
                    Data sidang akan muncul setelah mahasiswa mengajukan sidang atau dijadwalkan oleh Admin Jurusan.
                </div>
            @endforelse

            @if ($sidangList->hasPages())
                <div class="simpul-pagination">
                    <span class="simpul-pagination-info">
                        Menampilkan {{ $sidangList->firstItem() }}–{{ $sidangList->lastItem() }} dari {{ $sidangList->total() }} mahasiswa
                    </span>
                    <div class="simpul-pagination-controls">
                        @if ($sidangList->onFirstPage())
                            <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Sebelumnya</span>
                        @else
                            <a href="{{ $sidangList->previousPageUrl() }}" class="btn btn-outline btn-sm">Sebelumnya</a>
                        @endif

                        <span class="simpul-pagination-page">
                            Halaman {{ $sidangList->currentPage() }} dari {{ $sidangList->lastPage() }}
                        </span>

                        @if ($sidangList->hasMorePages())
                            <a href="{{ $sidangList->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya</a>
                        @else
                            <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Berikutnya</span>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    @else
        <!-- IDENTITAS MAHASISWA TERPILIH -->
        <section class="panel workflow-panel" style="margin-bottom: 18px; background: #fbfdff;">
            <div class="panel-title" style="margin-bottom: 0;">
                <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                    <div class="mini-avatar">
                        {{ strtoupper(mb_substr($selectedSidang->student_name, 0, 1)) }}
                    </div>
                    <div style="min-width: 0;">
                        <h2>{{ $selectedSidang->student_name }} · <span style="color: var(--muted); font-size: 13px; font-weight: 400;">{{ $selectedSidang->npm }}</span></h2>
                        <p style="color: var(--muted); font-size: 12.5px; margin-top: 2px;">
                            {{ $selectedSidang->major }} · {{ $selectedSidang->company_name }} · "{{ $selectedSidang->internship_title ?: 'Judul KP belum diisi' }}"
                        </p>
                    </div>
                </div>
                <span class="status-pill {{ $selectedSidang->status }}">
                    {{ ['scheduled' => 'Terjadwal', 'submitted' => 'Menunggu Jadwal', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$selectedSidang->status] ?? $selectedSidang->status }}
                </span>
            </div>
        </section>

        <!-- DETAIL PELAKSANAAN & PENILAIAN SIDANG -->
        <section class="panel workflow-panel">
            <div class="panel-title">
                <h2>Detail Pelaksanaan &amp; Penilaian Sidang</h2>
                @if ($selectedSidang->grade)
                    <div class="grade-ribbon-lg" style="min-width: 45px; height: 45px; font-size: 18px;" title="Nilai Sidang">
                        {{ $selectedSidang->grade }}
                    </div>
                @endif
            </div>

            <div class="detail-grid" style="margin-bottom: 16px;">
                <div class="detail-item">
                    <span class="label">Waktu Pelaksanaan</span>
                    <span class="val" style="display: inline-flex; align-items: center; gap: 6px;">
                        <iconify-icon icon="lucide:calendar" width="14" height="14" style="color: var(--blue); flex-shrink: 0;" aria-hidden="true"></iconify-icon>
                        <span>
                            @if ($selectedSidang->sidang_date)
                                {{ \Carbon\Carbon::parse($selectedSidang->sidang_date)->locale('id')->translatedFormat('l, d F Y - H:i') }} WIB
                            @else
                                <span style="color: var(--muted); font-style: italic;">Belum dijadwalkan oleh admin</span>
                            @endif
                        </span>
                    </span>
                </div>

                <div class="detail-item">
                    <span class="label">Ruang Sidang</span>
                    <span class="val" style="display: inline-flex; align-items: center; gap: 6px;">
                        <iconify-icon icon="lucide:map-pin" width="14" height="14" style="color: var(--blue); flex-shrink: 0;" aria-hidden="true"></iconify-icon>
                        <span>{{ $selectedSidang->room ?? 'Belum ditentukan' }}</span>
                    </span>
                </div>

                <div class="detail-item">
                    <span class="label">Status Evaluasi</span>
                    <span class="val">
                        @if ($selectedSidang->grade)
                            <strong style="color: var(--green); font-weight: 600;">Sudah dinilai ({{ $selectedSidang->grade }})</strong>
                        @else
                            <span style="color: #b25e00; font-weight: 500; display: inline-flex; align-items: center; gap: 5px;">
                                <iconify-icon icon="lucide:clock" width="14" height="14" aria-hidden="true"></iconify-icon>
                                <span>Menunggu penilaian</span>
                            </span>
                        @endif
                    </span>
                </div>
            </div>

            @if ($selectedSidang->notes)
                <div class="review-note">
                    <strong>Catatan Evaluasi / Berita Acara Sidang:</strong> {{ $selectedSidang->notes }}
                </div>
            @endif

            @if ($selectedSidang->presentation_file || $selectedSidang->student_notes)
                <div class="review-note">
                    @if ($selectedSidang->student_notes)
                        <div><strong>Catatan Mahasiswa:</strong> {{ $selectedSidang->student_notes }}</div>
                    @endif
                    @if ($selectedSidang->presentation_file)
                        <div style="margin-top: {{ $selectedSidang->student_notes ? '6px' : '0' }};">
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($selectedSidang->presentation_file) }}" target="_blank" rel="noopener noreferrer" class="text-link">
                                Lihat Berkas Presentasi Sidang &gt;
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            @include('partials.sidang-rubric')

            @if (in_array($selectedSidang->status, ['scheduled', 'completed'], true))
                <form action="{{ route('dosen.sidang.grade', $selectedSidang->id) }}" method="POST" class="workflow-form form-grid" style="margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border);">
                    @csrf
                    <div class="form-field-wide" style="font-weight: 700; color: #0f172a; font-size: 14px;">
                        Input / Pembaruan Nilai Sidang Kuliah Praktik
                    </div>

                    <label class="form-field">
                        <span>Nilai Akhir Sidang (Huruf atau Angka) <span class="required-star" aria-hidden="true">*</span></span>
                        <input
                            type="text"
                            name="grade"
                            value="{{ old('grade', $selectedSidang->grade) }}"
                            class="form-control"
                            placeholder="Contoh: A, A-, B+, 85"
                            required
                            maxlength="10"
                        >
                        <small style="color: var(--muted); font-size: 11.5px;">Nilai yang diberikan dosen penguji/pembimbing.</small>
                    </label>

                    <label class="form-field form-field-wide">
                        <span>Catatan Evaluasi / Berita Acara Sidang</span>
                        <textarea
                            name="notes"
                            rows="3"
                            class="form-control"
                            placeholder="Tuliskan catatan evaluasi penguasaan materi, tanya jawab, atau masukan sidang..."
                        >{{ old('notes', $selectedSidang->notes) }}</textarea>
                    </label>

                    <div class="form-field-wide form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            {{ $selectedSidang->status === 'completed' ? 'Perbarui Nilai Sidang' : 'Simpan Nilai & Selesaikan Sidang' }}
                        </button>
                    </div>
                </form>
            @else
                <div class="notice" style="margin-top: 14px; margin-bottom: 0; background: #f8fafc; color: #475569;">
                    Menunggu penetapan jadwal sidang oleh Admin Jurusan sebelum nilai dapat diinput.
                </div>
            @endif
        </section>
    @endif
@endsection
