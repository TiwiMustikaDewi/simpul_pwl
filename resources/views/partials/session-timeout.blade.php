<div
    id="sessionTimeoutModal"
    class="simpul-popup-backdrop"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="sessionTimeoutTitle"
    aria-describedby="sessionTimeoutDesc"
    aria-hidden="true"
    data-timeout-ms="{{ config('session.lifetime') * 60 * 1000 }}"
    data-heartbeat-url="{{ route('session.heartbeat') }}"
>
    <div class="simpul-popup-card" data-tone="danger">
        <div class="simpul-popup-header">
            <div class="simpul-popup-icon" aria-hidden="true">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div class="simpul-popup-heading">
                <h2 class="simpul-popup-title" id="sessionTimeoutTitle">Sesi Anda Berakhir</h2>
                <p class="simpul-popup-subtitle">Tidak ada aktivitas selama {{ config('session.lifetime') }} menit</p>
            </div>
        </div>

        <div class="simpul-popup-body">
            <p class="simpul-popup-desc" id="sessionTimeoutDesc">
                Sesi Anda telah berakhir. Klik tombol Kembali Login untuk masuk kembali ke SIMPUL.
            </p>
        </div>

        <div class="simpul-popup-footer">
            <div class="simpul-popup-actions">
                <form action="{{ route('logout') }}" method="POST" id="sessionTimeoutLogoutForm">
                    @csrf
                    <button type="submit" class="simpul-popup-btn simpul-popup-btn-danger" id="sessionTimeoutLoginButton">
                        Kembali Login
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/session-timeout.js') }}" defer></script>
