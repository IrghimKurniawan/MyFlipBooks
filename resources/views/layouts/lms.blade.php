<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') - Kukchelanguages LMS</title>

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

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

        .card a {
            color: #2563eb;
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
           LMS HEADER PROFILE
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

        /* Profile */

        .lms-header-profile {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            margin-left: auto;
            min-width: 0;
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

        /* Responsive */

        @media (max-width: 768px) {

            .lms-header {
                padding: 12px 15px;
            }

            .lms-page-title {
                font-size: 14px;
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

        .sidebar-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
        }

        .sidebar-brand img {
            width: 200px;
            max-width: 100%;
            height: auto;
            object-fit: contain;
        }
    </style>

    @stack('styles')

</head>

<body>

    @php

        $user = auth()->user();

        $role = $user->role;

        $roleName = match ($role) {
            'wrm' => 'WRM',
            'aa' => 'Staff',
            'pengajar' => 'Pengajar',
            'murid' => 'Murid',
            default => 'Unknown',
        };

        $dashboardRoute = match ($role) {
            'wrm' => 'wrm.dashboard',
            'aa' => 'aa.dashboard',
            'pengajar' => 'pengajar.dashboard',
            'murid' => 'murid.dashboard',
            default => 'dashboard',
        };

    @endphp

    <div class="lms-layout">

        {{-- =========================
             SIDEBAR
        ========================= --}}

        <aside class="lms-sidebar" id="lmsSidebar">

            <div class="sidebar-brand">


                <span><img src="{{ asset('images/header.png') }}"alt=""></span>

            </div>


            <nav class="sidebar-menu">

                {{-- ============================
                     DASHBOARD: SEMUA ROLE
                ============================ --}}

                <a href="{{ route($dashboardRoute, [], false) }}"
                    class="menu-link {{ request()->routeIs($dashboardRoute) ? 'active' : '' }}">

                    <i class="bi bi-house-door"></i>

                    Dashboard

                </a>


                {{-- ============================
                     PEMBELAJARAN
                ============================ --}}

                <div class="menu-title">

                    Pembelajaran

                </div>

                <div class="submenu">

                    {{-- LIST BUKU MASTER: WRM --}}

                    @if ($role === 'wrm')
                        <a href="{{ route('books.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('books.*', 'folders.*') ? 'active' : '' }}">

                            <i class="bi bi-bookshelf"></i>

                            List Buku

                        </a>
                    @endif


                    {{-- BUKU PEMBELAJARAN --}}

                    @if (in_array($role, ['aa', 'pengajar', 'murid'], true))
                        <a href="{{ route('learning.books.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('learning.books.*') ? 'active' : '' }}">

                            <i class="bi bi-book-half"></i>

                            Buku Pembelajaran

                        </a>
                    @endif


                    {{-- JADWAL MENGAJAR (UPLOAD EXCEL): WRM & AA --}}

                    @if (in_array($role, ['wrm', 'aa'], true))
                        <a href="{{ route('schedules.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}">

                            <i class="bi bi-calendar2-week"></i>

                            Jadwal Mengajar

                        </a>
                    @endif


                    {{-- DAFTAR QUIZ --}}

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


                    {{-- REKAPITULASI NILAI --}}

                    <a href="{{ route('grades.index', [], false) }}"
                        class="menu-link {{ request()->routeIs('grades.*') ? 'active' : '' }}">

                        <i class="bi bi-bar-chart-line"></i>

                        Rekapitulasi Nilai

                    </a>

                    {{-- MINI GAMES --}}



                </div>
                <div class="menu-title">
                    Games
                </div>
                <div class="submenu">
                    @if (in_array($role, ['wrm', 'aa', 'pengajar'], true))
                        <a href="{{ route('minigames.flashcards.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('minigames.*') ? 'active' : '' }}">

                            <i class="bi bi-controller"></i>

                            Mini Games

                        </a>
                    @elseif ($role === 'murid')
                        <a href="{{ route('minigames.flashcards.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('minigames.*') ? 'active' : '' }}">

                            <i class="bi bi-controller"></i>

                            Mini Games

                        </a @endif
                </div>


                {{-- ============================
                     ASSIGN AKSES
                     WRM, AA
                ============================ --}}

                @if (in_array($role, ['wrm', 'aa'], true))

                    <div class="menu-title">

                        Assign Akses

                    </div>

                    <div class="submenu">

                        {{-- KHUSUS WRM DAN AA --}}

                        @if (in_array($role, ['wrm', 'aa'], true))
                            {{-- ASSIGN PENGAJAR --}}

                            <a href="{{ route('access-assignments.teachers', [], false) }}"
                                class="menu-link {{ request()->routeIs('access-assignments.teachers') ? 'active' : '' }}">

                                <i class="bi bi-person-workspace"></i>

                                Assign Pengajar

                            </a>


                            {{-- ASSIGN MURID --}}

                            <a href="{{ route('access-assignments.students', [], false) }}"
                                class="menu-link {{ request()->routeIs('access-assignments.students') ? 'active' : '' }}">

                                <i class="bi bi-people"></i>

                                Assign Murid

                            </a>
                        @endif


                        {{-- ASSIGN BUKU: WRM, AA --}}

                        <a href="{{ route('book-assignments.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('book-assignments.*') ? 'active' : '' }}">

                            <i class="bi bi-bookmark-plus"></i>

                            Assign Buku

                        </a>

                    </div>

                @endif


                {{-- ============================
                     KELOLA AKSES: KHUSUS WRM
                ============================ --}}

                @if ($role === 'wrm')
                    <div class="menu-title">

                        Kelola Akses

                    </div>

                    <div class="submenu">

                        <a href="{{ route('wrm.users.index', [], false) }}"
                            class="menu-link {{ request()->routeIs('wrm.users.*') ? 'active' : '' }}">

                            <i class="bi bi-person-lock"></i>

                            Kelola Akses

                        </a>

                    </div>
                @endif

            </nav>



            {{-- SIDEBAR FOOTER --}}

            <div class="sidebar-footer">

                <form action="{{ route('logout', [], false) }}" method="POST">

                    @csrf

                    <button type="submit" class="logout-button">

                        <i class="bi bi-box-arrow-right"></i>

                        Logout

                    </button>

                </form>

            </div>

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


                {{-- RIGHT HEADER PROFILE --}}

                <div class="lms-header-profile">

                    {{-- USER INFORMATION --}}

                    <div class="header-profile-info">

                        <div class="header-profile-name">

                            {{ $user->name }}

                        </div>

                        <div class="header-profile-role">

                            {{ $roleName }}

                        </div>

                    </div>


                    {{-- USER AVATAR --}}

                    <div class="header-profile-avatar">

                        <i class="bi bi-person-fill"></i>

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


    {{-- MOBILE SIDEBAR SCRIPT --}}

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

            toggle.addEventListener('click', function() {

                setSidebar(!sidebar.classList.contains('show'));

            });

            overlay.addEventListener('click', function() {

                setSidebar(false);

            });

            document.addEventListener('keydown', function(event) {

                if (event.key === 'Escape') {

                    setSidebar(false);

                }

            });

        });
    </script>

    @stack('scripts')
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
