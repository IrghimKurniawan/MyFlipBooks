<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - MyFlipbook</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    @stack('styles')
    <style>
        body {
            background: #f8f9fb;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #fff;
            border-right: 1px solid #eee;
            position: fixed;
            left: 0;
            top: 0;
            padding: 25px 18px;
        }

        .brand {
            font-size: 23px;
            font-weight: 700;
            margin-bottom: 40px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            text-decoration: none;
            color: #777;
            border-radius: 9px;
            margin-bottom: 6px;
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: #212529;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .stat-card {
            border: none;
            border-radius: 14px;
            padding: 22px;
            background: white;
        }

        .topbar {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        @media(max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 18px;
            }
        }
    </style>
</head>

<body>

    <div class="sidebar">
        <div class="brand">
            <i class="bi bi-book-half"></i> MyFlipbook
        </div>

        <small class="text-muted px-3">MENU UTAMA</small>

        <a href="{{ route('dashboard') }}">
            <i class="bi bi-grid"></i> Dashboard
        </a>

        <a href="{{ route('books.index') }}">
            <i class="bi bi-book"></i> My Library
        </a>
        <a href="#">
            <i class="bi bi-folder"></i> Categories
        </a>

        <a href="#">
            <i class="bi bi-graph-up"></i> Analytics
        </a>

        <a href="#">
            <i class="bi bi-palette"></i> Customization
        </a>

        <hr>

        <small class="text-muted px-3">ACCOUNT</small>

        <a href="#">
            <i class="bi bi-gear"></i> Settings
        </a>

        <form action="{{ route('logout') }}" method="POST" class="mt-3">
            @csrf
            <button class="btn btn-outline-danger w-100">
                <i class="bi bi-box-arrow-right"></i> Logout
            </button>
        </form>
    </div>

    {{-- KONTEN HALAMAN --}}
    <main class="main-content">
        @yield('content')
    </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
