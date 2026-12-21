@extends('layouts.lms')

@section('title', 'Pengiriman Buku')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
    <style>
        .shp-page {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        /* Header */
        .shp-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .shp-title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .shp-title-wrap h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.02em;
        }

        .shp-count-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 600;
            color: #2563eb;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            white-space: nowrap;
        }

        .shp-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .shp-btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 7px 14px;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .shp-btn-outline:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .shp-btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #2563eb;
            color: #ffffff;
            border: 1px solid #2563eb;
            border-radius: 10px;
            padding: 7px 16px;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .shp-btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }

        /* 4 Clickable Status Summary Cards */
        .shp-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .shp-stat-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
            gap: 6px;
            text-decoration: none;
            transition: all 0.15s ease;
            min-width: 0;
        }

        .shp-stat-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.05);
            transform: translateY(-1px);
        }

        .shp-stat-card.is-active {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .shp-stat-label {
            font-size: 0.78rem;
            font-weight: 500;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }

        .shp-stat-value {
            font-size: 1.4rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
        }

        .shp-stat-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            width: fit-content;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.71rem;
            font-weight: 600;
        }

        .pill-pending {
            background: #f1f5f9;
            color: #475569;
        }

        .pill-packing {
            background: #fef3c7;
            color: #b45309;
        }

        .pill-shipping {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .pill-delivered {
            background: #ecfdf5;
            color: #059669;
        }

        .pill-none {
            background: #f8fafc;
            color: #94a3b8;
            border: 1px dashed #cbd5e1;
        }

        /* Table Card */
        .shp-table-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }

        .shp-table-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 15px 18px;
            border-bottom: 1px solid #f1f5f9;
        }

        .shp-table-title {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .shp-table-title h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
        }

        .shp-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .shp-search-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .shp-search-wrap {
            position: relative;
        }

        .shp-search-wrap .bi-search {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.82rem;
            pointer-events: none;
        }

        .shp-search-wrap .form-control {
            width: 245px;
            max-width: 100%;
            height: 36px;
            padding: 0 12px 0 32px;
            font-size: 0.81rem;
            border-radius: 9px;
            border-color: #e2e8f0;
        }

        .shp-filter-select {
            height: 36px;
            padding: 0 30px 0 12px;
            font-size: 0.81rem;
            border-radius: 9px;
            border-color: #e2e8f0;
            width: auto;
            min-width: 165px;
        }

        .shp-tool-btn {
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

        .shp-tool-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }

        /* Proportional Fixed-Layout Table */
        .shp-table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .shp-table {
            width: 100%;
            min-width: 1280px;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 0;
            font-size: 0.81rem;
        }

        .shp-table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.74rem;
            font-weight: 600;
            white-space: nowrap;
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .shp-table tbody td {
            padding: 13px 10px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
            overflow: hidden;
        }

        .shp-table thead th:first-child,
        .shp-table tbody td:first-child {
            padding-left: 18px;
        }

        .shp-table thead th:last-child,
        .shp-table tbody td:last-child {
            padding-right: 18px;
        }

        .shp-table tbody tr:last-child td {
            border-bottom: none;
        }

        .shp-table tbody tr:hover {
            background: #f8fafc;
        }

        .shp-table thead th.al-left,
        .shp-table tbody td.al-left {
            text-align: left;
        }

        .shp-table thead th.al-center,
        .shp-table tbody td.al-center {
            text-align: center;
        }

        .shp-table thead th.al-right,
        .shp-table tbody td.al-right {
            text-align: right;
        }

        .shp-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.73rem;
            font-weight: 700;
            color: #475569;
            white-space: nowrap;
        }

        .shp-subtext {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            margin-top: 2px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .shp-student-cell {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .shp-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #eff6ff;
            color: #2563eb;
            font-size: 0.82rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .shp-student-meta {
            min-width: 0;
            flex: 1 1 auto;
        }

        .shp-student-name-row {
            display: flex;
            align-items: center;
            gap: 6px;
            min-width: 0;
        }

        .shp-student-name {
            font-weight: 700;
            color: #0f172a;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .shp-lang-pill {
            display: inline-flex;
            align-items: center;
            padding: 1px 6px;
            border-radius: 999px;
            font-size: 0.66rem;
            font-weight: 700;
            background: #eff6ff;
            color: #2563eb;
            flex-shrink: 0;
        }

        .shp-branch-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 7px;
            font-size: 0.71rem;
            font-weight: 600;
            background: #eef2ff;
            color: #4338ca;
            border: 1px solid #e0e7ff;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .shp-branch-badge span {
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .shp-book-line {
            display: flex;
            align-items: center;
            gap: 6px;
            min-width: 0;
        }

        .shp-book-name {
            font-weight: 600;
            color: #0f172a;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .shp-qty-chip {
            display: inline-flex;
            align-items: center;
            padding: 1px 6px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 700;
            background: #f1f5f9;
            color: #334155;
            flex-shrink: 0;
        }

        .shp-courier-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 0.71rem;
            font-weight: 700;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .shp-resi-wrap {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: 3px;
            min-width: 0;
        }

        .shp-resi-text {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.74rem;
            color: #475569;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .shp-copy-btn {
            border: 0;
            background: transparent;
            color: #94a3b8;
            font-size: 0.74rem;
            padding: 0 3px;
            flex-shrink: 0;
        }

        .shp-copy-btn:hover {
            color: #334155;
        }

        .shp-copy-btn.is-copied {
            color: #16a34a;
        }

        /* Quick Status Select */
        .shp-status-select {
            font-size: 0.73rem;
            font-weight: 700;
            border-radius: 8px;
            padding: 4px 26px 4px 9px;
            border: 1px solid transparent;
            width: 100%;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .shp-status-select.is-pending {
            background-color: #f1f5f9;
            color: #475569;
            border-color: #cbd5e1;
        }

        .shp-status-select.is-packing {
            background-color: #fef3c7;
            color: #b45309;
            border-color: #fcd34d;
        }

        .shp-status-select.is-shipping {
            background-color: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe;
        }

        .shp-status-select.is-delivered {
            background-color: #ecfdf5;
            color: #059669;
            border-color: #a7f3d0;
        }

        .shp-stock-flag {
            display: block;
            font-size: 0.68rem;
            margin-top: 3px;
            font-weight: 600;
        }

        .shp-stock-flag.is-deducted {
            color: #059669;
        }

        .shp-stock-flag.is-hold {
            color: #94a3b8;
        }

        .shp-row-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 5px;
            white-space: nowrap;
        }

        .shp-send-btn {
            height: 29px;
            padding: 0 10px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 8px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-size: 0.74rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        .shp-send-btn:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .shp-icon-action {
            width: 29px;
            height: 29px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            font-size: 0.8rem;
            padding: 0;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .shp-icon-action:hover {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #cbd5e1;
        }

        .shp-empty {
            text-align: center !important;
            padding: 46px 16px !important;
            color: #64748b;
        }

        .shp-empty i {
            display: block;
            font-size: 1.8rem;
            color: #cbd5e1;
            margin-bottom: 6px;
        }

        /* Footer Pagination */
        .shp-table-footer {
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

        .shp-pagination {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .shp-page-btn {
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

        .shp-page-btn:hover:not(.is-disabled):not(.is-active) {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }

        .shp-page-btn.is-active {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .shp-page-btn.is-disabled {
            color: #cbd5e1;
            pointer-events: none;
        }

        @media (max-width: 1199px) {
            .shp-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .shp-stats-grid {
                grid-template-columns: 1fr;
            }

            .shp-search-wrap .form-control {
                width: 100%;
            }

            .shp-toolbar,
            .shp-search-form,
            .shp-search-wrap {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')

    @php
        $cardParams = fn(string $targetStatus) => array_filter(
            [
                'search' => $search !== '' ? $search : null,
                'branch' => $branch !== '' ? $branch : null,
                'status' => $status === $targetStatus ? null : $targetStatus,
            ],
            fn($v) => $v !== null,
        );
    @endphp

    <div class="shp-page">

        {{-- HEADER --}}
        <div class="shp-header">
            <div class="shp-title-wrap">
                <h1>Pengiriman Buku</h1>
                <span class="shp-count-pill">{{ number_format($summary['total_students'], 0, ',', '.') }} Peserta</span>
                <span class="shp-count-pill" style="color:#475569;background:#f1f5f9;border-color:#e2e8f0;">
                    {{ number_format($summary['total_all'], 0, ',', '.') }} Pengiriman
                </span>
            </div>

            <div class="shp-header-actions">
                <a href="{{ route('princecpp.stocks.index', [], false) }}" class="shp-btn-outline">
                    <i class="bi bi-box-seam"></i> Stok Buku
                </a>
                <a href="{{ route('princecpp.shipments.create', [], false) }}" class="shp-btn-primary">
                    <i class="bi bi-plus-lg"></i> Tambah Pengiriman
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger rounded-3 mb-0 small">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div id="shp-toast" class="alert mb-0 rounded-3 small d-none" role="status" aria-live="polite"></div>

        {{-- 4 STATUS SUMMARY CARDS --}}
        <section class="shp-stats-grid" aria-label="Ringkasan Status Pengiriman">
            <a href="{{ route('princecpp.shipments.index', $cardParams('pending'), false) }}"
                class="shp-stat-card {{ $status === 'pending' ? 'is-active' : '' }}">
                <span class="shp-stat-label">
                    Pending <i class="bi bi-hourglass-split text-secondary"></i>
                </span>
                <div class="shp-stat-value" id="stat-pending">{{ number_format($summary['pending'], 0, ',', '.') }}</div>
                <span class="shp-stat-pill pill-pending">Belum potong stok</span>
            </a>

            <a href="{{ route('princecpp.shipments.index', $cardParams('packing'), false) }}"
                class="shp-stat-card {{ $status === 'packing' ? 'is-active' : '' }}">
                <span class="shp-stat-label">
                    Packing <i class="bi bi-box2 text-warning"></i>
                </span>
                <div class="shp-stat-value" id="stat-packing">{{ number_format($summary['packing'], 0, ',', '.') }}</div>
                <span class="shp-stat-pill pill-packing">Stok keluar aktif</span>
            </a>

            <a href="{{ route('princecpp.shipments.index', $cardParams('shipping'), false) }}"
                class="shp-stat-card {{ $status === 'shipping' ? 'is-active' : '' }}">
                <span class="shp-stat-label">
                    Pengiriman <i class="bi bi-truck text-primary"></i>
                </span>
                <div class="shp-stat-value" id="stat-shipping">{{ number_format($summary['shipping'], 0, ',', '.') }}</div>
                <span class="shp-stat-pill pill-shipping">Dalam perjalanan</span>
            </a>

            <a href="{{ route('princecpp.shipments.index', $cardParams('delivered'), false) }}"
                class="shp-stat-card {{ $status === 'delivered' ? 'is-active' : '' }}">
                <span class="shp-stat-label">
                    Selesai / Sudah Sampai <i class="bi bi-check2-circle text-success"></i>
                </span>
                <div class="shp-stat-value" id="stat-delivered">{{ number_format($summary['delivered'], 0, ',', '.') }}
                </div>
                <span class="shp-stat-pill pill-delivered">Diterima murid</span>
            </a>
        </section>

        {{-- TABEL LIST PESERTA --}}
        <section class="shp-table-card">
            <div class="shp-table-head">
                <div class="shp-table-title">
                    <h2>Daftar Peserta</h2>
                    <span class="shp-count-pill">{{ number_format($students->total(), 0, ',', '.') }} peserta</span>
                </div>

                <div class="shp-toolbar">
                    <form method="GET" action="{{ route('princecpp.shipments.index', [], false) }}"
                        class="shp-search-form">
                        <div class="shp-search-wrap">
                            <i class="bi bi-search"></i>
                            <input type="search" name="search" aria-label="Cari peserta" class="form-control"
                                value="{{ $search }}" placeholder="Cari peserta, cabang, buku, resi...">
                        </div>

                        <select name="branch" class="form-select shp-filter-select" aria-label="Filter cabang"
                            onchange="this.form.submit()">
                            <option value="">Semua Cabang</option>
                            <option value="none" @selected($branch === 'none')>Belum Ada Cabang</option>
                            @foreach ($branches as $branchOption)
                                <option value="{{ $branchOption }}" @selected($branch === $branchOption)>{{ $branchOption }}
                                </option>
                            @endforeach
                        </select>

                        <select name="status" class="form-select shp-filter-select" aria-label="Filter status"
                            onchange="this.form.submit()">
                            <option value="">Semua Peserta</option>
                            <option value="none" @selected($status === 'none')>Belum Ada Pengiriman</option>
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="shp-tool-btn">
                            <i class="bi bi-funnel"></i> Filter
                        </button>

                        @if ($search !== '' || $status !== '' || $branch !== '')
                            <a href="{{ route('princecpp.shipments.index', [], false) }}" class="shp-tool-btn"
                                title="Reset filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </form>

                    <button type="button" class="shp-tool-btn" id="btn-export-shipments">
                        <i class="bi bi-file-earmark-arrow-down"></i> Ekspor
                    </button>
                </div>
            </div>

            <div class="shp-table-scroll">
                <table class="shp-table">
                    <colgroup>
                        <col style="width: 3%;">
                        <col style="width: 17%;">
                        <col style="width: 11%;">
                        <col style="width: 18%;">
                        <col style="width: 12%;">
                        <col style="width: 8%;">
                        <col style="width: 14%;">
                        <col style="width: 17%;">
                    </colgroup>

                    <thead>
                        <tr>
                            <th class="al-left">No.</th>
                            <th class="al-left">Peserta</th>
                            <th class="al-left">Cabang</th>
                            <th class="al-left">Pengiriman & Buku Terakhir</th>
                            <th class="al-left">Ekspedisi / Resi</th>
                            <th class="al-left">Tgl. Kirim</th>
                            <th class="al-left">Status</th>
                            <th class="al-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="shp-table-body">
                        @forelse ($students as $student)
                            @php
                                $mp = $marketingProfiles[$student->id] ?? null;
                                $mpBranch = $mp['branch'] ?? '';
                                $mpRawBranch = $mp['raw_branch'] ?? '';
                                $mpPhone = $mp['phone'] ?? '';

                                $studentShipments = $shipmentsByStudent->get($student->id, collect());
                                $shipmentCount = $studentShipments->count();
                                $activeShipment =
                                    $studentShipments->first(function ($sh) use (
                                        $status,
                                        $branch,
                                        $statuses,
                                        $branches,
                                        $mpBranch,
                                    ) {
                                        $matchStatus =
                                            $status !== '' && array_key_exists($status, $statuses)
                                                ? $sh->status === $status
                                                : true;

                                        $effectiveShBranch = $sh->branch ?: $mpBranch;
                                        $matchBranch = true;
                                        if ($branch === 'none') {
                                            $matchBranch = blank($effectiveShBranch);
                                        } elseif ($branch !== '' && in_array($branch, $branches, true)) {
                                            $matchBranch = $effectiveShBranch === $branch;
                                        }

                                        return $matchStatus && $matchBranch;
                                    }) ?? $studentShipments->first();

                                $effectiveBranch = $activeShipment?->branch ?: ($mpBranch ?: $mpRawBranch);
                                $branchFromMarketing = blank($activeShipment?->branch) && $effectiveBranch !== '';
                                $displaySubtext = $activeShipment?->recipient_phone ?: ($mpPhone ?: $student->email);

                                $firstItem = $activeShipment?->items->first();
                                $extraItems = $activeShipment ? max(0, $activeShipment->items->count() - 1) : 0;
                                $totalQty = $activeShipment ? (int) $activeShipment->items->sum('qty') : 0;
                                $bookSummary = $activeShipment
                                    ? $activeShipment->items
                                        ->map(fn($it) => $it->book_name . ' (x' . $it->qty . ')')
                                        ->implode('; ')
                                    : '';
                                $initials = strtoupper(mb_substr($student->name, 0, 1));
                            @endphp

                            <tr data-student-id="{{ $student->id }}" data-student-name="{{ $student->name }}"
                                data-student-email="{{ $student->email }}"
                                data-student-lang="{{ $student->language ?? '' }}" data-branch="{{ $effectiveBranch }}"
                                data-code="{{ $activeShipment?->shipment_code ?? '' }}" data-books="{{ $bookSummary }}"
                                data-courier="{{ $activeShipment?->courier ?? '' }}"
                                data-resi="{{ $activeShipment?->tracking_number ?? '' }}"
                                data-shipped="{{ $activeShipment?->shipped_at?->format('Y-m-d') ?? '' }}"
                                data-status-label="{{ $activeShipment ? $activeShipment->statusLabel() : 'Belum Ada Pengiriman' }}"
                                data-total-shipments="{{ $shipmentCount }}">

                                <td class="al-left text-muted">{{ $students->firstItem() + $loop->index }}</td>

                                <td class="al-left">
                                    <div class="shp-student-cell">
                                        <span class="shp-avatar">{{ $initials }}</span>
                                        <div class="shp-student-meta">
                                            <div class="shp-student-name-row">
                                                <span class="shp-student-name"
                                                    title="{{ $student->name }}">{{ $student->name }}</span>
                                                @if ($student->language)
                                                    <span class="shp-lang-pill">{{ $student->language }}</span>
                                                @endif
                                            </div>
                                            <span class="shp-subtext" title="{{ $student->email }}">
                                                {{ $displaySubtext }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="al-left">
                                    @if ($effectiveBranch !== '')
                                        <span class="shp-branch-badge"
                                            title="{{ $effectiveBranch }}{{ $branchFromMarketing ? ' (dari Profil / Marketing)' : '' }}">
                                            <i class="bi bi-geo-alt flex-shrink-0"></i>
                                            <span>{{ $effectiveBranch }}</span>
                                        </span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>

                                <td class="al-left">
                                    @if ($activeShipment && $firstItem)
                                        <div class="shp-book-line">
                                            <i class="bi bi-book text-secondary flex-shrink-0"></i>
                                            <span class="shp-book-name"
                                                title="{{ $bookSummary }}">{{ $firstItem->book_name }}</span>
                                            <span class="shp-qty-chip">x{{ $firstItem->qty }}</span>
                                        </div>
                                        <span class="shp-subtext">
                                            <span class="shp-code">{{ $activeShipment->shipment_code }}</span>
                                            @if ($extraItems > 0)
                                                · +{{ $extraItems }} buku ({{ $totalQty }} unit)
                                            @endif
                                            @if ($shipmentCount > 1)
                                                · {{ $shipmentCount }}x kirim
                                            @endif
                                        </span>
                                    @else
                                        <span class="text-muted small">Belum ada pengiriman buku</span>
                                    @endif
                                </td>

                                <td class="al-left">
                                    @if ($activeShipment && ($activeShipment->courier || $activeShipment->tracking_number))
                                        @if ($activeShipment->courier)
                                            <span class="shp-courier-badge"
                                                title="{{ $activeShipment->courier }}">{{ $activeShipment->courier }}</span>
                                        @endif
                                        @if ($activeShipment->tracking_number)
                                            <div class="shp-resi-wrap">
                                                <span class="shp-resi-text"
                                                    title="{{ $activeShipment->tracking_number }}">{{ $activeShipment->tracking_number }}</span>
                                                <button type="button" class="shp-copy-btn"
                                                    data-copy="{{ $activeShipment->tracking_number }}"
                                                    title="Salin no. resi">
                                                    <i class="bi bi-files"></i>
                                                </button>
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                <td class="al-left">
                                    <span data-col="shipped_at"
                                        class="{{ $activeShipment?->shipped_at ? 'fw-medium' : 'text-muted' }}">
                                        {{ $activeShipment?->shipped_at ? $activeShipment->shipped_at->format('d M Y') : '-' }}
                                    </span>
                                    <span class="shp-subtext" data-col="delivered_at">
                                        {{ $activeShipment?->delivered_at ? 'Sampai: ' . $activeShipment->delivered_at->format('d M Y') : '' }}
                                    </span>
                                </td>

                                <td class="al-left">
                                    @if ($activeShipment)
                                        <select class="form-select shp-status-select is-{{ $activeShipment->status }}"
                                            data-endpoint="{{ route('princecpp.shipments.status', $activeShipment, false) }}"
                                            data-csrf="{{ csrf_token() }}" data-prev="{{ $activeShipment->status }}"
                                            aria-label="Ubah status pengiriman {{ $activeShipment->shipment_code }}">
                                            @foreach ($statuses as $key => $label)
                                                <option value="{{ $key }}" @selected($activeShipment->status === $key)>
                                                    {{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <span
                                            class="shp-stock-flag {{ $activeShipment->stock_deducted ? 'is-deducted' : 'is-hold' }}"
                                            data-col="stock_flag">
                                            {{ $activeShipment->stock_deducted ? '● Stok keluar tercatat' : '○ Belum potong stok' }}
                                        </span>
                                    @else
                                        <span class="shp-stat-pill pill-none">Belum Ada</span>
                                    @endif
                                </td>

                                <td class="al-right">
                                    <div class="shp-row-actions">
                                        <a href="{{ route('princecpp.shipments.create', ['student_id' => $student->id], false) }}"
                                            class="shp-send-btn" title="Kirim buku ke {{ $student->name }}">
                                            <i class="bi bi-truck"></i> Kirim Buku
                                        </a>

                                        @if ($activeShipment)
                                            <a href="{{ route('princecpp.shipments.edit', $activeShipment, false) }}"
                                                class="shp-icon-action" title="Edit pengiriman terakhir">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <button type="button" class="shp-icon-action"
                                                title="Riwayat pengiriman ({{ $shipmentCount }})" data-bs-toggle="modal"
                                                data-bs-target="#studentShipmentsModal-{{ $student->id }}">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="shp-empty">
                                    <i class="bi bi-people"></i>
                                    {{ $search !== '' || $status !== '' || $branch !== '' ? 'Tidak ada peserta yang cocok dengan filter.' : 'Belum ada data peserta (role murid).' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- FOOTER & PAGINATION --}}
            @php
                $totalItems = $students->total();
                $currentPage = $students->currentPage();
                $lastPage = max(1, $students->lastPage());
                $startPage = max(1, $currentPage - 1);
                $endPage = min($lastPage, $currentPage + 1);
            @endphp
            <div class="shp-table-footer">
                <div>
                    @if ($totalItems === 0)
                        Menampilkan 0 dari 0 peserta
                    @elseif ($students->firstItem() === $students->lastItem())
                        Menampilkan {{ number_format($students->firstItem(), 0, ',', '.') }} dari
                        {{ number_format($totalItems, 0, ',', '.') }} peserta
                    @else
                        Menampilkan
                        {{ number_format($students->firstItem(), 0, ',', '.') }}–{{ number_format($students->lastItem(), 0, ',', '.') }}
                        dari {{ number_format($totalItems, 0, ',', '.') }} peserta
                    @endif
                </div>

                <div class="shp-pagination">
                    <span class="me-1">Halaman {{ $currentPage }} dari {{ $lastPage }}</span>

                    <a href="{{ $students->previousPageUrl() ?: '#' }}"
                        class="shp-page-btn {{ $students->onFirstPage() ? 'is-disabled' : '' }}"
                        aria-label="Halaman sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </a>

                    @for ($p = $startPage; $p <= $endPage; $p++)
                        <a href="{{ $students->url($p) }}"
                            class="shp-page-btn {{ $p === $currentPage ? 'is-active' : '' }}">
                            {{ $p }}
                        </a>
                    @endfor

                    <a href="{{ $students->nextPageUrl() ?: '#' }}"
                        class="shp-page-btn {{ !$students->hasMorePages() ? 'is-disabled' : '' }}"
                        aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            </div>
        </section>

    </div>

    {{-- MODAL RIWAYAT PENGIRIMAN PER PESERTA --}}
    @foreach ($students as $student)
        @php
            $studentShipments = $shipmentsByStudent->get($student->id, collect());
        @endphp
        @if ($studentShipments->isNotEmpty())
            <div class="modal fade" id="studentShipmentsModal-{{ $student->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                    <div class="modal-content rounded-4 border-0 shadow">
                        <div class="modal-header border-bottom">
                            <div>
                                <h6 class="modal-title fw-bold text-dark mb-0">
                                    Riwayat Pengiriman — {{ $student->name }}
                                </h6>
                                <small class="text-muted">
                                    {{ $student->email }}{{ $student->language ? ' · ' . $student->language : '' }} ·
                                    {{ $studentShipments->count() }} pengiriman
                                </small>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body p-3 d-flex flex-column gap-3">
                            @foreach ($studentShipments as $sh)
                                <div class="border rounded-3 p-3 bg-white">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <div>
                                            <span
                                                class="font-monospace fw-bold text-dark small">{{ $sh->shipment_code }}</span>
                                            <span class="shp-stat-pill pill-{{ $sh->status }} ms-1"
                                                data-modal-status-id="{{ $sh->id }}">
                                                {{ $sh->statusLabel() }}
                                            </span>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                Dibuat: {{ $sh->created_at?->format('d M Y') }}
                                                @if ($sh->shipped_at)
                                                    · Kirim: {{ $sh->shipped_at->format('d M Y') }}
                                                @endif
                                                @if ($sh->delivered_at)
                                                    · Sampai: {{ $sh->delivered_at->format('d M Y') }}
                                                @endif
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center gap-1">
                                            <a href="{{ route('princecpp.shipments.edit', $sh, false) }}"
                                                class="btn btn-sm btn-outline-secondary rounded-3">
                                                <i class="bi bi-pencil"></i> Edit
                                            </a>
                                            <form method="POST"
                                                action="{{ route('princecpp.shipments.destroy', $sh, false) }}"
                                                onsubmit="return confirm('Hapus pengiriman {{ $sh->shipment_code }}? Stok keluar yang sudah terpotong akan dikembalikan ke Stok Buku.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <div class="row g-2 small text-secondary mb-2">
                                        <div class="col-6 col-md-3">
                                            <strong>Cabang:</strong> {{ $sh->branch ?: '-' }}
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <strong>Ekspedisi:</strong> {{ $sh->courier ?: '-' }}
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <strong>Resi:</strong> <span
                                                class="font-monospace">{{ $sh->tracking_number ?: '-' }}</span>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <strong>No. HP:</strong> {{ $sh->recipient_phone ?: '-' }}
                                        </div>
                                        @if ($sh->shipping_address)
                                            <div class="col-12">
                                                <strong>Alamat:</strong> {{ $sh->shipping_address }}
                                            </div>
                                        @endif
                                    </div>

                                    <div class="table-responsive border rounded-3">
                                        <table class="table table-sm mb-0 small align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="ps-3">ISBN</th>
                                                    <th>Nama Buku</th>
                                                    <th class="text-center">Qty</th>
                                                    <th class="text-center pe-3">Terpotong</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($sh->items as $item)
                                                    <tr>
                                                        <td class="ps-3 font-monospace text-muted">
                                                            {{ $item->isbn ?: '-' }}</td>
                                                        <td class="fw-semibold text-dark">{{ $item->book_name }}</td>
                                                        <td class="text-center fw-bold">{{ $item->qty }}</td>
                                                        <td class="text-center pe-3">
                                                            @if ($item->deducted_qty > 0)
                                                                <span
                                                                    class="badge rounded-pill bg-success-subtle text-success">{{ $item->deducted_qty }}
                                                                    unit</span>
                                                            @else
                                                                <span
                                                                    class="badge rounded-pill bg-secondary-subtle text-secondary">Belum</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($sh->notes)
                                        <div class="mt-2 p-2 bg-light rounded-3 small">
                                            <strong class="text-secondary">Catatan:</strong> {{ $sh->notes }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="modal-footer border-top">
                            <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                                data-bs-dismiss="modal">Tutup</button>
                            <a href="{{ route('princecpp.shipments.create', ['student_id' => $student->id], false) }}"
                                class="btn btn-primary rounded-3 btn-sm px-3">
                                <i class="bi bi-plus-lg me-1"></i>Kirim Buku Baru
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toast = document.getElementById('shp-toast');

            function showToast(typeClass, message) {
                if (!toast) return;
                toast.className = 'alert mb-0 rounded-3 small ' + typeClass;
                toast.textContent = message;
            }

            // 1. Salin No. Resi
            document.querySelectorAll('.shp-copy-btn').forEach((btn) => {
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

            // 2. Quick Update Status (otomatis potong / kembalikan stock_out)
            document.querySelectorAll('.shp-status-select').forEach((select) => {
                select.addEventListener('change', async () => {
                    const prevStatus = select.dataset.prev;
                    const nextStatus = select.value;
                    const row = select.closest('tr[data-student-id]');

                    select.disabled = true;

                    try {
                        const res = await fetch(select.dataset.endpoint, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': select.dataset.csrf,
                            },
                            body: JSON.stringify({
                                status: nextStatus
                            }),
                        });

                        const data = await res.json().catch(() => ({}));

                        if (!res.ok || !data.ok) {
                            select.value = prevStatus;
                            showToast('alert-danger', data.message ||
                                'Gagal memperbarui status pengiriman.');
                            return;
                        }

                        select.dataset.prev = data.status;
                        select.classList.remove('is-pending', 'is-packing', 'is-shipping',
                            'is-delivered');
                        select.classList.add('is-' + data.status);

                        if (row) {
                            row.dataset.statusLabel = data.status_label || nextStatus;
                            const flag = row.querySelector('[data-col="stock_flag"]');
                            if (flag) {
                                flag.className = 'shp-stock-flag ' + (data.stock_deducted ?
                                    'is-deducted' : 'is-hold');
                                flag.textContent = data.stock_deducted ?
                                    '● Stok keluar tercatat' : '○ Belum potong stok';
                            }

                            const shippedCell = row.querySelector('[data-col="shipped_at"]');
                            const deliveredCell = row.querySelector(
                            '[data-col="delivered_at"]');
                            if (shippedCell) {
                                shippedCell.textContent = data.shipped_at || '-';
                                shippedCell.className = data.shipped_at ? 'fw-medium' :
                                    'text-muted';
                            }
                            if (deliveredCell) {
                                deliveredCell.textContent = data.delivered_at ? 'Sampai: ' +
                                    data.delivered_at : '';
                            }
                        }

                        if (data.shipment_id) {
                            const modalBadge = document.querySelector(
                                '[data-modal-status-id="' + data.shipment_id + '"]');
                            if (modalBadge) {
                                modalBadge.className = 'shp-stat-pill pill-' + data.status +
                                    ' ms-1';
                                modalBadge.textContent = data.status_label;
                            }
                        }

                        if (data.summary) {
                            const fmt = new Intl.NumberFormat('id-ID');
                            ['pending', 'packing', 'shipping', 'delivered'].forEach((k) => {
                                const el = document.getElementById('stat-' + k);
                                if (el) el.textContent = fmt.format(data.summary[k] ||
                                    0);
                            });
                        }

                        showToast('alert-success', data.message);
                    } catch (err) {
                        select.value = prevStatus;
                        showToast('alert-danger', 'Koneksi gagal saat memperbarui status.');
                    } finally {
                        select.disabled = false;
                    }
                });
            });

            // 3. Ekspor CSV (baris peserta yang tampil)
            const exportBtn = document.getElementById('btn-export-shipments');
            const tbody = document.getElementById('shp-table-body');
            if (exportBtn && tbody) {
                exportBtn.addEventListener('click', () => {
                    const rows = Array.from(tbody.querySelectorAll('tr[data-student-id]'));
                    if (rows.length === 0) {
                        alert('Tidak ada data peserta untuk diekspor.');
                        return;
                    }

                    const esc = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                    const lines = [
                        ['No.', 'Nama Peserta', 'Email', 'Bahasa', 'Cabang', 'Kode Terakhir',
                            'Buku & Qty', 'Ekspedisi', 'No. Resi', 'Tgl. Kirim', 'Status',
                            'Total Pengiriman'
                        ].map(esc).join(',')
                    ];

                    rows.forEach((r, idx) => {
                        lines.push([
                            idx + 1,
                            r.dataset.studentName || '',
                            r.dataset.studentEmail || '',
                            r.dataset.studentLang || '',
                            r.dataset.branch || '',
                            r.dataset.code || '',
                            r.dataset.books || '',
                            r.dataset.courier || '',
                            r.dataset.resi || '',
                            r.dataset.shipped || '',
                            r.dataset.statusLabel || '',
                            r.dataset.totalShipments || '0',
                        ].map(esc).join(','));
                    });

                    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
                        type: 'text/csv;charset=utf-8;'
                    });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'daftar-peserta-pengiriman.csv';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                });
            }
        });
    </script>
@endpush
