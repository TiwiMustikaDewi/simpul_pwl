@extends('layouts.dosen')

@section('title', 'Informasi Pelaksanaan: ' . $internship->student_name)

@section('content')
    @include('dosen.bimbingan.partials.header-stepper')

    <!-- DETAIL INFORMASI KP -->
    <section class="panel workflow-panel" style="margin-bottom: 18px;">
        <div class="panel-title">
            <h2>Informasi Pelaksanaan Kuliah Praktik</h2>
            <span class="status-pill {{ $internship->status }}">
                Status: {{ ['in_progress' => 'Sedang Berjalan', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'pending' => 'Pending', 'rejected' => 'Ditolak'][$internship->status] ?? $internship->status }}
            </span>
        </div>

        <div class="detail-grid">
            <div class="detail-item">
                <span class="label">Mahasiswa Bimbingan</span>
                <span class="val">{{ $internship->student_name }}</span>
                <small style="color: var(--muted); font-size: 12px; display: block; margin-top: 4px;">NPM: {{ $internship->npm }} · {{ $internship->major }}</small>
                <small style="color: var(--muted); font-size: 12px; display: block;">Email: {{ $internship->student_email }}</small>
                <small style="color: var(--muted); font-size: 12px; display: block;">No HP / WA: {{ $internship->student_phone ?? '-' }}</small>
            </div>

            <div class="detail-item">
                <span class="label">Instansi / Perusahaan Tempat KP</span>
                <span class="val">{{ $internship->company_name }}</span>
                <small style="color: var(--muted); font-size: 12px; display: block; margin-top: 4px;">{{ $internship->company_address }}, {{ $internship->company_city }}</small>
                <small style="color: var(--muted); font-size: 12px; display: block;">Kontak: {{ $internship->company_contact ?? '-' }} ({{ $internship->company_phone ?? '-' }})</small>
            </div>

            <div class="detail-item">
                <span class="label">Periode &amp; Bentuk KP</span>
                <span class="val">
                    @if ($internship->start_date && $internship->end_date)
                        {{ \Carbon\Carbon::parse($internship->start_date)->locale('id')->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($internship->end_date)->locale('id')->translatedFormat('d M Y') }}
                    @else
                        -
                    @endif
                </span>
                <small style="color: var(--muted); font-size: 12px; display: block; margin-top: 4px;">Tipe: {{ $internship->type === 'group' ? 'Kelompok' : 'Individu' }}</small>
                <small style="color: var(--blue); font-size: 12px; display: block; font-weight: 700;">ID Pengajuan: {{ \App\Support\ApplicationCode::format((int) $internship->id, $internship->application_code) }}</small>
            </div>
        </div>

        @if ($internship->type === 'group' && count($groupMembers) > 0)
            <div style="margin-top: 10px; padding: 14px; background: var(--blue-light); border-radius: 12px;">
                <strong style="color: var(--blue-dark); font-size: 12.5px;">Anggota Kelompok KP:</strong>
                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">
                    @foreach ($groupMembers as $member)
                        <span class="filter-pill" style="background: #fff; font-size: 12px;">
                            <iconify-icon icon="lucide:user" width="14" height="14" aria-hidden="true"></iconify-icon>
                            <span>{{ $member->name }}</span>
                            <span class="filter-count">{{ $member->npm }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <section class="stage-gate-banner {{ $stages['logbook']['unlocked'] ? 'is-ready' : 'is-locked' }}">
        <div>
            @if ($stages['logbook']['unlocked'])
                <strong>Tahap Informasi Pelaksanaan Selesai</strong>
                <p>Pelaksanaan KP telah aktif. Lanjutkan ke tahap Logbook Harian untuk memeriksa catatan kegiatan mahasiswa.</p>
            @else
                <strong>Tahap Logbook Harian Belum Terbuka</strong>
                <p>{{ $stages['logbook']['lock_reason'] }}</p>
            @endif
        </div>
        @if ($stages['logbook']['unlocked'])
            <a href="{{ route('dosen.students.logbook', $internship->id) }}" class="btn btn-primary btn-sm">
                <span>Lanjut ke Logbook Harian</span>
                <iconify-icon icon="lucide:arrow-right" width="15" height="15" aria-hidden="true"></iconify-icon>
            </a>
        @endif
    </section>
@endsection
