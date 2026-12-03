<div class="filter-bar">
    <div class="filter-group">
        @foreach ([
            'all' => ['label' => 'Semua', 'count' => $statusCounts['all']],
            'pending' => ['label' => 'Menunggu Validasi', 'count' => $statusCounts['pending']],
            'approved' => ['label' => 'Tervalidasi', 'count' => $statusCounts['approved']],
        ] as $key => $pill)
            <a
                href="{{ route('admin.experiences.index', array_filter(['status' => $key !== 'all' ? $key : null, 'search' => $search !== '' ? $search : null])) }}"
                class="filter-pill {{ $statusFilter === $key ? 'active' : '' }}"
            >
                {{ $pill['label'] }} <span class="filter-count">{{ $pill['count'] }}</span>
            </a>
        @endforeach
    </div>

    <form action="{{ route('admin.experiences.index') }}" method="GET" class="logbook-search-form">
        @if ($statusFilter !== 'all')
            <input type="hidden" name="status" value="{{ $statusFilter }}">
        @endif
        <input
            class="form-control"
            type="search"
            name="search"
            value="{{ $search }}"
            placeholder="Cari mahasiswa, instansi, atau posisi..."
            aria-label="Cari ulasan pengalaman"
        >
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
        @if ($search !== '' || $statusFilter !== 'all')
            <a href="{{ route('admin.experiences.index') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
    </form>
</div>

<section class="panel workflow-panel">
    <div class="panel-title">
        <div>
            <h2>Antrean Validasi Pengalaman KP</h2>
            <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                Klik <strong>Periksa &amp; Validasi</strong> untuk membaca rincian pengalaman mahasiswa sebelum diterbitkan ke katalog publik.
            </p>
        </div>
        <span class="small-badge">{{ $experiences->total() }} entri</span>
    </div>

    <div class="workflow-table-wrap">
        <table class="workflow-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Instansi &amp; Posisi</th>
                    <th>Tanggal Kirim</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($experiences as $experience)
                    <tr>
                        <td data-label="Mahasiswa">
                            <strong>{{ $experience->student_name }}</strong>
                            <small>{{ $experience->npm }}</small>
                        </td>
                        <td data-label="Instansi &amp; Posisi">
                            <strong>{{ $experience->position }}</strong>
                            <small>{{ $experience->company_name }}</small>
                        </td>
                        <td data-label="Tanggal Kirim">
                            {{ \Carbon\Carbon::parse($experience->created_at)->locale('id')->translatedFormat('d M Y') }}
                        </td>
                        <td data-label="Status">
                            <span class="status-pill {{ $experience->is_validated ? 'approved' : 'pending' }}">
                                {{ $experience->is_validated ? 'Disetujui · tayang' : 'Menunggu validasi' }}
                            </span>
                        </td>
                        <td data-label="Aksi">
                            <div class="people-row-actions">
                                <a href="{{ route('admin.experiences.show', $experience->id) }}" class="btn btn-outline btn-sm">
                                    Periksa &amp; Validasi
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="table-empty">
                            Belum ada data pengalaman mahasiswa pada kategori ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($experiences->hasPages())
        <div class="simpul-pagination">
            <span class="simpul-pagination-info">
                Menampilkan {{ $experiences->firstItem() }}–{{ $experiences->lastItem() }} dari {{ $experiences->total() }} entri
            </span>
            <div class="simpul-pagination-controls">
                @if ($experiences->onFirstPage())
                    <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Sebelumnya</span>
                @else
                    <a href="{{ $experiences->previousPageUrl() }}" class="btn btn-outline btn-sm">Sebelumnya</a>
                @endif

                <span class="simpul-pagination-page">
                    Halaman {{ $experiences->currentPage() }} dari {{ $experiences->lastPage() }}
                </span>

                @if ($experiences->hasMorePages())
                    <a href="{{ $experiences->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya</a>
                @else
                    <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Berikutnya</span>
                @endif
            </div>
        </div>
    @endif
</section>
