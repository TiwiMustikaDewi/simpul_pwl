@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('admin.pengguna.index') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Data Mahasiswa dan Dosen"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>{{ $title }}</h1>
                <p>Lengkapi informasi akun dan data profil pengguna.</p>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="notice notice-success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Data belum dapat disimpan:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel workflow-panel people-form-panel">
        <form
            action="{{ $person ? route('admin.pengguna.update', $person) : route('admin.pengguna.store') }}"
            method="POST"
            class="workflow-form"
        >
            @csrf
            @if ($person)
                @method('PUT')
            @else
                <input type="hidden" name="role" value="{{ $role }}">
            @endif

            <div class="form-grid">
                <label class="form-field">
                    <span>Nama lengkap <span class="required-star" aria-hidden="true">*</span></span>
                    <input class="form-control" type="text" name="name" value="{{ old('name', $person?->name) }}" required maxlength="255">
                </label>
                <label class="form-field">
                    <span>Email <span class="required-star" aria-hidden="true">*</span></span>
                    <input class="form-control" type="email" name="email" value="{{ old('email', $person?->email) }}" required maxlength="255">
                </label>

                @if ($role === 'student')
                    <label class="form-field">
                        <span>NPM <span class="required-star" aria-hidden="true">*</span></span>
                        <input class="form-control" type="text" name="npm" value="{{ old('npm', $person?->student?->npm) }}" required maxlength="255">
                    </label>
                    <label class="form-field">
                        <span>Fakultas <span class="required-star" aria-hidden="true">*</span></span>
                        <input class="form-control" type="text" name="faculty" value="{{ old('faculty', $person?->student?->faculty ?? 'Fakultas Matematika dan Ilmu Pengetahuan Alam') }}" required maxlength="255">
                    </label>
                    <label class="form-field">
                        <span>Program studi <span class="required-star" aria-hidden="true">*</span></span>
                        <input class="form-control" type="text" name="major" value="{{ old('major', $person?->student?->major) }}" required maxlength="255">
                    </label>
                    <label class="form-field">
                        <span>Status KP <span class="required-star" aria-hidden="true">*</span></span>
                        <select class="form-control" name="status" required>
                            @foreach ($studentStatuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $person?->student?->status ?? 'belum_kp') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                @else
                    <label class="form-field">
                        <span>NIP <span class="required-star" aria-hidden="true">*</span></span>
                        <input class="form-control" type="text" name="nip" value="{{ old('nip', $person?->supervisor?->nip) }}" required maxlength="255">
                    </label>
                    <label class="form-field">
                        <span>Departemen <span class="required-star" aria-hidden="true">*</span></span>
                        <input class="form-control" type="text" name="department" value="{{ old('department', $person?->supervisor?->department) }}" required maxlength="255">
                    </label>
                @endif

                <label class="form-field">
                    <span>Nomor telepon</span>
                    <input class="form-control" type="text" name="phone" value="{{ old('phone', $person?->student?->phone ?? $person?->supervisor?->phone) }}" maxlength="50">
                </label>

                @if ($person)
                    <label class="form-field">
                        <span>Akses akun <span class="required-star" aria-hidden="true">*</span></span>
                        <select class="form-control" name="is_active" required>
                            <option value="1" @selected((string) old('is_active', (int) $person->is_active) === '1')>Aktif</option>
                            <option value="0" @selected((string) old('is_active', (int) $person->is_active) === '0')>Nonaktif</option>
                        </select>
                    </label>
                @endif

                <label class="form-field">
                    <span>
                        {{ $person ? 'Password baru (opsional)' : 'Password awal' }}
                        @if (! $person)
                            <span class="required-star" aria-hidden="true">*</span>
                        @endif
                    </span>
                    <input
                        class="form-control"
                        type="password"
                        name="password"
                        @required(! $person)
                        minlength="8"
                        autocomplete="new-password"
                    >
                    @if ($person)
                        <small>Kosongkan jika password tidak ingin diubah.</small>
                    @endif
                </label>
                <label class="form-field">
                    <span>
                        Konfirmasi password
                        @if (! $person)
                            <span class="required-star" aria-hidden="true">*</span>
                        @endif
                    </span>
                    <input
                        class="form-control"
                        type="password"
                        name="password_confirmation"
                        @required(! $person)
                        minlength="8"
                        autocomplete="new-password"
                    >
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <iconify-icon icon="lucide:save" width="16" height="16" aria-hidden="true"></iconify-icon>
                    {{ $person ? 'Simpan Perubahan' : 'Tambah Pengguna' }}
                </button>
                <a href="{{ route('admin.pengguna.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </section>

    @if ($person && $person->is_active)
        <section class="panel workflow-panel people-form-panel" style="margin-top: 18px; border-color: #fecaca; background: #fffafa;">
            <div class="workflow-card-heading" style="align-items: center;">
                <div>
                    <h2 style="color: #991b1b;">Nonaktifkan / Hapus Akses Akun</h2>
                    <p style="color: #7f1d1d;">
                        Akun yang dinonaktifkan tidak lagi dapat masuk ke portal SIMPUL, namun seluruh riwayat KP dan logbook tetap tersimpan.
                    </p>
                </div>

                <form
                    action="{{ route('admin.pengguna.destroy', $person) }}"
                    method="POST"
                    data-simpul-confirm="Apakah Anda yakin ingin menonaktifkan akun {{ $person->name }}? Riwayat KP akan tetap tersimpan, tetapi pengguna ini tidak dapat login lagi."
                    data-simpul-confirm-title="Konfirmasi Nonaktifkan Akun"
                    data-simpul-confirm-label="Ya, Nonaktifkan"
                    data-simpul-confirm-tone="danger"
                    data-simpul-confirm-icon="trash"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">
                        <iconify-icon icon="lucide:user-round-x" width="16" height="16" aria-hidden="true"></iconify-icon>
                        Nonaktifkan Akun
                    </button>
                </form>
            </div>
        </section>
    @endif
@endsection
