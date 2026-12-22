@extends('layouts.lms')

@section('title', 'Dashboard CPP')

@push('styles')
    <style>
        .cppd-shell {
            width: 100%;
            max-width: none;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Header / Welcome */
        .cppd-welcome {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 14px;
        }

        .cppd-welcome-text h1 {
            margin: 0;
            font-size: 1.55rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.025em;
            line-height: 1.25;
        }

        .cppd-welcome-text p {
            margin: 4px 0 0;
            font-size: 0.875rem;
            color: #64748b;
        }

        .cppd-quick-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .cppd-btn-primary,
        .cppd-btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 38px;
            padding: 0 15px;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        .cppd-btn-primary {
            background: #2563eb;
            color: #ffffff;
            border: 1px solid #2563eb;
        }

        .cppd-btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }

        .cppd-btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        .cppd-btn-secondary:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        /* 4 KPI Cards Row */
        .cppd-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .cppd-kpi-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            text-decoration: none;
            min-width: 0;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }

        .cppd-kpi-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
            transform: translateY(-1px);
        }

        .cppd-kpi-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 0;
        }

        .cppd-kpi-label {
            font-size: 0.78rem;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .cppd-kpi-value {
            display: flex;
            align-items: baseline;
            gap: 5px;
            line-height: 1.1;
        }

        .cppd-kpi-value strong {
            font-size: 1.65rem;
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }

        .cppd-kpi-value span {
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
        }

        .cppd-icon-box {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .cppd-icon-blue {
            background: #eff6ff;
            color: #2563eb;
        }

        .cppd-icon-green {
            background: #ecfdf5;
            color: #059669;
        }

        .cppd-icon-amber {
            background: #fffbeb;
            color: #d97706;
        }

        .cppd-icon-purple {
            background: #f5f3ff;
            color: #7c3aed;
        }

        .cppd-icon-slate {
            background: #f1f5f9;
            color: #64748b;
        }

        /* 2-Column Main Panels (Fluid Left + Controlled Right) */
        .cppd-main-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(320px, 420px);
            gap: 16px;
            align-items: stretch;
        }

        .cppd-panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 20px 22px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .cppd-panel-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }

        .cppd-panel-head h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
        }

        .cppd-panel-head p {
            margin: 3px 0 0;
            font-size: 0.78rem;
            color: #64748b;
        }

        .cppd-panel-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
            white-space: nowrap;
        }

        .cppd-panel-link:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }

        .cppd-count-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .cppd-pill-safe {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }

        .cppd-pill-warn {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        /* Low Stock Table */
        .cppd-table-wrap {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow-x: auto;
            flex: 1 1 auto;
        }

        .cppd-stock-table {
            width: 100%;
            min-width: 460px;
            border-collapse: collapse;
            margin: 0;
            font-size: 0.81rem;
        }

        .cppd-stock-table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.73rem;
            font-weight: 600;
            padding: 10px 14px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            white-space: nowrap;
        }

        .cppd-stock-table thead th.al-center,
        .cppd-stock-table tbody td.al-center {
            text-align: center;
        }

        .cppd-stock-table tbody td {
            padding: 11px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
        }

        .cppd-stock-table tbody tr:last-child td {
            border-bottom: none;
        }

        .cppd-stock-table tbody tr:hover {
            background: #f8fafc;
        }

        .cppd-book-name {
            display: block;
            font-weight: 600;
            color: #0f172a;
        }

        .cppd-book-code {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            margin-top: 2px;
        }

        .cppd-stock-qty {
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }

        .cppd-status {
            display: inline-flex;
            align-items: center;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.71rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .cppd-status-empty {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .cppd-status-low {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        /* Calm Empty State */
        .cppd-empty-box {
            flex: 1 1 auto;
            min-height: 185px;
            border: 1px dashed #e2e8f0;
            border-radius: 12px;
            background: #fafcff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 28px 18px;
            gap: 6px;
        }

        .cppd-empty-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 4px;
        }

        .cppd-empty-box strong {
            font-size: 0.88rem;
            font-weight: 700;
            color: #0f172a;
        }

        .cppd-empty-box span {
            font-size: 0.78rem;
            color: #64748b;
            max-width: 340px;
        }

        /* Group Summary Rows */
        .cppd-group-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1 1 auto;
        }

        .cppd-group-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid #eef2f7;
            border-radius: 12px;
            background: #f8fafc;
        }

        .cppd-group-row-left {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .cppd-group-row-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #334155;
        }

        .cppd-group-row-sub {
            display: block;
            font-size: 0.71rem;
            color: #94a3b8;
            font-weight: 500;
        }

        .cppd-group-row strong {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }

        .cppd-group-cta {
            margin-top: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            height: 40px;
            padding: 0 16px;
            border-radius: 10px;
            background: #2563eb;
            color: #ffffff;
            font-size: 0.83rem;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s ease;
        }

        .cppd-group-cta:hover {
            background: #1d4ed8;
            color: #ffffff;
        }

        .cppd-group-cta-left {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        /* Scoped Polish for Shared Partial (direct child > .card so modals stay native) */
        .cppd-completeness-slot>.card {
            margin: 0 !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 16px !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03) !important;
            background: #ffffff;
        }

        .cppd-completeness-slot>.card>.card-body {
            padding: 20px 22px !important;
        }

        .cppd-completeness-slot>.card>.card-body h6 {
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .cppd-completeness-slot>.card>.card-body .d-flex.gap-2.small {
            flex-wrap: wrap;
        }

        .cppd-completeness-slot>.card>.card-body .table-responsive {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            max-height: 400px !important;
        }

        .cppd-completeness-slot>.card>.card-body .table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
            font-size: 0.81rem !important;
        }

        .cppd-completeness-slot>.card>.card-body .table> :not(caption)>*>* {
            border-left: 0;
            border-right: 0;
            border-color: #f1f5f9;
            padding: 11px 12px;
        }

        .cppd-completeness-slot>.card>.card-body .table thead th {
            background: #f8fafc !important;
            color: #475569;
            font-size: 0.73rem;
            font-weight: 600;
            border-bottom: 1px solid #e5e7eb !important;
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .cppd-completeness-slot>.card>.card-body .table tbody tr:last-child td {
            border-bottom: 0;
        }

        .cppd-completeness-slot>.card>.card-body .table tbody tr:hover {
            background: #f8fafc;
        }

        .cppd-completeness-slot>.card>.card-body .table .btn-outline-primary {
            border-radius: 8px;
            padding: 4px 11px !important;
            font-size: 0.74rem;
            font-weight: 600;
            border-color: #bfdbfe;
            background: #eff6ff;
            color: #1d4ed8;
        }

        .cppd-completeness-slot>.card>.card-body .table .btn-outline-primary:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .cppd-main-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 991px) {
            .cppd-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 575px) {
            .cppd-kpi-grid {
                grid-template-columns: 1fr;
            }

            .cppd-panel,
            .cppd-completeness-slot>.card>.card-body {
                padding: 16px !important;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $totalBooks = (int) ($stats['totalBooks'] ?? 0);
        $totalStock = (int) ($stats['totalStock'] ?? 0);
        $lowStock = (int) ($stats['lowStock'] ?? 0);
        $totalGroups = (int) ($stats['totalGroups'] ?? 0);
        $totalTeachers = (int) ($stats['totalTeachers'] ?? 0);
        $totalStudents = (int) ($stats['totalStudents'] ?? 0);
    @endphp

    <div class="cppd-shell">

        {{-- WELCOME & QUICK ACTIONS --}}
        <header class="cppd-welcome">
            <div class="cppd-welcome-text">
                <h1>Selamat datang, {{ auth()->user()->name }}</h1>
                <p>Ringkasan stok buku, grup pembelajaran, dan kelengkapan profil peserta baru.</p>
            </div>

            <div class="cppd-quick-actions">
                <a href="{{ route('princecpp.shipments.index', [], false) }}" class="cppd-btn-secondary">
                    <i class="bi bi-truck" aria-hidden="true"></i> Pengiriman
                </a>
                <a href="{{ route('princecpp.groups.index', [], false) }}" class="cppd-btn-secondary">
                    <i class="bi bi-people" aria-hidden="true"></i> Kelola Grup
                </a>
                <a href="{{ route('princecpp.stocks.index', [], false) }}" class="cppd-btn-primary">
                    <i class="bi bi-box-seam" aria-hidden="true"></i> Kelola Stok <i class="bi bi-arrow-right"
                        aria-hidden="true"></i>
                </a>
            </div>
        </header>

        {{-- 4 KPI CARDS --}}
        <section class="cppd-kpi-grid" aria-label="Statistik Utama CPP">
            <a href="{{ route('princecpp.stocks.index', [], false) }}" class="cppd-kpi-card">
                <div class="cppd-kpi-meta">
                    <span class="cppd-kpi-label">Judul Buku</span>
                    <div class="cppd-kpi-value">
                        <strong>{{ number_format($totalBooks, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <span class="cppd-icon-box cppd-icon-blue">
                    <i class="bi bi-book" aria-hidden="true"></i>
                </span>
            </a>

            <a href="{{ route('princecpp.stocks.index', [], false) }}" class="cppd-kpi-card">
                <div class="cppd-kpi-meta">
                    <span class="cppd-kpi-label">Total Persediaan</span>
                    <div class="cppd-kpi-value">
                        <strong>{{ number_format($totalStock, 0, ',', '.') }}</strong>
                        <span>pcs</span>
                    </div>
                </div>
                <span class="cppd-icon-box cppd-icon-green">
                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                </span>
            </a>

            <a href="{{ route('princecpp.stocks.index', [], false) }}" class="cppd-kpi-card">
                <div class="cppd-kpi-meta">
                    <span class="cppd-kpi-label">Stok Minimum</span>
                    <div class="cppd-kpi-value">
                        <strong>{{ number_format($lowStock, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <span class="cppd-icon-box {{ $lowStock > 0 ? 'cppd-icon-amber' : 'cppd-icon-slate' }}">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                </span>
            </a>

            <a href="{{ route('princecpp.shipments.index', [], false) }}" class="cppd-kpi-card">
                <div class="cppd-kpi-meta">
                    <span class="cppd-kpi-label">Total Peserta LMS</span>
                    <div class="cppd-kpi-value">
                        <strong>{{ number_format($totalStudents, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <span class="cppd-icon-box cppd-icon-purple">
                    <i class="bi bi-mortarboard" aria-hidden="true"></i>
                </span>
            </a>
        </section>

        {{-- 2 MAIN PANELS --}}
        <div class="cppd-main-grid">

            {{-- LEFT: STOK PERLU PERHATIAN --}}
            <section class="cppd-panel" aria-labelledby="cpp-inventory-title">
                <div class="cppd-panel-head">
                    <div>
                        <h2 id="cpp-inventory-title">Perlu Perhatian</h2>
                        <p>Buku dengan stok mencapai atau di bawah batas minimum.</p>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <span class="cppd-count-pill {{ $lowStock > 0 ? 'cppd-pill-warn' : 'cppd-pill-safe' }}">
                            {{ number_format($lowStock, 0, ',', '.') }} Item
                        </span>
                        <a href="{{ route('princecpp.stocks.index', [], false) }}" class="cppd-panel-link">
                            Lihat semua <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                @if ($lowStockBooks->isNotEmpty())
                    <div class="cppd-table-wrap">
                        <table class="cppd-stock-table">
                            <thead>
                                <tr>
                                    <th scope="col">Buku</th>
                                    <th scope="col" class="al-center">Stok</th>
                                    <th scope="col" class="al-center">Minimum</th>
                                    <th scope="col" class="al-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lowStockBooks as $book)
                                    @php
                                        $bookCode = trim((string) ($book->code ?: $book->isbn ?? ''));
                                    @endphp
                                    <tr>
                                        <td>
                                            <span class="cppd-book-name">{{ $book->book_name }}</span>
                                            @if ($bookCode !== '')
                                                <span class="cppd-book-code">{{ $bookCode }}</span>
                                            @endif
                                        </td>
                                        <td class="al-center cppd-stock-qty">
                                            {{ number_format((int) $book->ending_stock, 0, ',', '.') }}</td>
                                        <td class="al-center text-muted">
                                            {{ number_format((int) $book->minimum_stock, 0, ',', '.') }}</td>
                                        <td class="al-center">
                                            <span
                                                class="cppd-status {{ (int) $book->ending_stock <= 0 ? 'cppd-status-empty' : 'cppd-status-low' }}">
                                                {{ (int) $book->ending_stock <= 0 ? 'Habis' : 'Stok minimum' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="cppd-empty-box">
                        <span class="cppd-empty-icon {{ $totalBooks > 0 ? 'cppd-icon-green' : 'cppd-icon-slate' }}">
                            <i class="bi {{ $totalBooks > 0 ? 'bi-check-circle' : 'bi-inbox' }}" aria-hidden="true"></i>
                        </span>
                        <strong>{{ $totalBooks > 0 ? 'Semua stok buku aman' : 'Belum ada data stok buku' }}</strong>
                        <span>
                            {{ $totalBooks > 0
                                ? 'Seluruh judul buku saat ini berada di atas batas minimum.'
                                : 'Tambahkan data persediaan buku melalui halaman Stok Buku.' }}
                        </span>
                    </div>
                @endif
            </section>

            {{-- RIGHT: GRUP PEMBELAJARAN --}}
            <section class="cppd-panel" aria-labelledby="cpp-group-title">
                <div class="cppd-panel-head">
                    <div>
                        <h2 id="cpp-group-title">Grup Pembelajaran</h2>
                        <p>Ringkasan grup, pengajar, dan peserta LMS.</p>
                    </div>
                </div>

                <div class="cppd-group-list">
                    <div class="cppd-group-row">
                        <div class="cppd-group-row-left">
                            <span class="cppd-icon-box cppd-icon-purple">
                                <i class="bi bi-people-fill" aria-hidden="true"></i>
                            </span>
                            <div>
                                <span class="cppd-group-row-label">Total Grup</span>
                                <span class="cppd-group-row-sub">Kelompok kelas aktif</span>
                            </div>
                        </div>
                        <strong>{{ number_format($totalGroups, 0, ',', '.') }}</strong>
                    </div>

                    <div class="cppd-group-row">
                        <div class="cppd-group-row-left">
                            <span class="cppd-icon-box cppd-icon-blue">
                                <i class="bi bi-person-video3" aria-hidden="true"></i>
                            </span>
                            <div>
                                <span class="cppd-group-row-label">Total Pengajar LMS</span>
                                <span class="cppd-group-row-sub">Akun role pengajar</span>
                            </div>
                        </div>
                        <strong>{{ number_format($totalTeachers, 0, ',', '.') }}</strong>
                    </div>

                    <div class="cppd-group-row">
                        <div class="cppd-group-row-left">
                            <span class="cppd-icon-box cppd-icon-green">
                                <i class="bi bi-mortarboard" aria-hidden="true"></i>
                            </span>
                            <div>
                                <span class="cppd-group-row-label">Total Peserta LMS</span>
                                <span class="cppd-group-row-sub">Akun role murid</span>
                            </div>
                        </div>
                        <strong>{{ number_format($totalStudents, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <a href="{{ route('princecpp.groups.index', [], false) }}" class="cppd-group-cta">
                    <span class="cppd-group-cta-left">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        Kelola grup
                    </span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </section>

        </div>

        {{-- TABEL KELENGKAPAN PESERTA BARU (SEJAJAR FULL WIDTH) --}}
        <div class="cppd-completeness-slot">
            @include('partials.peserta-baru-completeness-table', ['targetRole' => 'cpp'])
        </div>

    </div>
@endsection
