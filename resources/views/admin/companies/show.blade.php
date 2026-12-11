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
                <p>Informasi perusahaan dan daftar seluruh pengajuan KP kelompok maupun individu.</p>
            </div>
        </div>
    </div>

    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>{{ $company->name }}</h2>
            <span class="small-badge">{{ $totalApplications }} pengajuan KP</span>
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

    @php
        $statusLabels = [
            'pending' => 'Menunggu verifikasi',
            'letter_issued' => 'Surat Rekomendasi Terbit',
            'approved' => 'Disetujui',
            'rejected' => 'Pengajuan Ditolak',
            'in_progress' => 'Sedang berjalan',
            'completed' => 'Selesai',
        ];
    @endphp

    <section class="panel workflow-panel section-gap">
        <div class="panel-title">
            <h2>Kelompok yang mengajukan KP</h2>
            <span class="small-badge">{{ $groupApplicationsByGroup->count() }} kelompok</span>
        </div>

        @forelse ($groupApplicationsByGroup as $applications)
            @php
                $group = $applications->first();
                $groupMembers = $groupMembersByGroup->get($group->group_id, collect())
                    ->sortByDesc(fn ($member) => (int) $member->student_id === (int) $group->leader_id)
                    ->values();
            @endphp
            <details class="workflow-card company-applicant-details">
                <summary>
                    <div class="company-summary-main">
                        <strong>ID Pengajuan: {{ \App\Support\ApplicationCode::format((int) $group->id, $group->application_code) }}</strong>
                        <small class="company-summary-leader">
                            Ketua: {{ $group->leader_name }} ({{ $group->leader_npm }}) · {{ $groupMembers->count() }} anggota terdaftar
                        </small>
                        <small>
                            {{ $group->title ?: 'Kuliah Praktik Kelompok' }}
                            · {{ \App\Support\KpPeriod::formatLabel($group->academic_year ?? null, isset($group->kp_period) ? (int) $group->kp_period : null, $group->start_date) }}
                            · {{ $group->start_date }} – {{ $group->end_date }}
                        </small>
                    </div>
                    <div class="company-summary-actions">
                        <span class="status-pill {{ $group->status }}">
                            {{ $statusLabels[$group->status] ?? $group->status }}
                        </span>
                        <span class="company-detail-toggle">
                            Detail
                            <iconify-icon icon="lucide:chevron-down" width="15" height="15" aria-hidden="true"></iconify-icon>
                        </span>
                    </div>
                </summary>

                <div class="company-applicant-body">
                    <div>
                        <h3 class="company-detail-subtitle">Identitas Anggota Kelompok</h3>
                        @if ($groupMembers->isNotEmpty())
                            <div class="company-member-cards">
                                @foreach ($groupMembers as $member)
                                    @php
                                        $isLeader = (int) $member->student_id === (int) $group->leader_id;
                                    @endphp
                                    <div class="company-member-card">
                                        <div class="company-member-card-header">
                                            <strong>{{ $member->name }}</strong>
                                            @if ($isLeader)
                                                <span class="small-badge">Ketua</span>
                                            @else
                                                <span class="company-member-role">Anggota</span>
                                            @endif
                                        </div>
                                        <dl class="company-member-meta">
                                            <div>
                                                <dt>NPM</dt>
                                                <dd>{{ $member->npm }}</dd>
                                            </div>
                                            <div>
                                                <dt>Program Studi</dt>
                                                <dd>{{ $member->major ?: 'Belum diisi' }}</dd>
                                            </div>
                                            <div>
                                                <dt>Fakultas</dt>
                                                <dd>{{ $member->faculty ?: 'Belum diisi' }}</dd>
                                            </div>
                                            <div>
                                                <dt>Email</dt>
                                                <dd>{{ $member->email ?: 'Belum diisi' }}</dd>
                                            </div>
                                            <div>
                                                <dt>Nomor HP</dt>
                                                <dd>{{ $member->phone ?: 'Belum diisi' }}</dd>
                                            </div>
                                        </dl>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="empty-state">Data anggota kelompok belum tersedia.</div>
                        @endif
                    </div>

                    <div class="company-applications">
                        <h3 class="company-detail-subtitle">Rincian Pengajuan KP</h3>
                        <div class="company-application-row">
                            <div>
                                <strong>{{ $group->title ?: 'Kuliah Praktik Kelompok' }}</strong>
                                <p>
                                    ID Pengajuan: {{ \App\Support\ApplicationCode::format((int) $group->id, $group->application_code) }}
                                    · {{ \App\Support\KpPeriod::formatLabel($group->academic_year ?? null, isset($group->kp_period) ? (int) $group->kp_period : null, $group->start_date) }}
                                    · {{ $group->start_date }} – {{ $group->end_date }}
                                </p>
                                <p>
                                    Pembimbing: {{ $group->supervisor_name ?: ($group->custom_supervisor_name ?: 'Belum ditetapkan') }}
                                </p>
                                @if ($group->admin_note)
                                    <p>Catatan admin: {{ $group->admin_note }}</p>
                                @endif
                                @if ($group->student_rejection_reason)
                                    <p>Alasan penolakan dari mahasiswa: {{ $group->student_rejection_reason }}</p>
                                @endif
                            </div>
                            <span class="status-pill {{ $group->status }}">
                                {{ $statusLabels[$group->status] ?? $group->status }}
                            </span>
                        </div>
                    </div>
                </div>
            </details>
        @empty
            <div class="empty-state">Belum ada kelompok yang mengajukan KP ke perusahaan ini.</div>
        @endforelse
    </section>

    <section class="panel workflow-panel section-gap">
        <div class="panel-title">
            <h2>Mahasiswa individu yang mengajukan KP</h2>
            <span class="small-badge">{{ $individualApplications->count() }} individu</span>
        </div>

        @forelse ($individualApplications as $application)
            @php
                $individualCode = \App\Support\ApplicationCode::format((int) $application->id, $application->application_code);
            @endphp
            <details class="workflow-card company-applicant-details">
                <summary>
                    <div class="company-summary-main">
                        <strong>
                            {{ $application->student_name }}
                            <span class="company-npm-inline">({{ $application->npm }})</span>
                        </strong>
                        <small class="company-app-code">ID Pengajuan: {{ $individualCode }}</small>
                        <small class="company-app-title">{{ $application->title ?: 'Kuliah Praktik Individu' }}</small>
                        <small>
                            {{ \App\Support\KpPeriod::formatLabel($application->academic_year ?? null, isset($application->kp_period) ? (int) $application->kp_period : null, $application->start_date) }}
                            · {{ $application->start_date }} – {{ $application->end_date }}
                        </small>
                    </div>
                    <div class="company-summary-actions">
                        <span class="status-pill {{ $application->status }}">
                            {{ $statusLabels[$application->status] ?? $application->status }}
                        </span>
                        <span class="company-detail-toggle">
                            Detail
                            <iconify-icon icon="lucide:chevron-down" width="15" height="15" aria-hidden="true"></iconify-icon>
                        </span>
                    </div>
                </summary>

                <div class="company-applicant-body">
                    <div>
                        <h3 class="company-detail-subtitle">Identitas Mahasiswa</h3>
                        <dl class="company-details-grid">
                            <div>
                                <dt>ID Pengajuan</dt>
                                <dd>{{ $individualCode }}</dd>
                            </div>
                            <div>
                                <dt>Nama Lengkap</dt>
                                <dd>{{ $application->student_name }}</dd>
                            </div>
                            <div>
                                <dt>NPM</dt>
                                <dd>{{ $application->npm }}</dd>
                            </div>
                            <div>
                                <dt>Program Studi</dt>
                                <dd>{{ $application->student_major ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt>Fakultas</dt>
                                <dd>{{ $application->student_faculty ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt>Email</dt>
                                <dd>{{ $application->student_email ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt>Nomor HP</dt>
                                <dd>{{ $application->student_phone ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt>Dosen Pembimbing</dt>
                                <dd>{{ $application->supervisor_name ?: ($application->custom_supervisor_name ?: 'Belum ditetapkan') }}</dd>
                            </div>
                            @if ($application->admin_note)
                                <div>
                                    <dt>Catatan Admin</dt>
                                    <dd>{{ $application->admin_note }}</dd>
                                </div>
                            @endif
                            @if ($application->student_rejection_reason)
                                <div>
                                    <dt>Alasan penolakan dari mahasiswa</dt>
                                    <dd>{{ $application->student_rejection_reason }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                </div>
            </details>
        @empty
            <div class="empty-state">Belum ada mahasiswa individu yang mengajukan KP ke perusahaan ini.</div>
        @endforelse
    </section>
@endsection
