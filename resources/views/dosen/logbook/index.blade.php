@extends('layouts.dosen')

@section('title', 'Pemeriksaan Logbook')

@section('content')
    <div class="page-top">
        <div>
            <div class="breadcrumb">SIMPUL / Dosen / Pemeriksaan Logbook</div>
            <h1>Pemeriksaan Logbook Kegiatan</h1>
            <p>Verifikasi kegiatan harian mahasiswa Kuliah Praktik, berikan persetujuan atau instruksi revisi.</p>
        </div>
        <a href="{{ route('dosen.dashboard') }}" class="btn btn-outline">← Dashboard</a>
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

    <!-- RINGKASAN METRIK LOGBOOK -->
    <div class="stat-grid" style="margin-bottom: 20px;">
        <div class="stat-card blue">
            <div class="stat-number">{{ number_format($counts['all']) }}</div>
            <div class="stat-label">Total Logbook</div>
            <div class="stat-hint">Seluruh catatan kegiatan</div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-number">{{ number_format($counts['submitted']) }}</div>
            <div class="stat-label">Menunggu Review</div>
            <div class="stat-hint">Perlu tindakan dosen</div>
        </div>
        <div class="stat-card green">
            <div class="stat-number">{{ number_format($counts['approved']) }}</div>
            <div class="stat-label">Disetujui</div>
            <div class="stat-hint">Kegiatan valid &amp; diverifikasi</div>
        </div>
        <div class="stat-card red">
            <div class="stat-number">{{ number_format($counts['revision']) }}</div>
            <div class="stat-label">Perlu Revisi</div>
            <div class="stat-hint">Menunggu perbaikan mahasiswa</div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="filter-bar">
        <div class="filter-group">
            <a href="{{ route('dosen.logs.index', ['status' => 'all', 'student_id' => $studentFilter, 'q' => $search]) }}" class="filter-pill {{ $statusFilter === 'all' ? 'active' : '' }}">
                Semua <span class="filter-count">{{ $counts['all'] }}</span>
            </a>
            <a href="{{ route('dosen.logs.index', ['status' => 'submitted', 'student_id' => $studentFilter, 'q' => $search]) }}" class="filter-pill {{ $statusFilter === 'submitted' ? 'active' : '' }}">
                Menunggu Review <span class="filter-count">{{ $counts['submitted'] }}</span>
            </a>
            <a href="{{ route('dosen.logs.index', ['status' => 'approved', 'student_id' => $studentFilter, 'q' => $search]) }}" class="filter-pill {{ $statusFilter === 'approved' ? 'active' : '' }}">
                Disetujui <span class="filter-count">{{ $counts['approved'] }}</span>
            </a>
            <a href="{{ route('dosen.logs.index', ['status' => 'revision', 'student_id' => $studentFilter, 'q' => $search]) }}" class="filter-pill {{ $statusFilter === 'revision' ? 'active' : '' }}">
                Perlu Revisi <span class="filter-count">{{ $counts['revision'] }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('dosen.logs.index') }}" style="display: flex; flex-wrap: wrap; gap: 8px;">
            <input type="hidden" name="status" value="{{ $statusFilter }}">

            <select name="student_id" class="form-control" style="width: 200px;">
                <option value="">-- Semua Mahasiswa --</option>
                @foreach ($myStudents as $st)
                    <option value="{{ $st->internship_id }}" {{ (string) $studentFilter === (string) $st->internship_id ? 'selected' : '' }}>
                        {{ $st->name }} ({{ $st->npm }})
                    </option>
                @endforeach
            </select>

            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari aktivitas/kegiatan..."
                class="form-control"
                style="width: 200px;"
            >
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            @if ($search || $studentFilter || $statusFilter !== 'all')
                <a href="{{ route('dosen.logs.index') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <!-- DAFTAR LOGBOOK -->
    <section class="workflow-list">
        @forelse ($logs as $log)
            <article class="panel workflow-panel searchable-card">
                <div class="workflow-card-heading">
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <div class="mini-avatar">
                            {{ strtoupper(mb_substr($log->student_name, 0, 1)) }}
                        </div>
                        <div>
                            <span class="timeline-date">
                                📅 {{ \Carbon\Carbon::parse($log->date)->locale('id')->translatedFormat('l, d F Y') }}
                            </span>
                            <h2 style="margin-top: 3px; font-size: 14px;">{{ $log->student_name }} · <span style="color: var(--muted); font-size: 12px;">{{ $log->npm }}</span></h2>
                            <p style="margin-top: 2px;"><strong>Aktivitas:</strong> <span style="color: var(--blue-dark); font-weight: 700;">{{ $log->activity }}</span></p>
                            <small style="color: var(--muted); display: block; margin-top: 2px;">Tempat KP: {{ $log->company_name }} · "{{ $log->internship_title }}"</small>
                        </div>
                    </div>
                    <span class="status-pill {{ $log->status }}">
                        {{ ['submitted' => 'Menunggu review', 'approved' => 'Disetujui', 'revision' => 'Perlu revisi'][$log->status] ?? $log->status }}
                    </span>
                </div>

                <div style="margin-top: 14px; padding: 14px; background: #fbfdff; border: 1px solid var(--border); border-radius: 12px; font-size: 11px; line-height: 1.8; color: var(--text);">
                    <strong style="color: var(--blue-dark); display: block; margin-bottom: 4px;">Deskripsi Aktivitas:</strong>
                    <div style="white-space: pre-line;">{{ $log->description }}</div>
                    <p style="margin-top: 8px;">
                        <strong>Jam kerja:</strong>
                        @if ($log->start_time && $log->end_time)
                            {{ \Carbon\Carbon::parse($log->start_time)->format('H.i') }}–{{ \Carbon\Carbon::parse($log->end_time)->format('H.i') }} WIB
                        @else
                            Belum dicatat
                        @endif
                    </p>
                    <p><strong>Output / hasil:</strong> {{ $log->output ?? 'Belum dicatat' }}</p>
                    @if ($log->obstacle)
                        <p><strong>Kendala:</strong> {{ $log->obstacle }}</p>
                    @endif
                    @if ($log->solution)
                        <p><strong>Solusi:</strong> {{ $log->solution }}</p>
                    @endif
                    @if ($log->documentation_path)
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($log->documentation_path) }}" target="_blank" rel="noopener noreferrer">Lihat file dokumentasi</a>
                    @endif
                    @if ($log->documentation_url)
                        <a href="{{ $log->documentation_url }}" target="_blank" rel="noopener noreferrer">Buka tautan dokumentasi</a>
                    @endif
                </div>

                @if ($log->supervisor_note)
                    <div class="review-note">
                        <strong>Catatan Dosen:</strong> {{ $log->supervisor_note }}
                    </div>
                @endif

                <form action="{{ route('dosen.logs.review', $log->id) }}" method="POST" class="workflow-form form-grid" style="margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border);">
                    @csrf
                    <label class="form-field">
                        <span>Keputusan Pemeriksaan Logbook</span>
                        <select name="status" class="form-control" required>
                            <option value="approved" {{ $log->status === 'approved' ? 'selected' : '' }}>✓ Setujui Kegiatan</option>
                            <option value="revision" {{ $log->status === 'revision' ? 'selected' : '' }}>⚠ Minta Revisi Kegiatan</option>
                        </select>
                    </label>

                    <label class="form-field form-field-wide">
                        <span>Catatan / Umpan Balik Dosen Pembimbing</span>
                        <textarea name="supervisor_note" rows="2" class="form-control" placeholder="Tuliskan catatan arahan, masukan atau koreksi untuk mahasiswa...">{{ old('supervisor_note', $log->supervisor_note) }}</textarea>
                    </label>

                    <div class="form-field-wide form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Keputusan Logbook</button>
                    </div>
                </form>
            </article>
        @empty
            <div class="panel empty-state">
                <div style="font-size: 24px; margin-bottom: 6px;">📝</div>
                <strong>Tidak ada logbook kegiatan</strong>
                Tidak ada data logbook yang sesuai dengan kriteria filter saat ini.
            </div>
        @endforelse
    </section>
@endsection
