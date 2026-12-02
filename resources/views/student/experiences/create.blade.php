@extends('layouts.student')

@section('title', 'Bagikan Pengalaman Kuliah Praktik')

@section('content')
<div style="margin-bottom: 24px;">
    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
        <a href="{{ route('mahasiswa.experiences.index') }}" style="display: inline-flex; align-items: center; gap: 4px; font-size: 12.5px; color: #64748b; text-decoration: none;">
            <iconify-icon icon="lucide:arrow-left" width="14" height="14"></iconify-icon>
            <span>Direktori Ulasan Alumni</span>
        </a>
        <span style="font-size: 12px; color: #cbd5e1;">/</span>
        <span style="font-size: 12.5px; color: #2563eb; font-weight: 500;">Formulir Ulasan</span>
    </div>
    <h2 style="font-size: 22px; font-weight: 700; color: var(--text-main); margin: 0; line-height: 1.3;">
        Bagikan Rekam Jejak Pengalaman KP (Alumni Review)
    </h2>
    <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px; margin-bottom: 0;">
        Bantu mahasiswa angkatan berikutnya dengan membagikan informasi mengenai posisi pekerjaan, keterampilan yang dibutuhkan, proses seleksi, dan ulasan pengalamanmu di {{ $internship->company->name }}.
    </p>
</div>

<div class="panel" style="max-width: 880px;">
    @if ($experience && $experience->is_validated)
        <div class="alert-box success" style="margin-bottom: 20px;">
            <span>✓</span>
            <div>
                <strong>Ulasan Anda Telah Disetujui Admin Jurusan.</strong> Ulasan ini tampil di katalog. Jika Anda mengirim perubahan, ulasan akan ditinjau kembali sebelum ditampilkan.
            </div>
        </div>
    @elseif ($experience)
        <div class="alert-box info" style="margin-bottom: 20px;">
            <span>ℹ</span>
            <div>
                <strong>Ulasan Belum Disetujui:</strong> Ulasan ini belum tampil di katalog. Admin akan meninjaunya sebelum diterbitkan.
            </div>
        </div>
    @endif

    <form action="{{ route('mahasiswa.experiences.store') }}" method="POST">
        @csrf

        <div style="padding: 16px 18px; background: #f0f7ff; border: 1px solid #bfdbfe; border-radius: 12px; margin-bottom: 22px; display: flex; align-items: center; gap: 12px;">
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #dbeafe; color: #2563eb; display: grid; place-items: center; flex-shrink: 0;">
                <iconify-icon icon="lucide:building-2" width="18" height="18"></iconify-icon>
            </div>
            <div>
                <div style="font-size: 11.5px; color: #64748b; font-weight: 500;">Instansi Tempat KP Selesai:</div>
                <strong style="font-size: 15px; color: #1e40af;">{{ $internship->company->name }}</strong> <span style="font-size: 12.5px; color: #64748b;">({{ $internship->company->city }})</span>
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label for="position" style="font-weight: 600; font-size: 13.5px; display: block; margin-bottom: 6px; color: var(--text-main);">
                Posisi / Role Pekerjaan Saat KP <span style="color: #ef4444;">*</span>
            </label>
            <input
                type="text"
                name="position"
                id="position"
                value="{{ old('position', $experience?->position) }}"
                required
                placeholder="Contoh: Frontend Web Developer Intern, Database Administrator, UI/UX Designer, dsb."
                style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13.5px;"
            >
        </div>

        <div style="margin-bottom: 20px;">
            <label for="skills_used" style="font-weight: 600; font-size: 13.5px; display: block; margin-bottom: 6px; color: var(--text-main);">
                Keterampilan & Teknologi yang Digunakan (Pisahkan dengan koma) <span style="color: #ef4444;">*</span>
            </label>
            <input
                type="text"
                name="skills_used"
                id="skills_used"
                value="{{ old('skills_used', $experience?->skills_used) }}"
                required
                placeholder="Contoh: Laravel, PostgreSQL, Docker, Figma, Git, Tailwind CSS"
                style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13.5px;"
            >
            <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 5px;">
                Teknologi yang Anda sebutkan akan membantu adik tingkat mempersiapkan diri sebelum mendaftar.
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label for="selection_process" style="font-weight: 600; font-size: 13.5px; display: block; margin-bottom: 6px; color: var(--text-main);">
                Proses Seleksi & Persyaratan Masuk <span style="color: #ef4444;">*</span>
            </label>
            <textarea
                name="selection_process"
                id="selection_process"
                rows="3"
                required
                placeholder="Ceritakan bagaimana alur Anda diterima: surat pengantar jurusan, tes teknis, wawancara portofolio, dll."
                style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13.5px; font-family: inherit;"
            >{{ old('selection_process', $experience?->selection_process) }}</textarea>
        </div>

        <div style="margin-bottom: 24px;">
            <label for="experience_review" style="font-weight: 600; font-size: 13.5px; display: block; margin-bottom: 6px; color: var(--text-main);">
                Ulasan & Saran Selama Pelaksanaan Kuliah Praktik <span style="color: #ef4444;">*</span>
            </label>
            <textarea
                name="experience_review"
                id="experience_review"
                rows="4"
                required
                placeholder="Bagaimana bimbingan mentor di tempat KP? Suasana kerja, fasilitas, kendala, serta rekomendasi untuk mahasiswa berikutnya..."
                style="width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13.5px; font-family: inherit;"
            >{{ old('experience_review', $experience?->experience_review) }}</textarea>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 12px; padding-top: 18px; border-top: 1px solid var(--border-color);">
            <a href="{{ route('mahasiswa.experiences.index') }}" class="btn-outline-custom">
                Batal
            </a>
            <button type="submit" class="btn-brand">
                <iconify-icon icon="lucide:send" width="16" height="16"></iconify-icon>
                <span>{{ $experience ? 'Kirim Perubahan untuk Ditinjau' : 'Kirim Ulasan untuk Ditinjau' }}</span>
            </button>
        </div>
    </form>
</div>
@endsection
