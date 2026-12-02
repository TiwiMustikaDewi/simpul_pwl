<section class="panel workflow-panel">
    <form action="{{ route('admin.experiences.index') }}" method="GET" class="filter-bar">
        <label class="form-field">
            <span>Status ulasan</span>
            <select class="form-control" name="status">
                <option value="all" @selected($statusFilter === 'all')>Semua ulasan</option>
                <option value="pending" @selected($statusFilter === 'pending')>Belum disetujui</option>
                <option value="approved" @selected($statusFilter === 'approved')>Disetujui / tayang</option>
            </select>
        </label>

        <label class="form-field" style="flex: 1; min-width: 240px;">
            <span>Cari ulasan, mahasiswa, atau perusahaan</span>
            <input
                class="form-control"
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Contoh: nama atau kata dalam ulasan"
            >
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-sm">Cari / Filter</button>
            @if ($search !== '' || $statusFilter !== 'all')
                <a href="{{ route('admin.experiences.index') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </div>
    </form>
</section>

<section class="workflow-list">
    @forelse ($experiences as $experience)
        <article class="panel workflow-panel">
            <div class="workflow-card-heading">
                <div>
                    <h2>{{ $experience->position }} · {{ $experience->company_name }}</h2>
                    <p>{{ $experience->student_name }} · {{ $experience->npm }}</p>
                </div>
                <span class="status-pill {{ $experience->is_validated ? 'approved' : 'pending' }}">
                    {{ $experience->is_validated ? 'Disetujui · tayang' : 'Belum disetujui · tidak tayang' }}
                </span>
            </div>

            <dl class="experience-details">
                <div><dt>Proses seleksi</dt><dd>{{ $experience->selection_process }}</dd></div>
                <div><dt>Keterampilan</dt><dd>{{ $experience->skills_used }}</dd></div>
                <div><dt>Pengalaman</dt><dd>{{ $experience->experience_review }}</dd></div>
            </dl>

            <div class="form-actions">
                <a href="{{ route('admin.experiences.show', $experience->id) }}" class="btn btn-outline btn-sm">
                    Kelola ulasan
                </a>
            </div>
        </article>
    @empty
        <div class="panel empty-state">
            <strong>Tidak ada ulasan yang cocok</strong>
            Coba ubah kata kunci atau filter status ulasan.
        </div>
    @endforelse
</section>

<div class="section-gap">
    {{ $experiences->links() }}
</div>
