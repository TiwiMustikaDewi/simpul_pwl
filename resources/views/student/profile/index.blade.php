@extends('layouts.student')

@section('title', 'Profil Mahasiswa')

@push('styles')
<style>
    .student-profile-shell {
        max-width: 820px;
        display: grid;
        gap: 20px;
    }

    .student-profile-avatar-row {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        padding: 16px;
        border: 1px solid var(--border-color);
        border-radius: 14px;
        background: #f8fafc;
        margin-bottom: 18px;
    }

    .student-profile-avatar-preview {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        color: #ffffff;
        display: grid;
        place-items: center;
        font-size: 24px;
        font-weight: 600;
        overflow: hidden;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
    }

    .student-profile-avatar-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .student-profile-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .student-profile-field {
        display: grid;
        gap: 6px;
        align-content: start;
    }

    .student-profile-field-wide {
        grid-column: 1 / -1;
    }

    .student-profile-field label {
        font-size: 13px;
        font-weight: 500;
        color: #334155;
    }

    .student-profile-input {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid var(--border-color);
        border-radius: 10px;
        background: #ffffff;
        color: var(--text-main);
        font-size: 13.5px;
        font-weight: 400;
    }

    .student-profile-input:disabled {
        background: #f1f5f9;
        color: var(--text-muted);
        cursor: not-allowed;
    }

    @media (max-width: 640px) {
        .student-profile-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="student-page-header-inline" style="margin-bottom: 24px;">
    <a href="{{ route('mahasiswa.dashboard') }}" class="student-back-button" aria-label="Kembali ke Dashboard">
        <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
    </a>
    <div>
        <h2 style="font-size: 22px; font-weight: 700; color: var(--text-main); margin: 0; line-height: 1.3;">
            Profil Mahasiswa
        </h2>
        <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px; margin-bottom: 0;">
            Perbarui foto profil, nama tampilan, dan nomor kontak yang digunakan untuk koordinasi KP.
        </p>
    </div>
</div>

<div class="student-profile-shell">
    <section class="panel" style="margin-bottom: 0;">
        <div class="panel-title">
            <span>Foto &amp; Informasi Akun</span>
            @if ($student)
                <span class="badge-quota success">{{ $statusLabels[$student->status] ?? ucfirst((string) $student->status) }}</span>
            @endif
        </div>

        @include('partials.avatar-editor', [
            'user' => $user,
            'initials' => strtoupper(substr($user->name, 0, 1)) ?: 'M',
            'uploadRoute' => route('mahasiswa.profile.avatar'),
            'deleteRoute' => route('mahasiswa.profile.avatar.destroy'),
            'roleLabel' => 'Foto Profil Mahasiswa',
        ])

        <form action="{{ route('mahasiswa.profile.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="student-profile-grid">
                <div class="student-profile-field student-profile-field-wide">
                    <label for="studentNameInput">Nama Lengkap <span style="color: #ef4444; font-weight: 700; margin-left: 2px;" aria-hidden="true">*</span></label>
                    <input
                        type="text"
                        id="studentNameInput"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        class="student-profile-input"
                        required
                        maxlength="255"
                    >
                </div>

                <div class="student-profile-field">
                    <label>Alamat Email</label>
                    <input type="email" value="{{ $user->email }}" class="student-profile-input" disabled>
                </div>

                <div class="student-profile-field">
                    <label>NPM</label>
                    <input type="text" value="{{ $student?->npm ?? 'Belum diisi' }}" class="student-profile-input" disabled>
                </div>

                <div class="student-profile-field">
                    <label>Fakultas</label>
                    <input type="text" value="{{ $student?->faculty ?? 'Belum diisi' }}" class="student-profile-input" disabled>
                </div>

                <div class="student-profile-field">
                    <label>Program Studi</label>
                    <input type="text" value="{{ $student?->major ?? 'Belum diisi' }}" class="student-profile-input" disabled>
                </div>

                <div class="student-profile-field student-profile-field-wide">
                    <label for="studentPhoneInput">Nomor Telepon / WhatsApp</label>
                    <input
                        type="text"
                        id="studentPhoneInput"
                        name="phone"
                        value="{{ old('phone', $student?->phone) }}"
                        class="student-profile-input"
                        placeholder="Contoh: 081234567890"
                        maxlength="20"
                    >
                </div>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" class="btn-brand">Simpan Perubahan Profil</button>
            </div>
        </form>
    </section>
</div>
@endsection
