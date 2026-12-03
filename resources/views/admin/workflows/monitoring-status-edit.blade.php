@extends('layouts.admin')

@section('title', 'Ubah Status KP')

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('admin.monitoring.index') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Monitoring KP"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>Ubah Status KP</h1>
                <p>Perbarui tahap pelaksanaan KP mahasiswa.</p>
            </div>
        </div>
    </div>

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Status belum dapat disimpan:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel workflow-panel application-edit-panel">
        <div class="workflow-card-heading">
            <div>
                <h2>{{ $internship->title }}</h2>
                <p>{{ $internship->student?->user?->name ?? 'Data mahasiswa tidak tersedia' }} · {{ $internship->student?->npm ?? 'NPM tidak tersedia' }}</p>
            </div>
            <span class="status-pill {{ $internship->status }}">
                {{ $statusOptions[$internship->status] ?? $internship->status }}
            </span>
        </div>

        <div class="workflow-meta">
            <span>Perusahaan: {{ $internship->company?->name ?? 'Data perusahaan tidak tersedia' }}</span>
            <span>Periode: {{ $internship->start_date?->format('d M Y') ?? 'Belum ditentukan' }} – {{ $internship->end_date?->format('d M Y') ?? 'Belum ditentukan' }}</span>
        </div>

        @if ($canUpdateStatus)
            <form action="{{ route('admin.monitoring.status.update', $internship) }}" method="POST" class="workflow-form">
                @csrf
                @method('PATCH')

                <label class="form-field">
                    <span>Status KP <span class="required-star" aria-hidden="true">*</span></span>
                    <select class="form-control" name="status" required>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $internship->status) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <p>
                    Status Selesai bersifat final. Status Menunggu dan Tidak disetujui dikelola melalui Verifikasi Pengajuan.
                </p>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Simpan Status</button>
                    <a href="{{ route('admin.monitoring.index') }}" class="btn btn-outline">Batal</a>
                </div>
            </form>
        @else
            <div class="notice section-gap" role="status">
                Status Selesai bersifat final dan tidak dapat diubah kembali.
            </div>
        @endif
    </section>
@endsection
