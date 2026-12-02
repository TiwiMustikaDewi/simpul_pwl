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

    <div class="workflow-table-wrap">
        <table class="workflow-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Peran</th>
                    <th>NPM / NIP</th>
                    <th>Program Studi / Departemen</th>
                    <th>Status KP</th>
                    <th>Email</th>
                    <th>Akun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($people as $person)
                    <tr>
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
                        <td data-label="Email">{{ $person->email }}</td>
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
                                @if ($person->is_active)
                                    <form
                                        action="{{ route('admin.pengguna.destroy', $person) }}"
                                        method="POST"
                                        onsubmit="return confirm('Nonaktifkan akun ini? Riwayat KP tetap tersimpan.')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn btn-outline btn-sm people-disable-button"
                                            aria-label="Nonaktifkan akun {{ $person->name }}"
                                            title="Nonaktifkan akun"
                                        >
                                            <iconify-icon icon="lucide:user-round-x" width="16" height="16" aria-hidden="true"></iconify-icon>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="table-empty">Belum ada data mahasiswa atau dosen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
