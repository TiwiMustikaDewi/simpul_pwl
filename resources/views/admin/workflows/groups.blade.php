<section class="panel workflow-panel">
    <div class="panel-title">
        <div>
            <h2>Tetapkan dosen pembimbing</h2>
            <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                Pilih dosen pembimbing untuk pengajuan KP kelompok maupun individu yang sudah disetujui dan belum memiliki pembimbing.
            </p>
        </div>
        <span class="small-badge">{{ $assignableInternships->count() }} menunggu pembimbing</span>
    </div>

    @forelse ($assignableInternships as $internship)
        <form action="{{ route('admin.groups.assign-supervisor', $internship->id) }}" method="POST" class="assignment-row">
            @csrf
            <div class="row-body">
                <strong>
                    {{ \App\Support\ApplicationCode::format((int) $internship->id, $internship->application_code) }}
                    · {{ $internship->group_id ? 'Kelompok (Ketua: ' . ($internship->leader_name ?: $internship->student_name) . ')' : $internship->student_name . ' · ' . $internship->npm }}
                </strong>
                <small>
                    {{ $internship->company_name }} · {{ $internship->title }}
                    · {{ $internship->status === 'in_progress' ? 'Sedang berjalan' : 'Disetujui' }}
                </small>
            </div>
            <select class="form-control" name="supervisor_id" required aria-label="Pilih dosen pembimbing">
                <option value="">Pilih dosen pembimbing</option>
                @foreach ($supervisors as $supervisor)
                    <option value="{{ $supervisor->id }}">{{ $supervisor->name }} · {{ $supervisor->nip }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Tetapkan</button>
        </form>
    @empty
        <div class="empty-state">Semua pengajuan KP yang disetujui sudah memiliki dosen pembimbing.</div>
    @endforelse
</section>

<section class="panel workflow-panel section-gap">
    <div class="panel-title">
        <div>
            <h2>Kelompok yang mengajukan KP</h2>
            <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                Daftar kelompok KP yang diajukan oleh mahasiswa beserta anggota dan status penetapan pembimbingnya.
            </p>
        </div>
        <span class="small-badge">{{ $groups->count() }} kelompok</span>
    </div>

    @forelse ($groups as $group)
        @php
            $groupMembers = $membersByGroup->get($group->id, collect())
                ->sortByDesc(fn ($member) => (int) $member->student_id === (int) $group->leader_id)
                ->values();
        @endphp
        <details class="workflow-card">
            <summary>
                <span>
                    <strong>{{ $group->application_code ? 'ID Pengajuan: ' . $group->application_code : 'Kelompok KP (Ketua: ' . $group->leader_name . ')' }}</strong>
                    <small>
                        Ketua: {{ $group->leader_name }} ({{ $group->leader_npm }})
                        @if ($group->company_name)
                            · {{ $group->company_name }}
                        @endif
                        · Pembimbing: {{ $group->supervisor_name ?? 'Belum ditetapkan' }}
                    </small>
                </span>
                <span class="text-link">Lihat anggota ({{ $groupMembers->count() }})</span>
            </summary>
            <ul class="member-list">
                @forelse ($groupMembers as $member)
                    <li>
                        {{ $member->name }} <small>{{ $member->npm }}</small>
                        @if ((int) $member->student_id === (int) $group->leader_id)
                            <span class="small-badge">Ketua</span>
                        @endif
                    </li>
                @empty
                    <li>Anggota belum ditambahkan.</li>
                @endforelse
            </ul>
        </details>
    @empty
        <div class="empty-state">Belum ada kelompok KP yang mengajukan.</div>
    @endforelse
</section>
