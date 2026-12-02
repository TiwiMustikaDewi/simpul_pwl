@extends('layouts.admin')

@section('title', 'Tinjau Ulasan Pengalaman')

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ route('admin.experiences.index') }}"
            class="workflow-back-button"
            aria-label="Kembali ke Validasi Pengalaman"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>Tinjau Ulasan Pengalaman</h1>
                <p>Ulasan hanya tampil di direktori mahasiswa setelah disetujui admin.</p>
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
            <strong>Perubahan ulasan belum dapat disimpan:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel workflow-panel">
        <div class="workflow-card-heading">
            <div>
                <h2>{{ $experience->position }} · {{ $experience->company->name }}</h2>
                <p>{{ $experience->student->user->name }} · {{ $experience->student->npm }}</p>
            </div>
            <span class="status-pill {{ $experience->is_validated ? 'approved' : 'pending' }}">
                {{ $experience->is_validated ? 'Disetujui · tayang' : 'Belum disetujui · tidak tayang' }}
            </span>
        </div>

        <dl class="experience-details">
            <div>
                <dt>Proses seleksi</dt>
                <dd>{{ $experience->selection_process }}</dd>
            </div>
            <div>
                <dt>Keterampilan</dt>
                <dd>{{ $experience->skills_used }}</dd>
            </div>
            <div>
                <dt>Pengalaman dan ulasan</dt>
                <dd>{{ $experience->experience_review }}</dd>
            </div>
        </dl>

        <div class="form-actions section-gap">
            <form action="{{ route('admin.experiences.moderate', $experience) }}" method="POST">
                @csrf
                @method('PATCH')
                <input
                    type="hidden"
                    name="decision"
                    value="{{ $experience->is_validated ? 'unpublish' : 'publish' }}"
                >
                @if ($experience->is_validated)
                    <button type="submit" class="btn btn-danger">Sembunyikan dari katalog</button>
                @else
                    <button type="submit" class="btn btn-primary">Setujui &amp; Terbitkan</button>
                @endif
            </form>
        </div>
    </section>
@endsection
