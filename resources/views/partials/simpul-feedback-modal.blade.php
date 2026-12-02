@php
    $simpulPopup = null;

    if ($errors->any()) {
        $simpulPopup = [
            'tone' => 'error',
            'badge' => 'Validasi Data',
            'title' => 'Data Belum Dapat Disimpan',
            'message' => 'Harap periksa kembali beberapa isian berikut sebelum menyimpan:',
            'items' => $errors->all(),
            'buttonText' => 'Perbaiki Data',
        ];
    } elseif (session('error')) {
        $simpulPopup = [
            'tone' => 'error',
            'badge' => 'Pemberitahuan',
            'title' => 'Proses Tidak Dapat Dilanjutkan',
            'message' => session('error'),
            'items' => [],
            'buttonText' => 'Mengerti',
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
            'badge' => 'SIMPUL Notifikasi',
            'title' => $successTitle,
            'message' => $successMessage,
            'items' => [],
            'buttonText' => 'Mengerti',
        ];
    } elseif (session('info')) {
        $simpulPopup = [
            'tone' => 'info',
            'badge' => 'Informasi Sistem',
            'title' => 'Informasi Pembaruan',
            'message' => session('info'),
            'items' => [],
            'buttonText' => 'Mengerti',
        ];
    }
@endphp

<style>
    .simpul-popup-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10050;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 23, 42, 0.54);
        backdrop-filter: blur(4px);
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    .simpul-popup-backdrop.is-active {
        display: flex;
        opacity: 1;
    }

    .simpul-popup-card {
        position: relative;
        width: 100%;
        max-width: 360px;
        padding: 22px 20px 18px;
        border-radius: 18px;
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.95);
        box-shadow: 0 18px 42px -12px rgba(15, 23, 42, 0.26), 0 0 0 1px rgba(37, 99, 235, 0.05);
        text-align: center;
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        transform: scale(0.95) translateY(6px);
        transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
        overflow: hidden;
    }

    .simpul-popup-backdrop.is-active .simpul-popup-card {
        transform: scale(1) translateY(0);
    }

    .simpul-popup-accent {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3.5px;
        background: linear-gradient(90deg, #2563eb 0%, #3b82f6 50%, #60a5fa 100%);
    }

    .simpul-popup-card[data-tone="success"] .simpul-popup-accent {
        background: linear-gradient(90deg, #059669 0%, #10b981 55%, #34d399 100%);
    }

    .simpul-popup-card[data-tone="error"] .simpul-popup-accent,
    .simpul-popup-card[data-tone="danger"] .simpul-popup-accent {
        background: linear-gradient(90deg, #dc2626 0%, #ef4444 55%, #f87171 100%);
    }

    .simpul-popup-card[data-tone="info"] .simpul-popup-accent,
    .simpul-popup-card[data-tone="primary"] .simpul-popup-accent {
        background: linear-gradient(90deg, #1d4ed8 0%, #2563eb 55%, #60a5fa 100%);
    }

    .simpul-popup-close-x {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 28px;
        height: 28px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        color: #64748b;
        display: grid;
        place-items: center;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .simpul-popup-close-x:hover {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .simpul-popup-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        margin: 2px auto 12px;
        border: 4px solid #eff6ff;
        background: #dbeafe;
        color: #2563eb;
    }

    .simpul-popup-card[data-tone="success"] .simpul-popup-icon {
        background: #d1fae5;
        border-color: #ecfdf5;
        color: #059669;
    }

    .simpul-popup-card[data-tone="error"] .simpul-popup-icon,
    .simpul-popup-card[data-tone="danger"] .simpul-popup-icon {
        background: #fee2e2;
        border-color: #fef2f2;
        color: #dc2626;
    }

    .simpul-popup-card[data-tone="info"] .simpul-popup-icon,
    .simpul-popup-card[data-tone="primary"] .simpul-popup-icon {
        background: #dbeafe;
        border-color: #eff6ff;
        color: #2563eb;
    }

    .simpul-popup-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 20px;
        font-size: 9.5px;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        margin-bottom: 8px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    .simpul-popup-card[data-tone="success"] .simpul-popup-badge {
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }

    .simpul-popup-card[data-tone="error"] .simpul-popup-badge,
    .simpul-popup-card[data-tone="danger"] .simpul-popup-badge {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }

    .simpul-popup-title {
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
        margin: 0 0 6px;
        letter-spacing: -0.2px;
    }

    .simpul-popup-desc {
        font-size: 12.5px;
        font-weight: 400;
        color: #475569;
        line-height: 1.55;
        margin: 0;
    }

    .simpul-popup-list {
        margin: 10px 0 0;
        padding: 10px 12px 10px 24px;
        border-radius: 10px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        text-align: left;
        font-size: 12px;
        color: #991b1b;
        line-height: 1.5;
        max-height: 150px;
        overflow-y: auto;
    }

    .simpul-popup-list li + li {
        margin-top: 4px;
    }

    .simpul-popup-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 18px;
    }

    .simpul-popup-btn {
        flex: 1;
        min-height: 38px;
        padding: 9px 14px;
        border-radius: 10px;
        font-size: 12.5px;
        font-weight: 600;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.18s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }

    .simpul-popup-actions form {
        flex: 1;
        margin: 0;
        display: flex;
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
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.32);
    }

    .simpul-popup-btn-success {
        background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(22, 163, 74, 0.24);
    }

    .simpul-popup-btn-success:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(22, 163, 74, 0.32);
    }

    .simpul-popup-btn-danger {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.22);
    }

    .simpul-popup-btn-danger:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(220, 38, 38, 0.3);
    }

    .simpul-popup-btn-cancel {
        background: #f1f5f9;
        color: #475569;
        border-color: #e2e8f0;
    }

    .simpul-popup-btn-cancel:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .simpul-popup-btn:focus-visible,
    .simpul-popup-close-x:focus-visible {
        outline: 3px solid #93c5fd;
        outline-offset: 2px;
    }

    @media (max-width: 480px) {
        .simpul-popup-card {
            padding: 20px 16px 16px;
            border-radius: 16px;
        }

        .simpul-popup-actions.is-split {
            flex-direction: column-reverse;
        }

        .simpul-popup-actions.is-split .simpul-popup-btn,
        .simpul-popup-actions.is-split form {
            width: 100%;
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
            <div class="simpul-popup-accent"></div>

            <button
                type="button"
                class="simpul-popup-close-x"
                id="simpulFeedbackCloseX"
                aria-label="Tutup pemberitahuan"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>

            <div class="simpul-popup-icon" aria-hidden="true">
                @if ($simpulPopup['tone'] === 'success')
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                @elseif ($simpulPopup['tone'] === 'error')
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                @else
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                @endif
            </div>

            <span class="simpul-popup-badge">{{ $simpulPopup['badge'] }}</span>
            <h2 id="simpulFeedbackTitle" class="simpul-popup-title">{{ $simpulPopup['title'] }}</h2>
            <p id="simpulFeedbackDesc" class="simpul-popup-desc">{{ $simpulPopup['message'] }}</p>

            @if (! empty($simpulPopup['items']))
                <ul class="simpul-popup-list">
                    @foreach ($simpulPopup['items'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @endif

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
        <div class="simpul-popup-accent"></div>

        <div class="simpul-popup-icon" id="simpulConfirmIcon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
        </div>

        <span class="simpul-popup-badge" id="simpulConfirmBadge">Konfirmasi</span>
        <h2 id="simpulConfirmTitle" class="simpul-popup-title">Konfirmasi Tindakan</h2>
        <p id="simpulConfirmDesc" class="simpul-popup-desc">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>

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
                        feedbackOkBtn.focus();
                    }, 30);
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
            const confirmBadge = document.getElementById('simpulConfirmBadge');
            const confirmTitle = document.getElementById('simpulConfirmTitle');
            const confirmDesc = document.getElementById('simpulConfirmDesc');
            const confirmCancelBtn = document.getElementById('simpulConfirmCancelBtn');
            const confirmAcceptBtn = document.getElementById('simpulConfirmAcceptBtn');
            let pendingForm = null;
            let pendingSubmitter = null;
            let lastFocusedEl = null;

            const confirmIconMap = {
                logout: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>',
                trash: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>',
                check: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
                warning: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>',
                question: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>'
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
                const badge = form.getAttribute('data-simpul-confirm-badge') || 'Konfirmasi';
                const tone = form.getAttribute('data-simpul-confirm-tone') || 'primary';
                const explicitIcon = form.getAttribute('data-simpul-confirm-icon');
                const resolvedIcon = explicitIcon && confirmIconMap[explicitIcon]
                    ? explicitIcon
                    : (tone === 'danger' ? 'warning' : (tone === 'success' ? 'check' : 'question'));

                pendingForm = form;
                pendingSubmitter = submitter || null;
                lastFocusedEl = document.activeElement;

                confirmCard.setAttribute('data-tone', tone);
                if (confirmIcon) {
                    confirmIcon.innerHTML = confirmIconMap[resolvedIcon];
                }
                if (confirmBadge) {
                    confirmBadge.textContent = badge;
                }
                confirmTitle.textContent = title;
                confirmDesc.textContent = message;
                confirmAcceptBtn.textContent = label;
                confirmAcceptBtn.className = 'simpul-popup-btn simpul-popup-btn-' + (
                    tone === 'danger' ? 'danger' : (tone === 'success' ? 'success' : 'primary')
                );

                confirmModal.classList.add('is-active');
                confirmModal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';

                setTimeout(function () {
                    confirmCancelBtn && confirmCancelBtn.focus();
                }, 30);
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
