@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('admin.companies.index') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Data Perusahaan"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>{{ $title }}</h1>
                <p>Perbarui informasi perusahaan dan kontak yang dapat dihubungi.</p>
            </div>
        </div>
    </div>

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

    <section class="panel workflow-panel company-edit-panel">
        <div class="panel-title">
            <h2>Detail perusahaan</h2>
            <span class="small-badge">{{ $company->internship_count }} pengajuan KP</span>
        </div>

        <form action="{{ route('admin.companies.update', $company->id) }}" method="POST" class="workflow-form">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <label class="form-field">
                    <span>Nama perusahaan / instansi <span class="required-star" aria-hidden="true">*</span></span>
                    <input class="form-control" type="text" name="name" value="{{ old('name', $company->name) }}" required maxlength="255">
                </label>
                <label class="form-field">
                    <span>Kota <span class="required-star" aria-hidden="true">*</span></span>
                    <input class="form-control" type="text" name="city" value="{{ old('city', $company->city) }}" required maxlength="255">
                </label>
                <label class="form-field form-field-wide">
                    <span>Alamat <span class="required-star" aria-hidden="true">*</span></span>
                    <textarea class="form-control" name="address" rows="4" required maxlength="5000">{{ old('address', $company->address) }}</textarea>
                </label>
                <label class="form-field form-field-wide">
                    <span>Deskripsi</span>
                    <textarea class="form-control" name="description" rows="4" maxlength="5000">{{ old('description', $company->description) }}</textarea>
                </label>
                <label class="form-field">
                    <span>Kontak person</span>
                    <input class="form-control" type="text" name="contact_person" value="{{ old('contact_person', $company->contact_person) }}" maxlength="255">
                </label>
                <label class="form-field">
                    <span>Nomor telepon</span>
                    <input class="form-control" type="text" name="phone" value="{{ old('phone', $company->phone) }}" maxlength="50">
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <iconify-icon icon="lucide:save" width="16" height="16" aria-hidden="true"></iconify-icon>
                    Simpan perubahan
                </button>
                <a href="{{ route('admin.companies.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </section>
@endsection
