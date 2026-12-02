<section class="panel workflow-panel">
    <div class="panel-title">
        <h2>Daftar pengajuan KP</h2>
        <span class="small-badge">{{ $applications->count() }} pengajuan</span>
    </div>

    <div class="workflow-table-wrap">
        <table class="workflow-table">
            <thead>
                <tr>
                    <th>Judul Pengajuan</th>
                    <th>Mahasiswa</th>
                    <th>Perusahaan</th>
                    <th>Jenis KP</th>
                    <th>Periode</th>
                    <th>Pembimbing</th>
                    <th>Status</th>
                    <th>Disetujui</th>
                    <th>Tidak Disetujui</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr>
                        <td data-label="Judul Pengajuan">
                            {{ $application->title }}
                            @if ($application->admin_note)
                                <small>Catatan admin: {{ $application->admin_note }}</small>
                            @endif
                        </td>
                        <td data-label="Mahasiswa">{{ $application->student_name }} · {{ $application->npm }}</td>
                        <td data-label="Perusahaan">{{ $application->company_name }}</td>
                        <td data-label="Jenis KP">{{ $application->type === 'group' ? 'Kelompok' : 'Individu' }}</td>
                        <td data-label="Periode">{{ $application->start_date }} – {{ $application->end_date }}</td>
                        <td data-label="Pembimbing">{{ $application->supervisor_name ?? 'Belum ditetapkan' }}</td>
                        <td data-label="Status">
                            <span class="status-pill {{ $application->status }}">
                                {{ [
                                    'pending' => 'Menunggu verifikasi',
                                    'approved' => 'Disetujui',
                                    'rejected' => 'Tidak disetujui',
                                    'in_progress' => 'Sedang berjalan',
                                    'completed' => 'Selesai',
                                ][$application->status] ?? $application->status }}
                            </span>
                        </td>
                        <td data-label="Disetujui">
                            @if (in_array($application->status, ['approved', 'in_progress', 'completed'], true))
                                <span class="status-pill approved">Disetujui</span>
                            @elseif (in_array($application->status, ['pending', 'rejected'], true))
                                <form action="{{ route('admin.applications.review', $application->id) }}" method="POST" class="application-decision-form">
                                    @csrf
                                    <button class="btn btn-primary btn-sm" type="submit" name="decision" value="approved">
                                        {{ $application->status === 'rejected' ? 'Setujui kembali' : 'Setujui' }}
                                    </button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="Tidak Disetujui">
                            @if ($application->status === 'rejected')
                                <span class="status-pill rejected">Tidak disetujui</span>
                            @elseif (in_array($application->status, ['pending', 'approved'], true))
                                <a
                                    href="{{ route('admin.applications.edit', $application->id) }}"
                                    class="btn btn-danger btn-sm"
                                    aria-label="Tolak pengajuan {{ $application->title }}"
                                >
                                    Tidak setuju
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="Aksi">
                            @if (in_array($application->status, ['pending', 'approved', 'rejected'], true))
                                <a
                                    href="{{ route('admin.applications.edit', $application->id) }}"
                                    class="btn btn-outline btn-sm application-edit-button"
                                    aria-label="Edit keputusan {{ $application->title }}"
                                    title="Edit keputusan"
                                >
                                    <iconify-icon icon="lucide:pencil" width="16" height="16" aria-hidden="true"></iconify-icon>
                                </a>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="table-empty">Belum ada pengajuan KP.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
