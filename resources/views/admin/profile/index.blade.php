@extends('layouts.admin')

@section('title', 'Profil Admin')

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('admin.dashboard') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Dashboard"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>Profil Admin Jurusan</h1>
                <p>Kelola foto profil dan informasi akun Admin Jurusan pada portal SIMPUL.</p>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="notice notice-success" role="status">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Terjadi kesalahan validasi:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="max-width: 820px; display: grid; gap: 20px;">
        <section class="panel workflow-panel">
            <div class="panel-title">
                <h2>Foto &amp; Informasi Akun</h2>
                <span class="small-badge">Admin Jurusan</span>
            </div>

            @include('partials.avatar-editor', [
                'user' => $user,
                'initials' => strtoupper(substr($user->name, 0, 1)) ?: 'A',
                'uploadRoute' => route('admin.profile.avatar'),
                'deleteRoute' => route('admin.profile.avatar.destroy'),
                'roleLabel' => 'Foto Profil Admin',
            ])

            <form action="{{ route('admin.profile.update') }}" method="POST" class="workflow-form form-grid">
                @csrf
                @method('PUT')

                <label class="form-field form-field-wide">
                    <span>Nama Lengkap <span class="required-star" aria-hidden="true">*</span></span>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        class="form-control"
                        required
                        maxlength="255"
                    >
                </label>

                <label class="form-field">
                    <span>Alamat Email</span>
                    <input
                        type="email"
                        value="{{ $user->email }}"
                        class="form-control"
                        disabled
                        style="background: #f1f4f9; cursor: not-allowed;"
                    >
                </label>

                <label class="form-field">
                    <span>Peran Sistem</span>
                    <input
                        type="text"
                        value="Admin Jurusan"
                        class="form-control"
                        disabled
                        style="background: #f1f4f9; cursor: not-allowed;"
                    >
                </label>

                <div class="form-field-wide form-actions" style="margin-top: 8px;">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
                </div>
            </form>
        </section>

        @include('partials.password-change-card', [
            'action' => route('admin.profile.password'),
        ])
    </div>
@endsection
