@extends('layouts.lms')

@section('title', 'Master ISBN Buku')

@push('styles')
    <style>
        .isbn-page {
            width: 100%;
            max-width: none;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        /* Header */
        .isbn-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .isbn-title-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .isbn-title-row h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.02em;
            line-height: 1.25;
        }

        .isbn-subtitle {
            margin: 3px 0 0;
            font-size: 0.84rem;
            color: #64748b;
        }

        .isbn-pill-soft {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .isbn-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .isbn-btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 38px;
            padding: 0 16px;
            border-radius: 10px;
            background: #2563eb;
            border: 1px solid #2563eb;
            color: #ffffff;
            font-size: 0.83rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        .isbn-btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }

        .isbn-btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 38px;
            padding: 0 14px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 0.83rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        .isbn-btn-outline:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        /* 4 KPI Cards */
        .isbn-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .isbn-kpi-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
        }

        .isbn-kpi-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .icon-blue {
            background: #eff6ff;
            color: #2563eb;
        }

        .icon-purple {
            background: #f5f3ff;
            color: #7c3aed;
        }

        .icon-green {
            background: #ecfdf5;
            color: #059669;
        }

        .icon-amber {
            background: #fffbeb;
            color: #d97706;
        }

        .isbn-kpi-body {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }

        .isbn-kpi-label {
            font-size: 0.77rem;
            font-weight: 500;
            color: #64748b;
        }

        .isbn-kpi-value {
            font-size: 1.38rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
            font-variant-numeric: tabular-nums;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .isbn-kpi-sub {
            font-size: 0.74rem;
            color: #94a3b8;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Table Card */
        .isbn-table-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }

        .isbn-table-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 15px 18px;
            border-bottom: 1px solid #f1f5f9;
        }

        .isbn-table-title {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .isbn-table-title h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
        }

        .isbn-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .isbn-search-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .isbn-search-wrap {
            position: relative;
        }

        .isbn-search-wrap .bi-search {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.82rem;
            pointer-events: none;
        }

        .isbn-search-wrap .form-control {
            width: 265px;
            max-width: 100%;
            height: 36px;
            padding: 0 34px 0 32px;
            font-size: 0.81rem;
            border-radius: 9px;
            border-color: #e2e8f0;
        }

        .isbn-scan-btn {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            border: 0;
            background: transparent;
            color: #64748b;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }

        .isbn-scan-btn:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .isbn-filter-select {
            height: 36px;
            padding: 0 30px 0 12px;
            font-size: 0.81rem;
            border-radius: 9px;
            border-color: #e2e8f0;
            width: auto;
            min-width: 168px;
        }

        .isbn-tool-btn {
            height: 36px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0 12px;
            border-radius: 9px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 0.81rem;
            font-weight: 600;
            white-space: nowrap;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .isbn-tool-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }

        /* Proportional Data Table */
        .isbn-table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .isbn-table {
            width: 100%;
            min-width: 1040px;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 0;
            font-size: 0.82rem;
        }

        .isbn-table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.74rem;
            font-weight: 600;
            white-space: nowrap;
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .isbn-table tbody td {
            padding: 13px 10px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
            overflow: hidden;
        }

        .isbn-table thead th:first-child,
        .isbn-table tbody td:first-child {
            padding-left: 18px;
        }

        .isbn-table thead th:last-child,
        .isbn-table tbody td:last-child {
            padding-right: 18px;
        }

        .isbn-table tbody tr:last-child td {
            border-bottom: none;
        }

        .isbn-table tbody tr:hover {
            background: #f8fafc;
        }

        .isbn-table thead th.al-left,
        .isbn-table tbody td.al-left {
            text-align: left;
        }

        .isbn-table thead th.al-center,
        .isbn-table tbody td.al-center {
            text-align: center;
        }

        .isbn-table thead th.al-right,
        .isbn-table tbody td.al-right {
            text-align: right;
        }

        .isbn-sort-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #475569;
            text-decoration: none;
        }

        .isbn-sort-link:hover {
            color: #0f172a;
        }

        .isbn-sort-link i {
            font-size: 0.68rem;
        }

        .isbn-code-cell {
            display: flex;
            align-items: center;
            gap: 5px;
            min-width: 0;
        }

        .isbn-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.79rem;
            font-weight: 700;
            color: #0f172a;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .isbn-copy-btn {
            border: 0;
            background: transparent;
            color: #94a3b8;
            font-size: 0.76rem;
            padding: 2px 4px;
            border-radius: 5px;
            flex-shrink: 0;
        }

        .isbn-copy-btn:hover {
            background: #f1f5f9;
            color: #334155;
        }

        .isbn-copy-btn.is-copied {
            color: #059669;
        }

        .isbn-book-name {
            display: block;
            font-weight: 700;
            color: #0f172a;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .isbn-book-sub {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.73rem;
            color: #64748b;
            margin-top: 2px;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        .isbn-book-sub span {
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .isbn-lang-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .isbn-money {
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .isbn-vendor-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 7px;
            font-size: 0.71rem;
            font-weight: 700;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #334155;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .isbn-vendor-badge span {
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .isbn-status-linked {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #059669;
            white-space: nowrap;
        }

        .isbn-status-linked::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10b981;
            flex-shrink: 0;
        }

        .isbn-status-add {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.71rem;
            font-weight: 600;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            color: #475569;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        .isbn-status-add:hover {
            background: #eff6ff;
            border-color: #93c5fd;
            border-style: solid;
            color: #1d4ed8;
        }

        .isbn-row-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 5px;
            white-space: nowrap;
        }

        .isbn-icon-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            font-size: 0.82rem;
            padding: 0;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .isbn-icon-btn:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: #0f172a;
        }

        .isbn-icon-btn.is-danger {
            background: #fef2f2;
            border-color: #fecaca;
            color: #dc2626;
        }

        .isbn-icon-btn.is-danger:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
        }

        .isbn-empty {
            text-align: center !important;
            padding: 48px 16px !important;
            color: #64748b;
        }

        .isbn-empty i {
            display: block;
            font-size: 1.9rem;
            color: #cbd5e1;
            margin-bottom: 6px;
        }

        /* Footer & Pagination */
        .isbn-table-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 13px 18px;
            border-top: 1px solid #f1f5f9;
            font-size: 0.78rem;
            color: #64748b;
        }

        .isbn-pagination {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .isbn-page-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
        }

        .isbn-page-btn:hover:not(.is-disabled):not(.is-active) {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }

        .isbn-page-btn.is-active {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .isbn-page-btn.is-disabled {
            color: #cbd5e1;
            pointer-events: none;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .isbn-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .isbn-kpi-grid {
                grid-template-columns: 1fr;
            }

            .isbn-toolbar,
            .isbn-search-form,
            .isbn-search-wrap,
            .isbn-search-wrap .form-control {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $languageMap = $languages ?? config('folder.languages', []);
        $filterList =
            $filterOptions ??
            collect($languageMap)->map(fn($label, $code) => $label . ' (' . strtoupper($code) . ')')->all();

        $sortUrl = function (string $col) use ($search, $type, $sort, $dir) {
            $nextDir = $sort === $col && $dir === 'asc' ? 'desc' : 'asc';
            return route(
                'princecpp.isbns.index',
                array_filter(
                    [
                        'search' => $search !== '' ? $search : null,
                        'type' => $type !== '' ? $type : null,
                        'sort' => $col,
                        'dir' => $nextDir,
                    ],
                    fn($v) => $v !== null,
                ),
                false,
            );
        };

        $sortIcon = function (string $col) use ($sort, $dir) {
            if ($sort !== $col) {
                return 'bi-arrow-down-up text-muted opacity-50';
            }
            return $dir === 'asc' ? 'bi-arrow-up text-primary' : 'bi-arrow-down text-primary';
        };
    @endphp

    <div class="isbn-page">

        {{-- HEADER --}}
        <header class="isbn-header">
            <div>
                <div class="isbn-title-row">
                    <h1>ISBN Buku</h1>
                    <span class="isbn-pill-soft">{{ number_format($summary['total_all'], 0, ',', '.') }} Master ISBN</span>
                </div>
                <p class="isbn-subtitle">
                    {{ number_format($summary['total_all'], 0, ',', '.') }} data master ISBN untuk auto-isi & scan barcode
                    stok
                </p>
            </div>

            <div class="isbn-header-actions">
                <a href="{{ route('princecpp.isbns.create', [], false) }}" class="isbn-btn-primary">
                    <i class="bi bi-plus-lg"></i> Tambah ISBN
                </a>

                <div class="dropdown">
                    <button type="button" class="isbn-btn-outline dropdown-toggle" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="bi bi-arrow-down-up"></i> Impor / Ekspor
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm rounded-3 border">
                        <li>
                            <button type="button" class="dropdown-item small js-export-isbns">
                                <i class="bi bi-file-earmark-spreadsheet me-2 text-success"></i>Ekspor CSV (Excel)
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item small" id="btn-download-template">
                                <i class="bi bi-download me-2 text-primary"></i>Unduh Template CSV
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        @if (session('success'))
            <div class="alert alert-success rounded-3 mb-0 small alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger rounded-3 mb-0 small">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- 4 KPI SUMMARY CARDS --}}
        <section class="isbn-kpi-grid" aria-label="Ringkasan Master ISBN">
            <div class="isbn-kpi-card">
                <span class="isbn-kpi-icon icon-blue">
                    <i class="bi bi-upc-scan"></i>
                </span>
                <div class="isbn-kpi-body">
                    <span class="isbn-kpi-label">Total Master ISBN</span>
                    <div class="isbn-kpi-value">{{ number_format($summary['total_all'], 0, ',', '.') }}</div>
                    <span class="isbn-kpi-sub">{{ number_format($summary['total_all'], 0, ',', '.') }} data terdaftar</span>
                </div>
            </div>

            <div class="isbn-kpi-card">
                <span class="isbn-kpi-icon icon-purple">
                    <i class="bi bi-translate"></i>
                </span>
                <div class="isbn-kpi-body">
                    <span class="isbn-kpi-label">Bahasa Terdaftar</span>
                    <div class="isbn-kpi-value">{{ number_format($summary['type_count'], 0, ',', '.') }} Bahasa</div>
                    <span class="isbn-kpi-sub" title="{{ $summary['type_preview'] }}">{{ $summary['type_preview'] }}</span>
                </div>
            </div>

            <div class="isbn-kpi-card">
                <span class="isbn-kpi-icon icon-green">
                    <i class="bi bi-tag"></i>
                </span>
                <div class="isbn-kpi-body">
                    <span class="isbn-kpi-label">Harga Jual Tertinggi</span>
                    <div class="isbn-kpi-value">Rp {{ number_format($summary['highest_price'], 2, ',', '.') }}</div>
                    <span class="isbn-kpi-sub"
                        title="{{ $summary['highest_book_name'] }}">{{ $summary['highest_book_name'] }}</span>
                </div>
            </div>

            <div class="isbn-kpi-card">
                <span class="isbn-kpi-icon icon-amber">
                    <i class="bi bi-box-seam"></i>
                </span>
                <div class="isbn-kpi-body">
                    <span class="isbn-kpi-label">Status Stok Terhubung</span>
                    <div class="isbn-kpi-value">{{ number_format($summary['linked_items'], 0, ',', '.') }} Item</div>
                    <span class="isbn-kpi-sub">Di Stok ({{ number_format($summary['linked_units'], 0, ',', '.') }}
                        unit)</span>
                </div>
            </div>
        </section>

        {{-- TABEL DAFTAR MASTER ISBN --}}
        <section class="isbn-table-card">
            <div class="isbn-table-head">
                <div class="isbn-table-title">
                    <h2>Daftar Master ISBN</h2>
                    <span class="isbn-pill-soft">{{ number_format($isbns->total(), 0, ',', '.') }} Data</span>
                </div>

                <div class="isbn-toolbar">
                    <form method="GET" action="{{ route('princecpp.isbns.index', [], false) }}" class="isbn-search-form">
                        <input type="hidden" name="sort" value="{{ $sort }}">
                        <input type="hidden" name="dir" value="{{ $dir }}">

                        <div class="isbn-search-wrap">
                            <i class="bi bi-search"></i>
                            <input type="search" id="isbn-search-input" name="search" aria-label="Cari ISBN"
                                class="form-control" value="{{ $search }}"
                                placeholder="Cari ISBN, nama buku, atau vendor...">
                            <button type="button" class="isbn-scan-btn" id="btn-focus-scan"
                                title="Fokus kolom untuk scan barcode ISBN">
                                <i class="bi bi-upc-scan"></i>
                            </button>
                        </div>

                        <select name="type" class="form-select isbn-filter-select" aria-label="Filter bahasa"
                            onchange="this.form.submit()">
                            <option value="">Semua Bahasa</option>
                            @foreach ($filterList as $optCode => $optLabel)
                                <option value="{{ $optCode }}" @selected($type === (string) $optCode)>{{ $optLabel }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="isbn-tool-btn">
                            <i class="bi bi-funnel"></i> Filter
                        </button>

                        @if ($search !== '' || $type !== '')
                            <a href="{{ route('princecpp.isbns.index', [], false) }}" class="isbn-tool-btn"
                                title="Reset filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </form>

                    <button type="button" class="isbn-tool-btn js-export-isbns">
                        <i class="bi bi-file-earmark-arrow-down"></i> Ekspor Excel
                    </button>
                </div>
            </div>

            <div class="isbn-table-scroll">
                <table class="isbn-table">
                    <colgroup>
                        <col style="width: 4%;">
                        <col style="width: 17%;">
                        <col style="width: 22%;">
                        <col style="width: 9%;">
                        <col style="width: 12%;">
                        <col style="width: 12%;">
                        <col style="width: 12%;">
                        <col style="width: 12%;">
                    </colgroup>

                    <thead>
                        <tr>
                            <th class="al-left">No.</th>
                            <th class="al-left">
                                <a href="{{ $sortUrl('isbn') }}" class="isbn-sort-link">
                                    ISBN / Barcode <i class="bi {{ $sortIcon('isbn') }}"></i>
                                </a>
                            </th>
                            <th class="al-left">
                                <a href="{{ $sortUrl('book_name') }}" class="isbn-sort-link">
                                    Nama Buku <i class="bi {{ $sortIcon('book_name') }}"></i>
                                </a>
                            </th>
                            <th class="al-center">
                                <a href="{{ $sortUrl('type') }}" class="isbn-sort-link">
                                    Bahasa <i class="bi {{ $sortIcon('type') }}"></i>
                                </a>
                            </th>
                            <th class="al-left">
                                <a href="{{ $sortUrl('selling_price') }}" class="isbn-sort-link">
                                    Harga Jual <i class="bi {{ $sortIcon('selling_price') }}"></i>
                                </a>
                            </th>
                            <th class="al-left">
                                <a href="{{ $sortUrl('vendor') }}" class="isbn-sort-link">
                                    Vendor <i class="bi {{ $sortIcon('vendor') }}"></i>
                                </a>
                            </th>
                            <th class="al-left">
                                <a href="{{ $sortUrl('stocks_count') }}" class="isbn-sort-link">
                                    Status Stok <i class="bi {{ $sortIcon('stocks_count') }}"></i>
                                </a>
                            </th>
                            <th class="al-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="isbn-table-body">
                        @forelse ($isbns as $item)
                            @php
                                $stockUnits = (int) ($item->stocks_sum_ending_stock ?? 0);
                                $formattedPrice = 'Rp ' . number_format((float) $item->selling_price, 2, ',', '.');
                                $stockLabel =
                                    $item->stocks_count > 0
                                        ? 'Di Stok (' . $item->stocks_count . ' item / ' . $stockUnits . ' unit)'
                                        : 'Belum di Stok';
                                $langCode = (string) ($item->type ?? '');
                                $langLabel = $languageMap[$langCode] ?? $langCode;
                                $langBadge = isset($languageMap[$langCode]) ? strtoupper($langCode) : $langCode;
                            @endphp

                            <tr data-isbn="{{ $item->isbn }}" data-book-name="{{ $item->book_name }}"
                                data-type="{{ $langLabel }}" data-price="{{ $formattedPrice }}"
                                data-vendor="{{ $item->vendor ?? '' }}" data-stock-status="{{ $stockLabel }}"
                                data-stock-units="{{ $stockUnits }}">

                                <td class="al-left text-muted">{{ $isbns->firstItem() + $loop->index }}</td>

                                <td class="al-left">
                                    <div class="isbn-code-cell">
                                        <span class="isbn-code" title="{{ $item->isbn }}">{{ $item->isbn }}</span>
                                        <button type="button" class="isbn-copy-btn" data-copy="{{ $item->isbn }}"
                                            title="Salin ISBN">
                                            <i class="bi bi-files"></i>
                                        </button>
                                    </div>
                                </td>

                                <td class="al-left">
                                    <span class="isbn-book-name"
                                        title="{{ $item->book_name }}">{{ $item->book_name }}</span>
                                    <span class="isbn-book-sub">
                                        <i class="bi bi-book flex-shrink-0"></i>
                                        <span>
                                            {{ $langLabel !== '' ? $langLabel : 'Tanpa keterangan bahasa' }}{{ $item->stocks_count > 0 ? ' · ' . number_format($stockUnits, 0, ',', '.') . ' unit di stok' : '' }}
                                        </span>
                                    </span>
                                </td>

                                <td class="al-center">
                                    @if ($langCode !== '')
                                        <span class="isbn-lang-badge"
                                            title="{{ $langLabel }}">{{ $langBadge }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                <td class="al-left isbn-money">{{ $formattedPrice }}</td>

                                <td class="al-left">
                                    @if ($item->vendor)
                                        <span class="isbn-vendor-badge" title="{{ $item->vendor }}">
                                            <i class="bi bi-building flex-shrink-0"></i>
                                            <span>{{ $item->vendor }}</span>
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                <td class="al-left">
                                    @if ($item->stocks_count > 0)
                                        <span class="isbn-status-linked"
                                            title="Terhubung ke {{ $item->stocks_count }} baris stok · Total {{ number_format($stockUnits, 0, ',', '.') }} unit">
                                            Di Stok ({{ $item->stocks_count }})
                                        </span>
                                    @else
                                        <a href="{{ route('princecpp.stocks.create', ['isbn' => $item->isbn], false) }}"
                                            class="isbn-status-add">
                                            <i class="bi bi-plus"></i> Masukkan ke Stok
                                        </a>
                                    @endif
                                </td>

                                <td class="al-right">
                                    <div class="isbn-row-actions">
                                        <a href="{{ route('princecpp.isbns.edit', $item, false) }}" class="isbn-icon-btn"
                                            title="Edit ISBN">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <form method="POST"
                                            action="{{ route('princecpp.isbns.destroy', $item, false) }}"
                                            onsubmit="return confirm('Hapus master ISBN {{ $item->isbn }}? Data stok buku yang sudah ada tetap aman.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="isbn-icon-btn is-danger" title="Hapus ISBN">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>

                                        <button type="button" class="isbn-icon-btn"
                                            title="Lihat detail & stok terhubung" data-bs-toggle="modal"
                                            data-bs-target="#detailIsbnModal-{{ $item->id }}">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="isbn-empty">
                                    <i class="bi bi-upc-scan"></i>
                                    {{ $search !== '' || $type !== '' ? 'Tidak ada data ISBN yang cocok dengan filter.' : 'Belum ada data Master ISBN.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- FOOTER & PAGINATION --}}
            @php
                $totalItems = $isbns->total();
                $currentPage = $isbns->currentPage();
                $lastPage = max(1, $isbns->lastPage());
                $startPage = max(1, $currentPage - 1);
                $endPage = min($lastPage, $currentPage + 1);
            @endphp
            <div class="isbn-table-footer">
                <div>
                    @if ($totalItems === 0)
                        Menampilkan 0 dari 0 data master ISBN
                    @elseif ($isbns->firstItem() === $isbns->lastItem())
                        Menampilkan {{ number_format($isbns->firstItem(), 0, ',', '.') }} dari
                        {{ number_format($totalItems, 0, ',', '.') }} data master ISBN
                    @else
                        Menampilkan
                        {{ number_format($isbns->firstItem(), 0, ',', '.') }}–{{ number_format($isbns->lastItem(), 0, ',', '.') }}
                        dari {{ number_format($totalItems, 0, ',', '.') }} data master ISBN
                    @endif
                </div>

                <div class="isbn-pagination">
                    <span class="me-1">Halaman {{ $currentPage }} dari {{ $lastPage }}</span>

                    <a href="{{ $isbns->previousPageUrl() ?: '#' }}"
                        class="isbn-page-btn {{ $isbns->onFirstPage() ? 'is-disabled' : '' }}"
                        aria-label="Halaman sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </a>

                    @for ($p = $startPage; $p <= $endPage; $p++)
                        <a href="{{ $isbns->url($p) }}"
                            class="isbn-page-btn {{ $p === $currentPage ? 'is-active' : '' }}">
                            {{ $p }}
                        </a>
                    @endfor

                    <a href="{{ $isbns->nextPageUrl() ?: '#' }}"
                        class="isbn-page-btn {{ !$isbns->hasMorePages() ? 'is-disabled' : '' }}"
                        aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            </div>
        </section>

    </div>

    {{-- MODAL DETAIL MASTER ISBN & STOK TERHUBUNG --}}
    @foreach ($isbns as $item)
        @php
            $stockUnits = (int) ($item->stocks_sum_ending_stock ?? 0);
            $langCode = (string) ($item->type ?? '');
            $langLabel = $languageMap[$langCode] ?? $langCode;
            $langBadge = isset($languageMap[$langCode]) ? strtoupper($langCode) : $langCode;
        @endphp
        <div class="modal fade" id="detailIsbnModal-{{ $item->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header border-bottom">
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0">{{ $item->book_name }}</h6>
                            <small class="text-muted font-monospace">{{ $item->isbn }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-3">
                        <div class="row g-3 small mb-3">
                            <div class="col-6 col-md-3">
                                <span class="text-muted d-block">ISBN / Barcode</span>
                                <span class="fw-bold font-monospace text-dark">{{ $item->isbn }}</span>
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="text-muted d-block">Bahasa</span>
                                <span class="fw-semibold text-dark">
                                    {{ $langLabel !== '' ? $langLabel . ($langBadge !== $langLabel ? ' (' . $langBadge . ')' : '') : '-' }}
                                </span>
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="text-muted d-block">Harga Jual</span>
                                <span class="fw-bold text-dark">Rp
                                    {{ number_format((float) $item->selling_price, 2, ',', '.') }}</span>
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="text-muted d-block">Vendor</span>
                                <span class="fw-semibold text-dark">{{ $item->vendor ?: '-' }}</span>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold small text-dark">
                                Stok Terhubung ({{ $item->stocks_count }} baris ·
                                {{ number_format($stockUnits, 0, ',', '.') }} unit)
                            </span>
                            <a href="{{ route('princecpp.stocks.create', ['isbn' => $item->isbn], false) }}"
                                class="btn btn-sm btn-outline-primary rounded-3 py-1 px-2">
                                <i class="bi bi-plus-lg"></i> Tambah ke Stok
                            </a>
                        </div>

                        @if ($item->stocks->isNotEmpty())
                            <div class="table-responsive border rounded-3">
                                <table class="table table-sm mb-0 small align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Kode / ISBN</th>
                                            <th>Nama Buku di Stok</th>
                                            <th class="text-center">Sisa Stok</th>
                                            <th class="text-center">Min. Stok</th>
                                            <th class="text-end pe-3">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($item->stocks as $st)
                                            <tr>
                                                <td class="ps-3 font-monospace text-muted">
                                                    {{ $st->code ?: ($st->isbn ?: '-') }}</td>
                                                <td class="fw-semibold text-dark">{{ $st->book_name }}</td>
                                                <td class="text-center fw-bold">
                                                    {{ number_format((int) $st->ending_stock, 0, ',', '.') }}</td>
                                                <td class="text-center text-muted">
                                                    {{ number_format((int) $st->minimum_stock, 0, ',', '.') }}</td>
                                                <td class="text-end pe-3">
                                                    <a href="{{ route('princecpp.stocks.edit', $st, false) }}"
                                                        class="btn btn-sm btn-outline-secondary py-0 px-2 rounded-3">
                                                        Edit Stok
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="border rounded-3 p-3 text-center text-muted small bg-light">
                                Master ISBN ini belum terhubung ke baris Stok Buku mana pun.
                            </div>
                        @endif
                    </div>

                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                            data-bs-dismiss="modal">Tutup</button>
                        <a href="{{ route('princecpp.isbns.edit', $item, false) }}"
                            class="btn btn-primary rounded-3 btn-sm px-3">
                            <i class="bi bi-pencil me-1"></i> Edit Master ISBN
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // 1. Fokus kolom search untuk scan barcode USB
            const focusBtn = document.getElementById('btn-focus-scan');
            const searchInput = document.getElementById('isbn-search-input');
            if (focusBtn && searchInput) {
                focusBtn.addEventListener('click', () => {
                    searchInput.focus();
                    searchInput.select();
                });
            }

            // 2. Salin ISBN / Barcode
            document.querySelectorAll('.isbn-copy-btn').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const text = btn.dataset.copy || '';
                    if (!text) return;
                    try {
                        if (navigator.clipboard && window.isSecureContext) {
                            await navigator.clipboard.writeText(text);
                        } else {
                            const tmp = document.createElement('textarea');
                            tmp.value = text;
                            tmp.style.position = 'fixed';
                            tmp.style.opacity = '0';
                            document.body.appendChild(tmp);
                            tmp.focus();
                            tmp.select();
                            document.execCommand('copy');
                            document.body.removeChild(tmp);
                        }
                        const icon = btn.querySelector('i');
                        btn.classList.add('is-copied');
                        if (icon) icon.className = 'bi bi-check2';
                        setTimeout(() => {
                            btn.classList.remove('is-copied');
                            if (icon) icon.className = 'bi bi-files';
                        }, 1200);
                    } catch (e) {}
                });
            });

            const escCsv = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';

            function downloadCsv(filename, lines) {
                const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            }

            // 3. Ekspor Excel (CSV UTF-8 BOM dari data tabel yang tampil)
            const tbody = document.getElementById('isbn-table-body');
            document.querySelectorAll('.js-export-isbns').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!tbody) return;
                    const rows = Array.from(tbody.querySelectorAll('tr[data-isbn]'));
                    if (rows.length === 0) {
                        alert('Tidak ada data Master ISBN untuk diekspor.');
                        return;
                    }

                    const lines = [
                        ['No.', 'ISBN / Barcode', 'Nama Buku', 'Bahasa', 'Harga Jual', 'Vendor',
                            'Status Stok'
                        ].map(escCsv).join(',')
                    ];
                    rows.forEach((r, idx) => {
                        lines.push([
                            idx + 1,
                            r.dataset.isbn || '',
                            r.dataset.bookName || '',
                            r.dataset.type || '',
                            r.dataset.price || '',
                            r.dataset.vendor || '',
                            r.dataset.stockStatus || '',
                        ].map(escCsv).join(','));
                    });

                    downloadCsv('master-isbn-buku.csv', lines);
                });
            });

            // 4. Unduh Template CSV (kode bahasa sesuai config/folder.php)
            const templateBtn = document.getElementById('btn-download-template');
            if (templateBtn) {
                templateBtn.addEventListener('click', () => {
                    const lines = [
                        ['isbn', 'book_name', 'type', 'selling_price', 'vendor'].map(escCsv).join(','),
                        ['9786020000001', 'Contoh Judul Buku', 'ko', '150000', 'Nama Vendor'].map(
                            escCsv).join(','),
                    ];
                    downloadCsv('template-master-isbn.csv', lines);
                });
            }
        });
    </script>
@endpush
