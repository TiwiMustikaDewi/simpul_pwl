<div class="workflow-grid">
    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>Tambah perusahaan</h2>
        </div>

        <form action="{{ route('admin.companies.store') }}" method="POST" class="workflow-form">
            @csrf
            <div class="form-grid">
                <label class="form-field">
                    <span>Nama perusahaan / instansi <span class="required-star" aria-hidden="true">*</span></span>
                    <input class="form-control" type="text" name="name" value="{{ old('name') }}" required maxlength="255">
                </label>
                <label class="form-field">
                    <span>Kota <span class="required-star" aria-hidden="true">*</span></span>
                    <input class="form-control" type="text" name="city" value="{{ old('city') }}" required maxlength="255">
                </label>
                <label class="form-field form-field-wide">
                    <span>Alamat <span class="required-star" aria-hidden="true">*</span></span>
                    <textarea class="form-control" name="address" rows="3" required maxlength="5000">{{ old('address') }}</textarea>
                </label>
                <label class="form-field form-field-wide">
                    <span>Deskripsi</span>
                    <textarea class="form-control" name="description" rows="4" maxlength="5000">{{ old('description') }}</textarea>
                </label>
                <label class="form-field">
                    <span>Kontak person</span>
                    <input class="form-control" type="text" name="contact_person" value="{{ old('contact_person') }}" maxlength="255">
                </label>
                <label class="form-field">
                    <span>Nomor telepon</span>
                    <input class="form-control" type="text" name="phone" value="{{ old('phone') }}" maxlength="50">
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Tambah perusahaan</button>
        </form>
    </section>

    <section class="panel workflow-panel">
        <div class="panel-title">
            <h2>Daftar perusahaan</h2>
            <span class="small-badge">{{ $companies->total() }} perusahaan</span>
        </div>

        <form action="{{ route('admin.companies.index') }}" method="GET" class="company-search-form">
            <label class="form-field company-search-field">
                <span>Cari nama perusahaan atau kota</span>
                <input
                    class="form-control"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Contoh: PT Dinar Jaya"
                    maxlength="255"
                >
            </label>
            <button type="submit" class="btn btn-primary btn-sm">
                <iconify-icon icon="lucide:search" width="16" height="16" aria-hidden="true"></iconify-icon>
                Cari
            </button>
            @if ($search !== '')
                <a href="{{ route('admin.companies.index') }}" class="btn btn-outline btn-sm company-search-reset">Reset</a>
            @endif
        </form>

        @forelse ($companies as $company)
            <article class="workflow-card">
                <div class="workflow-card-heading">
                    <div>
                        <h2>{{ $company->name }}</h2>
                        <p>
                            {{ $company->city }} · {{ $company->internship_count }} pengajuan KP
                            @if ((int) $company->internship_count > 0)
                                ({{ $company->group_count }} kelompok · {{ $company->individual_count }} individu)
                            @endif
                        </p>
                    </div>
                    <div class="company-row-actions">
                        <a
                            href="{{ route('admin.companies.edit', $company->id) }}"
                            class="btn btn-outline btn-sm company-action-button"
                            aria-label="Edit perusahaan {{ $company->name }}"
                            title="Edit perusahaan"
                        >
                            <iconify-icon icon="lucide:pencil" width="16" height="16" aria-hidden="true"></iconify-icon>
                        </a>
                        <a
                            href="{{ route('admin.companies.show', $company->id) }}"
                            class="btn btn-outline btn-sm company-action-button"
                            aria-label="Lihat detail perusahaan {{ $company->name }}"
                            title="Lihat detail perusahaan"
                        >
                            <iconify-icon icon="lucide:eye" width="16" height="16" aria-hidden="true"></iconify-icon>
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="empty-state">
                {{ $search !== '' ? 'Tidak ada perusahaan yang cocok dengan pencarian.' : 'Belum ada perusahaan yang terdaftar.' }}
            </div>
        @endforelse

        @if ($companies->hasPages())
            <div class="company-pagination">{{ $companies->links() }}</div>
        @endif
    </section>
</div>
