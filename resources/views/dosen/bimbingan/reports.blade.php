@extends('layouts.dosen')

@section('title', 'Laporan Akhir: ' . $internship->student_name)

@section('content')
    @include('dosen.bimbingan.partials.header-stepper')

    <section class="stage-gate-banner {{ $stages['sidang']['unlocked'] ? 'is-ready' : 'is-pending' }}" style="margin-bottom: 18px;">
        <div>
            @if ($stages['sidang']['unlocked'])
                <strong>Tahap Laporan Akhir Selesai</strong>
                <p>Laporan akhir mahasiswa sudah disetujui. Tahap Sidang &amp; Nilai sekarang sudah dapat diakses.</p>
            @else
                <strong>Tahap Berikutnya (Sidang &amp; Nilai) Masih Terkunci</strong>
                <p>{{ $stages['sidang']['lock_reason'] }}</p>
            @endif
        </div>
        @if ($stages['sidang']['unlocked'])
            <a href="{{ route('dosen.students.sidang', $internship->id) }}" class="btn btn-primary btn-sm">
                <span>Lanjut ke Sidang &amp; Nilai</span>
                <iconify-icon icon="lucide:arrow-right" width="15" height="15" aria-hidden="true"></iconify-icon>
            </a>
        @endif
    </section>

    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>Laporan Akhir Kuliah Praktik</h2>
            <span class="small-badge">{{ $reports->count() }} Berkas Diunggah</span>
        </div>

        @forelse ($reports as $report)
            <article class="timeline-card searchable-card">
                <div class="timeline-header">
                    <div>
                        <h3 style="font-size: 14px; color: var(--blue-dark);">{{ $report->title }}</h3>
                        <small style="color: var(--muted);">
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
                            <small style="color: var(--muted); font-size: 12px;">Berkas Laporan Mahasiswa</small>
                        </div>
                    </div>
                    <a href="{{ route('dosen.reports.download', $report->id) }}" class="btn btn-outline btn-sm">
                        <iconify-icon icon="lucide:download" width="15" height="15" aria-hidden="true"></iconify-icon>
                        <span>Unduh Berkas Laporan</span>
                    </a>
                </div>

                @if ($report->feedback)
                    <div class="review-note">
                        <strong>Umpan Balik Dosen Pembimbing:</strong> {{ $report->feedback }}
                    </div>
                @endif

                <!-- Form Review Laporan -->
                <form action="{{ route('dosen.reports.review', $report->id) }}" method="POST" class="workflow-form form-grid" style="margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border);">
                    @csrf
                    <label class="form-field">
                        <span>Status Persetujuan Laporan <span class="required-star" aria-hidden="true">*</span></span>
                        <select name="status" class="form-control" required>
                            <option value="approved" {{ $report->status === 'approved' ? 'selected' : '' }}>Setujui Laporan Akhir</option>
                            <option value="revision" {{ $report->status === 'revision' ? 'selected' : '' }}>Minta Revisi Laporan</option>
                        </select>
                    </label>

                    <label class="form-field form-field-wide">
                        <span>Catatan Evaluasi / Masukan Perbaikan</span>
                        <textarea name="feedback" rows="3" class="form-control" placeholder="Tuliskan catatan evaluasi isi, sistematika penulisan, atau perbaikan bab...">{{ old('feedback', $report->feedback) }}</textarea>
                    </label>

                    <div class="form-field-wide form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Evaluasi Laporan</button>
                    </div>
                </form>
            </article>
        @empty
            <div class="empty-state">
                <div style="margin-bottom: 8px; color: #94a3b8;">
                    <iconify-icon icon="lucide:file-text" width="28" height="28" aria-hidden="true"></iconify-icon>
                </div>
                <strong>Belum ada laporan akhir diunggah</strong>
                Mahasiswa belum mengunggah berkas laporan akhir Kuliah Praktik.
            </div>
        @endforelse
    </section>
@endsection
