<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title') - Kukche LMS</title>

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/support-chat.css') }}">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8f9fa;
            color: #222;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* =========================
           LMS LAYOUT
        ========================= */

        .lms-layout {
            display: flex;
            min-height: 100vh;
        }

        /* =========================
           SIDEBAR
        ========================= */

        .lms-sidebar {
            width: 250px;
            height: 100vh;
            position: sticky;
            top: 0;
            flex-shrink: 0;
            background: #ffffff;
            border-right: 1px solid #e5e5e5;
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            padding: 25px 20px;
            font-size: 17px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-brand i {
            font-size: 24px;
        }

        .sidebar-menu {
            flex: 1;
            overflow-y: auto;
            padding: 15px 18px;
        }

        .menu-title {
            font-size: 13px;
            color: #555;
            margin: 18px 0 8px;
            font-weight: 500;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            margin-bottom: 3px;
            font-size: 14px;
            border-radius: 5px;
            transition: background 0.2s;
        }

        .menu-link i {
            font-size: 18px;
            width: 22px;
            text-align: center;
        }

        a.menu-link:hover {
            background: #f0f0f0;
        }

        .menu-link.active {
            background: #e9ecef;
            font-weight: 600;
        }

        .menu-link.disabled {
            cursor: default;
            color: #666;
        }

        .submenu {
            padding-left: 15px;
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid #eeeeee;
            text-align: center;
        }

        .sidebar-role {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .sidebar-user {
            font-size: 13px;
            color: #666;
            margin-bottom: 12px;
        }

        .logout-button {
            width: 100%;
            padding: 10px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
        }

        .logout-button:hover {
            background: #f1f1f1;
        }

        /* =========================
           MAIN CONTENT
        ========================= */

        .lms-main {
            flex: 1;
            min-width: 0;
        }

        .lms-header {
            background: #fff;
            padding: 20px 25px;
            border-bottom: 1px solid #e5e5e5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .lms-content {
            padding: 25px;
        }

        .card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .modules {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
        }

        .modules .card {
            margin-bottom: 0;
        }

        .card a:not(.btn) {
            color: #2563eb;
        }

        .card .btn-primary {
            color: #ffffff;
        }

        .status {
            color: #777;
            font-size: 13px;
        }

        .alert-success {
            background: #e8f5e9;
            border: 1px solid #a5d6a7;
            color: #166534;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        /* =========================
           MOBILE SIDEBAR
        ========================= */

        .sidebar-toggle {
            display: none;
            background: transparent;
            border: 0;
            font-size: 24px;
            cursor: pointer;
        }

        .sidebar-overlay {
            display: none;
        }

        @media (max-width: 768px) {

            .lms-sidebar {
                position: fixed;
                top: 0;
                left: -250px;
                z-index: 1000;
                transition: left 0.25s ease;
            }

            .lms-sidebar.show {
                left: 0;
            }

            .sidebar-toggle {
                display: block;
            }

            .sidebar-overlay.show {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.4);
                z-index: 999;
            }

            .lms-header {
                padding: 15px;
            }

            .lms-content {
                padding: 15px;
            }

        }

        /* ==========================
   LMS HEADER PROFILE & NOTIF
========================== */

        .lms-header {
            position: sticky;
            top: 0;
            z-index: 100;

            min-height: 76px;
            background: #ffffff;
            padding: 15px 25px;
            border-bottom: 1px solid #e5e7eb;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;

            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .lms-header-left {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 0;
        }

        .lms-page-title {
            font-size: 17px;
            font-weight: 600;
            color: #1f2937;
        }

        .lms-header-profile {
            position: relative;
            z-index: 200;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            margin-left: auto;
            min-width: 0;
        }

        .header-notif-btn {
            position: relative;
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 18px;
            cursor: pointer;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .header-notif-btn:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: #1e293b;
        }

        .header-notif-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #dc2626;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            line-height: 18px;
            text-align: center;
        }

        .header-profile-info {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
            min-width: 0;
        }

        .header-profile-name {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .header-profile-role {
            font-size: 12px;
            font-weight: 400;
            color: #64748b;
        }

        .header-profile-avatar {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            background: #e5e7eb;
            border: 1px solid #d1d5db;
            color: #64748b;
            overflow: hidden;
        }

        .header-profile-avatar i {
            font-size: 27px;
        }

        @media (max-width: 768px) {

            .lms-header {
                padding: 12px 15px;
            }

            .lms-page-title {
                font-size: 14px;
            }

            .header-notif-btn {
                width: 36px;
                height: 36px;
                font-size: 16px;
            }

            .header-profile-name {
                font-size: 12px;
                max-width: 110px;
            }

            .header-profile-role {
                font-size: 11px;
            }

            .header-profile-avatar {
                width: 38px;
                height: 38px;
            }

            .header-profile-avatar i {
                font-size: 23px;
            }

            .lms-header-profile {
                gap: 8px;
            }
        }

        /* ==========================
   PROFILE DROPDOWN
========================== */

        .profile-dropdown-toggle {
            display: flex;
            align-items: center;
            gap: 12px;
            background: transparent;
            border: none;
            padding: 5px;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .profile-dropdown-toggle:hover {
            background: #f1f5f9;
        }

        .profile-chevron {
            font-size: 12px;
            color: #64748b;
            transition: transform 0.2s ease;
        }

        .profile-dropdown-toggle[aria-expanded="true"] .profile-chevron {
            transform: rotate(180deg);
        }

        .profile-dropdown-menu {
            min-width: 220px;
            padding: 8px;
            margin-top: 10px !important;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }

        .profile-logout {
            padding: 10px 12px;
            font-size: 14px;
            border-radius: 8px;
            transition: background 0.2s ease;
        }

        .profile-logout:hover {
            background: #fee2e2;
            color: #dc2626;
        }

        @media (max-width: 768px) {
            .profile-dropdown-toggle {
                gap: 8px;
            }

            .profile-dropdown-menu {
                min-width: 200px;
            }
        }

        .notif-floating-popover {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 360px;
            max-width: calc(100vw - 24px);
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.14);
            z-index: 1050;
            overflow: hidden;
        }

        .notif-popover-header {
            padding: 12px 16px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #f8fafc;
        }

        .notif-popover-body {
            max-height: 340px;
            overflow-y: auto;
            padding: 8px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .notif-popover-item {
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #f1f5f9;
            background: #ffffff;
        }

        .notif-popover-item.is-unread {
            background: #eff6ff;
            border-color: #bfdbfe;
        }

        .lms-main {
            display: flex;
            flex-direction: column;
        }

        .lms-content {
            flex: 1;
        }

        .lms-footer {
            padding: 16px 20px;
            border-top: 1px solid #e5e7eb;
            background: #ffffff;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
        }
    </style>

    @stack('styles')

</head>

<body>

    @php

        $user = auth()->user();

        $role = $user->role;

        $roleName = match (strtolower((string) $role)) {
            'wrm' => 'WRM',
            'aa' => 'Staff',
            'pengajar' => 'Pengajar',
            'murid' => 'Murid',
            'princecpp' => 'PrinceCPP',
            'manager_marketing' => 'Manager Marketing',
            'marketing_so' => 'Marketing SO',
            'marketing_sc' => 'Marketing SC',
            'marketing_sosmed' => 'Marketing Sosmed',
            default => \Illuminate\Support\Str::headline((string) $role ?: 'User'),
        };

        $dashboardRoute = match ($role) {
            'wrm' => 'wrm.dashboard',
            'aa' => 'aa.dashboard',
            'pengajar' => 'pengajar.dashboard',
            'murid' => 'murid.dashboard',
            'princecpp' => 'princecpp.dashboard',
            default => 'dashboard',
        };

    @endphp

    <div class="lms-layout">

        {{-- =========================
             SIDEBAR
        ========================= --}}

        <aside class="lms-sidebar" id="lmsSidebar">

            <div class="sidebar-brand">

                <img src="{{ asset('images/header.png') }}" alt="Kukche Languages"
                    style="
        width: 170px !important;
        height: 50px !important;
        max-width: 100% !important;
        object-fit: contain !important;
        display: block;
    ">

            </div>


            <nav class="sidebar-menu">

                <a href="{{ route($dashboardRoute, [], false) }}"
                    class="menu-link {{ request()->routeIs($dashboardRoute) ? 'active' : '' }}">
                    <i class="bi bi-house-door"></i>
                    Dashboard
                </a>

                @if (in_array($role ?? (auth()->user()->role ?? ''), ['manager_marketing', 'marketing_so', 'marketing_sc', 'marketing_sosmed'], true))
                    <div class="menu-title">Marketing</div>
                    <div class="submenu">
                        <a href="{{ route('marketing.peserta-baru.create', [], false) }}"
                            class="menu-link {{ request()->routeIs('marketing.peserta-baru.*') ? 'active' : '' }}">
                            <i class="bi bi-person-plus"></i>
                            Daftar Peserta Baru
                        </a>
                    </div>

<<<<<<< HEAD
                    <div class="menu-title">Database Marketing</div>
                    <div class="submenu">
                        <a href="{{ route('marketing.database.index', ['category' => 'leads'], false) }}"
                            class="menu-link {{ request()->is('marketing/database/leads*') ? 'active' : '' }}">
                            <i class="bi bi-people"></i>
                            Leads Baru Semua Platform
                        </a>
                        <a href="{{ route('marketing.database.index', ['category' => 'closing'], false) }}"
                            class="menu-link {{ request()->is('marketing/database/closing*') ? 'active' : '' }}">
                            <i class="bi bi-graph-up-arrow"></i>
                            Closing &amp; Closing Rate
                        </a>
                        <a href="{{ route('marketing.database.index', ['category' => 'survey'], false) }}"
                            class="menu-link {{ request()->is('marketing/database/survey*') ? 'active' : '' }}">
                            <i class="bi bi-star"></i>
                            Survey After Sales
                        </a>
                        <a href="{{ route('marketing.database.index', ['category' => 'pendatang'], false) }}"
                            class="menu-link {{ request()->is('marketing/database/pendatang*') ? 'active' : '' }}">
                            <i class="bi bi-person-walking"></i>
                            Database Pendatang
                        </a>
                        <a href="{{ route('marketing.database.index', ['category' => 'corporate_trial'], false) }}"
                            class="menu-link {{ request()->is('marketing/database/corporate_trial*') ? 'active' : '' }}">
                            <i class="bi bi-building"></i>
                            Corporate &amp; Trial Class
                        </a>
                    </div>
=======
                    <div class="menu-title">Manajemen CPP</div>

                    <a href="{{ route('princecpp.stocks.index', [], false) }}"
                        class="menu-link {{ request()->routeIs('princecpp.stocks.*') ? 'active' : '' }}">
                        <i class="bi bi-box-seam"></i>
                        Stok Buku
                    </a>
                    <a href="{{ route('princecpp.activities.index', [], false) }}"
                        class="menu-link {{ request()->routeIs('princecpp.activities.*') ? 'active' : '' }}">

                        <i class="bi bi-clock-history"></i>
                        Riwayat Aktivitas

                    </a>
                    <a href="{{ route('princecpp.groups.index', [], false) }}"
                        class="menu-link {{ request()->routeIs('princecpp.groups.*') ? 'active' : '' }}">
                        <i class="bi bi-people"></i>
                        Kelola Grup
                    </a>
>>>>>>> 09ac0666063be08e61116aa5356560d598af40ff
                @else
                    <div class="menu-title">Pembelajaran</div>

                    <div class="submenu">

                        @if ($role === 'wrm')
                            <a href="{{ route('books.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('books.*', 'folders.*') ? 'active' : '' }}">
                                <i class="bi bi-bookshelf"></i>
                                List Buku
                            </a>
                        @endif

                        @if (in_array($role, ['aa', 'pengajar', 'murid'], true))
                            <a href="{{ route('learning.books.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('learning.books.*') ? 'active' : '' }}">
                                <i class="bi bi-book-half"></i>
                                Buku Pembelajaran
                            </a>
                        @endif

                        @if ($role === 'murid')
                            <a href="{{ route('homework.student.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('homework.student.*') ? 'active' : '' }}">
                                <i class="bi bi-journal-arrow-up"></i>
                                Tugas Saya
                            </a>
                        @elseif ($role === 'pengajar')
                            <a href="{{ route('homework.teacher.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('homework.teacher.*') ? 'active' : '' }}">
                                <i class="bi bi-clipboard-check"></i>
                                Pemeriksaan Tugas
                            </a>
                        @endif

                        @if (in_array($role, ['wrm', 'aa'], true))
                            <a href="{{ route('schedules.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}">
                                <i class="bi bi-calendar-week"></i>
                                Jadwal Mengajar
                            </a>
                        @endif

                        <a href="{{ route('grades.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('grades.*') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-line"></i>
                            Rekapitulasi Nilai
                        </a>

                        @if (in_array($role, ['wrm', 'aa', 'pengajar'], true))
                            <a href="{{ route('quizzes.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('quizzes.*', 'quiz-sessions.*') ? 'active' : '' }}">
                                <i class="bi bi-ui-checks-grid"></i>
                                Daftar Quiz
                            </a>
                        @elseif ($role === 'murid')
                            <a href="{{ route('murid.quizzes.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('murid.quizzes.*') ? 'active' : '' }}">
                                <i class="bi bi-ui-checks-grid"></i>
                                Daftar Quiz
                            </a>
                        @endif

                        <a href="{{ route('quiz-grades.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('quiz-grades.*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard-check"></i>
                            Nilai Quiz
                        </a>

                    </div>

                    <div class="menu-title">Games</div>

                    <div class="submenu">
                        <a href="{{ route('minigames.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('minigames.*') ? 'active' : '' }}">
                            <i class="bi bi-controller"></i>
                            Mini Games
                        </a>
                    </div>

                    @if (in_array($role, ['wrm', 'aa'], true))
                        <div class="menu-title">Manajemen Akses</div>

                        <div class="submenu">

                            <a href="{{ route('wrm.users.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('wrm.users.*') ? 'active' : '' }}">
                                <i class="bi bi-person-lock"></i>
                                Kelola Akses
                            </a>

                            <a href="{{ route('book-assignments.index', [], false) }}"
                                class="menu-link {{ request()->routeIs('book-assignments.*') ? 'active' : '' }}">
                                <i class="bi bi-bookmark-plus"></i>
                                Assign Buku
                            </a>

                            <a href="{{ route('access-assignments.students', [], false) }}"
                                class="menu-link {{ request()->routeIs('access-assignments.*') ? 'active' : '' }}">
                                <i class="bi bi-person-video3"></i>
                                Assign Pengajar
                            </a>

                        </div>
                    @endif

                @endif
                @if ($role === 'wrm')
                    <div class="menu-title">Master Data</div>

                    <div class="submenu">

                        <a href="{{ route('wrm.cpp-group-options.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('wrm.cpp-group-options.*') ? 'active' : '' }}">

                            <i class="bi bi-database"></i>
                            Master Data CPP

                        </a>

                    </div>
                @endif

            </nav>

        </aside>


        {{-- MOBILE OVERLAY --}}

        <div class="sidebar-overlay" id="sidebarOverlay">
        </div>


        {{-- =========================
             MAIN CONTENT
        ========================= --}}

        <div class="lms-main">


            {{-- ==========================
     LMS HEADER
========================== --}}

            <header class="lms-header">

                {{-- LEFT HEADER --}}

                <div class="lms-header-left">

                    <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Buka menu"
                        aria-controls="lmsSidebar" aria-expanded="false">

                        <i class="bi bi-list"></i>

                    </button>

                    <div class="lms-page-title">

                        @yield('title')

                    </div>

                </div>


                {{-- RIGHT HEADER PROFILE & NOTIF BUTTON --}}
                @php
                    $headerNotifService = app(\App\Services\DashboardNotificationService::class);
                    $headerNotifList = $headerNotifService->getNotificationsForUser($user, 8);
                    $headerUnreadNotifCount = $headerNotifList->where('is_unread', true)->count();
                    $isStaffOrAdminHeader = $headerNotifService->isStaffOrAdminRole($role);
                @endphp

                <div class="lms-header-profile">
                    <button type="button" id="layoutNotifBellBtn" class="header-notif-btn" title="Notifikasi"
                        aria-label="Buka notifikasi" aria-expanded="false" aria-controls="notifFloatingPopover">
                        <i class="bi bi-bell"></i>
                        @if ($headerUnreadNotifCount > 0)
                            <span class="header-notif-badge"
                                id="layoutNotifBadge">{{ $headerUnreadNotifCount }}</span>
                        @endif
                    </button>

                    <div id="notifFloatingPopover" class="notif-floating-popover" role="dialog"
                        aria-label="Daftar Notifikasi" style="display: none;">
                        <div class="notif-popover-header">
                            <div>
                                <div class="fw-bold text-dark small">Notifikasi</div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    @if ($isStaffOrAdminHeader)
                                        Pendaftaran akun baru &amp; chat Pengajar / Murid
                                    @else
                                        Jawaban / balasan chat dari Admin atau Staff
                                    @endif
                                </div>
                            </div>
                            @if ($headerUnreadNotifCount > 0)
                                <form action="{{ route('notifications.read-all', [], false) }}" method="POST"
                                    class="m-0">
                                    @csrf
                                    <button type="submit"
                                        class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                        style="font-size: 0.72rem;">
                                        Tandai dibaca
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="notif-popover-body">
                            @forelse ($headerNotifList as $notif)
                                <div class="notif-popover-item {{ $notif->is_unread ? 'is-unread' : '' }}">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div class="small fw-bold text-dark">{{ $notif->title }}</div>
                                        <span class="text-muted flex-shrink-0" style="font-size: 0.68rem;">
                                            {{ \Illuminate\Support\Carbon::parse($notif->created_at)->timezone('Asia/Jakarta')->diffForHumans() }}
                                        </span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.76rem; line-height: 1.35;">
                                        {{ $notif->body }}
                                    </div>
                                    @if (!empty($notif->target_url))
                                        <a href="{{ $notif->target_url }}"
                                            class="d-inline-block mt-1 fw-semibold text-primary"
                                            style="font-size: 0.73rem;">
                                            Buka halaman &rarr;
                                        </a>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center text-muted py-4" style="font-size: 0.78rem;">
                                    Belum ada notifikasi baru.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="dropdown">

                        <button type="button" class="profile-dropdown-toggle" data-bs-toggle="dropdown"
                            aria-expanded="false">

                            <div class="header-profile-info">

                                <div class="header-profile-name">
                                    {{ $user->name }}
                                </div>

                                <div class="header-profile-role">
                                    {{ $roleName }}
                                </div>

                            </div>

                            <div class="header-profile-avatar">
                                <i class="bi bi-person-fill"></i>
                            </div>

                            <i class="bi bi-chevron-down profile-chevron"></i>

                        </button>

                        {{-- DROPDOWN MENU --}}

                        <div class="dropdown-menu dropdown-menu-end profile-dropdown-menu">

                            <div class="px-3 py-2">

                                <div class="fw-semibold text-dark">
                                    {{ $user->name }}
                                </div>

                                <small class="text-muted">
                                    {{ $roleName }}
                                </small>

                            </div>

                            <hr class="dropdown-divider">

                            <form action="{{ route('logout', [], false) }}" method="POST" class="mb-0">

                                @csrf

                                <button type="submit" class="dropdown-item text-danger profile-logout">

                                    <i class="bi bi-box-arrow-right me-2"></i>
                                    Logout

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </header>


            <main class="lms-content">

                @if (session('success'))
                    <div class="alert-success">

                        {{ session('success') }}

                    </div>
                @endif

                @yield('content')

            </main>

        </div>

    </div>
    <footer class="lms-footer">
        &copy; {{ now()->year }} <strong>WRM.</strong> All rights reserved.
    </footer>


    {{-- MOBILE SIDEBAR & NOTIF POPOVER SCRIPT --}}

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const sidebar = document.getElementById('lmsSidebar');

            const toggle = document.getElementById('sidebarToggle');

            const overlay = document.getElementById('sidebarOverlay');

            function setSidebar(open) {

                sidebar.classList.toggle('show', open);

                overlay.classList.toggle('show', open);

                toggle.setAttribute('aria-expanded', String(open));

            }

            if (toggle && sidebar && overlay) {
                toggle.addEventListener('click', function() {

                    setSidebar(!sidebar.classList.contains('show'));

                });

                overlay.addEventListener('click', function() {

                    setSidebar(false);

                });
            }

            document.addEventListener('keydown', function(event) {

                if (event.key === 'Escape') {

                    setSidebar(false);
                    closeNotifPopover();

                }

            });

            const bellBtn = document.getElementById('layoutNotifBellBtn');
            const popover = document.getElementById('notifFloatingPopover');

            function closeNotifPopover() {
                if (!popover || !bellBtn) return;
                popover.style.display = 'none';
                bellBtn.setAttribute('aria-expanded', 'false');
            }

            if (bellBtn && popover) {
                bellBtn.addEventListener('click', function(event) {
                    event.preventDefault();
                    event.stopPropagation();
                    const isOpen = popover.style.display === 'block';
                    closeNotifPopover();
                    if (!isOpen) {
                        popover.style.display = 'block';
                        bellBtn.setAttribute('aria-expanded', 'true');
                    }
                });

                popover.addEventListener('click', function(event) {
                    event.stopPropagation();
                });

                document.addEventListener('click', function() {
                    closeNotifPopover();
                });
            }

        });
    </script>

    @stack('scripts')
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @auth

        @if (in_array($role, ['wrm', 'aa'], true) && !request()->routeIs('guest-chat.admin.index'))
            @include('components.unified-support-chat')
        @elseif (in_array($role, ['wrm', 'aa', 'pengajar', 'murid'], true))
            @include('components.support-chat')
        @endif

        @if ($role !== 'princecpp')
            @vite('resources/js/support-chat.js')
        @endif

    @endauth

    @vite('resources/js/support-chat.js')
</body>

</html>
