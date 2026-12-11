<section class="panel workflow-panel">
    <div class="panel-title">
        <h2>Daftar pengajuan KP</h2>
        <span class="small-badge">{{ $applications->total() }} pengajuan</span>
    </div>

    <form method="GET" action="{{ route('admin.applications.index') }}" class="filter-bar" style="justify-content: flex-start; gap: 10px; margin-bottom: 16px;">
        <input
            type="search"
            name="search"
            value="{{ $search ?? '' }}"
            class="form-control"
            style="width: auto; min-width: 240px; flex: 1 1 240px;"
            placeholder="Cari nama, NPM, ID pengajuan, judul, atau instansi..."
            aria-label="Cari Pengajuan KP"
        >
        <select name="academic_year" class="form-control" style="width: auto; min-width: 150px;" aria-label="Filter Tahun Pelajaran">
            <option value="all" {{ ($yearFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Tahun</option>
            @foreach (($academicYearOptions ?? []) as $yearOption)
                <option value="{{ $yearOption }}" {{ ($yearFilter ?? 'all') === $yearOption ? 'selected' : '' }}>
                    TA {{ $yearOption }}
                </option>
            @endforeach
        </select>
        <select name="kp_period" class="form-control" style="width: auto; min-width: 195px;" aria-label="Filter Periode KP">
            <option value="all" {{ ($periodFilter ?? null) === null ? 'selected' : '' }}>Semua Periode</option>
            @foreach (($periodOptions ?? []) as $periodNum => $periodText)
                <option value="{{ $periodNum }}" {{ ($periodFilter ?? null) === (int) $periodNum ? 'selected' : '' }}>
                    {{ $periodText }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
        @if (($search ?? '') !== '' || ($yearFilter ?? 'all') !== 'all' || ($periodFilter ?? null) !== null)
            <a href="{{ route('admin.applications.index') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
    </form>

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
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr>
                        <td data-label="Judul Pengajuan">
                            <small style="color: var(--blue); font-weight: 600; margin-top: 0; margin-bottom: 3px;">
                                {{ \App\Support\ApplicationCode::format((int) $application->id, $application->application_code) }}
                            </small>
                            {{ $application->title }}
                            @if (! empty($application->krs_path) || ! empty($application->transcript_path) || ! empty($application->recommendation_letter_path) || ! empty($application->company_confirmation_letter_path))
                                <small style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px;">
                                    @if (! empty($application->krs_path))
                                        <a href="{{ route('admin.applications.document', [$application->id, 'krs']) }}" target="_blank" style="color: var(--blue); text-decoration: underline;">KRS</a>
                                    @endif
                                    @if (! empty($application->transcript_path))
                                        <a href="{{ route('admin.applications.document', [$application->id, 'transcript']) }}" target="_blank" style="color: var(--blue); text-decoration: underline;">Transkrip</a>
                                    @endif
                                    @if (! empty($application->recommendation_letter_path))
                                        <a href="{{ route('admin.applications.document', [$application->id, 'letter']) }}" target="_blank" style="color: var(--blue); text-decoration: underline;">Surat</a>
                                    @endif
                                    @if (! empty($application->company_confirmation_letter_path))
                                        <a href="{{ route('admin.applications.document', [$application->id, 'confirmation']) }}" target="_blank" style="color: var(--blue); text-decoration: underline;">
                                            {{ ($application->company_confirmation_type ?? null) === 'rejected' ? 'Surat Penolakan' : 'Surat Balasan' }}
                                        </a>
                                    @endif
                                </small>
                            @endif
                            @if ($application->admin_note)
                                <small>Catatan admin: {{ $application->admin_note }}</small>
                            @endif
                            @if ($application->student_rejection_reason)
                                <small>Alasan penolakan dari mahasiswa: {{ $application->student_rejection_reason }}</small>
                            @endif
                        </td>
                        <td data-label="Mahasiswa">{{ $application->student_name }} · {{ $application->npm }}</td>
                        <td data-label="Perusahaan">{{ $application->company_name }}</td>
                        <td data-label="Jenis KP">{{ $application->type === 'group' ? 'Kelompok' : 'Individu' }}</td>
                        <td data-label="Periode">
                            {{ \App\Support\KpPeriod::formatLabel($application->academic_year ?? null, isset($application->kp_period) ? (int) $application->kp_period : null, $application->start_date) }}
                            <small>{{ $application->start_date }} – {{ $application->end_date }}</small>
                        </td>
                        <td data-label="Pembimbing">{{ $application->supervisor_name ?? 'Belum ditetapkan' }}</td>
                        <td data-label="Status">
                            @if ($application->status === 'letter_issued' && ($application->company_confirmation_status ?? null) === 'pending')
                                <span class="status-pill pending">
                                    {{ ($application->company_confirmation_type ?? null) === 'rejected' ? 'Verifikasi Konfirmasi Ditolak' : 'Verifikasi Konfirmasi Diterima' }}
                                </span>
                            @else
                                <span class="status-pill {{ $application->status }}">
                                    {{ [
                                        'pending' => 'Menunggu verifikasi',
                                        'letter_issued' => 'Surat rekomendasi terbit',
                                        'approved' => 'Diterima instansi',
                                        'rejected' => 'Pengajuan Ditolak',
                                        'in_progress' => 'Sedang berjalan',
                                        'completed' => 'Selesai',
                                    ][$application->status] ?? $application->status }}
                                </span>
                                @if ($application->status === 'letter_issued' && ($application->company_confirmation_status ?? null) === 'rejected')
                                    <small style="display: block; margin-top: 4px; color: #b91c1c;">Bukti konfirmasi ditolak, menunggu unggah ulang</small>
                                @endif
                            @endif
                        </td>
                        <td data-label="Aksi">
                            <a
                                href="{{ route('admin.applications.edit', $application->id) }}"
                                class="btn btn-outline btn-sm application-detail-button"
                                aria-label="Lihat detail pengajuan {{ $application->title }}"
                                title="Lihat detail pengajuan"
                            >
                                <iconify-icon icon="lucide:eye" width="16" height="16" aria-hidden="true"></iconify-icon>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="table-empty">Belum ada pengajuan KP.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($applications->hasPages())
        <div class="company-pagination">{{ $applications->links() }}</div>
    @endif
</section>
