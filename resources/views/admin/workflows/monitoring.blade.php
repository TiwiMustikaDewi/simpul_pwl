<section class="panel workflow-panel">
    <div class="panel-title">
        <h2>Pelaksanaan KP mahasiswa</h2>
        <span class="small-badge">{{ $internships->count() }} KP</span>
    </div>
    <div class="workflow-table-wrap">
        <table class="workflow-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Perusahaan</th>
                    <th>Periode</th>
                    <th>Pembimbing</th>
                    <th>Status</th>
                    <th>Logbook</th>
                    <th>Laporan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($internships as $internship)
                    <tr>
                        <td data-label="Mahasiswa">
                            {{ $internship->student_name }}
                            <small>{{ $internship->npm }} · {{ $internship->title }}</small>
                        </td>
                        <td data-label="Perusahaan">{{ $internship->company_name }}</td>
                        <td data-label="Periode">{{ $internship->start_date }} – {{ $internship->end_date }}</td>
                        <td data-label="Pembimbing">{{ $internship->supervisor_name ?? 'Belum ditetapkan' }}</td>
                        <td data-label="Status"><span class="status-pill {{ $internship->status }}">{{ str_replace('_', ' ', ucfirst($internship->status)) }}</span></td>
                        <td data-label="Logbook">
                            <strong>{{ $internship->log_count }} aktivitas</strong>
                            @if ($internship->log_count > 0)
                                <a
                                    href="{{ route('admin.monitoring.logbook', $internship->id) }}"
                                    style="display: inline-block; margin-top: 6px; color: var(--brand-primary); font-size: 11px; font-weight: 600;"
                                >Lihat rincian kegiatan</a>
                            @endif
                        </td>
                        <td data-label="Laporan">
                            @if ($internship->report_count > 0)
                                <a
                                    href="{{ route('admin.monitoring.reports', $internship->id) }}"
                                    class="btn btn-outline btn-sm"
                                    aria-label="Buka {{ $internship->report_count }} laporan {{ $internship->student_name }}"
                                >{{ $internship->report_count }} laporan</a>
                            @else
                                0 laporan
                            @endif
                        </td>
                        <td data-label="Aksi">
                            @if (in_array($internship->status, ['approved', 'in_progress'], true))
                                <a
                                    href="{{ route('admin.monitoring.status.edit', $internship->id) }}"
                                    class="btn btn-outline btn-sm"
                                    aria-label="Ubah status KP {{ $internship->student_name }}"
                                    title="Ubah status KP"
                                >
                                    <iconify-icon icon="lucide:pencil" width="16" height="16" aria-hidden="true"></iconify-icon>
                                </a>
                            @elseif ($internship->status === 'completed')
                                <span class="small-badge">Status final</span>
                            @else
                                <a
                                    href="{{ route('admin.applications.edit', $internship->id) }}"
                                    class="btn btn-outline btn-sm"
                                    aria-label="Kelola pengajuan {{ $internship->student_name }}"
                                >Verifikasi</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="table-empty">Belum ada data pelaksanaan KP.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
