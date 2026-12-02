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
                <p>Informasi perusahaan dan kelompok yang pernah mengajukan KP di sini.</p>
            </div>
        </div>
    </div>

    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>{{ $company->name }}</h2>
        </div>

        <dl class="company-details-grid">
            <div>
                <dt>Alamat</dt>
                <dd>{{ $company->address }}</dd>
            </div>
            <div>
                <dt>Deskripsi</dt>
                <dd>{{ $company->description ?: 'Belum diisi' }}</dd>
            </div>
            <div>
                <dt>Kota</dt>
                <dd>{{ $company->city }}</dd>
            </div>
            <div>
                <dt>Kontak person</dt>
                <dd>{{ $company->contact_person ?: 'Belum diisi' }}</dd>
            </div>
            <div>
                <dt>Nomor telepon</dt>
                <dd>{{ $company->phone ?: 'Belum diisi' }}</dd>
            </div>
        </dl>
    </section>

    <section class="panel workflow-panel section-gap">
        <div class="panel-title">
            <h2>Kelompok yang mengajukan KP</h2>
            <span class="small-badge">{{ $groupApplicationsByGroup->count() }} kelompok</span>
        </div>

        @forelse ($groupApplicationsByGroup as $applications)
            @php($group = $applications->first())
            <article class="workflow-card">
                <div class="workflow-card-heading">
                    <div>
                        <h2>{{ $group->group_name }}</h2>
                        <p>{{ $applications->count() }} pengajuan</p>
                    </div>
                </div>

                <ul class="member-list company-group-members">
                    @forelse ($groupMembersByGroup->get($group->group_id, collect()) as $member)
                        <li>
                            {{ $member->name }} <small>{{ $member->npm }}</small>
                            @if ((int) $member->student_id === (int) $group->leader_id)
                                <span class="small-badge">Ketua</span>
                            @endif
                        </li>
                    @empty
                        <li>Data anggota kelompok belum tersedia.</li>
                    @endforelse
                </ul>

                <div class="company-applications">
                    @foreach ($applications as $application)
                        <div class="company-application-row">
                            <div>
                                <strong>{{ $application->title }}</strong>
                                <p>Periode KP: {{ $application->start_date }} – {{ $application->end_date }}</p>
                            </div>
                            <span class="status-pill {{ $application->status }}">
                                {{ [
                                    'pending' => 'Menunggu verifikasi',
                                    'approved' => 'Disetujui',
                                    'rejected' => 'Perlu perbaikan',
                                    'in_progress' => 'Sedang berjalan',
                                    'completed' => 'Selesai',
                                ][$application->status] ?? $application->status }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="empty-state">Belum ada kelompok yang mengajukan KP ke perusahaan ini.</div>
        @endforelse
    </section>
@endsection
