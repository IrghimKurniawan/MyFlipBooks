@extends('layouts.lms')

@section('title', !empty($isBatch) ? 'Cetak Massal Slip Kode E-book' : 'Slip Kode Akses E-book — ' .
    $shipment->shipment_code)

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
        <style>
            @page {
                size: 164mm 103mm;
                margin: 0;
            }

            .slp-page {
                display: flex;
                flex-direction: column;
                gap: 16px;
                max-width: 900px;
                margin: 0 auto;
            }

            /* Header & Action Bar (tidak ikut dicetak) */
            .slp-topbar {
                background: #ffffff;
                border: 1px solid #e5e7eb;
                border-radius: 14px;
                padding: 16px 20px;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
                display: flex;
                flex-direction: column;
                gap: 12px;
            }

            .slp-topbar-title {
                margin: 0;
                font-size: 1.25rem;
                font-weight: 700;
                color: #0f172a;
                letter-spacing: -0.02em;
            }

            .slp-meta-row {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
                font-size: 0.82rem;
                color: #64748b;
            }

            .slp-pill {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                padding: 2px 10px;
                border-radius: 999px;
                font-size: 0.72rem;
                font-weight: 600;
                white-space: nowrap;
            }

            .slp-pill-blue {
                background: #eff6ff;
                color: #2563eb;
                border: 1px solid #dbeafe;
            }

            .slp-pill-green {
                background: #ecfdf5;
                color: #059669;
                border: 1px solid #bbf7d0;
            }

            .slp-pill-neutral {
                background: #f1f5f9;
                color: #475569;
                border: 1px solid #e2e8f0;
            }

            .slp-pill-amber {
                background: #fffbeb;
                color: #b45309;
                border: 1px solid #fde68a;
            }

            .slp-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }

            .slp-btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                border-radius: 10px;
                padding: 7px 14px;
                font-size: 0.82rem;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                white-space: nowrap;
                transition: all 0.15s ease;
            }

            .slp-btn:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }

            .slp-btn-outline {
                background: #ffffff;
                color: #334155;
                border: 1px solid #cbd5e1;
            }

            .slp-btn-outline:hover:not(:disabled) {
                background: #f8fafc;
                border-color: #94a3b8;
                color: #0f172a;
            }

            .slp-btn-green {
                background: #ffffff;
                color: #059669;
                border: 1px solid #6ee7b7;
            }

            .slp-btn-green:hover:not(:disabled) {
                background: #ecfdf5;
                border-color: #10b981;
                color: #047857;
            }

            .slp-btn-green.is-packed {
                background: #ecfdf5;
                color: #047857;
                border-color: #34d399;
            }

            .slp-btn-dl-group {
                display: inline-flex;
                align-items: center;
                border-radius: 10px;
                overflow: hidden;
                border: 1px solid #cbd5e1;
                background: #ffffff;
            }

            .slp-btn-dl {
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

            .slp-btn-dl+.slp-btn-dl {
                border-left: 1px solid #e2e8f0;
            }

            .slp-btn-dl.is-png:hover:not(:disabled) {
                background: #eff6ff;
                color: #1d4ed8;
            }

            .slp-btn-dl.is-jpg:hover:not(:disabled) {
                background: #ecfdf5;
                color: #047857;
            }

            .slp-btn-dl:disabled {
                opacity: 0.6;
                cursor: wait;
            }

            .slp-btn-primary {
                background: #2563eb;
                color: #ffffff;
                border: 1px solid #2563eb;
            }

            .slp-btn-primary:hover:not(:disabled) {
                background: #1d4ed8;
                border-color: #1d4ed8;
                color: #ffffff;
            }

            .slp-feedback {
                padding: 9px 13px;
                border-radius: 10px;
                font-size: 0.82rem;
                font-weight: 500;
                background: #ecfdf5;
                color: #065f46;
                border: 1px solid #bbf7d0;
            }

            .slp-feedback.is-error {
                background: #fef2f2;
                color: #991b1b;
                border-color: #fecaca;
            }

            .slp-tip {
                font-size: 0.77rem;
                color: #64748b;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 9px;
                padding: 7px 12px;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
            }

            /* Daftar Slip */
            .slp-list {
                display: flex;
                flex-direction: column;
                gap: 24px;
            }

            .slp-item-wrap {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            .slp-item-bar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 0 4px;
                font-size: 0.8rem;
                color: #334155;
            }

            .slp-item-bar-left,
            .slp-item-bar-right {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
            }

            .slp-mini-btn {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                padding: 4px 9px;
                border-radius: 7px;
                border: 1px solid #cbd5e1;
                background: #ffffff;
                color: #0f172a;
                font-size: 0.72rem;
                font-weight: 700;
                text-decoration: none;
                cursor: pointer;
            }

            .slp-mini-btn:hover:not(:disabled) {
                background: #f8fafc;
                border-color: #94a3b8;
            }

            .slp-mini-btn.is-png:hover:not(:disabled) {
                background: #eff6ff;
                border-color: #2563eb;
                color: #1d4ed8;
            }

            .slp-mini-btn.is-jpg:hover:not(:disabled) {
                background: #ecfdf5;
                border-color: #059669;
                color: #047857;
            }

            .slp-mini-btn.is-packed {
                background: #ecfdf5;
                border-color: #6ee7b7;
                color: #047857;
            }

            .slp-mini-btn:disabled {
                opacity: 0.6;
                cursor: wait;
            }

            /* Kartu Slip Fisik (Screen font diperbesar) */
            .slp-sheet {
                width: 100%;
                box-sizing: border-box;
            }

            .slp-card {
                position: relative;
                background: #ffffff;
                border: 1.5px dashed #94a3b8;
                border-radius: 16px;
                padding: 22px 24px 18px;
                display: flex;
                flex-direction: column;
                gap: 13px;
                color: #0f172a;
                box-sizing: border-box;
                font-family: Arial, Helvetica, sans-serif;
            }

            .slp-cut-badge {
                position: absolute;
                top: -11px;
                left: 18px;
                display: inline-flex;
                align-items: center;
                gap: 5px;
                background: #f8fafc;
                border: 1px solid #cbd5e1;
                border-radius: 999px;
                padding: 2px 11px;
                font-size: 0.69rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                color: #475569;
                text-transform: uppercase;
                white-space: nowrap;
            }

            .slp-card-head {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 12px;
            }

            .slp-brand {
                margin: 0;
                font-size: 1.32rem;
                font-weight: 800;
                color: #0f172a;
                line-height: 1.15;
                letter-spacing: -0.02em;
            }

            .slp-brand-sub {
                margin-top: 2px;
                font-size: 0.88rem;
                font-weight: 600;
                color: #2563eb;
            }

            .slp-head-right {
                text-align: right;
                flex-shrink: 0;
            }

            .slp-ship-badge {
                display: inline-block;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                padding: 4px 11px;
                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                font-size: 0.84rem;
                font-weight: 700;
                color: #0f172a;
                background: #f8fafc;
            }

            .slp-ship-type {
                margin-top: 3px;
                font-size: 0.78rem;
                color: #64748b;
            }

            /* 4-kolom Info Peserta */
            .slp-info-grid {
                display: grid;
                grid-template-columns: 1.4fr 0.9fr 1fr 0.9fr;
                gap: 12px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 11px 15px;
            }

            .slp-info-label {
                font-size: 0.7rem;
                font-weight: 600;
                letter-spacing: 0.04em;
                color: #64748b;
                text-transform: uppercase;
                line-height: 1.2;
            }

            .slp-info-value {
                margin-top: 2px;
                font-size: 0.92rem;
                font-weight: 700;
                color: #0f172a;
                line-height: 1.25;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            /* Kotak Utama Kode Akses */
            .slp-code-box {
                border: 1.8px solid #0f172a;
                border-radius: 12px;
                padding: 15px 18px;
                text-align: center;
                background: #ffffff;
            }

            .slp-code-heading {
                font-size: 0.76rem;
                font-weight: 700;
                letter-spacing: 0.06em;
                color: #475569;
                text-transform: uppercase;
            }

            .slp-code-entry+.slp-code-entry {
                margin-top: 10px;
                padding-top: 10px;
                border-top: 1px dashed #cbd5e1;
            }

            .slp-code-row {
                display: inline-flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: center;
                gap: 10px;
                margin-top: 4px;
            }

            .slp-code-value {
                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                font-size: 2rem;
                font-weight: 800;
                letter-spacing: 0.08em;
                color: #0f172a;
                line-height: 1.15;
            }

            .slp-code-box.is-multi .slp-code-value {
                font-size: 1.4rem;
            }

            .slp-copy-btn {
                display: inline-flex;
                align-items: center;
                padding: 3px 10px;
                border-radius: 7px;
                border: 1px solid #cbd5e1;
                background: #ffffff;
                color: #334155;
                font-size: 0.74rem;
                font-weight: 600;
                cursor: pointer;
            }

            .slp-copy-btn:hover {
                background: #f1f5f9;
                color: #0f172a;
            }

            .slp-copy-btn.is-copied {
                border-color: #6ee7b7;
                background: #ecfdf5;
                color: #047857;
            }

            .slp-code-scope {
                margin-top: 4px;
                font-size: 0.94rem;
                font-weight: 700;
                color: #0f172a;
            }

            .slp-code-meta {
                margin-top: 6px;
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 14px;
                font-size: 0.79rem;
                color: #475569;
            }

            .slp-code-empty {
                padding: 8px 4px;
                font-size: 0.88rem;
                color: #64748b;
            }

            /* 2 Panel Bawah */
            .slp-bottom-grid {
                display: grid;
                grid-template-columns: 1fr 1.15fr;
                gap: 13px;
            }

            .slp-sub-card {
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 13px 15px;
                background: #ffffff;
                min-width: 0;
            }

            .slp-sub-title {
                margin: 0 0 8px;
                font-size: 0.82rem;
                font-weight: 800;
                letter-spacing: 0.03em;
                color: #0f172a;
                text-transform: uppercase;
            }

            .slp-steps {
                margin: 0;
                padding-left: 18px;
                font-size: 0.84rem;
                line-height: 1.5;
                color: #334155;
            }

            .slp-steps li {
                margin-bottom: 4px;
            }

            .slp-check-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.83rem;
            }

            .slp-check-table th {
                text-align: left;
                font-size: 0.71rem;
                font-weight: 700;
                color: #64748b;
                text-transform: uppercase;
                padding: 0 4px 5px;
                border-bottom: 1px solid #e2e8f0;
            }

            .slp-check-table th:first-child,
            .slp-check-table td:first-child {
                width: 26px;
                text-align: center;
            }

            .slp-check-table th:last-child,
            .slp-check-table td:last-child {
                width: 38px;
                text-align: right;
                font-weight: 700;
                white-space: nowrap;
            }

            .slp-check-table td {
                padding: 6px 4px;
                vertical-align: top;
                border-bottom: 1px solid #f1f5f9;
                color: #0f172a;
            }

            .slp-check-table tr:last-child td {
                border-bottom: 0;
            }

            .slp-checkbox {
                display: inline-block;
                width: 13px;
                height: 13px;
                border: 1.4px solid #334155;
                border-radius: 3px;
                margin-top: 2px;
                box-sizing: border-box;
            }

            .slp-item-name {
                font-weight: 700;
                line-height: 1.25;
                color: #0f172a;
            }

            .slp-item-isbn {
                font-size: 0.72rem;
                color: #64748b;
                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            }

            /* Footer Slip */
            .slp-card-footer {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                font-size: 0.76rem;
                color: #64748b;
                padding-top: 2px;
            }

            /* =========================================================
                   PRINT LAYOUT — 164mm x 103mm (Landscape, Font Diperbesar)
                ========================================================= */
            @media print {

                html,
                body {
                    margin: 0 !important;
                    padding: 0 !important;
                    background: #ffffff !important;
                    width: 164mm !important;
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
                .slp-page,
                .slp-list {
                    display: block !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    width: 164mm !important;
                    max-width: none !important;
                    min-height: 0 !important;
                    border: 0 !important;
                    background: #ffffff !important;
                    box-shadow: none !important;
                }

                .slp-item-wrap {
                    display: block !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    page-break-after: always !important;
                    break-after: page !important;
                    page-break-inside: avoid !important;
                    break-inside: avoid !important;
                }

                .slp-item-wrap:last-child {
                    page-break-after: auto !important;
                    break-after: auto !important;
                }

                /* 102.7mm agar tidak muncul halaman kosong ekstra di Chrome/Windows */
                .slp-sheet {
                    width: 164mm !important;
                    height: 102.7mm !important;
                    padding: 3.2mm 2.8mm 2.2mm !important;
                    box-sizing: border-box !important;
                    overflow: hidden !important;
                    background: #ffffff !important;
                }

                .slp-card {
                    width: 100% !important;
                    height: 100% !important;
                    border: 0.35mm dashed #64748b !important;
                    border-radius: 2.8mm !important;
                    padding: 3.8mm 4.4mm 2.4mm !important;
                    gap: 1.9mm !important;
                    box-shadow: none !important;
                }

                .slp-cut-badge {
                    top: -2.3mm !important;
                    left: 4.5mm !important;
                    padding: 0.45mm 2.6mm !important;
                    font-size: 6.2pt !important;
                    line-height: 1.2 !important;
                    background: #ffffff !important;
                    border: 0.2mm solid #cbd5e1 !important;
                }

                .slp-brand {
                    font-size: 13.5pt !important;
                    line-height: 1.12 !important;
                }

                .slp-brand-sub {
                    font-size: 8.2pt !important;
                    margin-top: 0.3mm !important;
                    line-height: 1.18 !important;
                }

                .slp-ship-badge {
                    font-size: 7.8pt !important;
                    padding: 0.7mm 2.4mm !important;
                    border-radius: 1.6mm !important;
                }

                .slp-ship-type {
                    font-size: 7pt !important;
                    margin-top: 0.4mm !important;
                }

                .slp-info-grid {
                    padding: 1.7mm 3mm !important;
                    gap: 2.2mm !important;
                    border-radius: 1.8mm !important;
                }

                .slp-info-label {
                    font-size: 6.2pt !important;
                }

                .slp-info-value {
                    font-size: 8.8pt !important;
                    margin-top: 0.4mm !important;
                }

                .slp-code-box {
                    border: 0.45mm solid #0f172a !important;
                    border-radius: 2.4mm !important;
                    padding: 2.5mm 3.4mm !important;
                }

                .slp-code-heading {
                    font-size: 7pt !important;
                }

                .slp-code-entry+.slp-code-entry {
                    margin-top: 1.4mm !important;
                    padding-top: 1.4mm !important;
                }

                .slp-code-row {
                    margin-top: 0.7mm !important;
                }

                .slp-code-value {
                    font-size: 22pt !important;
                    letter-spacing: 0.08em !important;
                    line-height: 1.12 !important;
                }

                .slp-code-box.is-multi .slp-code-value {
                    font-size: 14pt !important;
                }

                .slp-code-scope {
                    font-size: 9.2pt !important;
                    margin-top: 0.7mm !important;
                }

                .slp-code-meta {
                    font-size: 7.3pt !important;
                    gap: 3.4mm !important;
                    margin-top: 0.9mm !important;
                }

                .slp-code-box.is-multi .slp-code-meta {
                    font-size: 6.3pt !important;
                    margin-top: 0.4mm !important;
                }

                .slp-code-empty {
                    font-size: 8.8pt !important;
                    padding: 2mm 1mm !important;
                }

                .slp-bottom-grid {
                    gap: 2.6mm !important;
                    flex: 1 1 auto !important;
                    min-height: 0 !important;
                    overflow: hidden !important;
                }

                .slp-sub-card {
                    border-radius: 1.8mm !important;
                    padding: 2.2mm 2.8mm !important;
                    overflow: hidden !important;
                }

                .slp-sub-title {
                    font-size: 7.8pt !important;
                    margin-bottom: 1.3mm !important;
                }

                .slp-steps {
                    font-size: 7.6pt !important;
                    line-height: 1.36 !important;
                    padding-left: 3.8mm !important;
                }

                .slp-steps li {
                    margin-bottom: 0.65mm !important;
                }

                .slp-check-table {
                    font-size: 7.5pt !important;
                }

                .slp-check-table th {
                    font-size: 6.4pt !important;
                    padding: 0 1mm 0.9mm !important;
                }

                .slp-check-table td {
                    padding: 0.85mm 1mm !important;
                }

                .slp-check-table th:first-child,
                .slp-check-table td:first-child {
                    width: 5.2mm !important;
                }

                .slp-check-table th:last-child,
                .slp-check-table td:last-child {
                    width: 7.6mm !important;
                }

                .slp-checkbox {
                    width: 2.9mm !important;
                    height: 2.9mm !important;
                    border-width: 0.3mm !important;
                    border-radius: 0.6mm !important;
                    margin-top: 0.3mm !important;
                }

                .slp-item-name {
                    font-size: 7.6pt !important;
                    line-height: 1.18 !important;
                }

                .slp-item-isbn {
                    font-size: 6.2pt !important;
                }

                .slp-card-footer {
                    font-size: 6.6pt !important;
                    margin-top: auto !important;
                    padding-top: 0.4mm !important;
                    flex-shrink: 0 !important;
                }
            }
        </style>
    @endpush

@section('content')
    @php
        $isBatch = (bool) ($isBatch ?? false);
        $slipEntries = $isBatch
            ? $slips ?? []
            : [
                [
                    'shipment' => $shipment,
                    'accessCodes' => $accessCodes ?? collect(),
                    'printMarkUrl' => $printMarkUrl ?? route('princecpp.shipments.slip-printed', $shipment, false),
                    'packToggleUrl' => $packToggleUrl ?? route('princecpp.shipments.code-packed', $shipment, false),
                ],
            ];

        $totalSlips = count($slipEntries);
        $printedCount = collect($slipEntries)
            ->filter(fn($e) => $e['shipment']->access_code_slip_printed_at !== null)
            ->count();
        $packedCount = collect($slipEntries)->filter(fn($e) => $e['shipment']->access_code_packed_at !== null)->count();
        $singleShipment = $slipEntries[0]['shipment'] ?? null;
        $singleHasCode = $singleShipment && collect($slipEntries[0]['accessCodes'] ?? [])->isNotEmpty();
        $printedNowText = now('Asia/Jakarta')->format('d M Y H:i') . ' WIB';
        $appHostUrl = rtrim((string) url('/'), '/');
        $labelsBooksLink =
            $labelsBooksUrl ??
            ($singleShipment
                ? route('princecpp.shipments.label', ['shipment' => $singleShipment, 'type' => 'books'], false)
                : null);
        $labelsAddressLink =
            $labelsAddressUrl ??
            ($singleShipment
                ? route('princecpp.shipments.label', ['shipment' => $singleShipment, 'type' => 'address'], false)
                : null);
    @endphp

    <div class="slp-page" id="slp-root" data-csrf="{{ csrf_token() }}" data-is-batch="{{ $isBatch ? '1' : '0' }}">

        {{-- HEADER & TOOLBAR (NO-PRINT) --}}
        <div class="slp-topbar no-print">
            <div>
                <h1 class="slp-topbar-title">
                    @if ($isBatch)
                        Slip Kode Akses E-book — Cetak Massal ({{ $totalSlips }} Kardus)
                    @else
                        Slip Kode Akses E-book — {{ $singleShipment->shipment_code }}
                    @endif
                </h1>

                <div class="slp-meta-row mt-1">
                    @if ($isBatch)
                        <span class="slp-pill slp-pill-blue">{{ $totalSlips }} slip siap cetak</span>
                        <span class="slp-pill slp-pill-green" id="batch-printed-pill">
                            Sudah dicetak: <span id="batch-printed-count">{{ $printedCount }}</span>/{{ $totalSlips }}
                        </span>
                        <span class="slp-pill slp-pill-neutral" id="batch-packed-pill">
                            Masuk kardus: <span id="batch-packed-count">{{ $packedCount }}</span>/{{ $totalSlips }}
                        </span>
                    @else
                        <span>{{ $singleShipment->student?->name ?? 'Peserta' }}</span>
                        <span>·</span>
                        <span>{{ $singleShipment->statusLabel() }}</span>

                        <span
                            class="slp-pill {{ $singleShipment->access_code_slip_printed_at ? 'slp-pill-blue' : 'slp-pill-amber' }}"
                            id="single-printed-pill">
                            @if ($singleShipment->access_code_slip_printed_at)
                                Sudah dicetak ·
                                {{ $singleShipment->access_code_slip_printed_at->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                            @else
                                Belum dicetak
                            @endif
                        </span>

                        <span
                            class="slp-pill {{ $singleShipment->access_code_packed_at ? 'slp-pill-green' : 'slp-pill-neutral' }}"
                            id="single-packed-pill">
                            @if ($singleShipment->access_code_packed_at)
                                Sudah masuk kardus ·
                                {{ $singleShipment->access_code_packed_at->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                            @else
                                Belum masuk kardus
                            @endif
                        </span>
                    @endif
                </div>
            </div>

            <div class="slp-actions">
                <a href="{{ route('princecpp.shipments.index', [], false) }}" class="slp-btn slp-btn-outline">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>

                @if ($labelsBooksLink)
                    <a href="{{ $labelsBooksLink }}" class="slp-btn slp-btn-outline">
                        <i class="bi bi-box-seam"></i> Label Buku (90×38)
                    </a>
                @endif

                @if ($labelsAddressLink)
                    <a href="{{ $labelsAddressLink }}" class="slp-btn slp-btn-outline">
                        <i class="bi bi-geo-alt"></i> Label Alamat (100×62)
                    </a>
                @endif

                @if (!$isBatch && $singleHasCode)
                    <button type="button"
                        class="slp-btn slp-btn-green js-pack-toggle {{ $singleShipment->access_code_packed_at ? 'is-packed' : '' }}"
                        data-url="{{ $slipEntries[0]['packToggleUrl'] }}" data-shipment-id="{{ $singleShipment->id }}">
                        <i class="bi {{ $singleShipment->access_code_packed_at ? 'bi-check2-circle' : 'bi-box' }}"></i>
                        <span>{{ $singleShipment->access_code_packed_at ? 'Sudah Masuk Kardus' : 'Tandai Masuk Kardus' }}</span>
                    </button>
                @endif

                <div class="slp-btn-dl-group" role="group" aria-label="Download gambar slip kode">
                    <button type="button" class="slp-btn-dl is-png" id="btn-slp-dl-png"
                        title="Download PNG (300 DPI · 164×103 mm / 1937×1217 px)">
                        <i class="bi bi-download"></i>
                        <span>PNG</span>
                    </button>
                    <button type="button" class="slp-btn-dl is-jpg" id="btn-slp-dl-jpg"
                        title="Download JPG (300 DPI · 164×103 mm / 1937×1217 px)">
                        <i class="bi bi-image"></i>
                        <span>JPG</span>
                    </button>
                </div>

                <button type="button" class="slp-btn slp-btn-primary" id="btn-print-slips">
                    <i class="bi bi-printer"></i>
                    <span>{{ $isBatch ? "Cetak Semua Slip ({$totalSlips})" : 'Cetak Slip' }}</span>
                </button>
            </div>

            <div id="slp-feedback" class="slp-feedback {{ session('success') ? '' : 'd-none' }}" role="status"
                aria-live="polite">
                {{ session('success') ?? '' }}
            </div>

            <div class="slp-tip">
                <span>
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    Ukuran cetak: <strong>164 × 103 mm (Landscape)</strong> — 1 slip per halaman / per kardus.
                </span>
                <span class="text-muted">
                    Download <strong>PNG/JPG</strong> = <strong>300 DPI (1937×1217 px)</strong> · Skala print:
                    <strong>100%</strong> (Margins: <strong>None</strong>).
                </span>
            </div>
        </div>

        {{-- DAFTAR KARTU SLIP --}}
        <div class="slp-list">
            @foreach ($slipEntries as $idx => $entry)
                @php
                    /** @var \App\Models\CppShipment $s */
                    $s = $entry['shipment'];
                    $codes = collect($entry['accessCodes'] ?? []);
                    $hasCodes = $codes->isNotEmpty();
                    $isMultiCode = $codes->count() > 1;
                    $shipDateLabel = $s->shipped_at ? $s->shipped_at->format('d M Y') : '-';
                    $branchLabel = trim((string) ($s->branch ?? '')) !== '' ? $s->branch : '-';
                    $languageLabel = trim((string) ($s->student?->language ?? '')) !== '' ? $s->student->language : '-';
                    $studentName = $s->student?->name ?? 'Peserta';
                    $slugCode = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $s->shipment_code), '-');
                    $slugName = strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $studentName), '-'));
                    $slipBaseFile = 'slip-' . ($slugCode ?: 'item-' . ($idx + 1)) . ($slugName ? '-' . $slugName : '');
                @endphp

                <div class="slp-item-wrap" data-shipment-id="{{ $s->id }}"
                    data-print-url="{{ $entry['printMarkUrl'] }}" data-filename="{{ $slipBaseFile }}"
                    data-has-code="{{ $hasCodes ? '1' : '0' }}"
                    data-printed="{{ $s->access_code_slip_printed_at ? '1' : '0' }}"
                    data-packed="{{ $s->access_code_packed_at ? '1' : '0' }}">

                    @if ($isBatch)
                        <div class="slp-item-bar no-print">
                            <div class="slp-item-bar-left">
                                <strong>#{{ $idx + 1 }} · {{ $s->shipment_code }}</strong>
                                <span>{{ $studentName }}</span>
                                <span class="slp-pill slp-pill-neutral">{{ $branchLabel }}</span>
                                <span
                                    class="slp-pill {{ $s->access_code_slip_printed_at ? 'slp-pill-blue' : 'slp-pill-amber' }}"
                                    data-row-printed-pill>
                                    {{ $s->access_code_slip_printed_at ? 'Sudah dicetak · ' . $s->access_code_slip_printed_at->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') : 'Belum dicetak' }}
                                </span>
                            </div>

                            <div class="slp-item-bar-right">
                                <button type="button" class="slp-mini-btn is-png js-slip-dl-one" data-format="png"
                                    title="Download slip ini sebagai PNG (300 DPI)">
                                    <i class="bi bi-download"></i> PNG
                                </button>
                                <button type="button" class="slp-mini-btn is-jpg js-slip-dl-one" data-format="jpg"
                                    title="Download slip ini sebagai JPG (300 DPI)">
                                    <i class="bi bi-image"></i> JPG
                                </button>

                                @if ($hasCodes)
                                    <button type="button"
                                        class="slp-mini-btn js-pack-toggle {{ $s->access_code_packed_at ? 'is-packed' : '' }}"
                                        data-url="{{ $entry['packToggleUrl'] }}" data-shipment-id="{{ $s->id }}">
                                        <i class="bi {{ $s->access_code_packed_at ? 'bi-check2-circle' : 'bi-box' }}"></i>
                                        <span>{{ $s->access_code_packed_at ? 'Masuk Kardus' : 'Tandai Kardus' }}</span>
                                    </button>
                                @endif
                                <a href="{{ route('princecpp.shipments.slip', $s, false) }}" class="slp-mini-btn">
                                    <i class="bi bi-box-arrow-up-right"></i> Buka
                                </a>
                            </div>
                        </div>
                    @endif

                    <div class="slp-sheet">
                        <article class="slp-card">
                            <span class="slp-cut-badge">
                                <i class="bi bi-scissors"></i> GUNTING DI GARIS PUTUS-PUTUS & SELIPKAN KE DALAM KARDUS
                            </span>

                            {{-- Header Brand --}}
                            <div class="slp-card-head">
                                <div>
                                    <h2 class="slp-brand">Kukche Languages</h2>
                                    <div class="slp-brand-sub">Kartu Kode Akses E-book Peserta</div>
                                </div>

                                <div class="slp-head-right">
                                    <div class="slp-ship-badge">{{ $s->shipment_code }}</div>
                                    <div class="slp-ship-type">Paket Buku & E-book</div>
                                </div>
                            </div>

                            {{-- Info Peserta --}}
                            <div class="slp-info-grid">
                                <div>
                                    <div class="slp-info-label">Nama Peserta</div>
                                    <div class="slp-info-value" title="{{ $studentName }}">{{ $studentName }}</div>
                                </div>
                                <div>
                                    <div class="slp-info-label">Bahasa</div>
                                    <div class="slp-info-value">{{ $languageLabel }}</div>
                                </div>
                                <div>
                                    <div class="slp-info-label">Cabang</div>
                                    <div class="slp-info-value" title="{{ $branchLabel }}">{{ $branchLabel }}</div>
                                </div>
                                <div>
                                    <div class="slp-info-label">Tgl. Kirim</div>
                                    <div class="slp-info-value">{{ $shipDateLabel }}</div>
                                </div>
                            </div>

                            {{-- Kotak Kode Akses E-book --}}
                            <div class="slp-code-box {{ $isMultiCode ? 'is-multi' : '' }}">
                                <div class="slp-code-heading">Kode Akses E-book Unik</div>

                                @forelse ($codes as $code)
                                    @php
                                        $formattedCode = str_replace('-', ' - ', (string) $code->code);
                                        $accessExpText = !empty($code->access_expires_at)
                                            ? \Illuminate\Support\Carbon::parse($code->access_expires_at)
                                                ->timezone('Asia/Jakarta')
                                                ->format('d M Y')
                                            : 'Tanpa batas';
                                        $claimExpText = !empty($code->expires_at)
                                            ? \Illuminate\Support\Carbon::parse($code->expires_at)
                                                ->timezone('Asia/Jakarta')
                                                ->format('d M Y')
                                            : 'Tanpa batas';
                                        $maxUses = max(1, (int) ($code->max_uses ?? 1));
                                    @endphp
                                    <div class="slp-code-entry">
                                        <div class="slp-code-row">
                                            <span class="slp-code-value">{{ $formattedCode }}</span>
                                            <button type="button" class="slp-copy-btn no-print"
                                                data-copy="{{ $code->code }}">Salin</button>
                                        </div>
                                        <div class="slp-code-scope">{{ $code->scope_label ?? '-' }}</div>
                                        <div class="slp-code-meta">
                                            <span><strong>Aktif akses s/d:</strong> {{ $accessExpText }}</span>
                                            <span><strong>Batas klaim:</strong> {{ $claimExpText }}</span>
                                            <span><strong>Kuota klaim:</strong> {{ $maxUses }}x</span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="slp-code-empty">
                                        @if ($s->skip_access_code)
                                            Pengiriman ini ditandai <strong>tanpa kode e-book</strong>
                                            @if ($s->skip_access_code_reason)
                                                ({{ $s->skip_access_code_reason }})
                                            @endif
                                        @else
                                            Belum ada kode akses e-book yang terhubung ke pengiriman ini.
                                        @endif
                                    </div>
                                @endforelse
                            </div>

                            {{-- 2 Kolom Bawah --}}
                            <div class="slp-bottom-grid">
                                <div class="slp-sub-card">
                                    <h3 class="slp-sub-title">Cara Mengaktifkan E-book</h3>
                                    <ol class="slp-steps">
                                        <li>Masuk ke akun murid di <strong>{{ $appHostUrl }}</strong>.</li>
                                        <li>Buka menu <strong>Buku Belajar</strong> lalu pilih kolom <strong>Klaim Kode
                                                Akses</strong>.</li>
                                        <li>Ketik kode unik di atas persis seperti tertulis (huruf & angka).</li>
                                        <li>Klik <strong>Klaim</strong> — e-book langsung aktif di daftar bukumu.</li>
                                    </ol>
                                </div>

                                <div class="slp-sub-card">
                                    <h3 class="slp-sub-title">Checklist Isi Paket (Tim Packing)</h3>
                                    <table class="slp-check-table">
                                        <thead>
                                            <tr>
                                                <th>Cek</th>
                                                <th>Item Buku Fisik</th>
                                                <th>Qty</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($s->items as $item)
                                                <tr>
                                                    <td><span class="slp-checkbox" aria-hidden="true"></span></td>
                                                    <td>
                                                        <div class="slp-item-name">{{ $item->book_name }}</div>
                                                        @if ($item->isbn)
                                                            <div class="slp-item-isbn">ISBN: {{ $item->isbn }}</div>
                                                        @endif
                                                    </td>
                                                    <td>x{{ (int) $item->qty }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td><span class="slp-checkbox" aria-hidden="true"></span></td>
                                                    <td>
                                                        <div class="slp-item-name" style="color:#64748b;font-weight:400;">
                                                            Belum ada item buku tercatat</div>
                                                    </td>
                                                    <td>-</td>
                                                </tr>
                                            @endforelse
                                            <tr>
                                                <td><span class="slp-checkbox" aria-hidden="true"></span></td>
                                                <td>
                                                    <div class="slp-item-name">Slip kode e-book ini sudah masuk kardus
                                                    </div>
                                                </td>
                                                <td>x1</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- Footer --}}
                            <div class="slp-card-footer">
                                <span class="js-footer-left">Simpan kartu ini baik-baik. Jika kode bermasalah saat klaim,
                                    hubungi admin cabang.</span>
                                <span class="js-footer-right">Dicetak: {{ $printedNowText }}</span>
                            </div>
                        </article>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const root = document.getElementById('slp-root');
            if (!root) return;

            const csrf = root.dataset.csrf || '';
            const isBatch = root.dataset.isBatch === '1';
            const feedback = document.getElementById('slp-feedback');
            const printBtn = document.getElementById('btn-print-slips');
            const btnDlPng = document.getElementById('btn-slp-dl-png');
            const btnDlJpg = document.getElementById('btn-slp-dl-jpg');

            const EXPORT_DPI = 300;
            const MM_TO_PX = EXPORT_DPI / 25.4;
            const PT_TO_PX = EXPORT_DPI / 72;
            const PPM_300DPI = Math.round(EXPORT_DPI / 0.0254);
            const mm = (val) => val * MM_TO_PX;
            const pt = (val) => val * PT_TO_PX;

            function showFeedback(message, isError = false) {
                if (!feedback) return;
                feedback.textContent = message;
                feedback.classList.remove('d-none', 'is-error');
                if (isError) feedback.classList.add('is-error');
            }

            function refreshBatchCounts() {
                if (!isBatch) return;
                const wraps = document.querySelectorAll('.slp-item-wrap');
                const printed = Array.from(wraps).filter((w) => w.dataset.printed === '1').length;
                const packed = Array.from(wraps).filter((w) => w.dataset.packed === '1').length;
                const pEl = document.getElementById('batch-printed-count');
                const kEl = document.getElementById('batch-packed-count');
                if (pEl) pEl.textContent = String(printed);
                if (kEl) kEl.textContent = String(packed);
            }

            /* =========================================================
               DPI Metadata Injectors (164×103 mm @ 300 DPI)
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
               Canvas Helpers — Render Slip 164×103 mm (1937×1217 px)
            ========================================================= */
            function roundedRectPath(ctx, x, y, w, h, r) {
                const rr = Math.min(r, w / 2, h / 2);
                ctx.beginPath();
                ctx.moveTo(x + rr, y);
                ctx.lineTo(x + w - rr, y);
                ctx.arcTo(x + w, y, x + w, y + rr, rr);
                ctx.lineTo(x + w, y + h - rr);
                ctx.arcTo(x + w, y + h, x + w - rr, y + h, rr);
                ctx.lineTo(x + rr, y + h);
                ctx.arcTo(x, y + h, x, y + h - rr, rr);
                ctx.lineTo(x, y + rr);
                ctx.arcTo(x, y, x + rr, y, rr);
                ctx.closePath();
            }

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

            function collectRunsFromEl(el, regFont, boldFont) {
                const runs = [];
                const walk = (node, isBold) => {
                    if (node.nodeType === Node.TEXT_NODE) {
                        const txt = node.nodeValue || '';
                        if (txt) runs.push({
                            text: txt,
                            font: isBold ? boldFont : regFont
                        });
                        return;
                    }
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        const tag = node.tagName.toUpperCase();
                        const nextBold = isBold || tag === 'STRONG' || tag === 'B';
                        node.childNodes.forEach((child) => walk(child, nextBold));
                    }
                };
                walk(el, false);
                return runs;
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
                    const cur = lines[lines.length - 1];
                    if (tok.kind === 'sp') {
                        if (cur.length === 0) return;
                        const w = measure(tok.text, tok.font);
                        if (lineW + w <= maxWidth) {
                            cur.push({
                                text: tok.text,
                                font: tok.font,
                                width: w
                            });
                            lineW += w;
                        }
                        return;
                    }
                    const w = measure(tok.text, tok.font);
                    if (lineW + w <= maxWidth || (cur.length === 0 && w <= maxWidth)) {
                        cur.push({
                            text: tok.text,
                            font: tok.font,
                            width: w
                        });
                        lineW += w;
                        return;
                    }
                    while (cur.length > 0 && cur[cur.length - 1].text === ' ') cur.pop();
                    if (cur.length > 0) {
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

            function drawWrappedRuns(ctx, lines, x, startY, lineH, maxBottom, color) {
                ctx.fillStyle = color;
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                let y = startY;
                for (const segs of lines) {
                    if (y + lineH > maxBottom) break;
                    let cx = x;
                    for (const seg of segs) {
                        ctx.font = seg.font;
                        ctx.fillText(seg.text, cx, y + lineH / 2);
                        cx += seg.width;
                    }
                    y += lineH;
                }
                return y;
            }

            function drawMiniScissors(ctx, cx, cy, s) {
                ctx.save();
                ctx.translate(cx, cy);
                ctx.strokeStyle = '#475569';
                ctx.lineWidth = Math.max(1.5, s * 0.14);
                ctx.lineCap = 'round';
                // Dua gagang
                ctx.beginPath();
                ctx.arc(-s * 0.45, -s * 0.34, s * 0.24, 0, Math.PI * 2);
                ctx.stroke();
                ctx.beginPath();
                ctx.arc(-s * 0.45, s * 0.34, s * 0.24, 0, Math.PI * 2);
                ctx.stroke();
                // Dua bilah gunting
                ctx.beginPath();
                ctx.moveTo(-s * 0.24, -s * 0.22);
                ctx.lineTo(s * 0.58, s * 0.34);
                ctx.moveTo(-s * 0.24, s * 0.22);
                ctx.lineTo(s * 0.58, -s * 0.34);
                ctx.stroke();
                ctx.restore();
            }

            function renderSlipCardToCanvas(cardEl) {
                const W = Math.round(mm(164)); // 1937 px
                const H = Math.round(mm(103)); // 1217 px
                const canvas = document.createElement('canvas');
                canvas.width = W;
                canvas.height = H;
                const ctx = canvas.getContext('2d');

                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, W, H);

                // Card Outer Frame (dashed)
                const cardX = mm(2.8);
                const cardY = mm(3.2);
                const cardW = W - cardX * 2;
                const cardH = H - cardY - mm(2.2);
                const cardR = mm(2.8);

                ctx.save();
                roundedRectPath(ctx, cardX, cardY, cardW, cardH, cardR);
                ctx.fillStyle = '#ffffff';
                ctx.fill();
                ctx.setLineDash([mm(1.8), mm(1.2)]);
                ctx.strokeStyle = '#64748b';
                ctx.lineWidth = Math.max(1, mm(0.35));
                ctx.stroke();
                ctx.restore();

                // Cut badge floating on top dashed line
                const cutTxt = 'GUNTING DI GARIS PUTUS-PUTUS & SELIPKAN KE DALAM KARDUS';
                const cutFont = `700 ${pt(6.2)}px Arial, Helvetica, sans-serif`;
                ctx.font = cutFont;
                const cutTextW = ctx.measureText(cutTxt).width;
                const scisW = mm(3.0);
                const cutPadX = mm(2.6);
                const cutH = mm(3.6);
                const cutW = cutPadX * 2 + scisW + mm(1.2) + cutTextW;
                const cutX = cardX + mm(4.5);
                const cutY = cardY - cutH / 2;

                roundedRectPath(ctx, cutX, cutY, cutW, cutH, cutH / 2);
                ctx.fillStyle = '#ffffff';
                ctx.fill();
                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = Math.max(1, mm(0.2));
                ctx.stroke();

                drawMiniScissors(ctx, cutX + cutPadX + scisW / 2, cutY + cutH / 2, mm(2.1));
                ctx.fillStyle = '#475569';
                ctx.font = cutFont;
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.fillText(cutTxt, cutX + cutPadX + scisW + mm(1.2), cutY + cutH / 2 + 1);

                // Content Coordinates
                const cx = cardX + mm(4.4);
                const cw = cardW - mm(8.8);
                let curY = cardY + mm(3.8);
                const rowGap = mm(1.9);

                // 1. Header Brand + Shipment Code
                const brandTxt = (cardEl.querySelector('.slp-brand')?.textContent || 'Kukche Languages').trim();
                const subTxt = (cardEl.querySelector('.slp-brand-sub')?.textContent || '').trim();
                const shipCodeTxt = (cardEl.querySelector('.slp-ship-badge')?.textContent || '').trim();
                const shipTypeTxt = (cardEl.querySelector('.slp-ship-type')?.textContent || '').trim();

                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                const brandLH = pt(13.5) * 1.12;
                ctx.font = `700 ${pt(13.5)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#0f172a';
                ctx.fillText(brandTxt, cx, curY + brandLH / 2);

                const subLH = pt(8.2) * 1.18;
                ctx.font = `600 ${pt(8.2)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#2563eb';
                ctx.fillText(subTxt, cx, curY + brandLH + mm(0.3) + subLH / 2);

                // Right badge
                const badgeFont = `700 ${pt(7.8)}px "Courier New", Consolas, monospace`;
                ctx.font = badgeFont;
                const badgeW = ctx.measureText(shipCodeTxt).width + mm(4.8);
                const badgeH = pt(7.8) * 1.2 + mm(1.4);
                const badgeX = cx + cw - badgeW;
                roundedRectPath(ctx, badgeX, curY, badgeW, badgeH, mm(1.6));
                ctx.fillStyle = '#f8fafc';
                ctx.fill();
                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = Math.max(1, mm(0.25));
                ctx.stroke();
                ctx.fillStyle = '#0f172a';
                ctx.textAlign = 'center';
                ctx.fillText(shipCodeTxt, badgeX + badgeW / 2, curY + badgeH / 2 + 1);

                ctx.font = `400 ${pt(7.0)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#64748b';
                ctx.textAlign = 'right';
                ctx.fillText(shipTypeTxt, cx + cw, curY + badgeH + mm(0.4) + pt(7.0) * 0.6);

                curY += Math.max(brandLH + mm(0.3) + subLH, badgeH + mm(0.4) + pt(7.0) * 1.2) + rowGap;

                // 2. Info Grid (4 Kolom)
                const infoCells = Array.from(cardEl.querySelectorAll('.slp-info-grid > div')).map((d) => ({
                    label: (d.querySelector('.slp-info-label')?.textContent || '').trim().toUpperCase(),
                    value: (d.querySelector('.slp-info-value')?.textContent || '').trim(),
                }));
                const infoPadX = mm(3.0);
                const infoPadY = mm(1.7);
                const infoLabelLH = pt(6.2) * 1.2;
                const infoValLH = pt(8.8) * 1.22;
                const infoH = infoPadY * 2 + infoLabelLH + mm(0.4) + infoValLH;

                roundedRectPath(ctx, cx, curY, cw, infoH, mm(1.8));
                ctx.fillStyle = '#f8fafc';
                ctx.fill();
                ctx.strokeStyle = '#e2e8f0';
                ctx.lineWidth = Math.max(1, mm(0.25));
                ctx.stroke();

                const colWeights = [1.4, 0.9, 1.0, 0.9];
                const totalWgt = colWeights.reduce((a, b) => a + b, 0);
                const infoGap = mm(2.2);
                const availInfoW = cw - infoPadX * 2 - infoGap * 3;
                let ix = cx + infoPadX;

                infoCells.forEach((cell, idx) => {
                    const colW = availInfoW * ((colWeights[idx] || 1) / totalWgt);
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    ctx.font = `600 ${pt(6.2)}px Arial, Helvetica, sans-serif`;
                    ctx.fillStyle = '#64748b';
                    ctx.fillText(fitSingleLine(ctx, cell.label, colW), ix, curY + infoPadY + infoLabelLH /
                        2);

                    ctx.font = `700 ${pt(8.8)}px Arial, Helvetica, sans-serif`;
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(fitSingleLine(ctx, cell.value, colW), ix, curY + infoPadY + infoLabelLH +
                        mm(0.4) + infoValLH / 2);
                    ix += colW + infoGap;
                });

                curY += infoH + rowGap;

                // 3. Kotak Kode Akses E-book Unik
                const codeBoxEl = cardEl.querySelector('.slp-code-box');
                const codeEntries = Array.from(cardEl.querySelectorAll('.slp-code-entry'));
                const isMulti = codeEntries.length > 1;
                const codePadY = mm(2.5);
                const codePadX = mm(3.4);
                const codeHeadLH = pt(7.0) * 1.18;
                const codeValPt = isMulti ? 13.5 : 22;
                const codeValLH = pt(codeValPt) * 1.12;
                const codeScopePt = isMulti ? 7.8 : 9.2;
                const codeScopeLH = pt(codeScopePt) * 1.18;
                const codeMetaPt = isMulti ? 6.3 : 7.3;
                const codeMetaLH = pt(codeMetaPt) * 1.18;

                let codeBoxH;
                if (codeEntries.length > 0) {
                    const entryH = codeValLH + mm(0.7) + codeScopeLH + mm(0.9) + codeMetaLH;
                    const divGap = isMulti ? mm(2.8) : 0;
                    codeBoxH = codePadY * 2 + codeHeadLH + mm(0.8) + codeEntries.length * entryH + Math.max(0,
                        codeEntries.length - 1) * divGap;
                    // Clamp bila banyak kode (> 2) agar checklist bawah tetap muat
                    codeBoxH = Math.min(codeBoxH, mm(36));
                } else {
                    codeBoxH = mm(17);
                }

                roundedRectPath(ctx, cx, curY, cw, codeBoxH, mm(2.4));
                ctx.fillStyle = '#ffffff';
                ctx.fill();
                ctx.strokeStyle = '#0f172a';
                ctx.lineWidth = Math.max(1.5, mm(0.45));
                ctx.stroke();

                let ky = curY + codePadY;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.font = `700 ${pt(7.0)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#475569';
                ctx.fillText('KODE AKSES E-BOOK UNIK', cx + cw / 2, ky + codeHeadLH / 2);
                ky += codeHeadLH + mm(0.8);

                if (codeEntries.length > 0) {
                    codeEntries.forEach((entryEl, eIdx) => {
                        if (eIdx > 0) {
                            ctx.save();
                            ctx.setLineDash([mm(1.2), mm(1.0)]);
                            ctx.strokeStyle = '#cbd5e1';
                            ctx.lineWidth = Math.max(1, mm(0.25));
                            ctx.beginPath();
                            ctx.moveTo(cx + codePadX, ky + mm(1.1));
                            ctx.lineTo(cx + cw - codePadX, ky + mm(1.1));
                            ctx.stroke();
                            ctx.restore();
                            ky += mm(2.2);
                        }

                        const codeTxt = (entryEl.querySelector('.slp-code-value')?.textContent || '')
                    .trim();
                        const scopeTxt = (entryEl.querySelector('.slp-code-scope')?.textContent || '')
                        .trim();
                        const metaSpans = Array.from(entryEl.querySelectorAll('.slp-code-meta span'));

                        ctx.textAlign = 'center';
                        ctx.font = `700 ${pt(codeValPt)}px "Courier New", Consolas, monospace`;
                        ctx.fillStyle = '#0f172a';
                        ctx.fillText(fitSingleLine(ctx, codeTxt, cw - codePadX * 2), cx + cw / 2, ky +
                            codeValLH / 2);
                        ky += codeValLH + mm(0.7);

                        ctx.font = `700 ${pt(codeScopePt)}px Arial, Helvetica, sans-serif`;
                        ctx.fillStyle = '#0f172a';
                        ctx.fillText(fitSingleLine(ctx, scopeTxt, cw - codePadX * 2), cx + cw / 2, ky +
                            codeScopeLH / 2);
                        ky += codeScopeLH + mm(0.8);

                        // Draw centered meta spans with inline bold
                        const mReg = `400 ${pt(codeMetaPt)}px Arial, Helvetica, sans-serif`;
                        const mBold = `700 ${pt(codeMetaPt)}px Arial, Helvetica, sans-serif`;
                        const mGap = mm(3.4);
                        const parsedItems = metaSpans.map((sp) => {
                            const r = collectRunsFromEl(sp, mReg, mBold);
                            let w = 0;
                            r.forEach((seg) => {
                                ctx.font = seg.font;
                                w += ctx.measureText(seg.text).width;
                            });
                            return {
                                runs: r,
                                width: w
                            };
                        });
                        const totalMetaW = parsedItems.reduce((acc, it) => acc + it.width, 0) + Math.max(0,
                            parsedItems.length - 1) * mGap;
                        let mx = cx + (cw - totalMetaW) / 2;
                        ctx.textAlign = 'left';
                        ctx.fillStyle = '#475569';
                        parsedItems.forEach((it, idx) => {
                            if (idx > 0) mx += mGap;
                            it.runs.forEach((seg) => {
                                ctx.font = seg.font;
                                ctx.fillText(seg.text, mx, ky + codeMetaLH / 2);
                                mx += ctx.measureText(seg.text).width;
                            });
                        });
                        ky += codeMetaLH;
                    });
                } else {
                    const emptyEl = codeBoxEl?.querySelector('.slp-code-empty');
                    const emptyTxt = (emptyEl?.textContent || 'Belum ada kode akses e-book.').trim().replace(/\s+/g,
                        ' ');
                    ctx.font = `400 ${pt(8.8)}px Arial, Helvetica, sans-serif`;
                    ctx.fillStyle = '#64748b';
                    ctx.fillText(fitSingleLine(ctx, emptyTxt, cw - codePadX * 2), cx + cw / 2, ky + (curY +
                        codeBoxH - ky) / 2);
                }

                curY += codeBoxH + rowGap;

                // 4. Footer coordinates (anchored at bottom)
                const footerLeft = (cardEl.querySelector('.js-footer-left')?.textContent || '').trim();
                const footerRight = (cardEl.querySelector('.js-footer-right')?.textContent || '').trim();
                const footerLH = pt(6.6) * 1.2;
                const footerY = cardY + cardH - mm(2.4) - footerLH;

                // 5. Bottom 2 Columns (Cara Mengaktifkan & Checklist)
                const bottomH = Math.max(mm(20), footerY - mm(1.6) - curY);
                const gridGap = mm(2.6);
                const leftCardW = (cw - gridGap) * (1 / 2.15);
                const rightCardW = (cw - gridGap) * (1.15 / 2.15);
                const rightCardX = cx + leftCardW + gridGap;
                const subPadX = mm(2.8);
                const subPadY = mm(2.2);
                const subTitleLH = pt(7.8) * 1.18;

                // Left Card: Cara Mengaktifkan E-book
                roundedRectPath(ctx, cx, curY, leftCardW, bottomH, mm(1.8));
                ctx.fillStyle = '#ffffff';
                ctx.fill();
                ctx.strokeStyle = '#e2e8f0';
                ctx.lineWidth = Math.max(1, mm(0.25));
                ctx.stroke();

                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.font = `700 ${pt(7.8)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#0f172a';
                ctx.fillText('CARA MENGAKTIFKAN E-BOOK', cx + subPadX, curY + subPadY + subTitleLH / 2);

                const steps = Array.from(cardEl.querySelectorAll('.slp-steps li'));
                const stepReg = `400 ${pt(7.6)}px Arial, Helvetica, sans-serif`;
                const stepBold = `700 ${pt(7.6)}px Arial, Helvetica, sans-serif`;
                const stepLH = pt(7.6) * 1.36;
                const numW = mm(3.2);
                const stepTextMaxW = leftCardW - subPadX * 2 - numW;
                let sy = curY + subPadY + subTitleLH + mm(1.3);
                const maxSubBottom = curY + bottomH - subPadY;

                steps.forEach((li, sIdx) => {
                    if (sy + stepLH > maxSubBottom) return;
                    ctx.font = stepReg;
                    ctx.fillStyle = '#334155';
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(`${sIdx + 1}.`, cx + subPadX, sy + stepLH / 2);

                    const runs = collectRunsFromEl(li, stepReg, stepBold);
                    const wrapped = wrapMixedRuns(ctx, runs, stepTextMaxW);
                    sy = drawWrappedRuns(ctx, wrapped, cx + subPadX + numW, sy, stepLH, maxSubBottom,
                        '#334155');
                    sy += mm(0.65);
                });

                // Right Card: Checklist Isi Paket (Tim Packing)
                roundedRectPath(ctx, rightCardX, curY, rightCardW, bottomH, mm(1.8));
                ctx.fillStyle = '#ffffff';
                ctx.fill();
                ctx.strokeStyle = '#e2e8f0';
                ctx.lineWidth = Math.max(1, mm(0.25));
                ctx.stroke();

                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.font = `700 ${pt(7.8)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#0f172a';
                ctx.fillText('CHECKLIST ISI PAKET (TIM PACKING)', rightCardX + subPadX, curY + subPadY +
                    subTitleLH / 2);

                const tblX = rightCardX + subPadX;
                const tblW = rightCardW - subPadX * 2;
                const colCekW = mm(5.6);
                const colQtyW = mm(8.0);
                const colItemX = tblX + colCekW;
                const colItemW = tblW - colCekW - colQtyW;
                let ty = curY + subPadY + subTitleLH + mm(1.3);

                const thLH = pt(6.4) * 1.2;
                ctx.font = `700 ${pt(6.4)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#64748b';
                ctx.textAlign = 'center';
                ctx.fillText('CEK', tblX + colCekW / 2, ty + thLH / 2);
                ctx.textAlign = 'left';
                ctx.fillText('ITEM BUKU FISIK', colItemX, ty + thLH / 2);
                ctx.textAlign = 'right';
                ctx.fillText('QTY', tblX + tblW, ty + thLH / 2);
                ty += thLH + mm(0.7);

                ctx.strokeStyle = '#e2e8f0';
                ctx.lineWidth = Math.max(1, mm(0.2));
                ctx.beginPath();
                ctx.moveTo(tblX, ty);
                ctx.lineTo(tblX + tblW, ty);
                ctx.stroke();
                ty += mm(0.5);

                const trs = Array.from(cardEl.querySelectorAll('.slp-check-table tbody tr'));
                const isDenseTbl = trs.length >= 4;
                const namePt = isDenseTbl ? 6.6 : 7.6;
                const isbnPt = isDenseTbl ? 5.6 : 6.2;
                const rowPadY = isDenseTbl ? mm(0.6) : mm(0.9);
                const boxSz = mm(2.9);

                trs.forEach((tr, rIdx) => {
                    const tds = tr.querySelectorAll('td');
                    const itemName = (tds[1]?.querySelector('.slp-item-name')?.textContent || tds[1]
                        ?.textContent || '').trim();
                    const itemIsbn = (tds[1]?.querySelector('.slp-item-isbn')?.textContent || '').trim();
                    const qtyTxt = (tds[2]?.textContent || '').trim();

                    const nLH = pt(namePt) * 1.18;
                    const iLH = itemIsbn ? pt(isbnPt) * 1.15 : 0;
                    const rowH = rowPadY * 2 + nLH + iLH;
                    if (ty + rowH > maxSubBottom + mm(0.6)) return;

                    // Checkbox
                    const bx = tblX + (colCekW - boxSz) / 2;
                    const by = ty + rowPadY + mm(0.2);
                    roundedRectPath(ctx, bx, by, boxSz, boxSz, mm(0.6));
                    ctx.strokeStyle = '#334155';
                    ctx.lineWidth = Math.max(1, mm(0.3));
                    ctx.stroke();

                    // Item name + ISBN
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    ctx.font = `700 ${pt(namePt)}px Arial, Helvetica, sans-serif`;
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(fitSingleLine(ctx, itemName, colItemW), colItemX, ty + rowPadY + nLH / 2);

                    if (itemIsbn) {
                        ctx.font = `400 ${pt(isbnPt)}px "Courier New", Consolas, monospace`;
                        ctx.fillStyle = '#64748b';
                        ctx.fillText(fitSingleLine(ctx, itemIsbn, colItemW), colItemX, ty + rowPadY + nLH +
                            iLH / 2);
                    }

                    // Qty
                    ctx.textAlign = 'right';
                    ctx.font = `700 ${pt(namePt)}px Arial, Helvetica, sans-serif`;
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(qtyTxt, tblX + tblW, ty + rowPadY + nLH / 2);

                    ty += rowH;
                    if (rIdx < trs.length - 1) {
                        ctx.strokeStyle = '#f1f5f9';
                        ctx.lineWidth = Math.max(1, mm(0.18));
                        ctx.beginPath();
                        ctx.moveTo(tblX, ty);
                        ctx.lineTo(tblX + tblW, ty);
                        ctx.stroke();
                    }
                });

                // Footer text
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.font = `400 ${pt(6.6)}px Arial, Helvetica, sans-serif`;
                ctx.fillStyle = '#64748b';
                ctx.fillText(fitSingleLine(ctx, footerLeft, cw * 0.72), cx, footerY + footerLH / 2);
                ctx.textAlign = 'right';
                ctx.fillText(footerRight, cx + cw, footerY + footerLH / 2);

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
                        } catch (e) {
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

            async function exportSingleSlip(wrapEl, format) {
                const card = wrapEl.querySelector('.slp-card');
                if (!card) throw new Error('Slip tidak ditemukan.');
                const ext = format === 'jpg' ? 'jpg' : 'png';
                const baseName = wrapEl.dataset.filename || 'slip-kode-ebook';
                const canvas = renderSlipCardToCanvas(card);
                const blob = await canvasToBlobWithDpi(canvas, ext);
                const filename = `${baseName}.${ext}`;
                triggerBlobDownload(blob, filename);
                return {
                    filename,
                    width: canvas.width,
                    height: canvas.height
                };
            }

            async function downloadAllSlips(format) {
                const wraps = Array.from(document.querySelectorAll('.slp-item-wrap'));
                if (wraps.length === 0) return;

                const ext = format === 'jpg' ? 'jpg' : 'png';
                const activeBtn = format === 'jpg' ? btnDlJpg : btnDlPng;
                const origHtml = activeBtn ? activeBtn.innerHTML : '';

                if (btnDlPng) btnDlPng.disabled = true;
                if (btnDlJpg) btnDlJpg.disabled = true;

                let lastInfo = null;
                try {
                    for (let i = 0; i < wraps.length; i++) {
                        if (activeBtn && wraps.length > 1) {
                            activeBtn.innerHTML =
                                `<i class="bi bi-hourglass-split"></i> <span>${i + 1}/${wraps.length}</span>`;
                        }
                        lastInfo = await exportSingleSlip(wraps[i], ext);
                        if (i < wraps.length - 1) {
                            await new Promise((r) => setTimeout(r, 240));
                        }
                    }
                    const dimTxt = lastInfo ? ` (${lastInfo.width}×${lastInfo.height} px · 300 DPI)` : '';
                    showFeedback(
                        wraps.length === 1 ?
                        `Berhasil download 1 slip ${ext.toUpperCase()} ukuran 164×103 mm${dimTxt}.` :
                        `Berhasil download ${wraps.length} slip ${ext.toUpperCase()} ukuran 164×103 mm${dimTxt}.`
                    );
                } catch (e) {
                    showFeedback('Gagal membuat gambar slip. Coba ulangi.', true);
                } finally {
                    if (activeBtn) activeBtn.innerHTML = origHtml;
                    if (btnDlPng) btnDlPng.disabled = false;
                    if (btnDlJpg) btnDlJpg.disabled = false;
                }
            }

            if (btnDlPng) btnDlPng.addEventListener('click', () => downloadAllSlips('png'));
            if (btnDlJpg) btnDlJpg.addEventListener('click', () => downloadAllSlips('jpg'));

            document.querySelectorAll('.js-slip-dl-one').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const wrap = btn.closest('.slp-item-wrap');
                    const fmt = btn.dataset.format || 'png';
                    if (!wrap) return;
                    const prev = btn.innerHTML;
                    btn.disabled = true;
                    btn.textContent = '...';
                    try {
                        const info = await exportSingleSlip(wrap, fmt);
                        showFeedback(
                            `Download ${info.filename} (164×103 mm · ${info.width}×${info.height} px · 300 DPI).`
                            );
                    } catch (e) {
                        showFeedback('Gagal download gambar slip.', true);
                    } finally {
                        btn.innerHTML = prev;
                        btn.disabled = false;
                    }
                });
            });

            // 1. Tombol Salin Kode
            document.querySelectorAll('.slp-copy-btn').forEach((btn) => {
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
                        btn.classList.add('is-copied');
                        btn.textContent = 'Tersalin';
                        setTimeout(() => {
                            btn.classList.remove('is-copied');
                            btn.textContent = 'Salin';
                        }, 1300);
                    } catch (e) {}
                });
            });

            // 2. Toggle Masuk Kardus (Satuan & Massal — PATCH selaras dengan index.blade.php)
            document.querySelectorAll('.js-pack-toggle').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.dataset.url;
                    const shipmentId = btn.dataset.shipmentId;
                    if (!url) return;

                    btn.disabled = true;
                    try {
                        const res = await fetch(url, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: JSON.stringify({}),
                        });
                        const data = await res.json().catch(() => ({}));

                        if (!res.ok || !data.ok) {
                            showFeedback(data.message ||
                                'Gagal memperbarui status masuk kardus.', true);
                            return;
                        }

                        const packed = Boolean(data.packed);
                        const wrap = document.querySelector(
                            `.slp-item-wrap[data-shipment-id="${shipmentId}"]`);
                        if (wrap) wrap.dataset.packed = packed ? '1' : '0';

                        btn.classList.toggle('is-packed', packed);
                        const icon = btn.querySelector('i');
                        const label = btn.querySelector('span');
                        if (icon) icon.className = packed ? 'bi bi-check2-circle' : 'bi bi-box';
                        if (label) {
                            label.textContent = isBatch ?
                                (packed ? 'Masuk Kardus' : 'Tandai Kardus') :
                                (packed ? 'Sudah Masuk Kardus' : 'Tandai Masuk Kardus');
                        }

                        if (!isBatch) {
                            const pill = document.getElementById('single-packed-pill');
                            if (pill) {
                                pill.className = 'slp-pill ' + (packed ? 'slp-pill-green' :
                                    'slp-pill-neutral');
                                pill.textContent = packed ?
                                    `Sudah masuk kardus · ${data.packed_at}` :
                                    'Belum masuk kardus';
                            }
                        } else {
                            refreshBatchCounts();
                        }

                        showFeedback(data.message || 'Status masuk kardus diperbarui.');
                    } catch (e) {
                        showFeedback('Koneksi gagal saat memperbarui status masuk kardus.',
                            true);
                    } finally {
                        btn.disabled = false;
                    }
                });
            });

            // 3. Cetak Slip + Otomatis Tandai Sudah Dicetak
            async function markSlipsPrinted() {
                const wraps = Array.from(document.querySelectorAll('.slp-item-wrap'));
                const targets = isBatch ?
                    wraps.filter((w) => w.dataset.hasCode === '1' && w.dataset.printed !== '1') :
                    wraps.filter((w) => w.dataset.hasCode === '1');

                if (targets.length === 0) return;

                let okCount = 0;
                let lastMsg = '';

                await Promise.allSettled(targets.map(async (wrap) => {
                    const url = wrap.dataset.printUrl;
                    if (!url) return;
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ok) {
                        okCount++;
                        lastMsg = data.message || lastMsg;
                        wrap.dataset.printed = '1';

                        if (!isBatch) {
                            const pill = document.getElementById('single-printed-pill');
                            if (pill) {
                                pill.className = 'slp-pill slp-pill-blue';
                                pill.textContent = `Sudah dicetak · ${data.printed_at}`;
                            }
                        } else {
                            const rowPill = wrap.querySelector('[data-row-printed-pill]');
                            if (rowPill) {
                                rowPill.className = 'slp-pill slp-pill-blue';
                                rowPill.textContent = `Sudah dicetak · ${data.printed_at}`;
                            }
                        }
                    }
                }));

                if (okCount > 0) {
                    refreshBatchCounts();
                    showFeedback(isBatch ?
                        `${okCount} slip ditandai sudah dicetak.` :
                        (lastMsg || 'Slip kode ditandai sudah dicetak.'));
                }
            }

            if (printBtn) {
                printBtn.addEventListener('click', () => {
                    markSlipsPrinted();
                    window.print();
                });
            }
        });
    </script>
@endpush
