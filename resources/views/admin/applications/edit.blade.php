@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('admin.applications.index') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Verifikasi Pengajuan"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>{{ $title }}</h1>
                <p>Tinjau detail pengajuan dan perbarui keputusan verifikasi.</p>
            </div>
        </div>
    </div>

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Keputusan belum dapat disimpan:</strong>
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
                <h2>{{ $application->title }}</h2>
                <p>{{ $application->student_name }} · {{ $application->npm }}</p>
            </div>
            <span class="status-pill {{ $application->status }}">
                {{ [
                    'pending' => 'Menunggu verifikasi',
                    'approved' => 'Disetujui',
                    'rejected' => 'Tidak disetujui',
                    'in_progress' => 'Sedang berjalan',
                    'completed' => 'Selesai',
                ][$application->status] ?? $application->status }}
            </span>
        </div>

        <div class="workflow-meta">
            <span>ID Pengajuan: {{ \App\Support\ApplicationCode::format((int) $application->id, $application->application_code) }}</span>
            <span>Perusahaan: {{ $application->company_name }}</span>
            <span>{{ $application->type === 'group' ? 'Kelompok' : 'Individu' }}</span>
            <span>{{ $application->start_date }} – {{ $application->end_date }}</span>
            <span>Pembimbing: {{ $application->supervisor_name ?? 'Belum ditetapkan' }}</span>
        </div>

        @if ($application->admin_note)
            <div class="review-note"><strong>Catatan admin:</strong> {{ $application->admin_note }}</div>
        @endif

        @if ($canChangeDecision)
            <form action="{{ route('admin.applications.review', $application->id) }}" method="POST" class="workflow-form">
                @csrf

                @if (in_array($application->status, ['pending', 'approved'], true))
                    <label class="form-field">
                        <span>Alasan tidak menyetujui (wajib saat menolak)</span>
                        <textarea class="form-control" name="admin_note" rows="3" maxlength="5000">{{ old('admin_note') }}</textarea>
                    </label>
                @endif

                <div class="form-actions">
                    @if (in_array($application->status, ['pending', 'rejected'], true))
                        <button class="btn btn-primary" type="submit" name="decision" value="approved">
                            {{ $application->status === 'rejected' ? 'Setujui kembali pengajuan' : 'Setujui pengajuan' }}
                        </button>
                    @endif
                    @if (in_array($application->status, ['pending', 'approved'], true))
                        <button class="btn btn-danger" type="submit" name="decision" value="rejected">
                            {{ $application->status === 'approved' ? 'Ubah menjadi tidak disetujui' : 'Tidak setuju' }}
                        </button>
                    @endif
                </div>
            </form>
        @else
            <div class="notice section-gap" role="status">
                Keputusan tidak dapat diubah setelah KP berjalan atau selesai.
            </div>
        @endif
    </section>
@endsection
