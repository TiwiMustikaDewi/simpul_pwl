<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Dosen') | SIMPUL</title>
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

        /* Transisi halus & elevasi kartu */
        .panel {
            transition: box-shadow .2s ease, border-color .2s ease;
        }
        .panel:hover {
            box-shadow: 0 8px 24px #173b670d;
        }

        /* Pill status */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .1px;
        }
        .status-pill::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }
        .status-pill.submitted::before { background: var(--blue); }
        .status-pill.in_progress::before { background: var(--blue); }
        .status-pill.scheduled::before { background: var(--green); }
        .status-pill.approved::before, .status-pill.completed::before { background: var(--green); }
        .status-pill.pending::before, .status-pill.revision::before { background: var(--yellow); }
        .status-pill.rejected::before { background: var(--red); }

        /* Quick Jump Pills */
        .quick-nav-pills {
            display: flex;
            align-items: center;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 6px;
            margin-bottom: 18px;
        }
        .quick-nav-pills a {
            padding: 8px 14px;
            border-radius: 20px;
            background: #fff;
            border: 1px solid var(--border);
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            transition: .2s;
            white-space: nowrap;
        }
        .quick-nav-pills a:hover {
            background: var(--blue-light);
            color: var(--blue);
            border-color: #bcd9fb;
        }

        /* Mini progress bar */
        .mini-progress-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 110px;
        }
        .mini-progress-bar {
            flex: 1;
            height: 6px;
            background: #e6f0fa;
            border-radius: 10px;
            overflow: hidden;
        }
        .mini-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--blue), #45a4ff);
            border-radius: inherit;
        }

        /* Kartu Unduhan Berkas */
        .doc-file-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            padding: 13px 16px;
            border-radius: 12px;
            background: #f7fbff;
            border: 1px solid #d8e8fc;
            margin: 12px 0;
            transition: .2s;
        }
        .doc-file-card:hover {
            background: #edf5ff;
            border-color: #bad8fb;
        }
        .doc-file-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1 1 220px;
        }
        .doc-file-meta > div:last-child {
            min-width: 0;
        }
        .doc-file-meta strong {
            overflow-wrap: anywhere;
        }
        .doc-file-icon {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: #ffebe9;
            color: #dc3545;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 800;
        }

        /* Rubrik & Catatan Nilai Sidang */
        .rubric-box {
            padding: 14px 16px;
            border-radius: 12px;
            background: linear-gradient(135deg, #f9fcff 0%, #edf5ff 100%);
            border: 1px solid #d2e4fc;
            margin-bottom: 16px;
        }
        .rubric-compact {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 12px 16px;
        }
        .rubric-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .rubric-head-title {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--blue-dark);
            font-size: 13px;
            font-weight: 700;
        }
        .rubric-aspects {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            font-size: 11.5px;
            color: #475569;
        }
        .rubric-aspect-chip {
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid #dbeafe;
            color: #334155;
            font-weight: 500;
        }
        .rubric-grades {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .rubric-grade-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 8px;
            background: #ffffff;
            border: 1px solid #dbeafe;
            font-size: 12px;
            color: #334155;
        }
        .rubric-grade-chip strong {
            color: var(--blue-dark);
            font-weight: 700;
        }
        .grade-ribbon-lg {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 58px;
            height: 58px;
            padding: 0 14px;
            border-radius: 14px;
            background: linear-gradient(135deg, #e2f8ef, #c8f2de);
            color: #127952;
            font-size: 24px;
            font-weight: 800;
            border: 1px solid #b7ecd3;
            box-shadow: 0 4px 12px rgba(24, 168, 117, 0.12);
            flex-shrink: 0;
        }

        /* Card timeline */
        .timeline-card {
            position: relative;
            border-left: 3px solid #cbdff7;
            padding-left: 18px;
            transition: .2s;
        }
        .timeline-card:hover {
            border-left-color: var(--blue);
            box-shadow: 0 6px 18px #173b6708;
        }

        /* Header Dosen Profil */
        .dosen-header-profile {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
            text-decoration: none;
        }
        .dosen-header-profile:hover .dosen-account-name {
            color: var(--blue);
        }
        .dosen-account-name {
            display: block;
            max-width: 180px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #0f172a;
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.35;
        }
        .dosen-account-role {
            display: block;
            margin-top: 1px;
            color: var(--muted);
            font-size: 11.5px;
            line-height: 1.3;
        }
        .dosen-notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border: 2px solid #fff;
            border-radius: 10px;
            background: #ef4444;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            line-height: 14px;
            text-align: center;
        }

        /* Filter & Search Forms */
        .dosen-filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .dosen-filter-form .form-control {
            width: auto;
            min-width: 190px;
            flex: 1 1 190px;
        }
        .count-chip {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 20px;
            background: rgba(255, 255, 255, .24);
            font-size: 11.5px;
            font-weight: 700;
        }

        /* Welcome banner heading fix */
        .welcome-banner h2 {
            max-width: none;
            font-size: clamp(20px, 2.2vw, 26px);
            word-break: break-word;
        }
        .content:has(.dashboard-grid) .welcome-banner h2 {
            font-size: clamp(20px, 2.2vw, 26px);
        }

        @media (max-width: 768px) {
            .dosen-filter-form {
                width: 100%;
            }
            .dosen-filter-form .form-control {
                min-width: 0;
                flex: 1 1 100%;
            }
            .workflow-table thead {
                display: none;
            }
            .workflow-table,
            .workflow-table tbody,
            .workflow-table tr,
            .workflow-table td {
                display: block;
                width: 100%;
            }
            .workflow-table tr {
                padding: 12px 0;
                border-bottom: 1px solid var(--border);
            }
            .workflow-table td {
                display: grid;
                grid-template-columns: minmax(110px, 36%) minmax(0, 1fr);
                gap: 10px;
                padding: 6px 0;
                border: 0;
                overflow-wrap: anywhere;
            }
            .workflow-table td::before {
                content: attr(data-label);
                color: #475569;
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
            }
            .workflow-table .table-empty {
                display: block;
            }
            .workflow-card-heading {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 600px) {
            .dosen-header-profile .dosen-profile-text {
                display: none;
            }
            .stat-grid {
                grid-template-columns: 1fr;
            }
            .content:has(.dashboard-grid) .stat-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

@php
    $menu = [
        ['Dashboard',              'dashboard', 'dosen.dashboard', 'dosen.dashboard'],
        ['Mahasiswa Bimbingan',    'users',     'dosen.students.index', 'dosen.students.*'],
        ['Pemeriksaan Logbook',    'logbook',   'dosen.logs.index', 'dosen.logs.*'],
        ['Laporan Akhir KP',       'reports',   'dosen.reports.index', 'dosen.reports.*'],
        ['Sidang & Penilaian',     'sidang',    'dosen.sidang.index', 'dosen.sidang.*'],
        ['Profil Dosen',           'profile',   'dosen.profile.index', 'dosen.profile.*'],
    ];
    $unreadNotificationCount = auth()->user()->notifications()->where('is_read', false)->count();

    // Hitung inisial nama dosen untuk avatar profesional
    $cleanedName = preg_replace('/^(Dr\.|Prof\.|Ir\.|Drs\.|H\.|Hj\.|Ing\.)\s+/i', '', auth()->user()->name);
    $nameParts = array_values(array_filter(explode(' ', trim($cleanedName))));
    $initials = '';
    if (count($nameParts) >= 2) {
        $initials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1));
    } elseif (count($nameParts) === 1) {
        $initials = strtoupper(substr($nameParts[0], 0, 2));
    } else {
        $initials = 'DP';
    }
@endphp

<div class="app">

    <!-- HEADER -->
    <header class="topbar">
        <div class="topbar-brand">
            <button
                type="button"
                class="admin-sidebar-toggle"
                id="dosenSidebarToggle"
                aria-label="Buka Menu Navigasi"
                aria-controls="dosenSidebar"
                aria-expanded="false"
            >
                <iconify-icon icon="lucide:menu" width="22" height="22" aria-hidden="true"></iconify-icon>
            </button>
            <a href="{{ route('dosen.dashboard') }}" class="brand">
                <div class="brand-icon"><img src="{{ asset('images/simpul-logo.png') }}" alt="Logo SIMPUL"></div>
                <div>
                    <div class="brand-name">SIMPUL</div>
                    <div class="brand-subtitle">Portal Dosen · Universitas Lampung</div>
                </div>
            </a>
        </div>

        <div class="header-actions">
            <a
                href="{{ route('dosen.notifications.index') }}"
                class="header-icon{{ request()->routeIs('dosen.notifications.*') ? ' is-active' : '' }}"
                title="Pusat Notifikasi"
                aria-label="Pusat Notifikasi"
                data-unread-notification-link
                data-unread-notifications-url="{{ route('notifications.unread-count') }}"
                data-timeout-ms="{{ config('session.lifetime') * 60 * 1000 }}"
            >
                <iconify-icon icon="lucide:bell" width="20" height="20" aria-hidden="true"></iconify-icon>
                <span
                    class="dosen-notification-badge"
                    data-unread-notification-count
                    data-max-count="99"
                    aria-live="polite"
                    @if ($unreadNotificationCount === 0) hidden @endif
                >{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
            </a>

            <a href="{{ route('dosen.profile.index') }}" class="dosen-header-profile" title="Buka profil dosen">
                <div class="header-avatar">
                    @if (auth()->user()->avatarUrl())
                        <img src="{{ auth()->user()->avatarUrl() }}" alt="Foto profil {{ auth()->user()->name }}">
                    @else
                        {{ $initials }}
                    @endif
                </div>
                <div class="dosen-profile-text">
                    <span class="dosen-account-name">{{ auth()->user()->name }}</span>
                    <span class="dosen-account-role">Dosen Pembimbing</span>
                </div>
            </a>
        </div>
    </header>

    <div class="layout">

        <!-- SIDEBAR -->
        <div class="admin-sidebar-backdrop" id="dosenSidebarBackdrop"></div>
        <aside class="sidebar" id="dosenSidebar" aria-label="Navigasi dosen">
            <div class="sidebar-mobile-header">
                <div class="sidebar-mobile-brand">
                    <div class="brand-icon"><img src="{{ asset('images/simpul-logo.png') }}" alt="Logo SIMPUL"></div>
                    <div>
                        <div class="brand-name">SIMPUL</div>
                        <div class="brand-subtitle">Portal Dosen</div>
                    </div>
                </div>
                <button type="button" class="sidebar-close-btn" id="dosenSidebarClose" aria-label="Tutup Menu Navigasi">
                    <iconify-icon icon="lucide:x" width="20" height="20" aria-hidden="true"></iconify-icon>
                </button>
            </div>

            <div class="nav-label">MENU PEMBIMBING</div>

            @foreach ($menu as [$label, $iconKey, $routeName, $pattern])
                <a
                    href="{{ route($routeName) }}"
                    class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}"
                >
                    <span class="nav-icon">
                        @if ($iconKey === 'dashboard')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                        @elseif ($iconKey === 'users')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        @elseif ($iconKey === 'logbook')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 11l3 3L22 4"></path>
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                            </svg>
                        @elseif ($iconKey === 'reports')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10 9 9 9 8 9"></polyline>
                            </svg>
                        @elseif ($iconKey === 'sidang')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                            </svg>
                        @elseif ($iconKey === 'profile')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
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
                    data-simpul-confirm="Apakah Anda yakin ingin keluar dari sistem SIMPUL? Anda harus login kembali untuk mengakses portal dosen."
                    data-simpul-confirm-title="Konfirmasi Keluar Akun"
                    data-simpul-confirm-label="Ya, Keluar Akun"
                    data-simpul-confirm-badge="Sesi Akun"
                    data-simpul-confirm-tone="danger"
                    data-simpul-confirm-icon="logout"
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

@include('partials.simpul-feedback-modal')
@include('partials.session-timeout')
<script src="{{ asset('js/unread-notifications.js') }}" defer></script>
@stack('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dosenSidebar = document.getElementById('dosenSidebar');
        const dosenSidebarToggle = document.getElementById('dosenSidebarToggle');
        const dosenSidebarClose = document.getElementById('dosenSidebarClose');
        const dosenSidebarBackdrop = document.getElementById('dosenSidebarBackdrop');

        function closeDosenSidebar() {
            if (!dosenSidebar || !dosenSidebarToggle) {
                return;
            }

            dosenSidebar.classList.remove('is-open');
            dosenSidebarBackdrop.classList.remove('is-active');
            document.body.classList.remove('admin-sidebar-open');
            dosenSidebarToggle.setAttribute('aria-expanded', 'false');
            dosenSidebarToggle.setAttribute('aria-label', 'Buka Menu Navigasi');
            dosenSidebarToggle.focus();
        }

        if (dosenSidebar && dosenSidebarToggle && dosenSidebarClose && dosenSidebarBackdrop) {
            dosenSidebarToggle.addEventListener('click', function () {
                const isOpen = dosenSidebar.classList.toggle('is-open');

                dosenSidebarBackdrop.classList.toggle('is-active', isOpen);
                document.body.classList.toggle('admin-sidebar-open', isOpen);
                dosenSidebarToggle.setAttribute('aria-expanded', String(isOpen));
                dosenSidebarToggle.setAttribute('aria-label', isOpen ? 'Tutup Menu Navigasi' : 'Buka Menu Navigasi');
            });

            dosenSidebarClose.addEventListener('click', closeDosenSidebar);
            dosenSidebarBackdrop.addEventListener('click', closeDosenSidebar);

            dosenSidebar.querySelectorAll('.nav-link').forEach(function (link) {
                link.addEventListener('click', closeDosenSidebar);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && dosenSidebar.classList.contains('is-open')) {
                    closeDosenSidebar();
                }
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth > 900 && dosenSidebar.classList.contains('is-open')) {
                    closeDosenSidebar();
                }
            });
        }
    });
</script>
</body>
</html>
