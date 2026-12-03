@once
@push('styles')
<style>
    .simpul-avatar-box {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        padding: 16px 18px;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #f8fafc;
        margin-bottom: 18px;
    }

    .simpul-avatar-control {
        position: relative;
        width: 84px;
        height: 84px;
        flex-shrink: 0;
    }

    .simpul-avatar-frame {
        width: 84px;
        height: 84px;
        border-radius: 50%;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        color: #ffffff;
        display: grid;
        place-items: center;
        font-size: 24px;
        font-weight: 600;
        overflow: hidden;
        border: 3px solid #ffffff;
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.22);
    }

    .simpul-avatar-frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .simpul-avatar-pencil-btn {
        position: absolute;
        right: -2px;
        bottom: -2px;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        background: #ffffff;
        color: #1d4ed8;
        display: grid;
        place-items: center;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.16);
        transition: transform 0.15s ease, background 0.15s ease, color 0.15s ease;
    }

    .simpul-avatar-pencil-btn:hover {
        background: #eff6ff;
        color: #1e40af;
        transform: scale(1.06);
    }

    .simpul-avatar-menu {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        min-width: 224px;
        padding: 6px;
        border-radius: 12px;
        border: 1px solid #dbe3ee;
        background: #ffffff;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14);
        z-index: 40;
        display: grid;
        gap: 2px;
    }

    .simpul-avatar-menu[hidden] {
        display: none;
    }

    .simpul-avatar-menu-item {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 9px 11px;
        border: none;
        border-radius: 8px;
        background: transparent;
        color: #1e293b;
        font-size: 13px;
        font-weight: 500;
        text-align: left;
        cursor: pointer;
        transition: background 0.14s ease, color 0.14s ease;
    }

    .simpul-avatar-menu-item:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .simpul-avatar-menu-item.is-danger {
        color: #dc2626;
    }

    .simpul-avatar-menu-item.is-danger:hover {
        background: #fef2f2;
        color: #b91c1c;
    }

    .simpul-avatar-menu-divider {
        height: 1px;
        background: #e2e8f0;
        margin: 4px 2px;
    }

    .simpul-avatar-meta {
        flex: 1;
        min-width: 210px;
        display: grid;
        gap: 4px;
    }

    .simpul-avatar-meta-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
    }

    .simpul-avatar-meta-hint {
        font-size: 12px;
        color: #64748b;
        line-height: 1.55;
    }

    .simpul-avatar-error-msg {
        margin-top: 4px;
        font-size: 12px;
        color: #dc2626;
        font-weight: 500;
    }

    .simpul-avatar-sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        border: 0;
    }

    /* Modals */
    .simpul-avatar-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.56);
        backdrop-filter: blur(3px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        z-index: 1200;
    }

    .simpul-avatar-modal-backdrop[hidden] {
        display: none;
    }

    .simpul-avatar-modal-card {
        width: 100%;
        max-width: 440px;
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 24px 54px rgba(15, 23, 42, 0.24);
        padding: 20px 22px;
        display: grid;
        gap: 16px;
    }

    .simpul-avatar-modal-card.is-confirm {
        max-width: 400px;
    }

    .simpul-avatar-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .simpul-avatar-modal-title {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.35;
    }

    .simpul-avatar-modal-subtitle {
        margin: 3px 0 0;
        font-size: 12.5px;
        color: #64748b;
        line-height: 1.5;
    }

    .simpul-avatar-close-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        display: grid;
        place-items: center;
        cursor: pointer;
        flex-shrink: 0;
    }

    .simpul-avatar-close-btn:hover {
        background: #f8fafc;
        color: #0f172a;
    }

    /* Crop stage */
    .simpul-crop-stage {
        position: relative;
        width: 280px;
        height: 280px;
        margin: 0 auto;
        border-radius: 14px;
        overflow: hidden;
        background: #f1f5f9;
        border: 1px solid #dbe3ee;
        cursor: grab;
        touch-action: none;
        user-select: none;
    }

    .simpul-crop-stage.is-dragging {
        cursor: grabbing;
    }

    .simpul-crop-canvas {
        width: 100%;
        height: 100%;
        display: block;
    }

    .simpul-crop-mask {
        pointer-events: none;
        position: absolute;
        inset: 0;
        display: grid;
        place-items: center;
    }

    .simpul-crop-circle {
        width: 236px;
        height: 236px;
        border-radius: 50%;
        border: 2px solid rgba(255, 255, 255, 0.95);
        box-shadow: 0 0 0 999px rgba(15, 23, 42, 0.52);
    }

    .simpul-zoom-controls {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }

    .simpul-zoom-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        display: grid;
        place-items: center;
        cursor: pointer;
        flex-shrink: 0;
    }

    .simpul-zoom-btn:hover {
        border-color: #93c5fd;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .simpul-zoom-slider {
        flex: 1;
        accent-color: #2563eb;
        cursor: pointer;
    }

    .simpul-zoom-badge {
        min-width: 46px;
        text-align: right;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
    }

    .simpul-avatar-modal-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding-top: 4px;
    }

    .simpul-avatar-footer-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-left: auto;
    }

    .simpul-avatar-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 15px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .simpul-avatar-btn-outline {
        background: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }

    .simpul-avatar-btn-outline:hover {
        background: #f8fafc;
    }

    .simpul-avatar-btn-primary {
        background: #2563eb;
        color: #ffffff;
    }

    .simpul-avatar-btn-primary:hover {
        background: #1d4ed8;
    }

    .simpul-avatar-btn-danger {
        background: #dc2626;
        color: #ffffff;
    }

    .simpul-avatar-btn-danger:hover {
        background: #b91c1c;
    }

    .simpul-confirm-visual {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 14px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }

    .simpul-confirm-thumb {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #ffffff;
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.14);
        flex-shrink: 0;
    }

    .simpul-confirm-icon-badge {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .simpul-confirm-icon-badge.is-danger {
        background: #fee2e2;
        color: #dc2626;
    }

    .simpul-confirm-icon-badge.is-primary {
        background: #dbeafe;
        color: #2563eb;
    }

    @media (max-width: 480px) {
        .simpul-crop-stage {
            width: 240px;
            height: 240px;
        }
        .simpul-crop-circle {
            width: 204px;
            height: 204px;
        }
        .simpul-avatar-modal-card {
            padding: 16px;
        }
    }
</style>
@endpush
@endonce

<div class="simpul-avatar-box" data-simpul-avatar-editor>
    <div class="simpul-avatar-control">
        <div class="simpul-avatar-frame" id="simpulAvatarPreviewFrame">
            @if ($user->avatarUrl())
                <img src="{{ $user->avatarUrl() }}" alt="Foto profil {{ $user->name }}">
            @else
                <span>{{ $initials }}</span>
            @endif
        </div>

        <button
            type="button"
            class="simpul-avatar-pencil-btn"
            id="simpulAvatarPencilBtn"
            aria-label="Kelola foto profil"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="simpulAvatarActionMenu"
            title="Edit atau hapus foto profil"
        >
            <iconify-icon icon="lucide:pencil" width="14" height="14" aria-hidden="true"></iconify-icon>
        </button>

        <div class="simpul-avatar-menu" id="simpulAvatarActionMenu" role="menu" hidden>
            <button type="button" class="simpul-avatar-menu-item" role="menuitem" id="simpulAvatarUploadOption">
                <iconify-icon icon="lucide:image-plus" width="16" height="16" aria-hidden="true"></iconify-icon>
                <span>{{ $user->avatar_path ? 'Ganti / Upload Foto Baru' : 'Upload Foto Profil' }}</span>
            </button>

            @if ($user->avatarUrl())
                <div class="simpul-avatar-menu-divider" role="separator"></div>
                <button type="button" class="simpul-avatar-menu-item is-danger" role="menuitem" id="simpulAvatarDeleteOption">
                    <iconify-icon icon="lucide:trash-2" width="16" height="16" aria-hidden="true"></iconify-icon>
                    <span>Hapus Foto Profil</span>
                </button>
            @endif
        </div>
    </div>

    <div class="simpul-avatar-meta">
        <div class="simpul-avatar-meta-title">{{ $roleLabel ?? 'Foto Profil' }}</div>
        <div class="simpul-avatar-meta-hint">
            Klik ikon pensil untuk mengunggah foto baru (tersedia atur posisi &amp; zoom in/zoom out sebelum disimpan) atau menghapus foto profil. Format JPG, PNG, atau WEBP (maks. 4 MB).
        </div>
        <div class="simpul-avatar-error-msg" id="simpulAvatarClientError" hidden></div>
    </div>

    {{-- Form khusus unggah/crop foto profil --}}
    <form
        action="{{ $uploadRoute }}"
        method="POST"
        enctype="multipart/form-data"
        id="simpulAvatarUploadForm"
        class="simpul-avatar-sr-only"
    >
        @csrf
        <input
            type="file"
            id="simpulAvatarFileInput"
            name="avatar"
            accept="image/jpeg,image/png,image/webp"
        >
    </form>

    {{-- Form khusus hapus foto profil --}}
    @if ($user->avatar_path)
        <form
            action="{{ $deleteRoute }}"
            method="POST"
            id="simpulAvatarDeleteForm"
            class="simpul-avatar-sr-only"
        >
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>

{{-- Modal Crop & Zoom Foto Profil --}}
<div
    class="simpul-avatar-modal-backdrop"
    id="simpulAvatarCropModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="simpulAvatarCropTitle"
    hidden
>
    <div class="simpul-avatar-modal-card">
        <div class="simpul-avatar-modal-header">
            <div>
                <h2 class="simpul-avatar-modal-title" id="simpulAvatarCropTitle">Sesuaikan Foto Profil</h2>
                <p class="simpul-avatar-modal-subtitle">Geser foto untuk mengatur posisi dan atur zoom in / zoom out.</p>
            </div>
            <button type="button" class="simpul-avatar-close-btn" id="simpulCropCloseBtn" aria-label="Tutup editor foto">
                <iconify-icon icon="lucide:x" width="17" height="17" aria-hidden="true"></iconify-icon>
            </button>
        </div>

        <div class="simpul-crop-stage" id="simpulCropStage">
            <canvas class="simpul-crop-canvas" id="simpulCropCanvas" width="560" height="560"></canvas>
            <div class="simpul-crop-mask" aria-hidden="true">
                <div class="simpul-crop-circle"></div>
            </div>
        </div>

        <div class="simpul-zoom-controls">
            <button type="button" class="simpul-zoom-btn" id="simpulZoomOutBtn" aria-label="Zoom out" title="Zoom Out">
                <iconify-icon icon="lucide:zoom-out" width="16" height="16" aria-hidden="true"></iconify-icon>
            </button>
            <input
                type="range"
                id="simpulZoomSlider"
                class="simpul-zoom-slider"
                min="0.5"
                max="3"
                step="0.02"
                value="1"
                aria-label="Tingkat pembesaran foto"
            >
            <button type="button" class="simpul-zoom-btn" id="simpulZoomInBtn" aria-label="Zoom in" title="Zoom In">
                <iconify-icon icon="lucide:zoom-in" width="16" height="16" aria-hidden="true"></iconify-icon>
            </button>
            <span class="simpul-zoom-badge" id="simpulZoomValueLabel">100%</span>
        </div>

        <div class="simpul-avatar-modal-footer">
            <button type="button" class="simpul-avatar-btn simpul-avatar-btn-outline" id="simpulCropResetBtn">
                Atur Ulang
            </button>
            <div class="simpul-avatar-footer-actions">
                <button type="button" class="simpul-avatar-btn simpul-avatar-btn-outline" id="simpulCropCancelBtn">
                    Batal
                </button>
                <button type="button" class="simpul-avatar-btn simpul-avatar-btn-primary" id="simpulCropApplyBtn">
                    Simpan Foto
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Edit / Hapus Foto Profil --}}
<div
    class="simpul-avatar-modal-backdrop"
    id="simpulAvatarConfirmModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="simpulAvatarConfirmTitle"
    aria-describedby="simpulAvatarConfirmDesc"
    hidden
>
    <div class="simpul-avatar-modal-card is-confirm">
        <div class="simpul-avatar-modal-header">
            <div>
                <h2 class="simpul-avatar-modal-title" id="simpulAvatarConfirmTitle">Konfirmasi Perubahan Foto</h2>
                <p class="simpul-avatar-modal-subtitle" id="simpulAvatarConfirmDesc">Pastikan tindakan Anda sudah benar.</p>
            </div>
            <button type="button" class="simpul-avatar-close-btn" id="simpulConfirmCloseBtn" aria-label="Tutup konfirmasi">
                <iconify-icon icon="lucide:x" width="17" height="17" aria-hidden="true"></iconify-icon>
            </button>
        </div>

        <div class="simpul-confirm-visual" id="simpulConfirmVisualBox"></div>

        <div class="simpul-avatar-modal-footer">
            <div class="simpul-avatar-footer-actions">
                <button type="button" class="simpul-avatar-btn simpul-avatar-btn-outline" id="simpulConfirmCancelBtn">
                    Batal
                </button>
                <button type="button" class="simpul-avatar-btn simpul-avatar-btn-primary" id="simpulConfirmSubmitBtn">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const editorRoot = document.querySelector('[data-simpul-avatar-editor]');
        if (!editorRoot) {
            return;
        }

        const pencilBtn = document.getElementById('simpulAvatarPencilBtn');
        const actionMenu = document.getElementById('simpulAvatarActionMenu');
        const uploadOption = document.getElementById('simpulAvatarUploadOption');
        const deleteOption = document.getElementById('simpulAvatarDeleteOption');
        const fileInput = document.getElementById('simpulAvatarFileInput');
        const uploadForm = document.getElementById('simpulAvatarUploadForm');
        const deleteForm = document.getElementById('simpulAvatarDeleteForm');
        const clientErrorEl = document.getElementById('simpulAvatarClientError');

        const cropModal = document.getElementById('simpulAvatarCropModal');
        const cropStage = document.getElementById('simpulCropStage');
        const cropCanvas = document.getElementById('simpulCropCanvas');
        const zoomSlider = document.getElementById('simpulZoomSlider');
        const zoomOutBtn = document.getElementById('simpulZoomOutBtn');
        const zoomInBtn = document.getElementById('simpulZoomInBtn');
        const zoomValueLabel = document.getElementById('simpulZoomValueLabel');
        const cropResetBtn = document.getElementById('simpulCropResetBtn');
        const cropCancelBtn = document.getElementById('simpulCropCancelBtn');
        const cropCloseBtn = document.getElementById('simpulCropCloseBtn');
        const cropApplyBtn = document.getElementById('simpulCropApplyBtn');

        const confirmModal = document.getElementById('simpulAvatarConfirmModal');
        const confirmTitle = document.getElementById('simpulAvatarConfirmTitle');
        const confirmDesc = document.getElementById('simpulAvatarConfirmDesc');
        const confirmVisualBox = document.getElementById('simpulConfirmVisualBox');
        const confirmCancelBtn = document.getElementById('simpulConfirmCancelBtn');
        const confirmCloseBtn = document.getElementById('simpulConfirmCloseBtn');
        const confirmSubmitBtn = document.getElementById('simpulAvatarConfirmSubmitBtn') || document.getElementById('simpulConfirmSubmitBtn');

        const ctx = cropCanvas ? cropCanvas.getContext('2d') : null;
        const CANVAS_SIZE = 560;
        const CIRCLE_DIAMETER = 472; // matches 236 / 280 * 560

        let activeImage = null;
        let baseScale = 1;
        let zoomLevel = 1;
        let offsetX = 0;
        let offsetY = 0;
        let isDragging = false;
        let dragStartX = 0;
        let dragStartY = 0;
        let dragOriginOffsetX = 0;
        let dragOriginOffsetY = 0;
        let pendingMode = null; // 'save' | 'delete'
        let pendingCroppedBlob = null;
        let pendingPreviewUrl = null;
        let reopenCropOnConfirmCancel = false;

        function showError(message) {
            if (!clientErrorEl) {
                return;
            }
            if (message) {
                clientErrorEl.textContent = message;
                clientErrorEl.hidden = false;
            } else {
                clientErrorEl.textContent = '';
                clientErrorEl.hidden = true;
            }
        }

        function closeMenu() {
            if (!actionMenu || !pencilBtn) {
                return;
            }
            actionMenu.hidden = true;
            pencilBtn.setAttribute('aria-expanded', 'false');
        }

        function toggleMenu() {
            if (!actionMenu || !pencilBtn) {
                return;
            }
            const willOpen = actionMenu.hidden;
            actionMenu.hidden = !willOpen;
            pencilBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }

        function clampOffsets() {
            if (!activeImage) {
                return;
            }
            const scale = baseScale * zoomLevel;
            const drawW = activeImage.naturalWidth * scale;
            const drawH = activeImage.naturalHeight * scale;

            const maxOffsetX = zoomLevel >= 1
                ? Math.max(0, (drawW - CIRCLE_DIAMETER) / 2)
                : Math.max(80, CIRCLE_DIAMETER * 0.38);
            const maxOffsetY = zoomLevel >= 1
                ? Math.max(0, (drawH - CIRCLE_DIAMETER) / 2)
                : Math.max(80, CIRCLE_DIAMETER * 0.38);

            offsetX = Math.max(-maxOffsetX, Math.min(maxOffsetX, offsetX));
            offsetY = Math.max(-maxOffsetY, Math.min(maxOffsetY, offsetY));
        }

        function renderCropCanvas() {
            if (!ctx || !activeImage) {
                return;
            }

            clampOffsets();

            ctx.fillStyle = '#f1f5f9';
            ctx.fillRect(0, 0, CANVAS_SIZE, CANVAS_SIZE);

            const scale = baseScale * zoomLevel;
            const drawW = activeImage.naturalWidth * scale;
            const drawH = activeImage.naturalHeight * scale;
            const drawX = (CANVAS_SIZE - drawW) / 2 + offsetX;
            const drawY = (CANVAS_SIZE - drawH) / 2 + offsetY;

            ctx.drawImage(activeImage, drawX, drawY, drawW, drawH);

            if (zoomValueLabel) {
                zoomValueLabel.textContent = Math.round(zoomLevel * 100) + '%';
            }
            if (zoomSlider) {
                zoomSlider.value = String(zoomLevel);
            }
        }

        function setZoom(nextZoom) {
            zoomLevel = Math.max(0.5, Math.min(3.0, Number(nextZoom) || 1));
            renderCropCanvas();
        }

        function openCropModalWithSource(src) {
            showError('');
            const img = new Image();
            if (!src.startsWith('data:')) {
                try {
                    const resolved = new URL(src, window.location.origin);
                    if (resolved.origin !== window.location.origin) {
                        img.crossOrigin = 'anonymous';
                    }
                } catch (e) {
                    // ignore invalid URL parsing
                }
            }

            img.onload = function () {
                activeImage = img;
                baseScale = Math.max(CIRCLE_DIAMETER / img.naturalWidth, CIRCLE_DIAMETER / img.naturalHeight);
                zoomLevel = 1;
                offsetX = 0;
                offsetY = 0;
                renderCropCanvas();

                if (cropModal) {
                    cropModal.hidden = false;
                }
            };

            img.onerror = function () {
                showError('Gagal memuat gambar yang dipilih. Pastikan file gambar valid.');
            };

            img.src = src;
        }

        function closeCropModal(clearInput) {
            if (cropModal) {
                cropModal.hidden = true;
            }
            if (clearInput && fileInput) {
                fileInput.value = '';
            }
        }

        function generateCroppedBlob(callback) {
            if (!activeImage) {
                callback(null);
                return;
            }

            const OUTPUT_SIZE = 512;
            const outCanvas = document.createElement('canvas');
            outCanvas.width = OUTPUT_SIZE;
            outCanvas.height = OUTPUT_SIZE;
            const outCtx = outCanvas.getContext('2d');

            outCtx.fillStyle = '#f8fafc';
            outCtx.fillRect(0, 0, OUTPUT_SIZE, OUTPUT_SIZE);

            const ratio = OUTPUT_SIZE / CIRCLE_DIAMETER;
            const scale = baseScale * zoomLevel * ratio;
            const drawW = activeImage.naturalWidth * scale;
            const drawH = activeImage.naturalHeight * scale;
            const drawX = (OUTPUT_SIZE - drawW) / 2 + offsetX * ratio;
            const drawY = (OUTPUT_SIZE - drawH) / 2 + offsetY * ratio;

            outCtx.drawImage(activeImage, drawX, drawY, drawW, drawH);

            outCanvas.toBlob(function (blob) {
                callback(blob);
            }, 'image/jpeg', 0.92);
        }

        function cleanupPreviewUrl() {
            if (pendingPreviewUrl) {
                URL.revokeObjectURL(pendingPreviewUrl);
                pendingPreviewUrl = null;
            }
        }

        function openConfirmSave(blob) {
            pendingMode = 'save';
            pendingCroppedBlob = blob;
            reopenCropOnConfirmCancel = true;

            cleanupPreviewUrl();
            pendingPreviewUrl = URL.createObjectURL(blob);

            confirmTitle.textContent = 'Konfirmasi Simpan Foto Profil';
            confirmDesc.textContent = 'Apakah Anda yakin ingin menyimpan dan menerapkan foto profil hasil penyesuaian ini?';

            confirmVisualBox.innerHTML = '';
            const thumb = document.createElement('img');
            thumb.src = pendingPreviewUrl;
            thumb.alt = 'Pratinjau foto profil';
            thumb.className = 'simpul-confirm-thumb';

            const textWrap = document.createElement('div');
            textWrap.innerHTML = '<strong style="font-size: 13px; color: #0f172a; display: block;">Pratinjau Foto Baru</strong><span style="font-size: 12px; color: #64748b;">Foto profil Anda di portal akan langsung diperbarui.</span>';

            confirmVisualBox.appendChild(thumb);
            confirmVisualBox.appendChild(textWrap);

            confirmSubmitBtn.textContent = 'Ya, Simpan Foto';
            confirmSubmitBtn.className = 'simpul-avatar-btn simpul-avatar-btn-primary';
            confirmCancelBtn.textContent = 'Kembali Edit';

            closeCropModal(false);
            confirmModal.hidden = false;
        }

        function openConfirmDelete() {
            pendingMode = 'delete';
            pendingCroppedBlob = null;
            reopenCropOnConfirmCancel = false;
            cleanupPreviewUrl();

            confirmTitle.textContent = 'Konfirmasi Hapus Foto Profil';
            confirmDesc.textContent = 'Foto profil Anda saat ini akan dihapus dan digantikan dengan inisial nama.';

            confirmVisualBox.innerHTML = '<div class="simpul-confirm-icon-badge is-danger" aria-hidden="true"><iconify-icon icon="lucide:trash-2" width="22" height="22"></iconify-icon></div><div><strong style="font-size: 13px; color: #0f172a; display: block;">Hapus Foto Saat Ini?</strong><span style="font-size: 12px; color: #64748b;">Anda tetap dapat mengunggah foto baru kapan saja.</span></div>';

            confirmSubmitBtn.textContent = 'Ya, Hapus Foto';
            confirmSubmitBtn.className = 'simpul-avatar-btn simpul-avatar-btn-danger';
            confirmCancelBtn.textContent = 'Batal';

            confirmModal.hidden = false;
        }

        function closeConfirmModal(restoreCrop) {
            if (confirmModal) {
                confirmModal.hidden = true;
            }
            cleanupPreviewUrl();

            if (restoreCrop && reopenCropOnConfirmCancel && cropModal) {
                cropModal.hidden = false;
            } else if (!restoreCrop) {
                pendingMode = null;
                pendingCroppedBlob = null;
                reopenCropOnConfirmCancel = false;
            }
        }

        if (pencilBtn) {
            pencilBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                toggleMenu();
            });
        }

        if (uploadOption && fileInput) {
            uploadOption.addEventListener('click', function () {
                closeMenu();
                fileInput.value = '';
                fileInput.click();
            });
        }

        if (deleteOption) {
            deleteOption.addEventListener('click', function () {
                closeMenu();
                openConfirmDelete();
            });
        }

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) {
                    return;
                }

                const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    showError('Format file harus JPG, PNG, atau WEBP.');
                    this.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    if (event.target && typeof event.target.result === 'string') {
                        openCropModalWithSource(event.target.result);
                    }
                };
                reader.readAsDataURL(file);
            });
        }

        if (cropStage) {
            cropStage.addEventListener('pointerdown', function (e) {
                if (!activeImage) {
                    return;
                }
                isDragging = true;
                dragStartX = e.clientX;
                dragStartY = e.clientY;
                dragOriginOffsetX = offsetX;
                dragOriginOffsetY = offsetY;
                cropStage.classList.add('is-dragging');
                cropStage.setPointerCapture(e.pointerId);
            });

            cropStage.addEventListener('pointermove', function (e) {
                if (!isDragging || !activeImage) {
                    return;
                }
                const rect = cropStage.getBoundingClientRect();
                const displayToCanvas = CANVAS_SIZE / Math.max(1, rect.width);
                offsetX = dragOriginOffsetX + (e.clientX - dragStartX) * displayToCanvas;
                offsetY = dragOriginOffsetY + (e.clientY - dragStartY) * displayToCanvas;
                renderCropCanvas();
            });

            const stopDragging = function () {
                isDragging = false;
                cropStage.classList.remove('is-dragging');
            };

            cropStage.addEventListener('pointerup', stopDragging);
            cropStage.addEventListener('pointercancel', stopDragging);

            cropStage.addEventListener('wheel', function (e) {
                e.preventDefault();
                const delta = e.deltaY < 0 ? 0.1 : -0.1;
                setZoom(zoomLevel + delta);
            }, { passive: false });
        }

        if (zoomSlider) {
            zoomSlider.addEventListener('input', function () {
                setZoom(this.value);
            });
        }

        if (zoomOutBtn) {
            zoomOutBtn.addEventListener('click', function () {
                setZoom(zoomLevel - 0.15);
            });
        }

        if (zoomInBtn) {
            zoomInBtn.addEventListener('click', function () {
                setZoom(zoomLevel + 0.15);
            });
        }

        if (cropResetBtn) {
            cropResetBtn.addEventListener('click', function () {
                zoomLevel = 1;
                offsetX = 0;
                offsetY = 0;
                renderCropCanvas();
            });
        }

        if (cropCancelBtn) {
            cropCancelBtn.addEventListener('click', function () {
                closeCropModal(true);
            });
        }

        if (cropCloseBtn) {
            cropCloseBtn.addEventListener('click', function () {
                closeCropModal(true);
            });
        }

        if (cropApplyBtn) {
            cropApplyBtn.addEventListener('click', function () {
                generateCroppedBlob(function (blob) {
                    if (!blob) {
                        showError('Gagal memproses hasil potongan foto.');
                        closeCropModal(true);
                        return;
                    }
                    openConfirmSave(blob);
                });
            });
        }

        if (confirmCancelBtn) {
            confirmCancelBtn.addEventListener('click', function () {
                closeConfirmModal(true);
            });
        }

        if (confirmCloseBtn) {
            confirmCloseBtn.addEventListener('click', function () {
                closeConfirmModal(true);
            });
        }

        if (confirmSubmitBtn) {
            confirmSubmitBtn.addEventListener('click', function () {
                if (pendingMode === 'save' && uploadForm && fileInput) {
                    if (pendingCroppedBlob && typeof DataTransfer !== 'undefined') {
                        const dt = new DataTransfer();
                        dt.items.add(new File([pendingCroppedBlob], 'avatar.jpg', { type: 'image/jpeg' }));
                        fileInput.files = dt.files;
                    }
                    confirmSubmitBtn.disabled = true;
                    uploadForm.submit();
                    return;
                }

                if (pendingMode === 'delete' && deleteForm) {
                    confirmSubmitBtn.disabled = true;
                    deleteForm.submit();
                }
            });
        }

        document.addEventListener('click', function (e) {
            if (actionMenu && !actionMenu.hidden && !editorRoot.contains(e.target)) {
                closeMenu();
            }
        });

        if (cropModal) {
            cropModal.addEventListener('click', function (e) {
                if (e.target === cropModal) {
                    closeCropModal(true);
                }
            });
        }

        if (confirmModal) {
            confirmModal.addEventListener('click', function (e) {
                if (e.target === confirmModal) {
                    closeConfirmModal(true);
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') {
                return;
            }
            if (confirmModal && !confirmModal.hidden) {
                closeConfirmModal(true);
                return;
            }
            if (cropModal && !cropModal.hidden) {
                closeCropModal(true);
                return;
            }
            if (actionMenu && !actionMenu.hidden) {
                closeMenu();
            }
        });
    });
</script>
@endpush
@endonce
