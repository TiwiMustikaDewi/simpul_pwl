@php
    $simpulPopup = null;

    if ($errors->any()) {
        $simpulPopup = [
            'tone' => 'error',
            'subtitle' => 'Perlu perbaikan data',
            'title' => 'Data Belum Dapat Disimpan',
            'message' => 'Harap periksa kembali beberapa isian berikut sebelum melanjutkan:',
            'items' => $errors->all(),
            'buttonText' => 'Perbaiki Data',
        ];
    } elseif (session('error')) {
        $simpulPopup = [
            'tone' => 'error',
            'subtitle' => 'Permintaan tidak dapat diproses',
            'title' => 'Proses Tidak Dapat Dilanjutkan',
            'message' => session('error'),
            'items' => [],
            'buttonText' => 'Tutup',
        ];
    } elseif (session('success')) {
        $successMessage = (string) session('success');
        $lowerMessage = mb_strtolower($successMessage);

        $successTitle = match (true) {
            str_contains($lowerMessage, 'login berhasil') => 'Login Berhasil',
            str_contains($lowerMessage, 'dihapus') => 'Berhasil Dihapus',
            str_contains($lowerMessage, 'ditandai') => 'Notifikasi Diperbarui',
            str_contains($lowerMessage, 'diajukan') || str_contains($lowerMessage, 'dikirim') => 'Pengajuan Berhasil Dikirim',
            str_contains($lowerMessage, 'diunggah') => 'Berkas Berhasil Diunggah',
            str_contains($lowerMessage, 'ditetapkan') => 'Penetapan Berhasil Disimpan',
            str_contains($lowerMessage, 'divalidasi') => 'Validasi Berhasil Disimpan',
            str_contains($lowerMessage, 'diperbarui') => 'Perubahan Berhasil Disimpan',
            default => 'Data Berhasil Disimpan',
        };

        $simpulPopup = [
            'tone' => 'success',
            'subtitle' => 'Status pembaruan berhasil',
            'title' => $successTitle,
            'message' => $successMessage,
            'items' => [],
            'buttonText' => 'Selesai',
        ];
    } elseif (session('info')) {
        $infoMessage = (string) session('info');
        if (preg_match('/^Kamu sudah memiliki pengajuan KP aktif berstatus: (PENDING|APPROVED|IN_PROGRESS)\.$/', $infoMessage, $statusMatch)) {
            $infoMessage = match ($statusMatch[1]) {
                'PENDING' => 'Pengajuan Kuliah Praktik kamu sedang menunggu verifikasi dari Admin Jurusan.',
                'APPROVED' => 'Pengajuan Kuliah Praktik kamu telah disetujui.',
                'IN_PROGRESS' => 'Kuliah Praktik kamu sedang berjalan.',
            };
        }

        $simpulPopup = [
            'tone' => 'info',
            'subtitle' => 'Informasi sistem',
            'title' => 'Informasi Pembaruan',
            'message' => $infoMessage,
            'items' => [],
            'buttonText' => 'Mengerti',
        ];
    }
@endphp

<style>
    @keyframes simpulCardEnter {
        0% {
            opacity: 0;
            transform: translateY(16px) scale(0.96);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    @keyframes simpulHeaderSheen {
        0% {
            opacity: 0;
            transform: translateX(-35%);
        }
        45% {
            opacity: 0.7;
        }
        100% {
            opacity: 0;
            transform: translateX(120%);
        }
    }

    @keyframes simpulIconPop {
        0% {
            opacity: 0;
            transform: scale(0.7) rotate(-6deg);
        }
        65% {
            opacity: 1;
            transform: scale(1.06) rotate(0deg);
        }
        100% {
            opacity: 1;
            transform: scale(1) rotate(0deg);
        }
    }

    @keyframes simpulRingExpand {
        0% {
            opacity: 0.45;
            transform: scale(0.85);
        }
        100% {
            opacity: 0;
            transform: scale(1.48);
        }
    }

    @keyframes simpulDrawStroke {
        0% {
            stroke-dashoffset: 48;
            opacity: 0.25;
        }
        100% {
            stroke-dashoffset: 0;
            opacity: 1;
        }
    }

    @keyframes simpulContentSlide {
        0% {
            opacity: 0;
            transform: translateY(6px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .simpul-popup-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10050;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(15, 23, 42, 0.44);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.24s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.24s ease;
    }

    .simpul-popup-backdrop.is-active {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .simpul-popup-card {
        position: relative;
        width: 100%;
        max-width: 440px;
        border-radius: 18px;
        background: #ffffff;
        border: 1px solid #dbe4f0;
        box-shadow:
            0 24px 52px -14px rgba(30, 58, 138, 0.2),
            0 8px 20px -6px rgba(15, 23, 42, 0.08);
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        overflow: hidden;
        transform: translateY(12px) scale(0.97);
        opacity: 0;
        transition:
            transform 0.24s cubic-bezier(0.16, 1, 0.3, 1),
            opacity 0.18s ease;
    }

    .simpul-popup-backdrop.is-active .simpul-popup-card {
        opacity: 1;
        transform: translateY(0) scale(1);
        animation: simpulCardEnter 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .simpul-popup-header {
        position: relative;
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px 22px 16px;
        background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 75%, #ffffff 100%);
        border-bottom: 1px solid #e6edf7;
        overflow: hidden;
    }

    .simpul-popup-header::before {
        content: "";
        position: absolute;
        inset: 0;
        width: 55%;
        background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.72) 50%, transparent 100%);
        transform: translateX(-35%);
        opacity: 0;
        pointer-events: none;
    }

    .simpul-popup-backdrop.is-active .simpul-popup-header::before {
        animation: simpulHeaderSheen 0.9s cubic-bezier(0.16, 1, 0.3, 1) 0.12s forwards;
    }

    .simpul-popup-card[data-tone="success"] .simpul-popup-header {
        background: linear-gradient(135deg, #eff6ff 0%, #ecfdf5 55%, #f8fafc 100%);
        border-bottom-color: #e2ede9;
    }

    .simpul-popup-card[data-tone="error"] .simpul-popup-header,
    .simpul-popup-card[data-tone="danger"] .simpul-popup-header {
        background: linear-gradient(135deg, #fef2f2 0%, #fff7f7 55%, #f8fafc 100%);
        border-bottom-color: #f3e2e4;
    }

    .simpul-popup-close-x {
        position: relative;
        z-index: 2;
        margin-left: auto;
        flex-shrink: 0;
        width: 30px;
        height: 30px;
        border: 1px solid rgba(203, 213, 225, 0.7);
        border-radius: 9px;
        background: rgba(255, 255, 255, 0.86);
        color: #64748b;
        display: grid;
        place-items: center;
        cursor: pointer;
        transition: background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease, transform 0.14s ease;
    }

    .simpul-popup-close-x:hover {
        background: #ffffff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .simpul-popup-close-x:active {
        transform: scale(0.92);
    }

    .simpul-popup-icon {
        position: relative;
        z-index: 2;
        flex-shrink: 0;
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: grid;
        place-items: center;
        background: #ffffff;
        border: 1px solid #bfdbfe;
        color: #2563eb;
        box-shadow: 0 6px 14px -4px rgba(37, 99, 235, 0.18);
    }

    .simpul-popup-icon::after {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: 13px;
        border: 1.5px solid currentColor;
        opacity: 0;
        pointer-events: none;
    }

    .simpul-popup-backdrop.is-active .simpul-popup-icon {
        animation: simpulIconPop 0.42s cubic-bezier(0.34, 1.56, 0.64, 1) both;
    }

    .simpul-popup-backdrop.is-active .simpul-popup-icon::after {
        animation: simpulRingExpand 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.1s forwards;
    }

    .simpul-popup-backdrop.is-active .simpul-popup-icon svg path,
    .simpul-popup-backdrop.is-active .simpul-popup-icon svg polyline,
    .simpul-popup-backdrop.is-active .simpul-popup-icon svg line {
        stroke-dasharray: 48;
        stroke-dashoffset: 48;
        animation: simpulDrawStroke 0.42s cubic-bezier(0.16, 1, 0.3, 1) 0.14s forwards;
    }

    .simpul-popup-card[data-tone="success"] .simpul-popup-icon {
        border-color: #a7f3d0;
        color: #18a875;
        box-shadow: 0 6px 14px -4px rgba(24, 168, 117, 0.2);
    }

    .simpul-popup-card[data-tone="error"] .simpul-popup-icon,
    .simpul-popup-card[data-tone="danger"] .simpul-popup-icon {
        border-color: #fecaca;
        color: #dc2626;
        box-shadow: 0 6px 14px -4px rgba(220, 38, 38, 0.18);
    }

    .simpul-popup-heading {
        position: relative;
        z-index: 2;
        flex: 1;
        min-width: 0;
        text-align: left;
    }

    .simpul-popup-backdrop.is-active .simpul-popup-heading {
        animation: simpulContentSlide 0.28s cubic-bezier(0.16, 1, 0.3, 1) 0.05s both;
    }

    .simpul-popup-title {
        font-size: 16px;
        font-weight: 600;
        color: #1e3a8a;
        line-height: 1.3;
        margin: 0;
        letter-spacing: -0.015em;
    }

    .simpul-popup-card[data-tone="error"] .simpul-popup-title,
    .simpul-popup-card[data-tone="danger"] .simpul-popup-title {
        color: #0f172a;
    }

    .simpul-popup-subtitle {
        margin: 2px 0 0;
        font-size: 12px;
        font-weight: 400;
        color: #64748b;
        line-height: 1.4;
    }

    .simpul-popup-body {
        padding: 18px 22px 20px;
        background: #ffffff;
        text-align: left;
    }

    .simpul-popup-backdrop.is-active .simpul-popup-body {
        animation: simpulContentSlide 0.3s cubic-bezier(0.16, 1, 0.3, 1) 0.08s both;
    }

    .simpul-popup-desc {
        font-size: 13.5px;
        font-weight: 400;
        color: #334155;
        line-height: 1.62;
        margin: 0;
    }

    .simpul-popup-list {
        margin: 12px 0 0;
        padding: 11px 14px 11px 28px;
        border-radius: 12px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        text-align: left;
        font-size: 12.5px;
        color: #991b1b;
        line-height: 1.55;
        max-height: 155px;
        overflow-y: auto;
    }

    .simpul-popup-list li + li {
        margin-top: 4px;
    }

    .simpul-popup-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 22px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }

    .simpul-popup-hint {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11.5px;
        color: #64748b;
        white-space: nowrap;
    }

    .simpul-popup-kbd {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2px 6px;
        border-radius: 5px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 1px 0 #cbd5e1;
        font-family: inherit;
        font-size: 10.5px;
        font-weight: 500;
        color: #475569;
        line-height: 1.2;
    }

    .simpul-popup-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        margin-left: auto;
    }

    .simpul-popup-btn {
        min-height: 38px;
        padding: 8px 18px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 500;
        border: 1px solid transparent;
        cursor: pointer;
        transition:
            background-color 0.16s ease,
            border-color 0.16s ease,
            color 0.16s ease,
            transform 0.14s ease,
            box-shadow 0.16s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        white-space: nowrap;
    }

    .simpul-popup-btn:active {
        transform: scale(0.97);
    }

    .simpul-popup-actions form {
        margin: 0;
        display: inline-flex;
    }

    .simpul-popup-actions form .simpul-popup-btn {
        width: 100%;
    }

    .simpul-popup-btn-primary {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24);
    }

    .simpul-popup-btn-primary:hover {
        background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
    }

    .simpul-popup-btn-success {
        background: linear-gradient(135deg, #18a875 0%, #059669 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(24, 168, 117, 0.24);
    }

    .simpul-popup-btn-success:hover {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(24, 168, 117, 0.3);
    }

    .simpul-popup-btn-danger {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.22);
    }

    .simpul-popup-btn-danger:hover {
        background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(220, 38, 38, 0.28);
    }

    .simpul-popup-btn-cancel {
        background: #ffffff;
        color: #475569;
        border-color: #dbe4f0;
    }

    .simpul-popup-btn-cancel:hover {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .simpul-popup-btn:focus,
    .simpul-popup-close-x:focus {
        outline: none;
    }

    .simpul-popup-btn:focus-visible,
    .simpul-popup-close-x:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.22);
    }

    @media (max-width: 480px) {
        .simpul-popup-backdrop {
            padding: 16px;
        }

        .simpul-popup-header {
            padding: 16px 18px 14px;
            gap: 12px;
        }

        .simpul-popup-body {
            padding: 16px 18px 18px;
        }

        .simpul-popup-footer {
            padding: 12px 18px;
        }

        .simpul-popup-hint {
            display: none;
        }

        .simpul-popup-actions {
            width: 100%;
        }

        .simpul-popup-actions.is-split {
            flex-direction: column-reverse;
        }

        .simpul-popup-actions.is-split .simpul-popup-btn,
        .simpul-popup-actions.is-split form {
            width: 100%;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .simpul-popup-backdrop,
        .simpul-popup-card,
        .simpul-popup-header::before,
        .simpul-popup-icon,
        .simpul-popup-icon::after,
        .simpul-popup-icon svg path,
        .simpul-popup-icon svg polyline,
        .simpul-popup-icon svg line,
        .simpul-popup-heading,
        .simpul-popup-body {
            animation: none !important;
            transition: none !important;
            stroke-dashoffset: 0 !important;
        }
    }
</style>

@if ($simpulPopup)
    <div
        id="simpulFeedbackModal"
        class="simpul-popup-backdrop is-active"
        role="dialog"
        aria-modal="true"
        aria-labelledby="simpulFeedbackTitle"
        aria-describedby="simpulFeedbackDesc"
        aria-hidden="false"
    >
        <div class="simpul-popup-card" data-tone="{{ $simpulPopup['tone'] }}">
            <div class="simpul-popup-header">
                <div class="simpul-popup-icon" aria-hidden="true">
                    @if ($simpulPopup['tone'] === 'success')
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    @elseif ($simpulPopup['tone'] === 'error')
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9.5"></circle>
                            <line x1="12" y1="8" x2="12" y2="12.5"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    @else
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9.5"></circle>
                            <line x1="12" y1="16" x2="12" y2="11.5"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                    @endif
                </div>

                <div class="simpul-popup-heading">
                    <h2 id="simpulFeedbackTitle" class="simpul-popup-title">{{ $simpulPopup['title'] }}</h2>
                    <p class="simpul-popup-subtitle">{{ $simpulPopup['subtitle'] }}</p>
                </div>

                <button
                    type="button"
                    class="simpul-popup-close-x"
                    id="simpulFeedbackCloseX"
                    aria-label="Tutup jendela"
                >
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div class="simpul-popup-body">
                <p id="simpulFeedbackDesc" class="simpul-popup-desc">{{ $simpulPopup['message'] }}</p>

                @if (! empty($simpulPopup['items']))
                    <ul class="simpul-popup-list">
                        @foreach ($simpulPopup['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="simpul-popup-footer">
                <span class="simpul-popup-hint">
                    <kbd class="simpul-popup-kbd">Esc</kbd>
                    untuk menutup
                </span>

                <div class="simpul-popup-actions">
                    <button
                        type="button"
                        id="simpulFeedbackOkBtn"
                        class="simpul-popup-btn {{ $simpulPopup['tone'] === 'error' ? 'simpul-popup-btn-danger' : 'simpul-popup-btn-primary' }}"
                    >
                        {{ $simpulPopup['buttonText'] }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

<div
    id="simpulConfirmModal"
    class="simpul-popup-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="simpulConfirmTitle"
    aria-describedby="simpulConfirmDesc"
    aria-hidden="true"
>
    <div class="simpul-popup-card" id="simpulConfirmCard" data-tone="primary">
        <div class="simpul-popup-header">
            <div class="simpul-popup-icon" id="simpulConfirmIcon" aria-hidden="true">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9.5"></circle>
                    <path d="M9.5 9.2a2.6 2.6 0 0 1 5 .8c0 1.8-2.5 2.5-2.5 2.5"></path>
                    <line x1="12" y1="16.5" x2="12.01" y2="16.5"></line>
                </svg>
            </div>

            <div class="simpul-popup-heading">
                <h2 id="simpulConfirmTitle" class="simpul-popup-title">Konfirmasi Tindakan</h2>
                <p id="simpulConfirmSubtitle" class="simpul-popup-subtitle">Pastikan langkah yang akan dilakukan</p>
            </div>

            <button
                type="button"
                class="simpul-popup-close-x"
                id="simpulConfirmCloseX"
                aria-label="Tutup konfirmasi"
            >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="simpul-popup-body">
            <p id="simpulConfirmDesc" class="simpul-popup-desc">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
        </div>

        <div class="simpul-popup-footer">
            <span class="simpul-popup-hint">
                <kbd class="simpul-popup-kbd">Esc</kbd>
                untuk batal
            </span>

            <div class="simpul-popup-actions is-split">
                <button type="button" id="simpulConfirmCancelBtn" class="simpul-popup-btn simpul-popup-btn-cancel">
                    Batal
                </button>
                <button type="button" id="simpulConfirmAcceptBtn" class="simpul-popup-btn simpul-popup-btn-primary">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__simpulPopupInitialized) {
            return;
        }
        window.__simpulPopupInitialized = true;

        document.addEventListener('DOMContentLoaded', function () {
            const feedbackModal = document.getElementById('simpulFeedbackModal');
            const feedbackOkBtn = document.getElementById('simpulFeedbackOkBtn');
            const feedbackCloseX = document.getElementById('simpulFeedbackCloseX');

            function restoreBodyScroll() {
                if (
                    !document.body.classList.contains('sidebar-open') &&
                    !document.body.classList.contains('admin-sidebar-open')
                ) {
                    document.body.style.overflow = '';
                }
            }

            function closeFeedbackModal() {
                if (!feedbackModal) {
                    return;
                }

                feedbackModal.classList.remove('is-active');
                feedbackModal.setAttribute('aria-hidden', 'true');
                restoreBodyScroll();
            }

            if (feedbackModal) {
                document.body.style.overflow = 'hidden';

                if (feedbackOkBtn) {
                    setTimeout(function () {
                        feedbackOkBtn.focus({ preventScroll: true });
                    }, 40);
                    feedbackOkBtn.addEventListener('click', closeFeedbackModal);
                }

                if (feedbackCloseX) {
                    feedbackCloseX.addEventListener('click', closeFeedbackModal);
                }

                feedbackModal.addEventListener('click', function (event) {
                    if (event.target === feedbackModal) {
                        closeFeedbackModal();
                    }
                });
            }

            const confirmModal = document.getElementById('simpulConfirmModal');
            const confirmCard = document.getElementById('simpulConfirmCard');
            const confirmIcon = document.getElementById('simpulConfirmIcon');
            const confirmTitle = document.getElementById('simpulConfirmTitle');
            const confirmSubtitle = document.getElementById('simpulConfirmSubtitle');
            const confirmDesc = document.getElementById('simpulConfirmDesc');
            const confirmCloseX = document.getElementById('simpulConfirmCloseX');
            const confirmCancelBtn = document.getElementById('simpulConfirmCancelBtn');
            const confirmAcceptBtn = document.getElementById('simpulConfirmAcceptBtn');
            let pendingForm = null;
            let pendingSubmitter = null;
            let lastFocusedEl = null;

            const confirmIconMap = {
                logout: '<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>',
                trash: '<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>',
                check: '<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>',
                warning: '<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"></circle><line x1="12" y1="8" x2="12" y2="12.5"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>',
                question: '<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"></circle><path d="M9.5 9.2a2.6 2.6 0 0 1 5 .8c0 1.8-2.5 2.5-2.5 2.5"></path><line x1="12" y1="16.5" x2="12.01" y2="16.5"></line></svg>'
            };

            function closeConfirmModal() {
                if (!confirmModal) {
                    return;
                }

                confirmModal.classList.remove('is-active');
                confirmModal.setAttribute('aria-hidden', 'true');
                restoreBodyScroll();
                pendingForm = null;
                pendingSubmitter = null;

                if (lastFocusedEl instanceof HTMLElement) {
                    lastFocusedEl.focus();
                }
            }

            function openConfirmModal(form, submitter) {
                if (!confirmModal || !confirmCard || !confirmTitle || !confirmDesc || !confirmAcceptBtn) {
                    return;
                }

                const message = form.getAttribute('data-simpul-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                const title = form.getAttribute('data-simpul-confirm-title') || 'Konfirmasi Tindakan';
                const label = form.getAttribute('data-simpul-confirm-label') || 'Ya, Lanjutkan';
                const tone = form.getAttribute('data-simpul-confirm-tone') || 'primary';
                const explicitIcon = form.getAttribute('data-simpul-confirm-icon');
                const resolvedIcon = explicitIcon && confirmIconMap[explicitIcon]
                    ? explicitIcon
                    : (tone === 'danger' ? 'warning' : (tone === 'success' ? 'check' : 'question'));
                const subtitleText = tone === 'danger'
                    ? 'Tindakan ini memerlukan persetujuan Anda'
                    : (tone === 'success' ? 'Konfirmasi perubahan status' : 'Pastikan langkah yang akan dilakukan');

                pendingForm = form;
                pendingSubmitter = submitter || null;
                lastFocusedEl = document.activeElement;

                confirmCard.setAttribute('data-tone', tone);
                if (confirmIcon) {
                    confirmIcon.innerHTML = confirmIconMap[resolvedIcon];
                }
                if (confirmSubtitle) {
                    confirmSubtitle.textContent = subtitleText;
                }
                confirmTitle.textContent = title;
                confirmDesc.textContent = message;
                confirmAcceptBtn.textContent = label;
                confirmAcceptBtn.className = 'simpul-popup-btn simpul-popup-btn-' + (
                    tone === 'danger' ? 'danger' : (tone === 'success' ? 'success' : 'primary')
                );

                confirmModal.classList.remove('is-active');
                void confirmModal.offsetWidth;
                confirmModal.classList.add('is-active');
                confirmModal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';

                setTimeout(function () {
                    confirmCancelBtn && confirmCancelBtn.focus({ preventScroll: true });
                }, 40);
            }

            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!(form instanceof HTMLFormElement)) {
                    return;
                }

                if (!form.hasAttribute('data-simpul-confirm')) {
                    return;
                }

                if (form.dataset.simpulConfirmed === '1') {
                    delete form.dataset.simpulConfirmed;
                    return;
                }

                event.preventDefault();
                openConfirmModal(form, event.submitter || null);
            });

            if (confirmCloseX) {
                confirmCloseX.addEventListener('click', closeConfirmModal);
            }

            if (confirmCancelBtn) {
                confirmCancelBtn.addEventListener('click', closeConfirmModal);
            }

            if (confirmAcceptBtn) {
                confirmAcceptBtn.addEventListener('click', function () {
                    if (!pendingForm) {
                        closeConfirmModal();
                        return;
                    }

                    const formToSubmit = pendingForm;
                    const submitterToUse = pendingSubmitter;
                    formToSubmit.dataset.simpulConfirmed = '1';

                    closeConfirmModal();

                    if (typeof formToSubmit.requestSubmit === 'function') {
                        if (submitterToUse && formToSubmit.contains(submitterToUse)) {
                            formToSubmit.requestSubmit(submitterToUse);
                        } else {
                            formToSubmit.requestSubmit();
                        }
                    } else {
                        formToSubmit.submit();
                    }
                });
            }

            if (confirmModal) {
                confirmModal.addEventListener('click', function (event) {
                    if (event.target === confirmModal) {
                        closeConfirmModal();
                    }
                });
            }

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') {
                    return;
                }

                if (confirmModal && confirmModal.classList.contains('is-active')) {
                    closeConfirmModal();
                    return;
                }

                if (feedbackModal && feedbackModal.classList.contains('is-active')) {
                    closeFeedbackModal();
                }
            });
        });
    })();
</script>
