@extends('layouts.student')

@section('title', 'Konfirmasi Pengajuan Ditolak Instansi')

@section('content')
<div style="max-width: 820px; margin: 0 auto;">
    <div class="student-page-header-inline" style="margin-bottom: 24px;">
        <a href="{{ route('mahasiswa.dashboard') }}" class="student-back-button" aria-label="Kembali ke Dashboard">
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div>
            <h1 style="font-size: clamp(19px, 4.5vw, 22px); font-weight: 700; color: var(--text-main); margin: 0; line-height: 1.3;">
                Konfirmasi Pengajuan Ditolak oleh Instansi
            </h1>
            <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px; margin-bottom: 0;">
                Unggah surat penolakan dari perusahaan dan tuliskan alasannya untuk diverifikasi oleh Admin Jurusan.
            </p>
        </div>
    </div>

    @if ($internship->company_confirmation_status === 'rejected' && $internship->admin_note)
        <div class="alert-box error" style="margin-bottom: 20px;">
            <span>!</span>
            <div>
                <div style="font-weight: 700; margin-bottom: 3px;">Konfirmasi Sebelumnya Ditolak Admin</div>
                <div>{{ $internship->admin_note }}</div>
            </div>
        </div>
    @endif

    <div class="panel">
        <div class="panel-title">
            <div style="display: flex; align-items: center; gap: 10px;">
                <iconify-icon icon="lucide:building-2" width="20" height="20" style="color: var(--brand-primary);"></iconify-icon>
                <span>Ringkasan Pengajuan KP</span>
            </div>
            <span class="badge-quota info">{{ $internship->applicationCode() }}</span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 20px;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Instansi Tujuan</div>
                <div style="font-size: 13.5px; font-weight: 600; color: #0f172a;">{{ $internship->company->name }}</div>
                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">{{ $internship->company->city }}</div>
            </div>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Judul &amp; Periode</div>
                <div style="font-size: 13.5px; font-weight: 600; color: #0f172a;">{{ $internship->title }}</div>
                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">{{ $internship->periodLabel() }}</div>
            </div>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Nomor Surat Rekomendasi</div>
                <div style="font-size: 13.5px; font-weight: 600; color: #0f172a;">{{ $internship->letter_number ?: $internship->applicationCode() }}</div>
                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">{{ $internship->type === 'group' ? 'Pengajuan Kelompok' : 'Pengajuan Individu' }}</div>
            </div>
        </div>

        <div style="padding: 14px 16px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; margin-bottom: 22px; font-size: 12.5px; color: #7f1d1d; line-height: 1.55;">
            <strong>Catatan Verifikasi:</strong> Setelah mengirimkan laporan penolakan ini, status pengajuan <strong>belum langsung berubah menjadi Ditolak</strong>. Admin Jurusan akan membaca surat penolakan dan memverifikasinya terlebih dahulu sebelum Anda dapat mengajukan KP baru ke instansi lain.
        </div>

        <form action="{{ route('mahasiswa.applications.confirm-rejection', $internship) }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div style="margin-bottom: 18px;">
                <label for="confirmation_letter_file" style="display: block; font-size: 13px; font-weight: 600; color: #0f172a; margin-bottom: 8px;">
                    Upload Surat Penolakan dari Perusahaan <span style="color: #dc2626;">*</span>
                </label>
                <input
                    id="confirmation_letter_file"
                    type="file"
                    name="confirmation_letter_file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    required
                    style="width: 100%; padding: 12px 14px; border: 1.5px dashed #fca5a5; border-radius: 12px; background: #fffafa; font-size: 13px; color: #0f172a;"
                >
                <p style="font-size: 12px; color: #64748b; margin: 8px 0 0; line-height: 1.5;">
                    Format yang didukung: <strong>PDF, JPG, JPEG, atau PNG</strong> (maksimal 5 MB). Unggah surat balasan penolakan atau tangkapan layar pemberitahuan resmi dari instansi.
                </p>
                @error('confirmation_letter_file')
                    <p role="alert" style="font-size: 12px; color: #dc2626; margin: 6px 0 0; font-weight: 500;">{{ $message }}</p>
                @enderror
            </div>

            <div style="margin-bottom: 22px;">
                <label for="rejection_reason" style="display: block; font-size: 13px; font-weight: 600; color: #0f172a; margin-bottom: 8px;">
                    Alasan Penolakan dari Instansi <span style="color: #dc2626;">*</span>
                </label>
                <textarea
                    id="rejection_reason"
                    name="rejection_reason"
                    rows="4"
                    maxlength="5000"
                    required
                    placeholder="Tuliskan alasan penolakan yang disampaikan oleh pihak instansi (contoh: kuota divisi IT penuh pada periode ini)."
                    style="width: 100%; padding: 11px 13px; border: 1.5px solid #cbd5e1; border-radius: 10px; resize: vertical; font: inherit; font-size: 13px; color: #0f172a;"
                >{{ old('rejection_reason') }}</textarea>
                @error('rejection_reason')
                    <p role="alert" style="font-size: 12px; color: #dc2626; margin: 6px 0 0; font-weight: 500;">{{ $message }}</p>
                @enderror
            </div>

            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <button type="submit" class="btn-brand" style="background: #dc2626; border-color: #dc2626; padding: 11px 22px; font-size: 13px; border-radius: 12px;">
                    <iconify-icon icon="lucide:x-circle" width="16" height="16"></iconify-icon>
                    <span>Kirim Konfirmasi Pengajuan Ditolak</span>
                </button>
                <a href="{{ route('mahasiswa.dashboard') }}" class="btn-outline-custom" style="padding: 11px 20px; font-size: 13px; border-radius: 12px;">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
