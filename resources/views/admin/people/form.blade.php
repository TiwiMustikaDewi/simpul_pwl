@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="workflow-page-header">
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
                    <span>Nama lengkap</span>
                    <input class="form-control" type="text" name="name" value="{{ old('name', $person?->name) }}" required maxlength="255">
                </label>
                <label class="form-field">
                    <span>Email</span>
                    <input class="form-control" type="email" name="email" value="{{ old('email', $person?->email) }}" required maxlength="255">
                </label>

                @if ($role === 'student')
                    <label class="form-field">
                        <span>NPM</span>
                        <input class="form-control" type="text" name="npm" value="{{ old('npm', $person?->student?->npm) }}" required maxlength="255">
                    </label>
                    <label class="form-field">
                        <span>Fakultas</span>
                        <input class="form-control" type="text" name="faculty" value="{{ old('faculty', $person?->student?->faculty) }}" required maxlength="255">
                    </label>
                    <label class="form-field">
                        <span>Program studi</span>
                        <input class="form-control" type="text" name="major" value="{{ old('major', $person?->student?->major) }}" required maxlength="255">
                    </label>
                    <label class="form-field">
                        <span>Status KP</span>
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
                        <span>NIP</span>
                        <input class="form-control" type="text" name="nip" value="{{ old('nip', $person?->supervisor?->nip) }}" required maxlength="255">
                    </label>
                    <label class="form-field">
                        <span>Departemen</span>
                        <input class="form-control" type="text" name="department" value="{{ old('department', $person?->supervisor?->department) }}" required maxlength="255">
                    </label>
                @endif

                <label class="form-field">
                    <span>Nomor telepon</span>
                    <input class="form-control" type="text" name="phone" value="{{ old('phone', $person?->student?->phone ?? $person?->supervisor?->phone) }}" maxlength="50">
                </label>

                @if ($person)
                    <label class="form-field">
                        <span>Akses akun</span>
                        <select class="form-control" name="is_active" required>
                            <option value="1" @selected((string) old('is_active', (int) $person->is_active) === '1')>Aktif</option>
                            <option value="0" @selected((string) old('is_active', (int) $person->is_active) === '0')>Nonaktif</option>
                        </select>
                    </label>
                @endif

                <label class="form-field">
                    <span>{{ $person ? 'Password baru (opsional)' : 'Password awal' }}</span>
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
                    <span>Konfirmasi password</span>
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
@endsection
