@extends('layouts.lms')

@section('title', 'Label Kardus Pengiriman')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
    <style id="lbl-page-size">
        @page {
            size: {{ $labelType === 'address' ? '100mm 62mm' : '90mm 38mm' }};
            margin: 0;
        }
    </style>
    <style>
        .lbl-page {
            display: flex;
            flex-direction: column;
            gap: 16px;
            --lbl-preview-zoom: 1.3;
        }

        /* Header & Toolbar (tidak ikut dicetak) */
        .lbl-header-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .lbl-header-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .lbl-title-wrap h1 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.02em;
        }

        .lbl-subtitle {
            margin-top: 3px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
            color: #64748b;
        }

        .lbl-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #dbeafe;
            white-space: nowrap;
        }

        .lbl-pill-neutral {
            background: #f1f5f9;
            color: #475569;
            border-color: #e2e8f0;
        }

        .lbl-pill-green {
            background: #ecfdf5;
            color: #059669;
            border-color: #bbf7d0;
        }

        .lbl-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .lbl-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 10px;
            padding: 7px 14px;
            font-size: 0.83rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        .lbl-btn:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        .lbl-btn-outline {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        .lbl-btn-outline:hover:not(:disabled) {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .lbl-btn-dl-group {
            display: inline-flex;
            align-items: center;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #cbd5e1;
            background: #ffffff;
        }

        .lbl-btn-dl-group .lbl-btn-dl {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: 0;
            background: #ffffff;
            color: #0f172a;
            padding: 7px 13px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        .lbl-btn-dl-group .lbl-btn-dl+.lbl-btn-dl {
            border-left: 1px solid #e2e8f0;
        }

        .lbl-btn-dl-group .lbl-btn-dl.is-png:hover:not(:disabled) {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .lbl-btn-dl-group .lbl-btn-dl.is-jpg:hover:not(:disabled) {
            background: #ecfdf5;
            color: #047857;
        }

        .lbl-btn-dl-group .lbl-btn-dl:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        .lbl-btn-primary {
            background: #2563eb;
            color: #ffffff;
            border: 1px solid #2563eb;
        }

        .lbl-btn-primary:hover:not(:disabled) {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }

        /* Tab Switcher & Controls */
        .lbl-controls-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
        }

        .lbl-tabs {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f1f5f9;
            padding: 4px;
            border-radius: 11px;
        }

        .lbl-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: 0;
            background: transparent;
            color: #475569;
            padding: 6px 13px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .lbl-tab-btn:hover {
            color: #0f172a;
        }

        .lbl-tab-btn.is-active {
            background: #ffffff;
            color: #2563eb;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
        }

        .lbl-tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 18px;
            padding: 0 6px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
            background: #e2e8f0;
            color: #334155;
        }

        .lbl-tab-btn.is-active .lbl-tab-count {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .lbl-options-wrap {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
        }

        .lbl-options {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
            font-size: 0.81rem;
            color: #334155;
        }

        .lbl-check {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            user-select: none;
            font-weight: 500;
        }

        .lbl-check input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .lbl-num-field {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
            font-size: 0.81rem;
            color: #334155;
        }

        .lbl-num-field input,
        .lbl-num-field select {
            height: 30px;
            padding: 2px 8px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 0.81rem;
            font-weight: 600;
            background: #ffffff;
            color: #0f172a;
        }

        .lbl-num-field input {
            width: 68px;
            text-align: center;
        }

        .lbl-tip {
            font-size: 0.77rem;
            color: #64748b;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            padding: 8px 12px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .lbl-warn {
            font-size: 0.79rem;
            color: #92400e;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 9px 13px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .lbl-dl-status {
            font-size: 0.79rem;
            color: #065f46;
            background: #ecfdf5;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 8px 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .lbl-dl-status[hidden] {
            display: none !important;
        }

        /* Area Kanvas Preview */
        .lbl-stage {
            background: #cbd5e1;
            border-radius: 14px;
            padding: 28px 20px;
            min-height: 300px;
            overflow-x: auto;
        }

        .lbl-list {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
        }

        .lbl-mode-books #lbl-panel-address,
        .lbl-mode-address #lbl-panel-books {
            display: none !important;
        }

        .lbl-preview-item {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 7px;
            max-width: 100%;
        }

        .lbl-item-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 0.76rem;
            color: #1e293b;
            font-weight: 600;
            width: 100%;
        }

        .lbl-item-meta-left {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 7px;
            min-width: 0;
        }

        .lbl-item-dl-btns {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }

        .lbl-mini-dl {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            border: 1px solid rgba(15, 23, 42, 0.22);
            background: #ffffff;
            color: #0f172a;
            border-radius: 6px;
            padding: 3px 9px;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
            line-height: 1.25;
            transition: all 0.12s ease;
        }

        .lbl-mini-dl:hover:not(:disabled) {
            border-color: #2563eb;
            color: #1d4ed8;
            background: #eff6ff;
        }

        .lbl-mini-dl.is-jpg:hover:not(:disabled) {
            border-color: #059669;
            color: #047857;
            background: #ecfdf5;
        }

        .lbl-mini-dl:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        .lbl-meta-size {
            background: rgba(15, 23, 42, 0.82);
            color: #ffffff;
            padding: 2px 8px;
            border-radius: 5px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .lbl-meta-bundle {
            font-weight: 500;
            color: #334155;
            background: rgba(255, 255, 255, 0.8);
            padding: 2px 8px;
            border-radius: 5px;
            font-size: 0.72rem;
        }

        /* Stiker Fisik - Shared */
        .lbl-sheet {
            background: #ffffff;
            color: #000000;
            font-family: Arial, Helvetica, sans-serif;
            box-sizing: border-box;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.18);
            border-radius: 3mm;
            outline: 1px dashed rgba(100, 116, 139, 0.35);
            outline-offset: -1.5mm;
            zoom: var(--lbl-preview-zoom, 1.3);
        }

        .lbl-editable {
            border-radius: 2px;
            transition: background-color 0.12s ease;
        }

        .lbl-editable:hover {
            background: rgba(37, 99, 235, 0.06);
            outline: 1px dashed rgba(37, 99, 235, 0.45);
        }

        .lbl-editable:focus {
            background: rgba(239, 246, 255, 0.95);
            outline: 1px solid #2563eb;
        }

        .lbl-editable:empty::before {
            content: attr(data-placeholder);
            color: #94a3b8;
            font-style: italic;
            font-weight: 400;
        }

        /* =========================================================
                   1. LABEL LIST BUKU — 90mm x 38mm (Landscape, Font Diperbesar)
                ========================================================= */
        .lbl-sheet-book {
            width: 90mm;
            height: 38mm;
            padding: 2.4mm 3.2mm 2.0mm;
            display: flex;
            flex-direction: column;
        }

        .lbl-book-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 2.4mm;
            padding-bottom: 1.3mm;
            border-bottom: 0.35mm solid #000000;
            flex-shrink: 0;
        }

        .lbl-book-head-left {
            min-width: 0;
            flex: 1 1 auto;
        }

        .lbl-book-name {
            font-size: 12.2pt;
            font-weight: 800;
            line-height: 1.08;
            letter-spacing: -0.01em;
            color: #000000;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .lbl-book-ref {
            font-size: 9.4pt;
            font-weight: 400;
            line-height: 1.16;
            color: #111111;
            margin-top: 0.4mm;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .lbl-book-head-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.7mm;
            flex-shrink: 0;
        }

        .lbl-branch-box {
            border: 0.35mm solid #000000;
            padding: 0.6mm 2.4mm;
            min-width: 12.5mm;
            text-align: center;
            font-size: 8.6pt;
            font-weight: 700;
            line-height: 1.1;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #000000;
        }

        .lbl-box-seq {
            font-size: 7.3pt;
            font-weight: 700;
            line-height: 1.05;
            color: #000000;
        }

        .lbl-book-bottom {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 2mm;
            padding-top: 1.15mm;
            flex: 1 1 auto;
            min-height: 0;
        }

        .lbl-book-content-wrap {
            align-self: flex-start;
            flex: 1 1 auto;
            min-width: 0;
            height: 100%;
            overflow: hidden;
        }

        .lbl-book-content-title {
            font-size: 9pt;
            font-weight: 700;
            line-height: 1.15;
            color: #000000;
            margin-bottom: 0.45mm;
        }

        .lbl-book-items {
            margin: 0;
            padding: 0;
            list-style: none;
            font-size: 8.8pt;
            font-weight: 400;
            line-height: 1.24;
            color: #000000;
        }

        .lbl-book-items li {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .lbl-book-items.is-dense {
            font-size: 7.6pt;
            line-height: 1.18;
        }

        .lbl-book-items.is-very-dense {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            column-gap: 2.2mm;
            row-gap: 0.2mm;
            font-size: 6.8pt;
            line-height: 1.16;
        }

        .lbl-kk-book {
            width: 10.5mm;
            height: auto;
            flex-shrink: 0;
            display: block;
            margin-bottom: 0.25mm;
        }

        /* =========================================================
                   2. LABEL ALAMAT — 100mm x 62mm (Landscape, Font Diperbesar)
                ========================================================= */
        .lbl-sheet-address {
            width: 100mm;
            height: 62mm;
            padding: 3.8mm 4.6mm 3.2mm;
            display: flex;
            flex-direction: column;
        }

        .lbl-addr-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 3mm;
            flex-shrink: 0;
        }

        .lbl-addr-heading {
            font-size: 18.5pt;
            font-weight: 800;
            line-height: 1.05;
            letter-spacing: -0.01em;
            text-transform: uppercase;
            color: #000000;
        }

        .lbl-addr-kardus-box {
            border: 0.4mm solid #000000;
            padding: 0.9mm 2.8mm;
            font-size: 8.8pt;
            font-weight: 800;
            line-height: 1.15;
            text-transform: uppercase;
            white-space: nowrap;
            color: #000000;
            flex-shrink: 0;
            margin-top: 0.4mm;
        }

        .lbl-addr-recipient {
            font-size: 16.5pt;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.01em;
            text-transform: uppercase;
            color: #000000;
            margin-top: 0.8mm;
            margin-bottom: 2.0mm;
            word-break: break-word;
            flex-shrink: 0;
        }

        .lbl-addr-recipient.is-long {
            font-size: 13.5pt;
        }

        .lbl-addr-lines {
            font-size: 10.8pt;
            font-weight: 400;
            line-height: 1.28;
            color: #000000;
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            word-break: break-word;
        }

        .lbl-addr-lines.is-dense {
            font-size: 9.3pt;
            line-height: 1.22;
        }

        .lbl-addr-lines.is-very-dense {
            font-size: 8.4pt;
            line-height: 1.18;
        }

        .lbl-addr-text {
            white-space: pre-line;
        }

        .lbl-addr-note {
            font-weight: 700;
            white-space: pre-wrap;
        }

        .lbl-addr-bottom {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 3mm;
            margin-top: auto;
            padding-top: 1.8mm;
            flex-shrink: 0;
        }

        .lbl-addr-phone-row {
            font-size: 10.5pt;
            font-weight: 600;
            line-height: 1.2;
            color: #000000;
            display: flex;
            align-items: baseline;
            gap: 1mm;
            min-width: 0;
        }

        .lbl-addr-phone-val {
            min-width: 18mm;
            display: inline-block;
            font-weight: 400;
        }

        .lbl-kk-addr {
            width: 12mm;
            height: auto;
            flex-shrink: 0;
            display: block;
        }

        /* Reset total saat Print ke printer thermal */
        @media print {

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                width: auto !important;
                min-height: 0 !important;
                height: auto !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            aside,
            nav,
            header,
            footer,
            .sidebar,
            .topbar,
            .navbar,
            .lms-sidebar,
            .lms-topbar,
            .lms-header,
            .app-sidebar,
            .app-header,
            .breadcrumb,
            .no-print {
                display: none !important;
            }

            main,
            .wrapper,
            .app-wrapper,
            .layout-wrapper,
            .main-wrapper,
            .main-content,
            .content-wrapper,
            .page-content,
            .lms-main,
            .lms-content,
            .container,
            .container-fluid,
            .lbl-page,
            .lbl-stage,
            .lbl-list {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                width: auto !important;
                max-width: none !important;
                min-height: 0 !important;
                border: 0 !important;
                border-radius: 0 !important;
                background: #ffffff !important;
                box-shadow: none !important;
            }

            .lbl-preview-item {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                page-break-after: always !important;
                break-after: page !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

            .lbl-preview-item:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }

            .lbl-sheet {
                zoom: 1 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                outline: none !important;
                margin: 0 !important;
                border: 0 !important;
            }

            /* Selisih 0.3mm menghindari halaman kosong tambahan di Windows/Chrome */
            .lbl-sheet-book {
                width: 90mm !important;
                height: 37.7mm !important;
            }

            .lbl-sheet-address {
                width: 100mm !important;
                height: 61.7mm !important;
            }

            .lbl-editable:hover,
            .lbl-editable:focus {
                background: transparent !important;
                outline: none !important;
            }

            .lbl-editable:empty::before {
                content: '' !important;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $hasOfflineGroup = collect($addressEntries)->contains(
            fn($e) => empty($e['is_online']) && empty($e['needs_branch']),
        );
        $hasMissingBranchAddress = collect($addressEntries)->contains(
            fn($e) => empty($e['is_online']) &&
                empty($e['needs_branch']) &&
                (trim((string) ($e['address'] ?? '')) === '' || trim((string) ($e['phone'] ?? '')) === ''),
        );
        $hasAnyOnline = collect($bookEntries)->contains(fn($e) => !empty($e['is_online']));
        $defaultGoodieBag = collect($bookEntries)->contains(fn($e) => empty($e['is_online']));
    @endphp

    <div class="lbl-page {{ $labelType === 'address' ? 'lbl-mode-address' : 'lbl-mode-books' }}" id="lbl-root">

        {{-- HEADER & KONTROL (NO-PRINT) --}}
        <div class="lbl-header-card no-print">
            <div class="lbl-header-top">
                <div class="lbl-title-wrap">
                    <h1>Label Kardus Pengiriman</h1>
                    <div class="lbl-subtitle">
                        @if ($isBatch)
                            <span class="lbl-pill">{{ count($bookEntries) }} pengiriman dipilih</span>
                            <span class="lbl-pill lbl-pill-neutral">{{ count($bookEntries) }} Label List Buku</span>
                            <span class="lbl-pill lbl-pill-green">{{ count($addressEntries) }} Label Alamat</span>
                        @else
                            <span class="lbl-pill">{{ $shipment->shipment_code }}</span>
                            <span>{{ $shipment->student?->name ?? 'Peserta' }}</span>
                            <span class="lbl-pill {{ $isOnline ? 'lbl-pill-neutral' : 'lbl-pill-green' }}">
                                {{ $isOnline ? 'Online (Direct Peserta)' : ($shipment->branch ?: 'Cabang belum diset') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="lbl-actions">
                    <a href="{{ route('princecpp.shipments.index', [], false) }}" class="lbl-btn lbl-btn-outline">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>

                    <a href="{{ $slipsUrl }}" class="lbl-btn lbl-btn-outline">
                        <i class="bi bi-ticket-perforated"></i> Slip Kode E-book
                    </a>

                    <div class="lbl-btn-dl-group" role="group" aria-label="Download gambar label">
                        <button type="button" class="lbl-btn-dl is-png" id="btn-dl-png"
                            title="Download PNG (300 DPI, ukuran fisik presisi)">
                            <i class="bi bi-download"></i>
                            <span>PNG</span>
                        </button>
                        <button type="button" class="lbl-btn-dl is-jpg" id="btn-dl-jpg"
                            title="Download JPG (300 DPI, ukuran fisik presisi)">
                            <i class="bi bi-image"></i>
                            <span>JPG</span>
                        </button>
                    </div>

                    <button type="button" class="lbl-btn lbl-btn-primary" id="btn-print-labels">
                        <i class="bi bi-printer"></i>
                        <span id="btn-print-text">
                            {{ $labelType === 'address' ? 'Cetak Label Alamat' : 'Cetak Label List Buku' }}
                        </span>
                    </button>
                </div>
            </div>

            <div class="lbl-controls-bar">
                <div class="lbl-tabs" role="tablist" aria-label="Pilih jenis label">
                    <button type="button" class="lbl-tab-btn {{ $labelType === 'books' ? 'is-active' : '' }}"
                        data-tab="books" role="tab" aria-selected="{{ $labelType === 'books' ? 'true' : 'false' }}">
                        <i class="bi bi-box-seam"></i>
                        <span>Label List Buku (90×38 mm)</span>
                        <span class="lbl-tab-count"
                            id="count-books">{{ count($bookEntries) * ($isBatch ? 1 : $boxCount) }}</span>
                    </button>

                    <button type="button" class="lbl-tab-btn {{ $labelType === 'address' ? 'is-active' : '' }}"
                        data-tab="address" role="tab"
                        aria-selected="{{ $labelType === 'address' ? 'true' : 'false' }}">
                        <i class="bi bi-geo-alt"></i>
                        <span>Label Alamat (100×62 mm)</span>
                        <span class="lbl-tab-count" id="count-address">{{ count($addressEntries) }}</span>
                    </button>
                </div>

                <div class="lbl-options-wrap">
                    {{-- Opsi khusus Label List Buku --}}
                    <div class="lbl-options" id="opts-books" @if ($labelType === 'address') hidden @endif>
                        @if (!$isBatch)
                            <label class="lbl-num-field" for="opt-box-count">
                                Jumlah Kardus:
                                <input type="number" id="opt-box-count" min="1" max="100"
                                    value="{{ $boxCount }}">
                            </label>

                            <label class="lbl-check" id="wrap-show-seq">
                                <input type="checkbox" id="opt-show-seq" checked>
                                Tampilkan 1/N
                            </label>
                        @endif

                        <label class="lbl-check">
                            <input type="checkbox" id="opt-goodie-bag" @checked($defaultGoodieBag)>
                            Tambah "Goodie Bag"{{ $hasAnyOnline && $defaultGoodieBag ? ' (Offline saja)' : '' }}
                        </label>

                        <label class="lbl-check">
                            <input type="checkbox" id="opt-expand-qty" checked>
                            Ulangi baris jika qty > 1
                        </label>
                    </div>

                    {{-- Opsi khusus Label Alamat --}}
                    <div class="lbl-options" id="opts-address" @if ($labelType !== 'address') hidden @endif>
                        <label class="lbl-check">
                            <input type="checkbox" id="opt-show-kardus-badge" checked>
                            Tampilkan total kardus (bila > 1)
                        </label>
                    </div>

                    <label class="lbl-num-field" for="opt-preview-zoom">
                        Zoom:
                        <select id="opt-preview-zoom" aria-label="Zoom preview stiker di layar">
                            <option value="1">100%</option>
                            <option value="1.3" selected>130%</option>
                            <option value="1.6">160%</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="lbl-tip">
                <span>
                    <i class="bi bi-pencil-square me-1 text-primary"></i>
                    Klik langsung teks pada stiker untuk mengubah <strong>kode referensi</strong>, <strong>kode
                        cabang</strong>, <strong>alamat</strong>, <strong>no. telp</strong>, atau <strong>catatan</strong>
                    sebelum cetak/download.
                </span>
                <span class="text-muted">
                    Download <strong>PNG/JPG</strong> = <strong>300 DPI</strong> (90×38 mm: <strong>1063×449 px</strong> ·
                    100×62 mm: <strong>1181×732 px</strong>).
                </span>
            </div>

            <div id="lbl-dl-status" class="lbl-dl-status" role="status" aria-live="polite" hidden></div>

            @if ($hasMissingBranchAddress)
                <div class="lbl-warn">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div>
                        Sebagian alamat/no. telp cabang belum diisi di <code>CppShipmentController::BRANCH_PROFILES</code>.
                        Kamu bisa klik langsung area alamat & telepon pada stiker <strong>Label Alamat</strong> di bawah
                        untuk mengisinya sebelum dicetak atau didownload.
                    </div>
                </div>
            @endif
        </div>

        {{-- AREA PREVIEW & PRINT --}}
        <div class="lbl-stage">
            <div id="lbl-panel-books" class="lbl-list" aria-label="Preview Label List Buku"></div>
            <div id="lbl-panel-address" class="lbl-list" aria-label="Preview Label Alamat"></div>
        </div>

        <noscript>
            <div class="alert alert-warning mt-3">Aktifkan JavaScript untuk menampilkan preview, mencetak, dan mengunduh
                label kardus.</div>
        </noscript>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const BOOK_ENTRIES = @json($bookEntries, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
            const ADDRESS_ENTRIES = @json($addressEntries, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
            const IS_BATCH = @json($isBatch);
            const INITIAL_TYPE = @json($labelType);
            const INITIAL_BOX_COUNT = @json($boxCount);
            const HAS_MIXED_MODES = @json($hasAnyOnline && $defaultGoodieBag);

            const EXPORT_DPI = 300;
            const MM_TO_PX = EXPORT_DPI / 25.4;
            const PT_TO_PX = EXPORT_DPI / 72;
            const PPM_300DPI = Math.round(EXPORT_DPI / 0.0254);

            const KK_PATH_1 = 'M0 0 H25 V24 L43 0 H62 L39 32 L62 64 H43 L25 40 V64 H0 Z';
            const KK_PATH_2 = 'M71 0 H102 L78 32 L102 64 H71 L47 32 Z';
            const KK_LOGO_PATHS =
                `<path d="${KK_PATH_1}" fill="#1c1917"/>` +
                `<path d="${KK_PATH_2}" fill="#1c1917"/>`;

            const root = document.getElementById('lbl-root');
            const pageStyle = document.getElementById('lbl-page-size');
            const booksPanel = document.getElementById('lbl-panel-books');
            const addrPanel = document.getElementById('lbl-panel-address');
            const tabButtons = document.querySelectorAll('.lbl-tab-btn');
            const optsBooks = document.getElementById('opts-books');
            const optsAddress = document.getElementById('opts-address');
            const btnPrint = document.getElementById('btn-print-labels');
            const btnPrintText = document.getElementById('btn-print-text');
            const btnDlPng = document.getElementById('btn-dl-png');
            const btnDlJpg = document.getElementById('btn-dl-jpg');
            const dlStatusEl = document.getElementById('lbl-dl-status');
            const countBooksEl = document.getElementById('count-books');
            const countAddrEl = document.getElementById('count-address');

            const optBoxCount = document.getElementById('opt-box-count');
            const optShowSeq = document.getElementById('opt-show-seq');
            const wrapShowSeq = document.getElementById('wrap-show-seq');
            const optGoodieBag = document.getElementById('opt-goodie-bag');
            const optExpandQty = document.getElementById('opt-expand-qty');
            const optShowKardusBadge = document.getElementById('opt-show-kardus-badge');
            const optPreviewZoom = document.getElementById('opt-preview-zoom');

            const state = {
                activeTab: INITIAL_TYPE === 'address' ? 'address' : 'books',
                boxCount: Math.max(1, Math.min(100, Number(INITIAL_BOX_COUNT || 1))),
                bookEdits: {},
                addrEdits: {},
            };

            const mm = (val) => val * MM_TO_PX;
            const pt = (val) => val * PT_TO_PX;

            function sanitizeFilePart(value, fallback = 'label') {
                const clean = String(value || '')
                    .trim()
                    .replace(/[^a-zA-Z0-9_-]+/g, '-')
                    .replace(/-+/g, '-')
                    .replace(/^-|-$/g, '');
                return clean || fallback;
            }

            let dlStatusTimer = null;

            function showDlStatus(msg, autoHideMs = 0) {
                if (!dlStatusEl) return;
                clearTimeout(dlStatusTimer);
                dlStatusEl.innerHTML = `<i class="bi bi-check-circle-fill"></i> <span>${msg}</span>`;
                dlStatusEl.hidden = false;
                if (autoHideMs > 0) {
                    dlStatusTimer = setTimeout(() => {
                        dlStatusEl.hidden = true;
                    }, autoHideMs);
                }
            }

            /* =========================================================
               DPI Metadata Injectors (agar ukuran mm terbaca otomatis)
            ========================================================= */
            const CRC_TABLE = (() => {
                const t = new Uint32Array(256);
                for (let n = 0; n < 256; n++) {
                    let c = n;
                    for (let k = 0; k < 8; k++) {
                        c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
                    }
                    t[n] = c >>> 0;
                }
                return t;
            })();

            function crc32(bytes) {
                let c = 0xffffffff;
                for (let i = 0; i < bytes.length; i++) {
                    c = CRC_TABLE[(c ^ bytes[i]) & 0xff] ^ (c >>> 8);
                }
                return (c ^ 0xffffffff) >>> 0;
            }

            function writeUint32BE(arr, offset, val) {
                arr[offset] = (val >>> 24) & 0xff;
                arr[offset + 1] = (val >>> 16) & 0xff;
                arr[offset + 2] = (val >>> 8) & 0xff;
                arr[offset + 3] = val & 0xff;
            }

            function readUint32BE(arr, offset) {
                return ((arr[offset] << 24) | (arr[offset + 1] << 16) | (arr[offset + 2] << 8) | arr[offset +
                    3]) >>> 0;
            }

            function injectPngDpi(arrayBuffer, ppm = PPM_300DPI) {
                const bytes = new Uint8Array(arrayBuffer);
                if (bytes.length < 33 || bytes[0] !== 0x89 || bytes[1] !== 0x50 || bytes[2] !== 0x4e || bytes[3] !==
                    0x47) {
                    return new Blob([bytes], {
                        type: 'image/png'
                    });
                }

                const phys = new Uint8Array(21);
                writeUint32BE(phys, 0, 9);
                phys[4] = 0x70;
                phys[5] = 0x48;
                phys[6] = 0x59;
                phys[7] = 0x73;
                writeUint32BE(phys, 8, ppm);
                writeUint32BE(phys, 12, ppm);
                phys[16] = 1;
                writeUint32BE(phys, 17, crc32(phys.subarray(4, 17)));

                let pos = 8;
                let insertPos = -1;
                while (pos + 8 <= bytes.length) {
                    const len = readUint32BE(bytes, pos);
                    const type = String.fromCharCode(bytes[pos + 4], bytes[pos + 5], bytes[pos + 6], bytes[pos +
                        7]);
                    const nextPos = pos + 12 + len;
                    if (type === 'pHYs') {
                        const out = new Uint8Array(bytes.length - (nextPos - pos) + phys.length);
                        out.set(bytes.subarray(0, pos), 0);
                        out.set(phys, pos);
                        out.set(bytes.subarray(nextPos), pos + phys.length);
                        return new Blob([out], {
                            type: 'image/png'
                        });
                    }
                    if (type === 'IDAT' && insertPos === -1) {
                        insertPos = pos;
                        break;
                    }
                    if (type === 'IEND') break;
                    pos = nextPos;
                }

                if (insertPos === -1) insertPos = 33;
                const out = new Uint8Array(bytes.length + phys.length);
                out.set(bytes.subarray(0, insertPos), 0);
                out.set(phys, insertPos);
                out.set(bytes.subarray(insertPos), insertPos + phys.length);
                return new Blob([out], {
                    type: 'image/png'
                });
            }

            function injectJpegDpi(arrayBuffer, dpi = EXPORT_DPI) {
                const bytes = new Uint8Array(arrayBuffer);
                if (bytes.length < 4 || bytes[0] !== 0xff || bytes[1] !== 0xd8) {
                    return new Blob([bytes], {
                        type: 'image/jpeg'
                    });
                }

                const hi = (dpi >>> 8) & 0xff;
                const lo = dpi & 0xff;

                if (
                    bytes.length >= 18 &&
                    bytes[2] === 0xff && bytes[3] === 0xe0 &&
                    bytes[6] === 0x4a && bytes[7] === 0x46 && bytes[8] === 0x49 && bytes[9] === 0x46 && bytes[
                        10] === 0x00
                ) {
                    const out = new Uint8Array(bytes);
                    out[13] = 1;
                    out[14] = hi;
                    out[15] = lo;
                    out[16] = hi;
                    out[17] = lo;
                    return new Blob([out], {
                        type: 'image/jpeg'
                    });
                }

                const app0 = new Uint8Array([
                    0xff, 0xe0, 0x00, 0x10,
                    0x4a, 0x46, 0x49, 0x46, 0x00,
                    0x01, 0x01, 0x01,
                    hi, lo, hi, lo,
                    0x00, 0x00,
                ]);
                const out = new Uint8Array(bytes.length + app0.length);
                out.set(bytes.subarray(0, 2), 0);
                out.set(app0, 2);
                out.set(bytes.subarray(2), 2 + app0.length);
                return new Blob([out], {
                    type: 'image/jpeg'
                });
            }

            /* =========================================================
               Canvas Helpers (300 DPI Exact mm Rendering)
            ========================================================= */
            function fitSingleLine(ctx, text, maxWidth) {
                const str = String(text || '');
                if (ctx.measureText(str).width <= maxWidth) return str;
                const ellipsis = '…';
                let lo = 0;
                let hi = str.length;
                while (lo < hi) {
                    const mid = Math.ceil((lo + hi) / 2);
                    if (ctx.measureText(str.slice(0, mid) + ellipsis).width <= maxWidth) {
                        lo = mid;
                    } else {
                        hi = mid - 1;
                    }
                }
                return lo > 0 ? str.slice(0, lo).trimEnd() + ellipsis : '';
            }

            function drawLineMiddle(ctx, text, x, topY, lineH, align = 'left') {
                ctx.textAlign = align;
                ctx.textBaseline = 'middle';
                ctx.fillText(text, x, topY + lineH / 2);
            }

            function drawKkLogo(ctx, x, y, width) {
                const height = width * (64 / 102);
                ctx.save();
                ctx.translate(x, y);
                ctx.scale(width / 102, height / 64);
                ctx.fillStyle = '#1c1917';
                ctx.fill(new Path2D(KK_PATH_1));
                ctx.fill(new Path2D(KK_PATH_2));
                ctx.restore();
            }

            function wrapTextWords(ctx, text, maxWidth) {
                const paragraphs = String(text || '').split(/\r?\n/);
                const lines = [];
                paragraphs.forEach((para) => {
                    const words = para.split(/\s+/).filter(Boolean);
                    if (words.length === 0) {
                        lines.push('');
                        return;
                    }
                    let current = '';
                    words.forEach((word) => {
                        const test = current ? `${current} ${word}` : word;
                        if (ctx.measureText(test).width <= maxWidth) {
                            current = test;
                        } else {
                            if (current) lines.push(current);
                            if (ctx.measureText(word).width <= maxWidth) {
                                current = word;
                            } else {
                                let chunk = '';
                                for (const ch of word) {
                                    if (ctx.measureText(chunk + ch).width <= maxWidth) {
                                        chunk += ch;
                                    } else {
                                        if (chunk) lines.push(chunk);
                                        chunk = ch;
                                    }
                                }
                                current = chunk;
                            }
                        }
                    });
                    if (current) lines.push(current);
                });
                return lines;
            }

            function wrapMixedRuns(ctx, runs, maxWidth) {
                const tokens = [];
                runs.forEach((run) => {
                    const parts = String(run.text || '').split(/(\r?\n|\s+)/);
                    parts.forEach((p) => {
                        if (!p) return;
                        if (/^\r?\n$/.test(p)) {
                            tokens.push({
                                kind: 'nl'
                            });
                        } else if (/^\s+$/.test(p)) {
                            tokens.push({
                                kind: 'sp',
                                text: ' ',
                                font: run.font
                            });
                        } else {
                            tokens.push({
                                kind: 'word',
                                text: p,
                                font: run.font
                            });
                        }
                    });
                });

                const lines = [
                    []
                ];
                let lineW = 0;

                const measure = (txt, font) => {
                    ctx.font = font;
                    return ctx.measureText(txt).width;
                };

                tokens.forEach((tok) => {
                    if (tok.kind === 'nl') {
                        lines.push([]);
                        lineW = 0;
                        return;
                    }

                    const curLine = lines[lines.length - 1];
                    if (tok.kind === 'sp') {
                        if (curLine.length === 0) return;
                        const w = measure(tok.text, tok.font);
                        if (lineW + w <= maxWidth) {
                            curLine.push({
                                text: tok.text,
                                font: tok.font,
                                width: w
                            });
                            lineW += w;
                        }
                        return;
                    }

                    const w = measure(tok.text, tok.font);
                    if (lineW + w <= maxWidth || (curLine.length === 0 && w <= maxWidth)) {
                        curLine.push({
                            text: tok.text,
                            font: tok.font,
                            width: w
                        });
                        lineW += w;
                        return;
                    }

                    while (curLine.length > 0 && curLine[curLine.length - 1].text === ' ') {
                        curLine.pop();
                    }

                    if (curLine.length > 0) {
                        lines.push([]);
                        lineW = 0;
                    }

                    if (w <= maxWidth) {
                        lines[lines.length - 1].push({
                            text: tok.text,
                            font: tok.font,
                            width: w
                        });
                        lineW = w;
                    } else {
                        let chunk = '';
                        let chunkW = 0;
                        for (const ch of tok.text) {
                            const chW = measure(ch, tok.font);
                            if (chunkW + chW <= maxWidth || chunk === '') {
                                chunk += ch;
                                chunkW += chW;
                            } else {
                                lines[lines.length - 1].push({
                                    text: chunk,
                                    font: tok.font,
                                    width: chunkW
                                });
                                lines.push([]);
                                chunk = ch;
                                chunkW = chW;
                            }
                        }
                        if (chunk) {
                            lines[lines.length - 1].push({
                                text: chunk,
                                font: tok.font,
                                width: chunkW
                            });
                            lineW = chunkW;
                        }
                    }
                });

                return lines;
            }

            /* 1. Render Label List Buku -> Canvas 90×38 mm (1063×449 px @ 300 DPI) */
            function renderBookSheetToCanvas(sheetEl) {
                const W = Math.round(mm(90));
                const H = Math.round(mm(38));
                const canvas = document.createElement('canvas');
                canvas.width = W;
                canvas.height = H;
                const ctx = canvas.getContext('2d');

                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, W, H);

                const padL = mm(3.2);
                const padR = mm(3.2);
                const padT = mm(2.4);
                const padB = mm(2.0);

                const nameTxt = (sheetEl.querySelector('.lbl-book-name')?.textContent || '').trim().toUpperCase();
                const refTxt = (sheetEl.querySelector('.lbl-book-ref')?.textContent || '').trim();
                const branchTxt = (sheetEl.querySelector('.lbl-branch-box')?.textContent || '').trim()
                    .toUpperCase();
                const seqTxt = (sheetEl.querySelector('.lbl-box-seq')?.textContent || '').trim();
                const listEl = sheetEl.querySelector('.lbl-book-items');
                const rawItems = Array.from(sheetEl.querySelectorAll('.lbl-book-items li'))
                    .map((li) => li.textContent.trim())
                    .filter(Boolean);

                const borderW = Math.max(1, mm(0.35));
                const branchFont = `700 ${pt(8.6)}px Arial, Helvetica, sans-serif`;
                ctx.font = branchFont;
                const branchTextW = ctx.measureText(branchTxt || ' ').width;
                const boxPadX = mm(2.4);
                const boxPadY = mm(0.6);
                const boxW = Math.max(mm(12.5), branchTextW + boxPadX * 2 + borderW * 2);
                const boxH = pt(8.6) * 1.1 + boxPadY * 2 + borderW * 2;
                const boxX = W - padR - boxW;
                const boxY = padT;

                ctx.strokeStyle = '#000000';
                ctx.lineWidth = borderW;
                ctx.strokeRect(boxX + borderW / 2, boxY + borderW / 2, boxW - borderW, boxH - borderW);
                ctx.fillStyle = '#000000';
                drawLineMiddle(ctx, branchTxt, boxX + boxW / 2, boxY + borderW + boxPadY, pt(8.6) * 1.1, 'center');

                let rightColH = boxH;
                if (seqTxt) {
                    const seqFont = `700 ${pt(7.3)}px Arial, Helvetica, sans-serif`;
                    const seqLH = pt(7.3) * 1.05;
                    ctx.font = seqFont;
                    ctx.fillStyle = '#000000';
                    drawLineMiddle(ctx, seqTxt, W - padR, boxY + boxH + mm(0.7), seqLH, 'right');
                    rightColH += mm(0.7) + seqLH;
                }

                const leftMaxW = Math.max(mm(10), boxX - mm(2.4) - padL);
                const nameLH = pt(12.2) * 1.08;
                ctx.font = `700 ${pt(12.2)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#000000';
                drawLineMiddle(ctx, fitSingleLine(ctx, nameTxt, leftMaxW), padL, padT, nameLH, 'left');

                const refLH = pt(9.4) * 1.16;
                ctx.font = `400 ${pt(9.4)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#111111';
                drawLineMiddle(ctx, fitSingleLine(ctx, refTxt, leftMaxW), padL, padT + nameLH + mm(0.4), refLH,
                    'left');

                const leftColH = nameLH + mm(0.4) + refLH;

                const dividerY = padT + Math.max(leftColH, rightColH) + mm(1.3);
                ctx.fillStyle = '#000000';
                ctx.fillRect(padL, dividerY, W - padL - padR, borderW);

                const logoW = mm(10.5);
                const logoH = logoW * (64 / 102);
                const logoX = W - padR - logoW;
                const logoY = H - padB - mm(0.25) - logoH;
                drawKkLogo(ctx, logoX, logoY, logoW);

                const bottomTop = dividerY + borderW + mm(1.15);
                const contentMaxW = Math.max(mm(10), logoX - mm(2) - padL);

                ctx.font = `700 ${pt(9.0)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#000000';
                const titleLH = pt(9.0) * 1.15;
                drawLineMiddle(ctx, 'Box Content :', padL, bottomTop, titleLH, 'left');

                const listTop = bottomTop + titleLH + mm(0.45);
                const maxListBottom = H - padB;

                const isVeryDense = listEl?.classList.contains('is-very-dense') || rawItems.length >= 6;
                const isDense = !isVeryDense && (listEl?.classList.contains('is-dense') || rawItems.length >= 4);

                if (isVeryDense) {
                    const colGap = mm(2.2);
                    const rowGap = mm(0.2);
                    const colW = (contentMaxW - colGap) / 2;
                    const itemLH = pt(6.8) * 1.16;
                    ctx.font = `400 ${pt(6.8)}px Arial, Helvetica, sans-serif`;
                    ctx.fillStyle = '#000000';
                    rawItems.forEach((line, idx) => {
                        const col = idx % 2;
                        const row = Math.floor(idx / 2);
                        const y = listTop + row * (itemLH + rowGap);
                        if (y + itemLH > maxListBottom) return;
                        const x = padL + col * (colW + colGap);
                        drawLineMiddle(ctx, fitSingleLine(ctx, line, colW), x, y, itemLH, 'left');
                    });
                } else {
                    const fSize = isDense ? 7.6 : 8.8;
                    const itemLH = pt(fSize) * (isDense ? 1.18 : 1.24);
                    ctx.font = `400 ${pt(fSize)}px Arial, Helvetica, sans-serif`;
                    ctx.fillStyle = '#000000';
                    rawItems.forEach((line, idx) => {
                        const y = listTop + idx * itemLH;
                        if (y + itemLH > maxListBottom) return;
                        drawLineMiddle(ctx, fitSingleLine(ctx, line, contentMaxW), padL, y, itemLH, 'left');
                    });
                }

                return canvas;
            }

            /* 2. Render Label Alamat -> Canvas 100×62 mm (1181×732 px @ 300 DPI) */
            function renderAddressSheetToCanvas(sheetEl) {
                const W = Math.round(mm(100));
                const H = Math.round(mm(62));
                const canvas = document.createElement('canvas');
                canvas.width = W;
                canvas.height = H;
                const ctx = canvas.getContext('2d');

                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, W, H);

                const padL = mm(4.6);
                const padR = mm(4.6);
                const padT = mm(3.8);
                const padB = mm(3.2);
                const contentW = W - padL - padR;

                const recipientEl = sheetEl.querySelector('.lbl-addr-recipient');
                const recipientTxt = (recipientEl?.textContent || '').trim().toUpperCase();
                const addrEl = sheetEl.querySelector('.lbl-addr-text');
                const addrTxt = (addrEl?.innerText || addrEl?.textContent || '').trim();
                const noteEl = sheetEl.querySelector('.lbl-addr-note');
                const noteTxt = (noteEl?.textContent || '').trim();
                const phoneTxt = (sheetEl.querySelector('.lbl-addr-phone-val')?.textContent || '').trim();
                const kardusTxt = (sheetEl.querySelector('.lbl-addr-kardus-box')?.textContent || '').trim()
                    .toUpperCase();

                const headLH = pt(18.5) * 1.05;
                ctx.font = `700 ${pt(18.5)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#000000';
                drawLineMiddle(ctx, 'PENERIMA :', padL, padT, headLH, 'left');

                if (kardusTxt) {
                    const bW = Math.max(1, mm(0.4));
                    ctx.font = `700 ${pt(8.8)}px Arial, Helvetica, sans-serif`;
                    const kTextW = ctx.measureText(kardusTxt).width;
                    const kPadX = mm(2.8);
                    const kPadY = mm(0.9);
                    const kBoxW = kTextW + kPadX * 2 + bW * 2;
                    const kBoxH = pt(8.8) * 1.15 + kPadY * 2 + bW * 2;
                    const kBoxX = W - padR - kBoxW;
                    const kBoxY = padT + mm(0.4);
                    ctx.strokeStyle = '#000000';
                    ctx.lineWidth = bW;
                    ctx.strokeRect(kBoxX + bW / 2, kBoxY + bW / 2, kBoxW - bW, kBoxH - bW);
                    ctx.fillStyle = '#000000';
                    drawLineMiddle(ctx, kardusTxt, kBoxX + kBoxW / 2, kBoxY + bW + kPadY, pt(8.8) * 1.15, 'center');
                }

                let curY = padT + headLH + mm(0.8);
                const recSize = (recipientEl?.classList.contains('is-long') || recipientTxt.length > 24) ? 13.5 :
                    16.5;
                const recLH = pt(recSize) * 1.1;
                ctx.font = `700 ${pt(recSize)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#000000';
                const recLines = wrapTextWords(ctx, recipientTxt, contentW);
                recLines.forEach((line) => {
                    drawLineMiddle(ctx, line, padL, curY, recLH, 'left');
                    curY += recLH;
                });

                curY += mm(2.0);

                const logoW = mm(12);
                const logoH = logoW * (64 / 102);
                const logoX = W - padR - logoW;
                const logoY = H - padB - logoH;
                drawKkLogo(ctx, logoX, logoY, logoW);

                const phoneLH = pt(10.5) * 1.2;
                const phoneTop = H - padB - phoneLH;
                const phoneMaxW = Math.max(mm(20), logoX - mm(3) - padL);
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = '#000000';
                ctx.font = `600 ${pt(10.5)}px Arial, Helvetica, sans-serif`;
                const telpPrefix = 'Telp : ';
                const telpPrefixW = ctx.measureText(telpPrefix).width;
                ctx.fillText(telpPrefix, padL, phoneTop + phoneLH / 2);
                ctx.font = `400 ${pt(10.5)}px Arial, Helvetica, sans-serif`;
                ctx.fillText(fitSingleLine(ctx, phoneTxt, Math.max(mm(10), phoneMaxW - telpPrefixW)), padL +
                    telpPrefixW, phoneTop + phoneLH / 2);

                const maxAddrBottom = Math.min(logoY, phoneTop) - mm(1.8);
                const combinedLen = addrTxt.length + noteTxt.length;
                const addrElWrap = sheetEl.querySelector('.lbl-addr-lines');
                let addrSize = 10.8;
                let addrLHMult = 1.28;
                if (addrElWrap?.classList.contains('is-very-dense') || combinedLen > 230) {
                    addrSize = 8.4;
                    addrLHMult = 1.18;
                } else if (addrElWrap?.classList.contains('is-dense') || combinedLen > 145) {
                    addrSize = 9.3;
                    addrLHMult = 1.22;
                }

                const addrLH = pt(addrSize) * addrLHMult;
                const regFont = `400 ${pt(addrSize)}px Arial, Helvetica, sans-serif`;
                const boldFont = `700 ${pt(addrSize)}px Arial, Helvetica, sans-serif`;

                const runs = [];
                if (addrTxt) runs.push({
                    text: addrTxt,
                    font: regFont
                });
                if (noteTxt) runs.push({
                    text: (addrTxt ? ' ' : '') + noteTxt,
                    font: boldFont
                });

                const mixedLines = wrapMixedRuns(ctx, runs, contentW);
                ctx.fillStyle = '#000000';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';

                mixedLines.forEach((lineRuns) => {
                    if (curY + addrLH > maxAddrBottom) return;
                    let x = padL;
                    lineRuns.forEach((seg) => {
                        ctx.font = seg.font;
                        ctx.fillText(seg.text, x, curY + addrLH / 2);
                        x += seg.width;
                    });
                    curY += addrLH;
                });

                return canvas;
            }

            function canvasToBlobWithDpi(canvas, format) {
                const isJpg = format === 'jpg' || format === 'jpeg';
                const mime = isJpg ? 'image/jpeg' : 'image/png';
                const quality = isJpg ? 0.96 : undefined;

                return new Promise((resolve, reject) => {
                    canvas.toBlob(async (blob) => {
                        if (!blob) {
                            reject(new Error('Gagal membuat file gambar.'));
                            return;
                        }
                        try {
                            const buf = await blob.arrayBuffer();
                            resolve(isJpg ? injectJpegDpi(buf, EXPORT_DPI) : injectPngDpi(buf,
                                PPM_300DPI));
                        } catch (err) {
                            resolve(blob);
                        }
                    }, mime, quality);
                });
            }

            function triggerBlobDownload(blob, filename) {
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                a.style.display = 'none';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                setTimeout(() => URL.revokeObjectURL(url), 1500);
            }

            async function exportSingleItem(sheetEl, kind, baseFilename, format) {
                const ext = format === 'jpg' ? 'jpg' : 'png';
                const canvas = kind === 'address' ?
                    renderAddressSheetToCanvas(sheetEl) :
                    renderBookSheetToCanvas(sheetEl);
                const blob = await canvasToBlobWithDpi(canvas, ext);
                const filename = `${baseFilename}.${ext}`;
                triggerBlobDownload(blob, filename);
                return {
                    filename,
                    width: canvas.width,
                    height: canvas.height
                };
            }

            async function downloadAllActive(format) {
                const panel = state.activeTab === 'address' ? addrPanel : booksPanel;
                const items = Array.from(panel.querySelectorAll('.lbl-preview-item'));
                if (items.length === 0) return;

                const ext = format === 'jpg' ? 'jpg' : 'png';
                const activeBtn = format === 'jpg' ? btnDlJpg : btnDlPng;
                const origHtml = activeBtn ? activeBtn.innerHTML : '';

                if (btnDlPng) btnDlPng.disabled = true;
                if (btnDlJpg) btnDlJpg.disabled = true;

                let lastDims = null;
                try {
                    for (let i = 0; i < items.length; i++) {
                        const item = items[i];
                        const sheet = item.querySelector('.lbl-sheet');
                        if (!sheet) continue;
                        const kind = item.dataset.kind || state.activeTab;
                        const baseName = item.dataset.filename || `label-${i + 1}`;

                        if (activeBtn && items.length > 1) {
                            activeBtn.innerHTML =
                                `<i class="bi bi-hourglass-split"></i> <span>${i + 1}/${items.length}</span>`;
                        }
                        lastDims = await exportSingleItem(sheet, kind, baseName, ext);

                        if (i < items.length - 1) {
                            await new Promise((r) => setTimeout(r, 220));
                        }
                    }

                    const dimInfo = lastDims ? ` (${lastDims.width}×${lastDims.height} px · 300 DPI)` : '';
                    const sizeLabel = state.activeTab === 'address' ? '100×62 mm' : '90×38 mm';
                    showDlStatus(
                        items.length === 1 ?
                        `Berhasil download 1 file ${ext.toUpperCase()} ukuran ${sizeLabel}${dimInfo}.` :
                        `Berhasil download ${items.length} file ${ext.toUpperCase()} ukuran ${sizeLabel}${dimInfo}.`,
                        4500
                    );
                } catch (err) {
                    showDlStatus('Gagal membuat gambar label. Coba ulangi.', 4000);
                } finally {
                    if (activeBtn) activeBtn.innerHTML = origHtml;
                    if (btnDlPng) btnDlPng.disabled = false;
                    if (btnDlJpg) btnDlJpg.disabled = false;
                }
            }

            /* =========================================================
               UI Rendering (Preview & Interactive Editable Stickers)
            ========================================================= */
            function makeKkSvg(className) {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('viewBox', '0 0 102 64');
                svg.setAttribute('class', className);
                svg.setAttribute('aria-label', 'KK');
                svg.innerHTML = KK_LOGO_PATHS;
                return svg;
            }

            function makeMiniDownloadBtns(sheet, kind, baseFilename) {
                const grp = document.createElement('div');
                grp.className = 'lbl-item-dl-btns no-print';

                ['png', 'jpg'].forEach((fmt) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `lbl-mini-dl is-${fmt}`;
                    btn.title = `Download stiker ini sebagai ${fmt.toUpperCase()} (300 DPI)`;
                    btn.innerHTML = `<i class="bi bi-download"></i> ${fmt.toUpperCase()}`;
                    btn.addEventListener('click', async () => {
                        const prev = btn.innerHTML;
                        btn.disabled = true;
                        btn.textContent = '...';
                        try {
                            const info = await exportSingleItem(sheet, kind, baseFilename, fmt);
                            const sizeLabel = kind === 'address' ? '100×62 mm' : '90×38 mm';
                            showDlStatus(
                                `Download ${info.filename} (${sizeLabel} · ${info.width}×${info.height} px · 300 DPI).`,
                                4000);
                        } catch (e) {
                            showDlStatus('Gagal download gambar label.', 4000);
                        } finally {
                            btn.innerHTML = prev;
                            btn.disabled = false;
                        }
                    });
                    grp.appendChild(btn);
                });

                return grp;
            }

            function getBookEdit(entry) {
                if (!state.bookEdits[entry.id]) {
                    state.bookEdits[entry.id] = {
                        student_name: (entry.student_name || 'PESERTA').toUpperCase(),
                        reference_code: entry.reference_code || entry.shipment_code || '',
                        branch_code: entry.branch_code || (entry.is_online ? 'ONL' : ''),
                    };
                }
                return state.bookEdits[entry.id];
            }

            function getAddrEdit(entry) {
                if (!state.addrEdits[entry.group_key]) {
                    state.addrEdits[entry.group_key] = {
                        recipient_name: (entry.recipient_name || 'PENERIMA').toUpperCase(),
                        address: entry.address || '',
                        notes: entry.notes || '',
                        phone: entry.phone || '',
                    };
                }
                return state.addrEdits[entry.group_key];
            }

            function applyPageSize() {
                if (!pageStyle) return;
                if (state.activeTab === 'address') {
                    pageStyle.textContent = '@page { size: 100mm 62mm; margin: 0; }';
                } else {
                    pageStyle.textContent = '@page { size: 90mm 38mm; margin: 0; }';
                }
            }

            function buildBookLines(entry) {
                const expandQty = optExpandQty ? optExpandQty.checked : true;
                const includeGoodie = optGoodieBag ? optGoodieBag.checked : false;
                const lines = [];

                (entry.items || []).forEach((item) => {
                    const qty = Math.max(1, Number(item.qty || 1));
                    const title = String(item.book_name || '').trim() || 'Buku';
                    if (expandQty) {
                        for (let q = 0; q < qty; q++) {
                            lines.push(title);
                        }
                    } else {
                        lines.push(qty > 1 ? `${title} (x${qty})` : title);
                    }
                });

                const shouldAddGoodie = includeGoodie && (!HAS_MIXED_MODES || !entry.is_online);
                if (shouldAddGoodie) {
                    lines.push('Goodie Bag');
                }

                return lines;
            }

            function syncBookSiblings(entryId, field, value, sourceEl) {
                booksPanel.querySelectorAll(`[data-book-id="${entryId}"][data-field="${field}"]`).forEach((el) => {
                    if (el !== sourceEl) {
                        el.textContent = value;
                    }
                });
            }

            function applyAddrDensity(linesEl, len) {
                linesEl.classList.toggle('is-very-dense', len > 230);
                linesEl.classList.toggle('is-dense', len > 145 && len <= 230);
            }

            function renderBooks() {
                booksPanel.textContent = '';

                const copies = IS_BATCH ? 1 : state.boxCount;
                const showSeq = !IS_BATCH && copies > 1 && optShowSeq && optShowSeq.checked;
                if (wrapShowSeq) {
                    wrapShowSeq.style.opacity = copies > 1 ? '1' : '0.5';
                }

                const totalCards = BOOK_ENTRIES.length * copies;
                if (countBooksEl) countBooksEl.textContent = String(totalCards);

                BOOK_ENTRIES.forEach((entry, entryIdx) => {
                    const edit = getBookEdit(entry);
                    const lines = buildBookLines(entry);

                    for (let c = 1; c <= copies; c++) {
                        const codeSlug = sanitizeFilePart(entry.shipment_code, `item-${entryIdx + 1}`);
                        const nameSlug = sanitizeFilePart(entry.student_name, 'peserta').toLowerCase();
                        const baseFilename = copies > 1 ?
                            `label-buku-${codeSlug}-box-${c}-dari-${copies}` :
                            `label-buku-${codeSlug}-${nameSlug}`;

                        const wrap = document.createElement('div');
                        wrap.className = 'lbl-preview-item';
                        wrap.dataset.kind = 'books';
                        wrap.dataset.filename = baseFilename;

                        const sheet = document.createElement('div');
                        sheet.className = 'lbl-sheet lbl-sheet-book';

                        const meta = document.createElement('div');
                        meta.className = 'lbl-item-meta no-print';

                        const metaLeft = document.createElement('div');
                        metaLeft.className = 'lbl-item-meta-left';

                        const sizeBadge = document.createElement('span');
                        sizeBadge.className = 'lbl-meta-size';
                        sizeBadge.textContent = '90 × 38 mm';
                        metaLeft.appendChild(sizeBadge);

                        const infoSpan = document.createElement('span');
                        const modeTxt = entry.is_online ? 'Online' : (entry.branch || 'Cabang belum diset');
                        infoSpan.textContent = copies > 1 ?
                            `Kardus ${c}/${copies} · ${entry.shipment_code} · ${modeTxt}` :
                            `#${entryIdx + 1} · ${entry.shipment_code} · ${modeTxt}`;
                        metaLeft.appendChild(infoSpan);

                        meta.appendChild(metaLeft);
                        meta.appendChild(makeMiniDownloadBtns(sheet, 'books', baseFilename));
                        wrap.appendChild(meta);

                        const top = document.createElement('div');
                        top.className = 'lbl-book-top';

                        const headLeft = document.createElement('div');
                        headLeft.className = 'lbl-book-head-left';

                        const nameEl = document.createElement('div');
                        nameEl.className = 'lbl-book-name lbl-editable';
                        nameEl.contentEditable = 'true';
                        nameEl.dataset.bookId = String(entry.id);
                        nameEl.dataset.field = 'student_name';
                        nameEl.dataset.placeholder = 'NAMA PESERTA';
                        nameEl.textContent = edit.student_name;
                        nameEl.addEventListener('blur', () => {
                            const val = nameEl.textContent.trim();
                            edit.student_name = val;
                            syncBookSiblings(entry.id, 'student_name', val, nameEl);
                        });
                        headLeft.appendChild(nameEl);

                        const refEl = document.createElement('div');
                        refEl.className = 'lbl-book-ref lbl-editable';
                        refEl.contentEditable = 'true';
                        refEl.dataset.bookId = String(entry.id);
                        refEl.dataset.field = 'reference_code';
                        refEl.dataset.placeholder = 'Kode referensi / kelas';
                        refEl.textContent = edit.reference_code;
                        refEl.addEventListener('blur', () => {
                            const val = refEl.textContent.trim();
                            edit.reference_code = val;
                            syncBookSiblings(entry.id, 'reference_code', val, refEl);
                        });
                        headLeft.appendChild(refEl);

                        const headRight = document.createElement('div');
                        headRight.className = 'lbl-book-head-right';

                        const branchBox = document.createElement('div');
                        branchBox.className = 'lbl-branch-box lbl-editable';
                        branchBox.contentEditable = 'true';
                        branchBox.dataset.bookId = String(entry.id);
                        branchBox.dataset.field = 'branch_code';
                        branchBox.dataset.placeholder = 'CBG';
                        branchBox.textContent = edit.branch_code;
                        branchBox.addEventListener('blur', () => {
                            const val = branchBox.textContent.trim().toUpperCase();
                            edit.branch_code = val;
                            branchBox.textContent = val;
                            syncBookSiblings(entry.id, 'branch_code', val, branchBox);
                        });
                        headRight.appendChild(branchBox);

                        if (showSeq) {
                            const seq = document.createElement('div');
                            seq.className = 'lbl-box-seq';
                            seq.textContent = `BOX ${c}/${copies}`;
                            headRight.appendChild(seq);
                        }

                        top.appendChild(headLeft);
                        top.appendChild(headRight);
                        sheet.appendChild(top);

                        const bottom = document.createElement('div');
                        bottom.className = 'lbl-book-bottom';

                        const contentWrap = document.createElement('div');
                        contentWrap.className = 'lbl-book-content-wrap';

                        const title = document.createElement('div');
                        title.className = 'lbl-book-content-title';
                        title.textContent = 'Box Content :';
                        contentWrap.appendChild(title);

                        const ol = document.createElement('ol');
                        ol.className = 'lbl-book-items';
                        if (lines.length >= 6) {
                            ol.classList.add('is-very-dense');
                        } else if (lines.length >= 4) {
                            ol.classList.add('is-dense');
                        }

                        if (lines.length === 0) {
                            const li = document.createElement('li');
                            li.className = 'lbl-editable';
                            li.contentEditable = 'true';
                            li.dataset.placeholder = '1. Isi buku...';
                            ol.appendChild(li);
                        } else {
                            lines.forEach((line, idx) => {
                                const li = document.createElement('li');
                                li.textContent = `${idx + 1}. ${line}`;
                                ol.appendChild(li);
                            });
                        }

                        contentWrap.appendChild(ol);
                        bottom.appendChild(contentWrap);
                        bottom.appendChild(makeKkSvg('lbl-kk-book'));

                        sheet.appendChild(bottom);
                        wrap.appendChild(sheet);
                        booksPanel.appendChild(wrap);
                    }
                });
            }

            function renderAddresses() {
                addrPanel.textContent = '';

                const showKardusBadge = optShowKardusBadge ? optShowKardusBadge.checked : true;
                if (countAddrEl) countAddrEl.textContent = String(ADDRESS_ENTRIES.length);

                ADDRESS_ENTRIES.forEach((entry, idx) => {
                    const edit = getAddrEdit(entry);
                    const totalBoxes = !IS_BATCH ? state.boxCount : Math.max(1, Number(entry.box_count ||
                        1));

                    const baseFilename = (!entry.is_online && !entry.needs_branch) ?
                        `label-alamat-${sanitizeFilePart(entry.branch, 'cabang').toLowerCase()}-${totalBoxes}kardus` :
                        `label-alamat-${sanitizeFilePart((entry.shipment_codes || [])[0] || `item-${idx + 1}`)}-${sanitizeFilePart(entry.recipient_name, 'penerima').toLowerCase()}`;

                    const wrap = document.createElement('div');
                    wrap.className = 'lbl-preview-item';
                    wrap.dataset.kind = 'address';
                    wrap.dataset.filename = baseFilename;

                    const sheet = document.createElement('div');
                    sheet.className = 'lbl-sheet lbl-sheet-address';

                    const meta = document.createElement('div');
                    meta.className = 'lbl-item-meta no-print';

                    const metaLeft = document.createElement('div');
                    metaLeft.className = 'lbl-item-meta-left';

                    const sizeBadge = document.createElement('span');
                    sizeBadge.className = 'lbl-meta-size';
                    sizeBadge.textContent = '100 × 62 mm';
                    metaLeft.appendChild(sizeBadge);

                    const modeLabel = document.createElement('span');
                    if (!entry.is_online && !entry.needs_branch) {
                        modeLabel.textContent =
                            `#${idx + 1} · Alamat Cabang ${entry.branch} (${totalBoxes} kardus digabung)`;
                    } else if (entry.is_online) {
                        modeLabel.textContent =
                            `#${idx + 1} · Direct Peserta Online · ${(entry.shipment_codes || []).join(', ')}`;
                    } else {
                        modeLabel.textContent =
                            `#${idx + 1} · Cabang belum diset · ${(entry.shipment_codes || []).join(', ')}`;
                    }
                    metaLeft.appendChild(modeLabel);

                    if (!entry.is_online && !entry.needs_branch && (entry.student_names || []).length > 1) {
                        const bundle = document.createElement('div');
                        bundle.className = 'lbl-meta-bundle no-print';
                        const names = entry.student_names;
                        const shown = names.slice(0, 5).join(', ');
                        const extra = names.length > 5 ? ` +${names.length - 5} lainnya` : '';
                        bundle.textContent = `Mencakup: ${shown}${extra}`;
                        metaLeft.appendChild(bundle);
                    }

                    meta.appendChild(metaLeft);
                    meta.appendChild(makeMiniDownloadBtns(sheet, 'address', baseFilename));
                    wrap.appendChild(meta);

                    const top = document.createElement('div');
                    top.className = 'lbl-addr-top';

                    const heading = document.createElement('div');
                    heading.className = 'lbl-addr-heading';
                    heading.textContent = 'PENERIMA :';
                    top.appendChild(heading);

                    if (showKardusBadge && totalBoxes > 1) {
                        const boxBadge = document.createElement('div');
                        boxBadge.className = 'lbl-addr-kardus-box';
                        boxBadge.textContent = `${totalBoxes} KARDUS`;
                        top.appendChild(boxBadge);
                    }
                    sheet.appendChild(top);

                    const recipient = document.createElement('div');
                    recipient.className = 'lbl-addr-recipient lbl-editable';
                    if ((edit.recipient_name || '').length > 24) {
                        recipient.classList.add('is-long');
                    }
                    recipient.contentEditable = 'true';
                    recipient.dataset.placeholder = 'NAMA PENERIMA';
                    recipient.textContent = edit.recipient_name;
                    recipient.addEventListener('blur', () => {
                        edit.recipient_name = recipient.textContent.trim();
                        recipient.classList.toggle('is-long', edit.recipient_name.length > 24);
                    });
                    sheet.appendChild(recipient);

                    const lines = document.createElement('div');
                    lines.className = 'lbl-addr-lines';
                    applyAddrDensity(lines, (edit.address || '').length + (edit.notes || '').length);

                    const addrText = document.createElement('span');
                    addrText.className = 'lbl-addr-text lbl-editable';
                    addrText.contentEditable = 'true';
                    addrText.dataset.placeholder = entry.is_online ?
                        'Klik untuk isi alamat lengkap peserta...' :
                        'Klik untuk isi alamat lengkap cabang...';
                    addrText.textContent = edit.address;
                    addrText.addEventListener('blur', () => {
                        edit.address = addrText.innerText.trim();
                        applyAddrDensity(lines, edit.address.length + (edit.notes || '').length);
                    });
                    lines.appendChild(addrText);

                    if (edit.notes) {
                        lines.appendChild(document.createTextNode(' '));
                        const noteSpan = document.createElement('span');
                        noteSpan.className = 'lbl-addr-note lbl-editable';
                        noteSpan.contentEditable = 'true';
                        noteSpan.textContent = `(${edit.notes})`;
                        noteSpan.addEventListener('blur', () => {
                            edit.notes = noteSpan.textContent.trim().replace(/^\(|\)$/g, '');
                            if (edit.notes) {
                                noteSpan.textContent = `(${edit.notes})`;
                            }
                            applyAddrDensity(lines, (edit.address || '').length + (edit.notes || '')
                                .length);
                        });
                        lines.appendChild(noteSpan);
                    }

                    sheet.appendChild(lines);

                    const bottom = document.createElement('div');
                    bottom.className = 'lbl-addr-bottom';

                    const phoneRow = document.createElement('div');
                    phoneRow.className = 'lbl-addr-phone-row';
                    phoneRow.appendChild(document.createTextNode('Telp : '));

                    const phoneVal = document.createElement('span');
                    phoneVal.className = 'lbl-addr-phone-val lbl-editable';
                    phoneVal.contentEditable = 'true';
                    phoneVal.dataset.placeholder = '08xxxxxxxxxx';
                    phoneVal.textContent = edit.phone;
                    phoneVal.addEventListener('blur', () => {
                        edit.phone = phoneVal.textContent.trim();
                    });
                    phoneRow.appendChild(phoneVal);

                    bottom.appendChild(phoneRow);
                    bottom.appendChild(makeKkSvg('lbl-kk-addr'));
                    sheet.appendChild(bottom);

                    wrap.appendChild(sheet);
                    addrPanel.appendChild(wrap);
                });
            }

            function switchTab(tab) {
                state.activeTab = tab === 'address' ? 'address' : 'books';
                root.classList.toggle('lbl-mode-books', state.activeTab === 'books');
                root.classList.toggle('lbl-mode-address', state.activeTab === 'address');

                tabButtons.forEach((btn) => {
                    const active = btn.dataset.tab === state.activeTab;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                if (optsBooks) optsBooks.hidden = state.activeTab !== 'books';
                if (optsAddress) optsAddress.hidden = state.activeTab !== 'address';
                if (btnPrintText) {
                    btnPrintText.textContent = state.activeTab === 'address' ?
                        'Cetak Label Alamat' :
                        'Cetak Label List Buku';
                }

                applyPageSize();

                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('type', state.activeTab);
                    window.history.replaceState({}, '', url.toString());
                } catch (e) {}
            }

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', () => switchTab(btn.dataset.tab));
            });

            if (optBoxCount) {
                optBoxCount.addEventListener('input', () => {
                    const parsed = parseInt(optBoxCount.value, 10);
                    state.boxCount = isNaN(parsed) ? 1 : Math.max(1, Math.min(100, parsed));
                    renderBooks();
                    renderAddresses();
                });
            }

            if (optPreviewZoom) {
                const applyZoom = () => {
                    root.style.setProperty('--lbl-preview-zoom', optPreviewZoom.value || '1.3');
                };
                optPreviewZoom.addEventListener('change', applyZoom);
                applyZoom();
            }

            if (optShowSeq) optShowSeq.addEventListener('change', renderBooks);
            if (optGoodieBag) optGoodieBag.addEventListener('change', renderBooks);
            if (optExpandQty) optExpandQty.addEventListener('change', renderBooks);
            if (optShowKardusBadge) optShowKardusBadge.addEventListener('change', renderAddresses);

            if (btnDlPng) btnDlPng.addEventListener('click', () => downloadAllActive('png'));
            if (btnDlJpg) btnDlJpg.addEventListener('click', () => downloadAllActive('jpg'));

            if (btnPrint) {
                btnPrint.addEventListener('click', async () => {
                    if (btnPrint.disabled) return;

                    const type = state.activeTab;

                    const panel = type === 'address' ?
                        addrPanel :
                        booksPanel;

                    const sheets = Array.from(
                        panel.querySelectorAll('.lbl-sheet')
                    );

                    if (!sheets.length) {
                        alert('Belum ada label yang dapat dicetak.');
                        return;
                    }

                    if (!confirm(`Cetak ${sheets.length} label ke Brother QL-1100?`)) {
                        return;
                    }

                    const originalHtml = btnPrint.innerHTML;
                    let sent = 0;

                    btnPrint.disabled = true;
                    root.inert = true;

                    const setStatus = (message) => {
                        clearTimeout(dlStatusTimer);

                        if (dlStatusEl) {
                            dlStatusEl.textContent = message;
                            dlStatusEl.hidden = false;
                        }
                    };

                    try {
                        const {
                            printBrotherLabel
                        } = await import(
                            @json(asset('js/brother/print-label.js'))
                        );

                        for (let i = 0; i < sheets.length; i++) {
                            btnPrint.innerHTML = `
                    <i class="bi bi-printer"></i>
                    Mencetak ${i + 1}/${sheets.length}...
                `;

                            setStatus(
                                `Mengirim label ${i + 1} dari ${sheets.length}...`
                            );

                            const canvas = type === 'address' ?
                                renderAddressSheetToCanvas(sheets[i]) :
                                renderBookSheetToCanvas(sheets[i]);

                            const blob = await canvasToBlobWithDpi(
                                canvas,
                                'jpg'
                            );

                            await printBrotherLabel({
                                blob,
                                type,
                                storeUrl: {{ \Illuminate\Support\Js::from(route('princecpp.shipments.print-images.store', [], false)) }},
                                csrfToken: @json(csrf_token())
                            });

                            sent++;
                        }

                        setStatus(
                            `${sent} label berhasil dikirim ke Brother QL-1100.`
                        );

                    } catch (error) {
                        console.error(error);

                        setStatus(
                            `Proses dihentikan. ${sent} label selesai dikirim. ` +
                            error.message +
                            ' Periksa antrean printer sebelum mencoba kembali.'
                        );

                    } finally {
                        root.inert = false;
                        btnPrint.innerHTML = originalHtml;
                        btnPrint.disabled = false;
                    }
                });
            }

            window.addEventListener('beforeprint', applyPageSize);

            renderBooks();
            renderAddresses();
            switchTab(state.activeTab);
        });
    </script>
@endpush
