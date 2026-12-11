<section class="panel workflow-panel">
    <div class="panel-title">
        <h2>Keamanan Akun · Ubah Password</h2>
        <span class="small-badge">Password</span>
    </div>

    <form action="{{ $action }}" method="POST" class="workflow-form form-grid">
        @csrf
        @method('PUT')

        <label class="form-field form-field-wide">
            <span>Password Saat Ini <span class="required-star" aria-hidden="true">*</span></span>
            <input
                type="password"
                name="current_password"
                class="form-control"
                required
                autocomplete="current-password"
                placeholder="Masukkan password Anda saat ini"
            >
        </label>

        <label class="form-field">
            <span>Password Baru <span class="required-star" aria-hidden="true">*</span></span>
            <input
                type="password"
                name="password"
                class="form-control"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
            >
        </label>

        <label class="form-field">
            <span>Konfirmasi Password Baru <span class="required-star" aria-hidden="true">*</span></span>
            <input
                type="password"
                name="password_confirmation"
                class="form-control"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Ulangi password baru"
            >
        </label>

        <div class="form-field-wide form-actions" style="margin-top: 8px;">
            <button type="submit" class="btn btn-primary">Simpan Password Baru</button>
        </div>
    </form>
</section>
