<section class="panel workflow-panel">
    <div class="panel-title">
        <h2>Pengguna terdaftar</h2>
        <div class="people-list-actions">
            <a href="{{ route('admin.pengguna.create', 'student') }}" class="btn btn-primary btn-sm">
                <iconify-icon icon="lucide:user-round-plus" width="16" height="16" aria-hidden="true"></iconify-icon>
                Tambah Mahasiswa
            </a>
            <a href="{{ route('admin.pengguna.create', 'supervisor') }}" class="btn btn-outline btn-sm">
                <iconify-icon icon="lucide:user-round-plus" width="16" height="16" aria-hidden="true"></iconify-icon>
                Tambah Dosen
            </a>
            <span class="small-badge">{{ $people->count() }} pengguna</span>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.pengguna.index') }}" class="filter-bar" style="justify-content: flex-start; gap: 10px; margin-bottom: 16px;">
        <select name="role" class="form-control" style="width: auto; min-width: 145px;" aria-label="Filter Peran">
            <option value="all" {{ ($roleFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Peran</option>
            <option value="student" {{ ($roleFilter ?? 'all') === 'student' ? 'selected' : '' }}>Mahasiswa</option>
            <option value="supervisor" {{ ($roleFilter ?? 'all') === 'supervisor' ? 'selected' : '' }}>Dosen Pembimbing</option>
        </select>

        <select name="academic_year" class="form-control" style="width: auto; min-width: 145px;" aria-label="Filter Tahun Pelajaran KP">
            <option value="all" {{ ($yearFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Tahun KP</option>
            @foreach (($academicYearOptions ?? []) as $yearOption)
                <option value="{{ $yearOption }}" {{ ($yearFilter ?? 'all') === $yearOption ? 'selected' : '' }}>
                    TA {{ $yearOption }}
                </option>
            @endforeach
        </select>

        <select name="kp_period" class="form-control" style="width: auto; min-width: 195px;" aria-label="Filter Periode Join KP">
            <option value="all" {{ ($periodFilter ?? null) === null ? 'selected' : '' }}>Semua Periode KP</option>
            @foreach (($periodOptions ?? []) as $periodNum => $periodText)
                <option value="{{ $periodNum }}" {{ ($periodFilter ?? null) === (int) $periodNum ? 'selected' : '' }}>
                    {{ $periodText }}
                </option>
            @endforeach
        </select>

        <input
            type="text"
            name="q"
            value="{{ $search ?? '' }}"
            placeholder="Cari nama atau NPM/NIP..."
            class="form-control"
            style="width: auto; min-width: 210px; flex: 1 1 210px;"
        >

        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>

        @if (($roleFilter ?? 'all') !== 'all' || ($yearFilter ?? 'all') !== 'all' || ($periodFilter ?? null) !== null || ! empty($search))
            <a href="{{ route('admin.pengguna.index') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
    </form>

    <div class="workflow-table-wrap">
        <table class="workflow-table">
            <thead>
                <tr>
                    <th style="width: 48px;">No</th>
                    <th>Nama</th>
                    <th>Peran</th>
                    <th>NPM / NIP</th>
                    <th>Program Studi / Departemen</th>
                    <th>Status KP</th>
                    <th>Akun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($people as $person)
                    <tr>
                        <td data-label="No">{{ $loop->iteration }}</td>
                        <td data-label="Nama">{{ $person->name }}</td>
                        <td data-label="Peran">{{ $person->role === 'student' ? 'Mahasiswa' : 'Dosen Pembimbing' }}</td>
                        <td data-label="NPM / NIP">{{ $person->student?->npm ?? $person->supervisor?->nip ?? '—' }}</td>
                        <td data-label="Program Studi / Departemen">{{ $person->student?->major ?? $person->supervisor?->department ?? '—' }}</td>
                        <td data-label="Status KP">
                            @if ($person->student)
                                <span class="status-pill {{ $person->student->status }}">
                                    {{ $studentStatuses[$person->student->status] ?? '—' }}
                                </span>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="Akun">
                            <span class="status-pill {{ $person->is_active ? 'approved' : 'rejected' }}">
                                {{ $person->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td data-label="Aksi">
                            <div class="people-row-actions">
                                <a
                                    href="{{ route('admin.pengguna.edit', $person) }}"
                                    class="btn btn-outline btn-sm people-edit-button"
                                    aria-label="Edit {{ $person->name }}"
                                    title="Edit pengguna"
                                >
                                    <iconify-icon icon="lucide:pencil" width="16" height="16" aria-hidden="true"></iconify-icon>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="table-empty">Belum ada data mahasiswa atau dosen yang sesuai dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
