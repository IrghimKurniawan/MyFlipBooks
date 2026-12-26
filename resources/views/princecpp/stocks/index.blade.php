@extends('layouts.lms')

@section('title', 'Stok Buku')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
    <style>
        .stk-page {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        /* Header */
        .stk-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .stk-title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .stk-title-wrap h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.02em;
        }

        .stk-count-pill {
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

        .stk-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .stk-btn-outline {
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

        .stk-btn-outline:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .stk-btn-primary {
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

        .stk-btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }

        /* 4 Summary Metric Cards */
        .stk-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .stk-stat-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .stk-stat-label {
            font-size: 0.78rem;
            font-weight: 500;
            color: #64748b;
        }

        .stk-stat-value {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .stk-stat-meta {
            font-size: 0.75rem;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .stk-status-pill {
            display: inline-flex;
            align-items: center;
            width: fit-content;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
        }

        .stk-status-ok {
            background: #dcfce7;
            color: #15803d;
        }

        .stk-status-low {
            background: #fee2e2;
            color: #b91c1c;
        }

        /* 2 Side-by-side Action Cards */
        .stk-actions-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .stk-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }

        .stk-action-card {
            display: flex;
            flex-direction: column;
            gap: 14px;
            height: 100%;
        }

        .stk-action-head {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .stk-icon-box {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .stk-icon-blue {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #dbeafe;
        }

        .stk-icon-green {
            background: #ecfdf5;
            color: #16a34a;
            border: 1px solid #d1fae5;
        }

        .stk-action-head h2 {
            margin: 0;
            font-size: 0.96rem;
            font-weight: 700;
            color: #0f172a;
        }

        .stk-action-head p {
            margin: 2px 0 0;
            font-size: 0.78rem;
            color: #64748b;
            line-height: 1.4;
        }

        .stk-scan-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: auto;
        }

        .stk-scan-row-top {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stk-scan-row-top .form-select {
            width: auto;
            min-width: 140px;
            font-size: 0.82rem;
            border-radius: 9px;
            border-color: #d1d5db;
            padding: 6px 32px 6px 10px;
        }

        .stk-qty-input {
            width: 82px;
            font-size: 0.82rem;
            border-radius: 9px;
            border-color: #d1d5db;
            padding: 6px 10px;
        }

        .stk-scan-row-bottom {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stk-isbn-field {
            position: relative;
            flex: 1 1 auto;
            min-width: 0;
        }

        .stk-isbn-field .form-control {
            font-size: 0.82rem;
            border-radius: 9px;
            border-color: #d1d5db;
            padding: 7px 34px 7px 12px;
        }

        .stk-isbn-field .stk-field-icon {
            position: absolute;
            right: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.9rem;
            pointer-events: none;
        }

        .stk-btn-process {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #2563eb;
            color: #ffffff;
            border: 1px solid #2563eb;
            border-radius: 9px;
            padding: 7px 15px;
            font-size: 0.82rem;
            font-weight: 600;
            white-space: nowrap;
            transition: background 0.15s ease;
        }

        .stk-btn-process:hover {
            background: #1d4ed8;
            color: #ffffff;
        }

        .stk-import-desc {
            font-size: 0.77rem;
            color: #64748b;
            line-height: 1.5;
            margin: 0;
        }

        .stk-import-desc strong {
            color: #475569;
            font-weight: 600;
        }

        .stk-import-form {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: auto;
        }

        .stk-import-form .form-control {
            font-size: 0.82rem;
            border-radius: 9px;
            border-color: #d1d5db;
            padding: 5px 10px;
            min-width: 0;
        }

        .stk-btn-import {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #10b981;
            color: #ffffff;
            border: 1px solid #10b981;
            border-radius: 9px;
            padding: 7px 16px;
            font-size: 0.82rem;
            font-weight: 600;
            white-space: nowrap;
            transition: background 0.15s ease;
        }

        .stk-btn-import:hover {
            background: #059669;
            border-color: #059669;
            color: #ffffff;
        }

        /* Table Card */
        .stk-table-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }

        .stk-table-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 15px 18px;
            border-bottom: 1px solid #f1f5f9;
        }

        .stk-table-title {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stk-table-title h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
        }

        .stk-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .stk-search-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .stk-search-wrap {
            position: relative;
        }

        .stk-search-wrap .bi-search {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.82rem;
            pointer-events: none;
        }

        .stk-search-wrap .form-control {
            width: 260px;
            max-width: 100%;
            height: 36px;
            padding: 0 12px 0 32px;
            font-size: 0.81rem;
            border-radius: 9px;
            border-color: #e2e8f0;
            background: #ffffff;
        }

        .stk-lang-wrap {
            position: relative;
        }

        .stk-lang-wrap .bi-globe2 {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 0.82rem;
            pointer-events: none;
        }

        .stk-lang-wrap .form-select {
            height: 36px;
            padding: 0 30px 0 30px;
            font-size: 0.81rem;
            border-radius: 9px;
            border-color: #e2e8f0;
            width: auto;
            min-width: 142px;
        }

        .stk-tool-btn {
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

        .stk-tool-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }

        .stk-tool-btn i {
            font-size: 0.85rem;
            color: #64748b;
        }

        /* Proportional Fixed-Layout Table */
        .stk-table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .stk-table {
            width: 100%;
            min-width: 1180px;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 0;
            font-size: 0.82rem;
        }

        .stk-table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.74rem;
            font-weight: 600;
            white-space: nowrap;
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .stk-table tbody td {
            padding: 14px 10px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
            overflow: hidden;
        }

        .stk-table thead th:first-child,
        .stk-table tbody td:first-child {
            padding-left: 18px;
        }

        .stk-table thead th:last-child,
        .stk-table tbody td:last-child {
            padding-right: 18px;
        }

        .stk-table tbody tr:last-child td {
            border-bottom: none;
        }

        .stk-table tbody tr:hover {
            background: #f8fafc;
        }

        /* Explicit alignment with high specificity */
        .stk-table thead th.al-left,
        .stk-table tbody td.al-left {
            text-align: left;
        }

        .stk-table thead th.al-center,
        .stk-table tbody td.al-center {
            text-align: center;
        }

        .stk-table thead th.al-right,
        .stk-table tbody td.al-right {
            text-align: right;
        }

        /* Sortable column header button */
        .stk-sort-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: transparent;
            border: 0;
            padding: 0;
            color: inherit;
            font: inherit;
            cursor: pointer;
            white-space: nowrap;
        }

        .stk-sort-btn:hover {
            color: #0f172a;
        }

        .stk-sort-btn i {
            font-size: 0.68rem;
            color: #94a3b8;
        }

        .stk-sort-btn.is-sorted i {
            color: #2563eb;
        }

        /* Cells */
        .stk-isbn-wrap {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            max-width: 100%;
        }

        .stk-isbn-text {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.8rem;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .stk-copy-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            border: 0;
            border-radius: 5px;
            background: transparent;
            color: #94a3b8;
            font-size: 0.78rem;
            padding: 0;
            flex-shrink: 0;
            transition: all 0.15s ease;
        }

        .stk-copy-btn:hover {
            background: #f1f5f9;
            color: #334155;
        }

        .stk-copy-btn.is-copied {
            color: #16a34a;
        }

        .stk-book-cell {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .stk-book-icon {
            color: #64748b;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .stk-book-meta {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .stk-book-title {
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .stk-book-sub {
            font-size: 0.73rem;
            color: #64748b;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .stk-ebook-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            width: fit-content;
            max-width: 100%;
            margin-top: 3px;
            padding: 1px 7px;
            border-radius: 6px;
            font-size: 0.69rem;
            font-weight: 600;
            color: #15803d;
            background: #ecfdf5;
            border: 1px solid #bbf7d0;
            line-height: 1.35;
        }

        .stk-ebook-pill i {
            font-size: 0.78rem;
            flex-shrink: 0;
        }

        .stk-lang-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #eff6ff;
            color: #2563eb;
            white-space: nowrap;
        }

        .stk-tabular {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .stk-num-in {
            font-weight: 700;
            color: #0f172a;
        }

        .stk-num-out {
            font-weight: 500;
            color: #475569;
        }

        .stk-stock-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .stk-stock-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .stk-stock-badge.stk-status-ok {
            background: #ecfdf5;
            color: #059669;
        }

        .stk-stock-badge.stk-status-ok .stk-stock-dot {
            background: #10b981;
        }

        .stk-stock-badge.stk-status-low {
            background: #fef2f2;
            color: #dc2626;
        }

        .stk-stock-badge.stk-status-low .stk-stock-dot {
            background: #ef4444;
        }

        .stk-money {
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .stk-vendor-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 7px;
            font-size: 0.71rem;
            font-weight: 700;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .stk-vendor-badge i {
            font-size: 0.74rem;
            color: #64748b;
            flex-shrink: 0;
        }

        .stk-row-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            white-space: nowrap;
        }

        .stk-icon-action {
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

        .stk-icon-action:hover {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #cbd5e1;
        }

        .stk-empty {
            text-align: center !important;
            padding: 46px 16px !important;
            color: #64748b;
        }

        .stk-empty i {
            display: block;
            font-size: 1.8rem;
            color: #cbd5e1;
            margin-bottom: 6px;
        }

        /* Footer Pagination */
        .stk-table-footer {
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

        .stk-pagination {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .stk-page-btn {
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

        .stk-page-btn:hover:not(.is-disabled):not(.is-active) {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }

        .stk-page-btn.is-active {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .stk-page-btn.is-disabled {
            color: #cbd5e1;
            pointer-events: none;
            background: #ffffff;
        }

        .cpp-row-flash {
            animation: cppRowFlash 1.4s ease;
        }

        @keyframes cppRowFlash {
            0% {
                background-color: #dcfce7;
            }

            100% {
                background-color: transparent;
            }
        }

        /* Responsive */
        @media (max-width: 1199px) {
            .stk-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .stk-actions-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .stk-stats-grid {
                grid-template-columns: 1fr;
            }

            .stk-search-wrap .form-control {
                width: 100%;
            }

            .stk-toolbar,
            .stk-search-form,
            .stk-search-wrap {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')

    @php
        $linkedEbooks = collect($linkedEbooks ?? []);
        $langSubtitleMap = [
            'CN' => 'Buku Mandarin',
            'ZH' => 'Buku Mandarin',
            'MANDARIN' => 'Buku Mandarin',
            'EN' => 'Buku Inggris',
            'ENGLISH' => 'Buku Inggris',
            'INGGRIS' => 'Buku Inggris',
            'KR' => 'Buku Korea',
            'KO' => 'Buku Korea',
            'KOREA' => 'Buku Korea',
            'JP' => 'Buku Jepang',
            'JA' => 'Buku Jepang',
            'JEPANG' => 'Buku Jepang',
            'ID' => 'Buku Indonesia',
            'FR' => 'Buku Prancis',
            'DE' => 'Buku Jerman',
            'AR' => 'Buku Arab',
        ];
    @endphp

    <div class="stk-page">

        {{-- HEADER --}}
        <div class="stk-header">
            <div class="stk-title-wrap">
                <h1>Stok Buku</h1>
                <span class="stk-count-pill" id="stat-header-pill">{{ number_format($summary['total_titles'], 0, ',', '.') }}
                    Judul Buku</span>
            </div>

            <div class="stk-header-actions">
                <a href="{{ route('princecpp.isbns.index', [], false) }}" class="stk-btn-outline">
                    <i class="bi bi-upc-scan"></i> Master ISBN
                </a>
                <a href="{{ route('princecpp.stocks.create', [], false) }}" class="stk-btn-primary">
                    <i class="bi bi-plus-lg"></i> Tambah Buku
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

        {{-- 4 SUMMARY CARDS --}}
        <section class="stk-stats-grid" aria-label="Ringkasan Stok Buku">
            <div class="stk-stat-card">
                <span class="stk-stat-label">Total Judul Buku</span>
                <div class="stk-stat-value" id="stat-total-titles">
                    {{ number_format($summary['total_titles'], 0, ',', '.') }}
                </div>
                <span class="stk-stat-meta" id="stat-titles-meta">
                    {{ number_format($summary['total_titles'], 0, ',', '.') }} judul sesuai pencarian
                </span>
            </div>

            <div class="stk-stat-card">
                <span class="stk-stat-label">Total Stok Akhir</span>
                <div class="stk-stat-value" id="stat-total-ending" data-raw="{{ $summary['total_ending_stock'] }}">
                    {{ number_format($summary['total_ending_stock'], 0, ',', '.') }}
                </div>
                <span class="stk-status-pill {{ $summary['total_ending_stock'] > 0 ? 'stk-status-ok' : 'stk-status-low' }}"
                    id="stat-ending-badge">
                    {{ $summary['total_ending_stock'] > 0 ? 'Unit tersedia' : 'Stok kosong' }}
                </span>
            </div>

            <div class="stk-stat-card">
                <span class="stk-stat-label">Buku Masuk / Keluar</span>
                <div class="stk-stat-value" id="stat-in-out" data-in="{{ $summary['total_in'] }}"
                    data-out="{{ $summary['total_out'] }}">
                    {{ number_format($summary['total_in'], 0, ',', '.') }} /
                    {{ number_format($summary['total_out'], 0, ',', '.') }}
                </div>
                <span class="stk-stat-meta">Sirkulasi stok</span>
            </div>

            <div class="stk-stat-card">
                <span class="stk-stat-label">Total Nilai Stok</span>
                <div class="stk-stat-value" id="stat-total-value" data-raw="{{ $summary['total_value'] }}">
                    Rp {{ number_format($summary['total_value'], 2, ',', '.') }}
                </div>
                <span class="stk-stat-meta">
                    @if ($summary['vendor_count'] === 1 && $summary['single_vendor'])
                        1 vendor: {{ $summary['single_vendor'] }}
                    @elseif ($summary['vendor_count'] > 1)
                        {{ number_format($summary['vendor_count'], 0, ',', '.') }} vendor terdaftar
                    @else
                        Belum ada vendor
                    @endif
                </span>
            </div>
        </section>

        {{-- 2 ACTION CARDS: SCAN BARCODE & IMPORT EXCEL --}}
        <section class="stk-actions-grid">
            {{-- SCAN BARCODE / ISBN --}}
            <div class="stk-card stk-action-card">
                <div class="stk-action-head">
                    <span class="stk-icon-box stk-icon-blue">
                        <i class="bi bi-upc-scan"></i>
                    </span>
                    <div>
                        <h2>Scan Barcode / ISBN</h2>
                        <p>Arahkan kursor lalu tembak barcode buku untuk update stok otomatis.</p>
                    </div>
                </div>

                <form id="cpp-quick-scan-form" class="stk-scan-form"
                    data-endpoint="{{ route('princecpp.stocks.quick-scan', [], false) }}" data-csrf="{{ csrf_token() }}">
                    <div class="stk-scan-row-top">
                        <select id="quick-scan-direction" class="form-select" aria-label="Arah mutasi stok">
                            <option value="in">Stok Masuk (+)</option>
                            <option value="out">Stok Keluar (-)</option>
                        </select>

                        <input type="number" id="quick-scan-qty" class="form-control stk-qty-input" min="1"
                            max="10000" step="1" value="1" aria-label="Jumlah qty" title="Qty per scan">
                    </div>

                    <div class="stk-scan-row-bottom">
                        <div class="stk-isbn-field">
                            <input type="text" id="quick-scan-isbn" class="form-control"
                                placeholder="Scan barcode / ISBN lalu Enter..." aria-label="Scan barcode ISBN"
                                autocomplete="off">
                            <i class="bi bi-upc-scan stk-field-icon"></i>
                        </div>

                        <button type="submit" class="stk-btn-process" id="quick-scan-submit">
                            <i class="bi bi-lightning-charge"></i> Proses
                        </button>
                    </div>
                </form>

                <div id="quick-scan-feedback" class="alert mb-0 small d-none" role="status" aria-live="polite"></div>
            </div>

            {{-- IMPORT EXCEL --}}
            <div class="stk-card stk-action-card">
                <div class="stk-action-head">
                    <span class="stk-icon-box stk-icon-green">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                    </span>
                    <div>
                        <h2>Import Excel</h2>
                    </div>
                </div>

                <p class="stk-import-desc">
                    Format XLSX / XLS, maks. 10 MB. Header wajib: <strong>NAMA BUKU, MASUK, KELUAR, HARGA JUAL</strong>.<br>
                    Opsional: <strong>ISBN, BAHASA, VENDOR</strong>
                </p>

                <form method="POST" action="{{ route('princecpp.stocks.import', [], false) }}"
                    enctype="multipart/form-data" class="stk-import-form"
                    onsubmit="return confirm('Import akan memperbarui stok buku yang sudah ada. Lanjutkan?')">
                    @csrf

                    <input type="file" name="file" id="cpp-stock-file" aria-label="File Excel" class="form-control"
                        accept=".xlsx,.xls" required>

                    <button class="stk-btn-import" type="submit">
                        <i class="bi bi-upload"></i> Import
                    </button>
                </form>
            </div>
        </section>

        {{-- TABEL DAFTAR STOK --}}
        <section class="stk-table-card">
            <div class="stk-table-head">
                <div class="stk-table-title">
                    <h2>Daftar Stok</h2>
                    <span class="stk-count-pill">{{ number_format($stocks->total(), 0, ',', '.') }} data</span>
                </div>

                <div class="stk-toolbar">
                    <form method="GET" action="{{ route('princecpp.stocks.index', [], false) }}"
                        class="stk-search-form">
                        <div class="stk-search-wrap">
                            <i class="bi bi-search"></i>
                            <input type="search" name="search" aria-label="Cari buku" class="form-control"
                                value="{{ $search }}" placeholder="Cari nama buku, ISBN, atau vendor...">
                        </div>

                        <div class="stk-lang-wrap">
                            <i class="bi bi-globe2"></i>
                            <select name="type" class="form-select" aria-label="Filter Bahasa"
                                onchange="this.form.submit()">
                                <option value="">Semua Bahasa</option>
                                @foreach ($types as $item)
                                    <option value="{{ $item }}" @selected($type === $item)>
                                        {{ $item }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="stk-tool-btn">
                            <i class="bi bi-funnel"></i> Filter
                        </button>

                        @if ($search !== '' || $type !== '')
                            <a href="{{ route('princecpp.stocks.index', [], false) }}" class="stk-tool-btn"
                                title="Reset filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </form>

                    <a href="{{ route('princecpp.stocks.create', [], false) }}" class="stk-tool-btn">
                        <i class="bi bi-plus-lg"></i> Tambah Stok
                    </a>

                    <button type="button" class="stk-tool-btn" id="btn-export-csv">
                        <i class="bi bi-file-earmark-arrow-down"></i> Ekspor
                    </button>
                </div>
            </div>

            <div class="stk-table-scroll">
                <table class="stk-table" id="stk-data-table">
                    <colgroup>
                        <col style="width: 4%;">
                        <col style="width: 13%;">
                        <col style="width: 15.5%;">
                        <col style="width: 7%;">
                        <col style="width: 6.5%;">
                        <col style="width: 6.5%;">
                        <col style="width: 8.5%;">
                        <col style="width: 9.5%;">
                        <col style="width: 10.5%;">
                        <col style="width: 10%;">
                        <col style="width: 9%;">
                    </colgroup>

                    <thead>
                        <tr>
                            <th class="al-left">No.</th>
                            <th class="al-left">
                                <button type="button" class="stk-sort-btn" data-sort="isbn" data-type="text">
                                    ISBN <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-left">
                                <button type="button" class="stk-sort-btn" data-sort="name" data-type="text">
                                    Nama Buku <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-left">
                                <button type="button" class="stk-sort-btn" data-sort="lang" data-type="text">
                                    Bahasa <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-left">
                                <button type="button" class="stk-sort-btn" data-sort="in" data-type="number">
                                    Masuk <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-left">
                                <button type="button" class="stk-sort-btn" data-sort="out" data-type="number">
                                    Keluar <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-left">
                                <button type="button" class="stk-sort-btn" data-sort="ending" data-type="number">
                                    Stok Akhir <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-right">
                                <button type="button" class="stk-sort-btn" data-sort="price" data-type="number">
                                    Harga Jual <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-right">
                                <button type="button" class="stk-sort-btn" data-sort="total" data-type="number">
                                    Total Harga Jual <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-left">
                                <button type="button" class="stk-sort-btn" data-sort="vendor" data-type="text">
                                    Vendor <i class="bi bi-chevron-expand"></i>
                                </button>
                            </th>
                            <th class="al-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="stk-table-body">
                        @forelse ($stocks as $stock)
                            @php
                                $langKey = strtoupper(trim((string) $stock->type));
                                $bookSub =
                                    $langKey !== '' ? $langSubtitleMap[$langKey] ?? 'Buku ' . $stock->type : null;
                                $linkedEbookTitle = $stock->book_id ? $linkedEbooks->get($stock->book_id) : null;
                            @endphp
                            <tr data-stock-id="{{ $stock->id }}" data-isbn="{{ $stock->isbn ?? '' }}"
                                data-name="{{ $stock->book_name }}" data-ebook="{{ $linkedEbookTitle ?? '' }}"
                                data-lang="{{ $stock->type ?? '' }}" data-stock-in="{{ (int) $stock->stock_in }}"
                                data-stock-out="{{ (int) $stock->stock_out }}"
                                data-ending-stock="{{ (int) $stock->ending_stock }}"
                                data-selling-price="{{ (float) $stock->selling_price }}"
                                data-total-price="{{ (float) $stock->total_selling_price }}"
                                data-vendor="{{ $stock->vendor ?? '' }}">
                                <td class="al-left stk-tabular text-muted" data-col="row_no">
                                    {{ $stocks->firstItem() + $loop->index }}
                                </td>

                                <td class="al-left">
                                    @if ($stock->isbn)
                                        <div class="stk-isbn-wrap">
                                            <span class="stk-isbn-text"
                                                title="{{ $stock->isbn }}">{{ $stock->isbn }}</span>
                                            <button type="button" class="stk-copy-btn" data-copy="{{ $stock->isbn }}"
                                                title="Salin ISBN" aria-label="Salin ISBN">
                                                <i class="bi bi-files"></i>
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                <td class="al-left">
                                    <div class="stk-book-cell">
                                        <i class="bi bi-book stk-book-icon"></i>
                                        <div class="stk-book-meta">
                                            <span class="stk-book-title"
                                                title="{{ $stock->book_name }}">{{ $stock->book_name }}</span>
                                            @if ($bookSub)
                                                <span class="stk-book-sub">{{ $bookSub }}</span>
                                            @endif
                                            @if ($linkedEbookTitle)
                                                <span class="stk-ebook-pill"
                                                    title="Tertaut ke e-book: {{ $linkedEbookTitle }}">
                                                    <i class="bi bi-link-45deg"></i>
                                                    <span class="text-truncate">{{ $linkedEbookTitle }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="al-left">
                                    @if ($stock->type)
                                        <span class="stk-lang-badge">{{ $stock->type }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                <td class="al-left stk-tabular stk-num-in" data-col="stock_in">
                                    {{ number_format($stock->stock_in, 0, ',', '.') }}
                                </td>

                                <td class="al-left stk-tabular stk-num-out" data-col="stock_out">
                                    {{ number_format($stock->stock_out, 0, ',', '.') }}
                                </td>

                                <td class="al-left" data-col="ending_stock">
                                    <span
                                        class="stk-stock-badge {{ $stock->ending_stock > 0 ? 'stk-status-ok' : 'stk-status-low' }}">
                                        <span class="stk-stock-dot"></span>
                                        <span
                                            data-col="ending_text">{{ number_format($stock->ending_stock, 0, ',', '.') }}
                                            unit</span>
                                    </span>
                                </td>

                                <td class="al-right stk-money">
                                    Rp {{ number_format($stock->selling_price, 2, ',', '.') }}
                                </td>

                                <td class="al-right stk-money" data-col="total_selling_price">
                                    Rp {{ number_format($stock->total_selling_price, 2, ',', '.') }}
                                </td>

                                <td class="al-left">
                                    @if ($stock->vendor)
                                        <span class="stk-vendor-badge" title="{{ $stock->vendor }}">
                                            <i class="bi bi-building"></i>
                                            <span class="text-truncate">{{ $stock->vendor }}</span>
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                <td class="al-right">
                                    <div class="stk-row-actions">
                                        <a href="{{ route('princecpp.stocks.edit', $stock, false) }}"
                                            class="stk-icon-action" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <button type="button" class="stk-icon-action" title="Lihat Detail"
                                            data-bs-toggle="modal"
                                            data-bs-target="#stockDetailModal-{{ $stock->id }}">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <div class="dropdown">
                                            <button type="button" class="stk-icon-action" data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false"
                                                title="Aksi lainnya">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul
                                                class="dropdown-menu dropdown-menu-end shadow-sm border rounded-3 py-1 small">
                                                <li>
                                                    <a class="dropdown-item"
                                                        href="{{ route('princecpp.stocks.edit', $stock, false) }}">
                                                        <i class="bi bi-pencil-square me-2 text-secondary"></i>Edit Stok
                                                    </a>
                                                </li>
                                                <li>
                                                    <hr class="dropdown-divider my-1">
                                                </li>
                                                <li>
                                                    <form method="POST"
                                                        action="{{ route('princecpp.stocks.destroy', $stock, false) }}"
                                                        onsubmit="return confirm('Hapus data stok buku ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="bi bi-trash3 me-2"></i>Hapus
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="stk-empty">
                                    <i class="bi bi-inbox"></i>
                                    {{ $search !== '' || $type !== '' ? 'Tidak ada buku yang cocok.' : 'Belum ada data stok buku.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- FOOTER & PAGINATION --}}
            @php
                $totalItems = $stocks->total();
                $currentPage = $stocks->currentPage();
                $lastPage = max(1, $stocks->lastPage());
                $startPage = max(1, $currentPage - 1);
                $endPage = min($lastPage, $currentPage + 1);
            @endphp
            <div class="stk-table-footer">
                <div>
                    @if ($totalItems === 0)
                        Menampilkan 0 dari 0 data
                    @elseif ($stocks->firstItem() === $stocks->lastItem())
                        Menampilkan {{ number_format($stocks->firstItem(), 0, ',', '.') }} dari
                        {{ number_format($totalItems, 0, ',', '.') }} data
                    @else
                        Menampilkan
                        {{ number_format($stocks->firstItem(), 0, ',', '.') }}–{{ number_format($stocks->lastItem(), 0, ',', '.') }}
                        dari {{ number_format($totalItems, 0, ',', '.') }} data
                    @endif
                </div>

                <div class="stk-pagination">
                    <span class="me-1">Halaman {{ $currentPage }} dari {{ $lastPage }}</span>

                    <a href="{{ $stocks->previousPageUrl() ?: '#' }}"
                        class="stk-page-btn {{ $stocks->onFirstPage() ? 'is-disabled' : '' }}"
                        aria-label="Halaman sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </a>

                    @for ($p = $startPage; $p <= $endPage; $p++)
                        <a href="{{ $stocks->url($p) }}"
                            class="stk-page-btn {{ $p === $currentPage ? 'is-active' : '' }}">
                            {{ $p }}
                        </a>
                    @endfor

                    <a href="{{ $stocks->nextPageUrl() ?: '#' }}"
                        class="stk-page-btn {{ !$stocks->hasMorePages() ? 'is-disabled' : '' }}"
                        aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            </div>
        </section>

    </div>

    {{-- MODAL DETAIL STOK --}}
    @foreach ($stocks as $stock)
        @php
            $modalEbookTitle = $stock->book_id ? $linkedEbooks->get($stock->book_id) : null;
        @endphp
        <div class="modal fade" id="stockDetailModal-{{ $stock->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header border-bottom">
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0">{{ $stock->book_name }}</h6>
                            <small class="text-muted font-monospace">{{ $stock->isbn ?: 'Tanpa ISBN' }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-3">
                        <div class="row g-2 small">
                            <div class="col-6">
                                <div class="text-muted">Bahasa</div>
                                <div class="fw-semibold text-dark">{{ $stock->type ?: '-' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Vendor</div>
                                <div class="fw-semibold text-dark">{{ $stock->vendor ?: '-' }}</div>
                            </div>
                            <div class="col-4 mt-3">
                                <div class="text-muted">Masuk</div>
                                <div class="fw-bold text-dark" data-modal-col="stock_in">
                                    {{ number_format($stock->stock_in, 0, ',', '.') }}</div>
                            </div>
                            <div class="col-4 mt-3">
                                <div class="text-muted">Keluar</div>
                                <div class="fw-bold text-dark" data-modal-col="stock_out">
                                    {{ number_format($stock->stock_out, 0, ',', '.') }}</div>
                            </div>
                            <div class="col-4 mt-3">
                                <div class="text-muted">Stok Akhir</div>
                                <div class="fw-bold {{ $stock->ending_stock > 0 ? 'text-success' : 'text-danger' }}"
                                    data-modal-col="ending_stock">{{ number_format($stock->ending_stock, 0, ',', '.') }}
                                    unit</div>
                            </div>
                            <div class="col-6 mt-3">
                                <div class="text-muted">Harga Jual</div>
                                <div class="fw-semibold text-dark">Rp
                                    {{ number_format($stock->selling_price, 2, ',', '.') }}</div>
                            </div>
                            <div class="col-6 mt-3">
                                <div class="text-muted">Total Harga Jual</div>
                                <div class="fw-bold text-dark" data-modal-col="total_selling_price">Rp
                                    {{ number_format($stock->total_selling_price, 2, ',', '.') }}</div>
                            </div>
                            <div class="col-12 mt-3 pt-2 border-top">
                                <div class="text-muted">Pasangan E-book</div>
                                @if ($modalEbookTitle)
                                    <div class="fw-semibold text-success">
                                        <i class="bi bi-link-45deg me-1"></i>{{ $modalEbookTitle }}
                                    </div>
                                @else
                                    <div class="text-muted">Belum ditautkan</div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                            data-bs-dismiss="modal">Tutup</button>
                        <a href="{{ route('princecpp.stocks.edit', $stock, false) }}"
                            class="btn btn-primary rounded-3 btn-sm px-3">
                            <i class="bi bi-pencil me-1"></i>Edit Stok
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
            const intFmt = new Intl.NumberFormat('id-ID');
            const moneyFmt = new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });

            // 1. Salin ISBN ke clipboard
            document.querySelectorAll('.stk-copy-btn').forEach((btn) => {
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
                        btn.title = 'Tersalin!';

                        setTimeout(() => {
                            btn.classList.remove('is-copied');
                            if (icon) icon.className = 'bi bi-files';
                            btn.title = 'Salin ISBN';
                        }, 1200);
                    } catch (e) {}
                });
            });

            // 2. Sortir kolom (baris di halaman aktif)
            const tbody = document.getElementById('stk-table-body');
            const sortButtons = document.querySelectorAll('.stk-sort-btn');
            let currentSortKey = '';
            let currentSortDir = 'asc';

            function getSortValue(row, key) {
                switch (key) {
                    case 'isbn':
                        return (row.dataset.isbn || '').toLowerCase();
                    case 'name':
                        return (row.dataset.name || '').toLowerCase();
                    case 'lang':
                        return (row.dataset.lang || '').toLowerCase();
                    case 'vendor':
                        return (row.dataset.vendor || '').toLowerCase();
                    case 'in':
                        return Number(row.dataset.stockIn || 0);
                    case 'out':
                        return Number(row.dataset.stockOut || 0);
                    case 'ending':
                        return Number(row.dataset.endingStock || 0);
                    case 'price':
                        return Number(row.dataset.sellingPrice || 0);
                    case 'total':
                        return Number(row.dataset.totalPrice || 0);
                    default:
                        return '';
                }
            }

            sortButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!tbody) return;
                    const rows = Array.from(tbody.querySelectorAll('tr[data-stock-id]'));
                    if (rows.length < 2) return;

                    const key = btn.dataset.sort;
                    const isNum = btn.dataset.type === 'number';
                    if (currentSortKey === key) {
                        currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
                    } else {
                        currentSortKey = key;
                        currentSortDir = 'asc';
                    }

                    sortButtons.forEach((b) => {
                        b.classList.remove('is-sorted');
                        const ic = b.querySelector('i');
                        if (ic) ic.className = 'bi bi-chevron-expand';
                    });
                    btn.classList.add('is-sorted');
                    const activeIcon = btn.querySelector('i');
                    if (activeIcon) {
                        activeIcon.className = currentSortDir === 'asc' ? 'bi bi-chevron-up' :
                            'bi bi-chevron-down';
                    }

                    const firstNo = parseInt(rows[0].querySelector('[data-col="row_no"]')
                        ?.textContent || '1', 10) || 1;
                    const baseNo = Math.min(...rows.map((r) => parseInt(r.querySelector(
                        '[data-col="row_no"]')?.textContent || '1', 10) || firstNo));

                    rows.sort((a, b) => {
                        const va = getSortValue(a, key);
                        const vb = getSortValue(b, key);
                        let cmp = isNum ? (va - vb) : String(va).localeCompare(String(vb),
                            'id');
                        return currentSortDir === 'asc' ? cmp : -cmp;
                    });

                    rows.forEach((r, idx) => {
                        const noCell = r.querySelector('[data-col="row_no"]');
                        if (noCell) noCell.textContent = String(baseNo + idx);
                        tbody.appendChild(r);
                    });
                });
            });

            // 3. Ekspor CSV dari data yang tampil di halaman
            const exportBtn = document.getElementById('btn-export-csv');
            if (exportBtn && tbody) {
                exportBtn.addEventListener('click', () => {
                    const rows = Array.from(tbody.querySelectorAll('tr[data-stock-id]'));
                    if (rows.length === 0) {
                        alert('Tidak ada data untuk diekspor.');
                        return;
                    }

                    const esc = (val) => '"' + String(val ?? '').replace(/"/g, '""') + '"';
                    const lines = [
                        ['No.', 'ISBN', 'Nama Buku', 'Bahasa', 'Masuk', 'Keluar', 'Stok Akhir',
                            'Harga Jual', 'Total Harga Jual', 'Vendor', 'Pasangan E-book'
                        ].map(esc).join(',')
                    ];

                    rows.forEach((r, i) => {
                        lines.push([
                            i + 1,
                            r.dataset.isbn || '',
                            r.dataset.name || '',
                            r.dataset.lang || '',
                            r.dataset.stockIn || '0',
                            r.dataset.stockOut || '0',
                            r.dataset.endingStock || '0',
                            r.dataset.sellingPrice || '0',
                            r.dataset.totalPrice || '0',
                            r.dataset.vendor || '',
                            r.dataset.ebook || '',
                        ].map(esc).join(','));
                    });

                    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
                        type: 'text/csv;charset=utf-8;'
                    });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'stok-buku.csv';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                });
            }

            // 4. Quick Scan Barcode / ISBN
            const form = document.getElementById('cpp-quick-scan-form');
            const isbnInput = document.getElementById('quick-scan-isbn');
            const directionSelect = document.getElementById('quick-scan-direction');
            const qtyInput = document.getElementById('quick-scan-qty');
            const submitBtn = document.getElementById('quick-scan-submit');
            const feedback = document.getElementById('quick-scan-feedback');

            if (!form || !isbnInput || !feedback) return;

            function playBeep(success) {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    const ctx = new Ctx();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = success ? 880 : 280;
                    gain.gain.value = 0.08;
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + (success ? 0.1 : 0.22));
                } catch (e) {}
            }

            function showFeedback(typeClass, message, actionHref, actionLabel) {
                feedback.className =
                    'alert mb-0 small d-flex flex-wrap align-items-center justify-content-between gap-2 ' +
                    typeClass;
                feedback.textContent = '';

                const msgSpan = document.createElement('span');
                msgSpan.textContent = message;
                feedback.appendChild(msgSpan);

                if (actionHref && actionLabel) {
                    const link = document.createElement('a');
                    link.href = actionHref;
                    link.className = 'btn btn-sm btn-primary text-nowrap';
                    link.textContent = actionLabel;
                    feedback.appendChild(link);
                }
            }

            function updateSummaryCards(deltaIn, deltaOut, deltaEnd, deltaValue) {
                const endEl = document.getElementById('stat-total-ending');
                const endBadge = document.getElementById('stat-ending-badge');
                const inOutEl = document.getElementById('stat-in-out');
                const valEl = document.getElementById('stat-total-value');

                if (endEl) {
                    const nextEnd = (parseInt(endEl.dataset.raw || '0', 10) || 0) + deltaEnd;
                    endEl.dataset.raw = String(nextEnd);
                    endEl.textContent = intFmt.format(nextEnd);

                    if (endBadge) {
                        endBadge.classList.remove('stk-status-ok', 'stk-status-low');
                        endBadge.classList.add(nextEnd > 0 ? 'stk-status-ok' : 'stk-status-low');
                        endBadge.textContent = nextEnd > 0 ? 'Unit tersedia' : 'Stok kosong';
                    }
                }

                if (inOutEl) {
                    const nextIn = (parseInt(inOutEl.dataset.in || '0', 10) || 0) + deltaIn;
                    const nextOut = (parseInt(inOutEl.dataset.out || '0', 10) || 0) + deltaOut;
                    inOutEl.dataset.in = String(nextIn);
                    inOutEl.dataset.out = String(nextOut);
                    inOutEl.textContent = intFmt.format(nextIn) + ' / ' + intFmt.format(nextOut);
                }

                if (valEl) {
                    const nextVal = (parseFloat(valEl.dataset.raw || '0') || 0) + deltaValue;
                    valEl.dataset.raw = String(nextVal);
                    valEl.textContent = 'Rp ' + moneyFmt.format(nextVal);
                }
            }

            function updateTableRow(stock) {
                const row = document.querySelector('tr[data-stock-id="' + stock.id + '"]');
                if (!row) return;

                const oldIn = parseInt(row.dataset.stockIn || '0', 10) || 0;
                const oldOut = parseInt(row.dataset.stockOut || '0', 10) || 0;
                const oldEnd = parseInt(row.dataset.endingStock || '0', 10) || 0;
                const price = parseFloat(row.dataset.sellingPrice || '0') || 0;
                const newTotal = stock.ending_stock * price;

                row.dataset.stockIn = String(stock.stock_in);
                row.dataset.stockOut = String(stock.stock_out);
                row.dataset.endingStock = String(stock.ending_stock);
                row.dataset.totalPrice = String(newTotal);

                const inCell = row.querySelector('[data-col="stock_in"]');
                const outCell = row.querySelector('[data-col="stock_out"]');
                const endBadge = row.querySelector('[data-col="ending_stock"] .stk-stock-badge');
                const endText = row.querySelector('[data-col="ending_text"]');
                const totalCell = row.querySelector('[data-col="total_selling_price"]');

                if (inCell) inCell.textContent = intFmt.format(stock.stock_in);
                if (outCell) outCell.textContent = intFmt.format(stock.stock_out);
                if (endBadge) {
                    endBadge.classList.remove('stk-status-low', 'stk-status-ok');
                    endBadge.classList.add(stock.ending_stock > 0 ? 'stk-status-ok' : 'stk-status-low');
                }
                if (endText) endText.textContent = intFmt.format(stock.ending_stock) + ' unit';
                if (totalCell) totalCell.textContent = 'Rp ' + stock.total_selling_price;

                const modal = document.getElementById('stockDetailModal-' + stock.id);
                if (modal) {
                    const mIn = modal.querySelector('[data-modal-col="stock_in"]');
                    const mOut = modal.querySelector('[data-modal-col="stock_out"]');
                    const mEnd = modal.querySelector('[data-modal-col="ending_stock"]');
                    const mTot = modal.querySelector('[data-modal-col="total_selling_price"]');
                    if (mIn) mIn.textContent = intFmt.format(stock.stock_in);
                    if (mOut) mOut.textContent = intFmt.format(stock.stock_out);
                    if (mEnd) {
                        mEnd.textContent = intFmt.format(stock.ending_stock) + ' unit';
                        mEnd.classList.remove('text-success', 'text-danger');
                        mEnd.classList.add(stock.ending_stock > 0 ? 'text-success' : 'text-danger');
                    }
                    if (mTot) mTot.textContent = 'Rp ' + stock.total_selling_price;
                }

                const deltaEnd = stock.ending_stock - oldEnd;
                updateSummaryCards(
                    stock.stock_in - oldIn,
                    stock.stock_out - oldOut,
                    deltaEnd,
                    deltaEnd * price
                );

                row.classList.remove('cpp-row-flash');
                void row.offsetWidth;
                row.classList.add('cpp-row-flash');
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                const isbn = isbnInput.value.trim();
                if (!isbn) {
                    isbnInput.focus();
                    return;
                }

                const direction = directionSelect.value;
                const qty = parseInt(qtyInput.value, 10) || 1;
                submitBtn.disabled = true;

                try {
                    const res = await fetch(form.dataset.endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': form.dataset.csrf,
                        },
                        body: JSON.stringify({
                            isbn,
                            direction,
                            qty
                        }),
                    });

                    const data = await res.json().catch(() => ({}));

                    if (res.ok && data.ok) {
                        playBeep(true);
                        showFeedback('alert-success', data.message, data.stock?.edit_url,
                            'Lihat / Edit');
                        if (data.stock) updateTableRow(data.stock);
                        isbnInput.value = '';
                    } else {
                        playBeep(false);
                        if (data.create_url) {
                            const label = data.reason === 'not_in_stock' ?
                                'Tarik dari Master & Tambah ke Stok' :
                                'Daftarkan & Tambah ke Stok';
                            showFeedback('alert-warning', data.message || 'ISBN belum ada di stok.',
                                data.create_url, label);
                        } else {
                            showFeedback('alert-danger', data.message ||
                                'Gagal memproses scan barcode.');
                        }
                        isbnInput.select();
                    }
                } catch (err) {
                    playBeep(false);
                    showFeedback('alert-danger', 'Koneksi gagal. Pastikan server Laravel aktif.');
                } finally {
                    submitBtn.disabled = false;
                    isbnInput.focus();
                }
            });
        });
    </script>
@endpush
