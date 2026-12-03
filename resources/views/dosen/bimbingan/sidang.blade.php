@extends('layouts.dosen')

@section('title', 'Sidang & Nilai: ' . $internship->student_name)

@section('content')
    @include('dosen.bimbingan.partials.header-stepper')

    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>Sidang Kuliah Praktik &amp; Penilaian</h2>
            @if ($sidang)
                <span class="status-pill {{ $sidang->status }}">
                    Status: {{ ['scheduled' => 'Terjadwal', 'submitted' => 'Diajukan', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$sidang->status] ?? $sidang->status }}
                </span>
            @endif
        </div>

        @if ($sidang)
            <div class="detail-grid" style="margin-bottom: 14px;">
                <div class="detail-item">
                    <span class="label">Jadwal Sidang</span>
                    <span class="val">
                        @if ($sidang->sidang_date)
                            {{ \Carbon\Carbon::parse($sidang->sidang_date)->locale('id')->translatedFormat('l, d F Y - H:i') }} WIB
                        @else
                            Menunggu penjadwalan oleh admin
                        @endif
                    </span>
                </div>

                <div class="detail-item">
                    <span class="label">Ruang Sidang</span>
                    <span class="val">{{ $sidang->room ?? 'TBA (Belum ditentukan)' }}</span>
                </div>

                <div class="detail-item" style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <div>
                        <span class="label">Nilai Akhir Sidang</span>
                        <span class="val" style="font-size: 13.5px; color: var(--blue-dark);">
                            {{ $sidang->grade ? 'Telah Diberikan Nilai' : 'Belum Dinilai' }}
                        </span>
                    </div>
                    @if ($sidang->grade)
                        <div class="grade-ribbon-lg">{{ $sidang->grade }}</div>
                    @endif
                </div>
            </div>

            @if ($sidang->notes)
                <div class="review-note" style="margin-bottom: 16px;">
                    <strong>Catatan Sidang / Berita Acara:</strong> {{ $sidang->notes }}
                </div>
            @endif

            @if ($sidang->presentation_file || $sidang->student_notes)
                <div class="review-note" style="margin-bottom: 16px;">
                    @if ($sidang->student_notes)
                        <div><strong>Catatan Mahasiswa:</strong> {{ $sidang->student_notes }}</div>
                    @endif
                    @if ($sidang->presentation_file)
                        <div style="margin-top: {{ $sidang->student_notes ? '6px' : '0' }};">
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($sidang->presentation_file) }}" target="_blank" rel="noopener noreferrer" class="text-link">
                                Lihat Berkas Presentasi Sidang &gt;
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            <!-- Rubrik Pedoman Nilai -->
            @include('partials.sidang-rubric')

            @if (in_array($sidang->status, ['scheduled', 'completed'], true))
                <!-- Form Penilaian Sidang -->
                <form action="{{ route('dosen.sidang.grade', $sidang->id) }}" method="POST" class="workflow-form form-grid" style="border-top: 1px dashed var(--border); padding-top: 16px;">
                    @csrf
                    <div class="form-field-wide" style="color: #0f172a; font-weight: 700; font-size: 14px;">
                        Form Penilaian &amp; Evaluasi Sidang KP
                    </div>

                    <label class="form-field">
                        <span>Nilai Sidang (Huruf / Angka) <span class="required-star" aria-hidden="true">*</span></span>
                        <input
                            type="text"
                            name="grade"
                            value="{{ old('grade', $sidang->grade) }}"
                            class="form-control"
                            placeholder="Contoh: A, A-, B+, 88"
                            required
                            maxlength="10"
                        >
                        <small style="color: var(--muted); font-size: 11.5px;">Nilai yang diberikan dosen pembimbing.</small>
                    </label>

                    <label class="form-field form-field-wide">
                        <span>Catatan Evaluasi / Berita Acara Sidang</span>
                        <textarea
                            name="notes"
                            rows="3"
                            class="form-control"
                            placeholder="Tuliskan evaluasi penguasaan materi, tanya jawab, atau masukan sidang..."
                        >{{ old('notes', $sidang->notes) }}</textarea>
                    </label>

                    <div class="form-field-wide form-actions">
                        <button type="submit" class="btn btn-primary">
                            {{ $sidang->status === 'completed' ? 'Perbarui Nilai Sidang' : 'Simpan Nilai & Selesaikan Sidang KP' }}
                        </button>
                    </div>
                </form>
            @else
                <div class="notice" style="background: #f8fafc; color: #475569; margin-bottom: 0;">
                    Menunggu penetapan jadwal sidang oleh Admin Jurusan sebelum nilai sidang dapat diinput.
                </div>
            @endif
        @else
            <div class="empty-state">
                <div style="margin-bottom: 8px; color: #94a3b8;">
                    <iconify-icon icon="lucide:graduation-cap" width="28" height="28" aria-hidden="true"></iconify-icon>
                </div>
                <strong>Mahasiswa belum mengajukan sidang KP</strong>
                Pengajuan sidang akan diajukan mahasiswa setelah laporan akhir disetujui.
            </div>
        @endif
    </section>
@endsection
