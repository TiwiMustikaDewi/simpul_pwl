<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Admin') | SIMPUL</title>
    <link rel="icon" type="image/png" href="{{ asset('images/simpul-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/simpul-admin.css') }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>

    <style>
        iconify-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            vertical-align: -0.15em;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        }

        body {
            -webkit-font-smoothing: antialiased;
        }
    </style>
    @stack('styles')
</head>
<body>

@php
    $unreadNotifCount = auth()->user()->notifications()->where('is_read', false)->count();
    $menu = [
        ['Dashboard',              'lucide:house', 'admin.dashboard', 'admin.dashboard'],
        ['Data Mahasiswa & Dosen', 'icon-park-outline:doc-search-two', 'admin.pengguna.index', 'admin.pengguna.*'],
        ['Data Perusahaan',        'uix-sharp:company-group', 'admin.companies.index', 'admin.companies.*'],
        ['Verifikasi Pengajuan',   'carbon:receipt-verification', 'admin.applications.index', 'admin.applications.*'],
        ['Kelompok & Pembimbing',  'uix-sharp:users-three', 'admin.groups.index', 'admin.groups.*'],
        ['Monitoring KP',          'tabler:heart-rate-monitor', 'admin.monitoring.index', 'admin.monitoring.*'],
        ['Sidang KP',              'lucide:calendar-clock', 'admin.sidang.index', 'admin.sidang.*'],
        ['Validasi Pengalaman',    'tabler:list-check', 'admin.experiences.index', 'admin.experiences.*'],
        ['Profil Admin',           'lucide:user', 'admin.profile.index', 'admin.profile.*'],
    ];
@endphp

<div class="app">

    <!-- HEADER -->
    <header class="topbar">
        <div class="topbar-brand">
            <button
                type="button"
                class="admin-sidebar-toggle"
                id="adminSidebarToggle"
                aria-label="Buka Menu Navigasi"
                aria-controls="adminSidebar"
                aria-expanded="false"
            >
                <iconify-icon icon="lucide:menu" width="22" height="22" aria-hidden="true"></iconify-icon>
            </button>
            <a href="{{ route('admin.dashboard') }}" class="brand">
                <div class="brand-icon"><img src="{{ asset('images/simpul-logo.png') }}" alt="Logo SIMPUL"></div>
                <div>
                    <div class="brand-name">SIMPUL</div>
                    <div class="brand-subtitle">Portal Admin · Universitas Lampung</div>
                </div>
            </a>
        </div>

        <div class="header-actions">
            <a
                href="{{ route('admin.notifications.index') }}"
                class="header-icon admin-notification-btn{{ request()->routeIs('admin.notifications.*') ? ' is-active' : '' }}"
                title="Pusat Notifikasi"
                aria-label="Pusat Notifikasi"
                data-unread-notification-link
                data-unread-notifications-url="{{ route('notifications.unread-count') }}"
                data-timeout-ms="{{ config('session.lifetime') * 60 * 1000 }}"
            >
                <iconify-icon icon="lucide:bell" width="20" height="20" aria-hidden="true"></iconify-icon>
                <span
                    class="admin-notification-count"
                    data-unread-notification-count
                    data-max-count="9"
                    aria-live="polite"
                    @if ($unreadNotifCount === 0) hidden @endif
                >{{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}</span>
            </a>

            <a href="{{ route('admin.profile.index') }}" class="header-profile" title="Buka Profil Admin" style="text-decoration: none; color: inherit;">
                <div class="header-avatar">@if (auth()->user()->avatarUrl())<img src="{{ auth()->user()->avatarUrl() }}" alt="Foto profil {{ auth()->user()->name }}">@else{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}@endif</div>
                <div class="header-profile-text">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>Admin Jurusan</span>
                </div>
            </a>
        </div>
    </header>

    <div class="layout">

        <!-- SIDEBAR -->
        <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>
        <aside class="sidebar" id="adminSidebar" aria-label="Navigasi admin">
            <div class="sidebar-mobile-header">
                <div class="sidebar-mobile-brand">
                    <div class="brand-icon"><img src="{{ asset('images/simpul-logo.png') }}" alt="Logo SIMPUL"></div>
                    <div>
                        <div class="brand-name">SIMPUL</div>
                        <div class="brand-subtitle">Portal Admin</div>
                    </div>
                </div>
                <button type="button" class="sidebar-close-btn" id="adminSidebarClose" aria-label="Tutup Menu Navigasi">
                    <iconify-icon icon="lucide:x" width="20" height="20" aria-hidden="true"></iconify-icon>
                </button>
            </div>
            <div class="nav-label">MENU UTAMA</div>

            @foreach ($menu as [$label, $icon, $routeName, $pattern])
                <a
                    href="{{ route($routeName) }}"
                    class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}"
                >
                    <span class="nav-icon">
                        @if (str_contains($icon, ':'))
                            <iconify-icon icon="{{ $icon }}" width="18" height="18" aria-hidden="true"></iconify-icon>
                        @else
                            {{ $icon }}
                        @endif
                    </span>
                    {{ $label }}
                </a>
            @endforeach

            <div class="sidebar-footer">
                <form
                    action="{{ route('logout') }}"
                    method="POST"
                    class="sidebar-logout-form"
                    id="logoutTriggerForm"
                >
                    @csrf
                    <button type="submit" class="sidebar-logout-btn">
                        <iconify-icon icon="lucide:log-out" width="18" height="18" aria-hidden="true"></iconify-icon>
                        Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="content">
            @yield('content')
        </main>
    </div>
</div>

<div
    class="simpul-popup-backdrop"
    id="adminLogoutModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="adminLogoutModalTitle"
    aria-describedby="adminLogoutModalDesc"
    aria-hidden="true"
>
    <div class="simpul-popup-card" data-tone="danger">
        <div class="simpul-popup-header">
            <div class="simpul-popup-icon" aria-hidden="true">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </div>

            <div class="simpul-popup-heading">
                <h2 class="simpul-popup-title" id="adminLogoutModalTitle">Konfirmasi Keluar Akun</h2>
                <p class="simpul-popup-subtitle">Tindakan ini mengakhiri sesi aktif Anda</p>
            </div>

            <button
                type="button"
                class="simpul-popup-close-x"
                id="closeAdminLogoutX"
                aria-label="Tutup konfirmasi keluar"
            >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="simpul-popup-body">
            <p class="simpul-popup-desc" id="adminLogoutModalDesc">
                Apakah Anda yakin ingin keluar dari sistem SIMPUL? Anda harus login kembali untuk mengakses portal admin.
            </p>
        </div>

        <div class="simpul-popup-footer">
            <span class="simpul-popup-hint">
                <kbd class="simpul-popup-kbd">Esc</kbd>
                untuk batal
            </span>

            <div class="simpul-popup-actions is-split">
                <button type="button" class="simpul-popup-btn simpul-popup-btn-cancel" id="cancelAdminLogout">
                    Batal
                </button>
                <form action="{{ route('logout') }}" method="POST" class="admin-logout-confirm-form">
                    @csrf
                    <button type="submit" class="simpul-popup-btn simpul-popup-btn-danger">
                        Ya, Keluar Akun
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const adminSidebar = document.getElementById('adminSidebar');
        const adminSidebarToggle = document.getElementById('adminSidebarToggle');
        const adminSidebarClose = document.getElementById('adminSidebarClose');
        const adminSidebarBackdrop = document.getElementById('adminSidebarBackdrop');

        function closeAdminSidebar() {
            if (!adminSidebar || !adminSidebarToggle) {
                return;
            }

            adminSidebar.classList.remove('is-open');
            adminSidebarBackdrop.classList.remove('is-active');
            document.body.classList.remove('admin-sidebar-open');
            adminSidebarToggle.setAttribute('aria-expanded', 'false');
            adminSidebarToggle.setAttribute('aria-label', 'Buka Menu Navigasi');
            adminSidebarToggle.focus();
        }

        if (adminSidebar && adminSidebarToggle && adminSidebarClose && adminSidebarBackdrop) {
            adminSidebarToggle.addEventListener('click', function () {
                const isOpen = adminSidebar.classList.toggle('is-open');

                adminSidebarBackdrop.classList.toggle('is-active', isOpen);
                document.body.classList.toggle('admin-sidebar-open', isOpen);
                adminSidebarToggle.setAttribute('aria-expanded', String(isOpen));
                adminSidebarToggle.setAttribute('aria-label', isOpen ? 'Tutup Menu Navigasi' : 'Buka Menu Navigasi');
            });

            adminSidebarClose.addEventListener('click', closeAdminSidebar);
            adminSidebarBackdrop.addEventListener('click', closeAdminSidebar);

            adminSidebar.querySelectorAll('.nav-link').forEach(function (link) {
                link.addEventListener('click', closeAdminSidebar);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && adminSidebar.classList.contains('is-open')) {
                    closeAdminSidebar();
                }
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth > 900 && adminSidebar.classList.contains('is-open')) {
                    closeAdminSidebar();
                }
            });
        }

        const serviceTrack = document.getElementById('adminServiceTrack');

        if (serviceTrack) {
            let isPointerDown = false;
            let hasDragged = false;
            let startX = 0;
            let startScrollLeft = 0;

            serviceTrack.addEventListener('dragstart', function (event) {
                event.preventDefault();
            });

            serviceTrack.addEventListener('mousedown', function (event) {
                if (event.button !== 0) {
                    return;
                }

                isPointerDown = true;
                hasDragged = false;
                startX = event.pageX;
                startScrollLeft = serviceTrack.scrollLeft;
                serviceTrack.style.scrollBehavior = 'auto';
                serviceTrack.style.scrollSnapType = 'none';
            });

            window.addEventListener('mousemove', function (event) {
                if (!isPointerDown) {
                    return;
                }

                const deltaX = event.pageX - startX;

                if (Math.abs(deltaX) > 6) {
                    hasDragged = true;
                }

                if (hasDragged) {
                    serviceTrack.scrollLeft = startScrollLeft - deltaX;
                }
            });

            window.addEventListener('mouseup', function () {
                if (!isPointerDown) {
                    return;
                }

                isPointerDown = false;
                serviceTrack.style.scrollBehavior = '';
                serviceTrack.style.scrollSnapType = '';
            });

            serviceTrack.addEventListener('click', function (event) {
                if (hasDragged) {
                    event.preventDefault();
                    hasDragged = false;
                }
            });
        }

        const logoutTriggerForm = document.getElementById('logoutTriggerForm');
        const logoutModal = document.getElementById('adminLogoutModal');
        const closeLogoutXButton = document.getElementById('closeAdminLogoutX');
        const cancelLogoutButton = document.getElementById('cancelAdminLogout');
        let lastFocusedElement = null;

        if (!logoutTriggerForm || !logoutModal || !cancelLogoutButton) {
            return;
        }

        function openLogoutModal() {
            lastFocusedElement = document.activeElement;
            logoutModal.classList.remove('is-active');
            void logoutModal.offsetWidth;
            logoutModal.classList.add('is-active');
            logoutModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            setTimeout(function () {
                cancelLogoutButton.focus({ preventScroll: true });
            }, 40);
        }

        function closeLogoutModal() {
            logoutModal.classList.remove('is-active');
            logoutModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';

            if (lastFocusedElement instanceof HTMLElement) {
                lastFocusedElement.focus();
            }
        }

        logoutTriggerForm.addEventListener('submit', function (event) {
            event.preventDefault();
            openLogoutModal();
        });

        cancelLogoutButton.addEventListener('click', closeLogoutModal);

        if (closeLogoutXButton) {
            closeLogoutXButton.addEventListener('click', closeLogoutModal);
        }

        logoutModal.addEventListener('click', function (event) {
            if (event.target === logoutModal) {
                closeLogoutModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && logoutModal.classList.contains('is-active')) {
                closeLogoutModal();
            }
        });
    });
</script>

@include('partials.simpul-feedback-modal')
@include('partials.session-timeout')
<script src="{{ asset('js/unread-notifications.js') }}" defer></script>
@stack('scripts')
</body>
</html>