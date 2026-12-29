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

        /* Reminder strip */
        .shp-reminder-strip {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 16px;
            border-radius: 12px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 0.81rem;
        }

        .shp-reminder-strip strong {
            color: #78350f;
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
            width: 255px;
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

        /* Bar Pilih Cepat Cetak Massal */
        .lbl-select-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 18px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.79rem;
            color: #334155;
        }

        .lbl-select-left {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }

        .lbl-select-toolbar label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin: 0;
            font-weight: 600;
            cursor: pointer;
            color: #0f172a;
        }

        .lbl-select-hint {
            font-size: 0.74rem;
            color: #64748b;
        }

        .lbl-select-toolbar input[type="checkbox"],
        .js-shipment-check {
            width: 16px;
            height: 16px;
            accent-color: #2563eb;
            cursor: pointer;
            vertical-align: middle;
            margin: 0;
        }

        .lbl-quick-branch {
            min-width: 210px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            padding: 0 28px 0 10px;
            font-size: 0.78rem;
            font-weight: 500;
            background-color: #ffffff;
            color: #0f172a;
        }

        /* Proportional Fixed-Layout Table */
        .shp-table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .shp-table {
            width: 100%;
            min-width: 1480px;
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
            padding: 12px 9px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .shp-table tbody td {
            padding: 13px 9px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
            overflow: hidden;
        }

        .shp-table thead th:first-child,
        .shp-table tbody td:first-child {
            padding-left: 18px;
            padding-right: 4px;
            text-align: center;
        }

        .shp-table thead th:nth-child(2),
        .shp-table tbody td:nth-child(2) {
            padding-left: 6px;
            padding-right: 6px;
        }

        .shp-table thead th:last-child,
        .shp-table tbody td:last-child {
            padding-left: 6px;
            padding-right: 18px;
        }

        .shp-table tbody tr:last-child td {
            border-bottom: none;
        }

        .shp-table tbody tr:hover {
            background: #f8fafc;
        }

        .shp-table tbody tr.is-checked {
            background: #eff6ff;
        }

        .shp-table thead th.al-left,
        .shp-table tbody td.al-left {
            text-align: left;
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
            gap: 9px;
            min-width: 0;
        }

        .shp-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #eff6ff;
            color: #2563eb;
            font-size: 0.8rem;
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
            gap: 5px;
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
            font-size: 0.65rem;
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
            font-size: 0.7rem;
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
            gap: 5px;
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
            font-size: 0.69rem;
            font-weight: 700;
            background: #f1f5f9;
            color: #334155;
            flex-shrink: 0;
        }

        /* Kolom Kode Akses E-book */
        .shp-ebook-line {
            display: flex;
            align-items: center;
            gap: 4px;
            min-width: 0;
        }

        .shp-access-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.74rem;
            font-weight: 700;
            color: #0f172a;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 2px 6px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .shp-code-state {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 4px;
            padding: 1px 8px;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .shp-code-state.is-packed {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }

        .shp-code-state.is-printed {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .shp-code-state.is-unprinted {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .shp-code-state.is-skip {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .shp-code-state.is-missing {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .shp-code-state.is-missing:hover {
            background: #fee2e2;
            color: #b91c1c;
        }

        .shp-courier-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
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
            font-size: 0.73rem;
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
            font-size: 0.72rem;
            font-weight: 700;
            border-radius: 8px;
            padding: 4px 24px 4px 8px;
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
            font-size: 0.67rem;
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
            gap: 3px;
            white-space: nowrap;
        }

        .shp-send-btn {
            height: 28px;
            padding: 0 7px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 8px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-size: 0.71rem;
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
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            font-size: 0.78rem;
            padding: 0;
            text-decoration: none;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }

        .shp-icon-action:hover {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #cbd5e1;
        }

        .shp-icon-action.is-print {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #2563eb;
        }

        .shp-icon-action.is-print:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .shp-icon-action.is-label-book {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #334155;
        }

        .shp-icon-action.is-label-book:hover {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }

        .shp-icon-action.is-label-addr {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #059669;
        }

        .shp-icon-action.is-label-addr:hover {
            background: #059669;
            border-color: #059669;
            color: #ffffff;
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

        /* Pop-up kode akses setelah simpan */
        .shp-popup-code-box {
            background: #f8fafc;
            border: 1.5px dashed #93c5fd;
            border-radius: 12px;
            padding: 14px 16px;
            text-align: center;
        }

        .shp-popup-code-value {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #0f172a;
            word-break: break-all;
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

        /* Floating Toolbar Cetak Massal */
        .lbl-batch-bar {
            position: sticky;
            bottom: 16px;
            z-index: 1030;
            background: #0f172a;
            color: #f8fafc;
            border-radius: 14px;
            padding: 12px 16px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.28);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .lbl-batch-bar[hidden] {
            display: none !important;
        }

        .lbl-batch-info {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            font-size: 0.84rem;
        }

        .lbl-batch-count {
            background: #2563eb;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 3px 10px;
            border-radius: 999px;
        }

        .lbl-batch-summary {
            color: #cbd5e1;
            font-size: 0.8rem;
        }

        .lbl-batch-warn {
            color: #fcd34d;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .lbl-batch-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .lbl-batch-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 9px;
            font-size: 0.79rem;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        .lbl-batch-btn-book {
            background: #ffffff;
            color: #0f172a;
        }

        .lbl-batch-btn-book:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .lbl-batch-btn-addr {
            background: #10b981;
            color: #ffffff;
        }

        .lbl-batch-btn-addr:hover {
            background: #059669;
            color: #ffffff;
        }

        .lbl-batch-btn-slip {
            background: #2563eb;
            color: #ffffff;
        }

        .lbl-batch-btn-slip:hover {
            background: #1d4ed8;
            color: #ffffff;
        }

        .lbl-batch-btn-clear {
            background: transparent;
            color: #cbd5e1;
            border-color: rgba(203, 213, 225, 0.35);
        }

        .lbl-batch-btn-clear:hover {
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.65);
        }

        .lbl-batch-btn[aria-disabled="true"] {
            opacity: 0.45;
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

            .shp-search-wrap .form-control,
            .shp-toolbar,
            .shp-search-form,
            .shp-search-wrap,
            .lbl-quick-branch {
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

        $popup = session('created_shipment_popup');
        $showCodePopup = is_array($popup) && empty($popup['skip_access_code']) && !empty($popup['codes']);
        $popupLabelBooksUrl = is_array($popup)
            ? $popup['label_books_url'] ??
                (!empty($popup['id'])
                    ? route('princecpp.shipments.label', ['shipment' => $popup['id'], 'type' => 'books'], false)
                    : null)
            : null;
        $popupLabelAddressUrl = is_array($popup)
            ? $popup['label_address_url'] ??
                (!empty($popup['id'])
                    ? route('princecpp.shipments.label', ['shipment' => $popup['id'], 'type' => 'address'], false)
                    : null)
            : null;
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
                <a href="{{ route('book-access-codes.index', [], false) }}" class="shp-btn-outline">
                    <i class="bi bi-key"></i> Kode Akses Buku
                </a>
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

        @if (($summary['missing_code'] ?? 0) > 0 || ($summary['unprinted_slip'] ?? 0) > 0)
            <div class="shp-reminder-strip" role="alert">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                        Pengingat packing:
                        @if (($summary['missing_code'] ?? 0) > 0)
                            <strong>{{ number_format($summary['missing_code'], 0, ',', '.') }} pengiriman</strong> belum
                            memiliki kode akses e-book
                        @endif
                        @if (($summary['missing_code'] ?? 0) > 0 && ($summary['unprinted_slip'] ?? 0) > 0)
                            ·
                        @endif
                        @if (($summary['unprinted_slip'] ?? 0) > 0)
                            <strong>{{ number_format($summary['unprinted_slip'], 0, ',', '.') }} slip kode</strong> belum
                            dicetak untuk diselipkan ke kardus.
                        @endif
                    </span>
                </div>
                <span class="small fw-semibold">Pastikan slip masuk dus sebelum dikirim.</span>
            </div>
        @endif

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
                                value="{{ $search }}" placeholder="Cari peserta, kode KL-, buku, resi...">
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

            {{-- BAR PILIH CEPAT CETAK MASSAL --}}
            <div class="lbl-select-toolbar">
                <div class="lbl-select-left">
                    <label for="js-select-all-shipments">
                        <input type="checkbox" id="js-select-all-shipments">
                        <span>Pilih semua pengiriman di halaman ini</span>
                    </label>
                    <span class="lbl-select-hint">
                        (Cabang offline otomatis digabung jadi 1 Label Alamat saat cetak massal)
                    </span>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="text-muted small">Pilih cepat:</span>
                    <select id="js-quick-select-branch" class="form-select lbl-quick-branch"
                        aria-label="Pilih pengiriman berdasarkan cabang">
                        <option value="">-- Pilih per cabang --</option>
                    </select>
                </div>
            </div>

            <div class="shp-table-scroll">
                <table class="shp-table">
                    <colgroup>
                        <col style="width: 3.2%;">
                        <col style="width: 2.8%;">
                        <col style="width: 14%;">
                        <col style="width: 8.5%;">
                        <col style="width: 14%;">
                        <col style="width: 14%;">
                        <col style="width: 9.5%;">
                        <col style="width: 6.5%;">
                        <col style="width: 11%;">
                        <col style="width: 16.5%;">
                    </colgroup>

                    <thead>
                        <tr>
                            <th>
                                <span class="visually-hidden">Pilih</span>
                            </th>
                            <th class="al-left">No.</th>
                            <th class="al-left">Peserta</th>
                            <th class="al-left">Cabang</th>
                            <th class="al-left">Pengiriman & Buku</th>
                            <th class="al-left">Kode E-book</th>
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
                                $shipmentRawBranch = trim((string) ($activeShipment?->branch ?? ''));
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

                                $activeCodes = $activeShipment
                                    ? $accessCodesByShipment->get($activeShipment->id, collect())
                                    : collect();
                                $firstCode = $activeCodes->first();
                                $extraCodes = max(0, $activeCodes->count() - 1);
                                $allCodeStrings = $activeCodes->pluck('code')->implode('; ');

                                $codeStateLabel = '-';
                                $codeStateClass = '';
                                if ($activeShipment) {
                                    if ($activeCodes->isNotEmpty()) {
                                        if ($activeShipment->isCodePacked()) {
                                            $codeStateLabel = 'Masuk kardus';
                                            $codeStateClass = 'is-packed';
                                        } elseif ($activeShipment->isSlipPrinted()) {
                                            $codeStateLabel = 'Sudah dicetak';
                                            $codeStateClass = 'is-printed';
                                        } else {
                                            $codeStateLabel = 'Belum dicetak';
                                            $codeStateClass = 'is-unprinted';
                                        }
                                    } elseif ($activeShipment->skip_access_code) {
                                        $codeStateLabel = 'Tanpa kode';
                                        $codeStateClass = 'is-skip';
                                    } else {
                                        $codeStateLabel = 'Belum ada kode';
                                        $codeStateClass = 'is-missing';
                                    }
                                }

                                $initials = strtoupper(mb_substr($student->name, 0, 1));
                            @endphp

                            <tr data-student-id="{{ $student->id }}" data-student-name="{{ $student->name }}"
                                data-student-email="{{ $student->email }}"
                                data-student-lang="{{ $student->language ?? '' }}" data-branch="{{ $effectiveBranch }}"
                                data-code="{{ $activeShipment?->shipment_code ?? '' }}" data-books="{{ $bookSummary }}"
                                data-ebook-codes="{{ $allCodeStrings }}" data-code-state="{{ $codeStateLabel }}"
                                data-courier="{{ $activeShipment?->courier ?? '' }}"
                                data-resi="{{ $activeShipment?->tracking_number ?? '' }}"
                                data-shipped="{{ $activeShipment?->shipped_at?->format('Y-m-d') ?? '' }}"
                                data-status-label="{{ $activeShipment ? $activeShipment->statusLabel() : 'Belum Ada Pengiriman' }}"
                                data-total-shipments="{{ $shipmentCount }}">

                                <td>
                                    @if ($activeShipment)
                                        <input type="checkbox" class="js-shipment-check"
                                            value="{{ $activeShipment->id }}" data-branch="{{ $shipmentRawBranch }}"
                                            data-has-code="{{ $activeCodes->isNotEmpty() ? '1' : '0' }}"
                                            aria-label="Pilih pengiriman {{ $activeShipment->shipment_code }} ({{ $student->name }})">
                                    @endif
                                </td>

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
                                                · +{{ $extraItems }} buku ({{ $totalQty }})
                                            @endif
                                            @if ($shipmentCount > 1)
                                                · {{ $shipmentCount }}x
                                            @endif
                                        </span>
                                    @else
                                        <span class="text-muted small">Belum ada pengiriman</span>
                                    @endif
                                </td>

                                <td class="al-left">
                                    @if (!$activeShipment)
                                        <span class="text-muted">-</span>
                                    @elseif ($firstCode)
                                        <div class="shp-ebook-line">
                                            <span class="shp-access-code"
                                                title="{{ $allCodeStrings }} — {{ $firstCode->scope_label }}">
                                                {{ $firstCode->code }}
                                            </span>
                                            <button type="button" class="shp-copy-btn"
                                                data-copy="{{ $firstCode->code }}" title="Salin kode e-book">
                                                <i class="bi bi-files"></i>
                                            </button>
                                            @if ($extraCodes > 0)
                                                <span class="shp-qty-chip">+{{ $extraCodes }}</span>
                                            @endif
                                        </div>
                                        <span class="shp-code-state {{ $codeStateClass }}"
                                            data-code-badge-shipment="{{ $activeShipment->id }}"
                                            data-is-printed="{{ $activeShipment->isSlipPrinted() ? '1' : '0' }}">
                                            @if ($activeShipment->isCodePacked())
                                                <i class="bi bi-box-seam"></i> Masuk kardus
                                            @elseif ($activeShipment->isSlipPrinted())
                                                <i class="bi bi-printer"></i> Sudah dicetak
                                            @else
                                                <i class="bi bi-exclamation-circle"></i> Belum dicetak
                                            @endif
                                        </span>
                                        @include('princecpp.shipments.partials.ebook-email', [
                                            'shipment' => $activeShipment,
                                            'recipientEmail' => $student->email,
                                        ])
                                    @elseif ($activeShipment->skip_access_code)
                                        <span class="shp-code-state is-skip"
                                            title="Alasan: {{ $activeShipment->skip_access_code_reason }}">
                                            <i class="bi bi-dash-circle"></i> Tanpa kode
                                        </span>
                                        @if ($activeShipment->skip_access_code_reason)
                                            <span class="shp-subtext"
                                                title="{{ $activeShipment->skip_access_code_reason }}">
                                                {{ $activeShipment->skip_access_code_reason }}
                                            </span>
                                        @endif
                                    @else
                                        <a href="{{ route('princecpp.shipments.edit', $activeShipment, false) }}"
                                            class="shp-code-state is-missing"
                                            title="Klik untuk menambahkan atau generate kode akses e-book">
                                            <i class="bi bi-plus-circle"></i> Buat kode e-book
                                        </a>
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
                                            <i class="bi bi-truck"></i> Kirim
                                        </a>

                                        @if ($activeShipment)
                                            <a href="{{ route('princecpp.shipments.label', ['shipment' => $activeShipment, 'type' => 'books'], false) }}"
                                                target="_blank" rel="noopener" class="shp-icon-action is-label-book"
                                                title="Label List Buku (90×38 mm)">
                                                <i class="bi bi-box-seam"></i>
                                            </a>

                                            <a href="{{ route('princecpp.shipments.label', ['shipment' => $activeShipment, 'type' => 'address'], false) }}"
                                                target="_blank" rel="noopener" class="shp-icon-action is-label-addr"
                                                title="Label Alamat (100×62 mm)">
                                                <i class="bi bi-geo-alt"></i>
                                            </a>
                                        @endif

                                        @if ($activeShipment && $activeCodes->isNotEmpty())
                                            <a href="{{ route('princecpp.shipments.slip', $activeShipment, false) }}"
                                                target="_blank" rel="noopener" class="shp-icon-action is-print"
                                                title="Slip Kode E-book (164×103 mm)">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        @endif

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
                                <td colspan="10" class="shp-empty">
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

        {{-- FLOATING TOOLBAR CETAK MASSAL --}}
        <div class="lbl-batch-bar" id="js-batch-print-bar" hidden
            data-labels-url="{{ route('princecpp.shipments.labels-batch', [], false) }}"
            data-slips-url="{{ route('princecpp.shipments.slips-batch', [], false) }}">
            <div class="lbl-batch-info">
                <span class="lbl-batch-count" id="js-batch-count">0 dipilih</span>
                <span class="lbl-batch-summary" id="js-batch-summary"></span>
                <span class="lbl-batch-warn" id="js-batch-warn" hidden></span>
            </div>

            <div class="lbl-batch-actions">
                <a href="#" id="js-batch-btn-books" target="_blank" rel="noopener"
                    class="lbl-batch-btn lbl-batch-btn-book" aria-disabled="true">
                    <i class="bi bi-box-seam"></i>
                    <span>Label Buku (<span id="js-cnt-books">0</span>)</span>
                </a>

                <a href="#" id="js-batch-btn-address" target="_blank" rel="noopener"
                    class="lbl-batch-btn lbl-batch-btn-addr" aria-disabled="true">
                    <i class="bi bi-geo-alt"></i>
                    <span>Label Alamat (<span id="js-cnt-addr">0</span>)</span>
                </a>

                <a href="#" id="js-batch-btn-slips" target="_blank" rel="noopener"
                    class="lbl-batch-btn lbl-batch-btn-slip" aria-disabled="true">
                    <i class="bi bi-ticket-perforated"></i>
                    <span>Slip Kode (<span id="js-cnt-slips">0</span>)</span>
                </a>

                <button type="button" id="js-batch-btn-clear" class="lbl-batch-btn lbl-batch-btn-clear">
                    <i class="bi bi-x-lg"></i> Batal
                </button>
            </div>
        </div>

    </div>

    {{-- POP-UP SUKSES GENERATE / HUBUNGKAN KODE AKSES E-BOOK --}}
    @if ($showCodePopup)
        <div class="modal fade" id="createdShipmentCodeModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header border-bottom">
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0">
                                <i class="bi bi-check-circle-fill text-success me-1"></i>
                                Pengiriman Tersimpan & Kode Siap!
                            </h6>
                            <small class="text-muted">
                                {{ $popup['shipment_code'] }} · {{ $popup['student_name'] }} ·
                                {{ $popup['status_label'] }}
                            </small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-3 d-flex flex-column gap-3">
                        <div class="alert alert-warning small mb-0 rounded-3">
                            <i class="bi bi-box2-heart me-1"></i>
                            <strong>Jangan lupa diselipkan!</strong> Cetak slip kode di bawah ini lalu masukkan ke dalam
                            kardus bersama buku sebelum paket dikirim.
                        </div>

                        @foreach ($popup['codes'] as $pc)
                            <div class="shp-popup-code-box">
                                <div class="text-muted small mb-1">Kode Akses E-book</div>
                                <div class="shp-popup-code-value">{{ $pc['code'] }}</div>
                                <div class="small text-secondary mt-1">{{ $pc['scope'] }}</div>
                                @if (!empty($pc['access_expires_at']) || !empty($pc['expires_at']))
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        @if (!empty($pc['access_expires_at']))
                                            Aktif s/d {{ $pc['access_expires_at'] }}
                                        @endif
                                        @if (!empty($pc['access_expires_at']) && !empty($pc['expires_at']))
                                            ·
                                        @endif
                                        @if (!empty($pc['expires_at']))
                                            Batas klaim {{ $pc['expires_at'] }}
                                        @endif
                                    </div>
                                @endif
                                <div class="mt-2">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-secondary rounded-3 js-popup-copy"
                                        data-copy="{{ $pc['code'] }}">
                                        <i class="bi bi-files me-1"></i> Salin Kode
                                    </button>
                                </div>
                            </div>
                        @endforeach

                        <button type="button" class="btn btn-outline-success rounded-3 w-100 js-toggle-code-packed"
                            data-endpoint="{{ $popup['pack_toggle_url'] }}" data-csrf="{{ csrf_token() }}"
                            data-shipment-id="{{ $popup['id'] }}" data-packed="0"
                            data-pack-btn="{{ $popup['id'] }}">
                            <i class="bi bi-box-seam me-1"></i>
                            <span class="js-pack-label">Tandai Sudah Masuk Kardus</span>
                        </button>
                    </div>

                    <div class="modal-footer border-top justify-content-between gap-2 flex-wrap">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if ($popupLabelBooksUrl)
                                <a href="{{ $popupLabelBooksUrl }}" target="_blank" rel="noopener"
                                    class="btn btn-outline-secondary rounded-3 btn-sm px-2">
                                    <i class="bi bi-box-seam me-1"></i> Label Buku
                                </a>
                            @endif
                            @if ($popupLabelAddressUrl)
                                <a href="{{ $popupLabelAddressUrl }}" target="_blank" rel="noopener"
                                    class="btn btn-outline-success rounded-3 btn-sm px-2">
                                    <i class="bi bi-geo-alt me-1"></i> Label Alamat
                                </a>
                            @endif
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                                data-bs-dismiss="modal">Nanti Saja</button>
                            <a href="{{ $popup['slip_url'] }}" target="_blank" rel="noopener"
                                class="btn btn-primary rounded-3 btn-sm px-3">
                                <i class="bi bi-printer me-1"></i> Cetak Slip Kartu
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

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
                                @php
                                    $shCodes = $accessCodesByShipment->get($sh->id, collect());
                                    $shIsPacked = $sh->isCodePacked();
                                    $shIsPrinted = $sh->isSlipPrinted();
                                @endphp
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

                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <a href="{{ route('princecpp.shipments.label', ['shipment' => $sh, 'type' => 'books'], false) }}"
                                                target="_blank" rel="noopener"
                                                class="btn btn-sm btn-outline-dark rounded-3"
                                                title="Cetak Label List Buku (90×38 mm)">
                                                <i class="bi bi-box-seam"></i> Buku
                                            </a>
                                            <a href="{{ route('princecpp.shipments.label', ['shipment' => $sh, 'type' => 'address'], false) }}"
                                                target="_blank" rel="noopener"
                                                class="btn btn-sm btn-outline-success rounded-3"
                                                title="Cetak Label Alamat (100×62 mm)">
                                                <i class="bi bi-geo-alt"></i> Alamat
                                            </a>
                                            @if ($shCodes->isNotEmpty())
                                                <a href="{{ route('princecpp.shipments.slip', $sh, false) }}"
                                                    target="_blank" rel="noopener"
                                                    class="btn btn-sm btn-outline-primary rounded-3">
                                                    <i class="bi bi-printer"></i> Slip
                                                </a>
                                            @endif
                                            <a href="{{ route('princecpp.shipments.edit', $sh, false) }}"
                                                class="btn btn-sm btn-outline-secondary rounded-3">
                                                <i class="bi bi-pencil"></i> Edit
                                            </a>
                                            <form method="POST"
                                                action="{{ route('princecpp.shipments.destroy', $sh, false) }}"
                                                onsubmit="return confirm('Hapus pengiriman {{ $sh->shipment_code }}? Stok keluar yang sudah terpotong akan dikembalikan, dan kode e-book yang belum terpakai dilepas kembali ke Kode Siap Dipakai.')">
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

                                    {{-- BLOK KODE AKSES E-BOOK DI MODAL RIWAYAT --}}
                                    @if ($shCodes->isNotEmpty())
                                        <div class="border rounded-3 p-2 mb-2"
                                            style="background: #f8fafc; border-color: #dbeafe !important;">
                                            <div
                                                class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="small fw-bold text-dark">
                                                        <i class="bi bi-key text-primary me-1"></i>
                                                        Kode Akses E-book ({{ $shCodes->count() }})
                                                    </span>
                                                    <span
                                                        class="shp-code-state mt-0 {{ $shIsPacked ? 'is-packed' : ($shIsPrinted ? 'is-printed' : 'is-unprinted') }}"
                                                        data-modal-code-badge="{{ $sh->id }}"
                                                        data-is-printed="{{ $shIsPrinted ? '1' : '0' }}">
                                                        @if ($shIsPacked)
                                                            <i class="bi bi-box-seam"></i> Masuk kardus
                                                        @elseif ($shIsPrinted)
                                                            <i class="bi bi-printer"></i> Sudah dicetak
                                                        @else
                                                            <i class="bi bi-exclamation-circle"></i> Belum dicetak
                                                        @endif
                                                    </span>
                                                </div>

                                                <button type="button"
                                                    class="btn btn-sm rounded-3 py-0 px-2 js-toggle-code-packed {{ $shIsPacked ? 'btn-success' : 'btn-outline-success' }}"
                                                    data-endpoint="{{ route('princecpp.shipments.code-packed', $sh, false) }}"
                                                    data-csrf="{{ csrf_token() }}"
                                                    data-shipment-id="{{ $sh->id }}"
                                                    data-packed="{{ $shIsPacked ? '1' : '0' }}"
                                                    data-pack-btn="{{ $sh->id }}">
                                                    <i
                                                        class="bi {{ $shIsPacked ? 'bi-check2-circle' : 'bi-box-seam' }} me-1"></i>
                                                    <span
                                                        class="js-pack-label">{{ $shIsPacked ? 'Sudah Masuk Kardus' : 'Tandai Masuk Kardus' }}</span>
                                                </button>
                                            </div>

                                            @foreach ($shCodes as $sc)
                                                <div
                                                    class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-1 border-top">
                                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                                        <span class="shp-access-code">{{ $sc->code }}</span>
                                                        <button type="button" class="shp-copy-btn"
                                                            data-copy="{{ $sc->code }}" title="Salin kode e-book">
                                                            <i class="bi bi-files"></i>
                                                        </button>
                                                        <span class="small text-secondary">{{ $sc->scope_label }}</span>
                                                    </div>
                                                    <span class="text-muted" style="font-size: 0.72rem;">
                                                        Pakai: {{ (int) $sc->used_count }}/{{ (int) $sc->max_uses }}
                                                        @if ($sc->access_expires_at)
                                                            · Aktif s/d
                                                            {{ \Illuminate\Support\Carbon::parse($sc->access_expires_at)->timezone('Asia/Jakarta')->format('d M Y') }}
                                                        @endif
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif ($sh->skip_access_code)
                                        <div class="border rounded-3 p-2 mb-2 bg-light small text-secondary">
                                            <i class="bi bi-dash-circle me-1"></i>
                                            <strong>Tanpa Kode E-book:</strong>
                                            {{ $sh->skip_access_code_reason ?: '-' }}
                                        </div>
                                    @else
                                        <div
                                            class="border border-danger-subtle rounded-3 p-2 mb-2 bg-danger-subtle text-danger small d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <span>
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                Pengiriman ini belum memiliki kode akses e-book.
                                            </span>
                                            <a href="{{ route('princecpp.shipments.edit', $sh, false) }}"
                                                class="btn btn-sm btn-danger rounded-3 py-0 px-2">
                                                Buat / Pilih Kode
                                            </a>
                                        </div>
                                    @endif

                                    @if ($shCodes->isNotEmpty())
                                        @include('princecpp.shipments.partials.ebook-email', [
                                            'shipment' => $sh,
                                            'recipientEmail' => $student->email,
                                        ])
                                    @endif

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

            function showToast(typeClass, message, scrollToView = false) {
                if (!toast) return;
                toast.className = 'alert mb-0 rounded-3 small ' + typeClass;
                toast.textContent = message;
                if (scrollToView) {
                    toast.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest'
                    });
                }
            }

            async function copyText(text) {
                if (!text) return false;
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
                    return true;
                } catch (e) {
                    return false;
                }
            }

            // 1. Auto-buka modal kode akses tepat setelah pengiriman baru disimpan
            const createdModalEl = document.getElementById('createdShipmentCodeModal');
            if (createdModalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modal = new bootstrap.Modal(createdModalEl);
                modal.show();
            }

            // 2. Salin No. Resi & Kode E-book
            document.querySelectorAll('.shp-copy-btn').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const ok = await copyText(btn.dataset.copy || '');
                    if (!ok) return;
                    const icon = btn.querySelector('i');
                    btn.classList.add('is-copied');
                    if (icon) icon.className = 'bi bi-check2';
                    setTimeout(() => {
                        btn.classList.remove('is-copied');
                        if (icon) icon.className = 'bi bi-files';
                    }, 1200);
                });
            });

            document.querySelectorAll('.js-popup-copy').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const ok = await copyText(btn.dataset.copy || '');
                    if (!ok) return;
                    const originalHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin';
                    btn.classList.remove('btn-outline-secondary');
                    btn.classList.add('btn-success');
                    setTimeout(() => {
                        btn.innerHTML = originalHtml;
                        btn.classList.remove('btn-success');
                        btn.classList.add('btn-outline-secondary');
                    }, 1400);
                });
            });

            // 3. Toggle status "Sudah Masuk Kardus"
            function syncCodeBadges(shipmentId, isPacked) {
                const selectors = [
                    '[data-code-badge-shipment="' + shipmentId + '"]',
                    '[data-modal-code-badge="' + shipmentId + '"]',
                ];

                document.querySelectorAll(selectors.join(',')).forEach((badge) => {
                    const isPrinted = badge.dataset.isPrinted === '1';
                    const keepMt0 = badge.classList.contains('mt-0');
                    badge.classList.remove('is-packed', 'is-printed', 'is-unprinted');

                    if (isPacked) {
                        badge.classList.add('is-packed');
                        badge.innerHTML = '<i class="bi bi-box-seam"></i> Masuk kardus';
                    } else if (isPrinted) {
                        badge.classList.add('is-printed');
                        badge.innerHTML = '<i class="bi bi-printer"></i> Sudah dicetak';
                    } else {
                        badge.classList.add('is-unprinted');
                        badge.innerHTML = '<i class="bi bi-exclamation-circle"></i> Belum dicetak';
                    }

                    if (keepMt0) badge.classList.add('mt-0');
                });

                document.querySelectorAll('[data-pack-btn="' + shipmentId + '"]').forEach((btn) => {
                    btn.dataset.packed = isPacked ? '1' : '0';
                    const icon = btn.querySelector('i');
                    const label = btn.querySelector('.js-pack-label');
                    const isPopupBtn = btn.classList.contains('w-100');

                    btn.classList.toggle('btn-success', isPacked);
                    btn.classList.toggle('btn-outline-success', !isPacked);

                    if (icon) {
                        icon.className = 'bi ' + (isPacked ? 'bi-check2-circle' : 'bi-box-seam') + ' me-1';
                    }
                    if (label) {
                        label.textContent = isPacked ?
                            'Sudah Masuk Kardus' :
                            (isPopupBtn ? 'Tandai Sudah Masuk Kardus' : 'Tandai Masuk Kardus');
                    }
                });

                const rowStatusEl = document.querySelector('[data-code-badge-shipment="' + shipmentId + '"]');
                if (rowStatusEl) {
                    const tr = rowStatusEl.closest('tr[data-student-id]');
                    if (tr) {
                        const isPrinted = rowStatusEl.dataset.isPrinted === '1';
                        tr.dataset.codeState = isPacked ?
                            'Masuk kardus' :
                            (isPrinted ? 'Sudah dicetak' : 'Belum dicetak');
                    }
                }
            }

            document.querySelectorAll('.js-toggle-code-packed').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const endpoint = btn.dataset.endpoint;
                    const shipmentId = btn.dataset.shipmentId;
                    if (!endpoint || !shipmentId) return;

                    btn.disabled = true;
                    try {
                        const res = await fetch(endpoint, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': btn.dataset.csrf,
                            },
                            body: JSON.stringify({}),
                        });

                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) {
                            showToast('alert-danger', data.message ||
                                'Gagal memperbarui status masuk kardus.', true);
                            return;
                        }

                        syncCodeBadges(shipmentId, Boolean(data.packed));
                        showToast('alert-success', data.message);
                    } catch (err) {
                        showToast('alert-danger',
                            'Koneksi gagal saat memperbarui status masuk kardus.',
                            true);
                    } finally {
                        btn.disabled = false;
                    }
                });
            });

            // 4. Quick Update Status (otomatis potong / kembalikan stock_out + validasi wajib kode)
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
                                'Gagal memperbarui status pengiriman.', true);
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
                        showToast('alert-danger', 'Koneksi gagal saat memperbarui status.',
                            true);
                    } finally {
                        select.disabled = false;
                    }
                });
            });

            // 5. Seleksi & Cetak Massal Label Buku (90×38), Label Alamat (100×62), dan Slip Kode (164×103)
            const batchBar = document.getElementById('js-batch-print-bar');
            const selectAll = document.getElementById('js-select-all-shipments');
            const branchSelect = document.getElementById('js-quick-select-branch');
            const btnClear = document.getElementById('js-batch-btn-clear');

            const btnBooks = document.getElementById('js-batch-btn-books');
            const btnAddr = document.getElementById('js-batch-btn-address');
            const btnSlips = document.getElementById('js-batch-btn-slips');

            const batchCountEl = document.getElementById('js-batch-count');
            const batchSummaryEl = document.getElementById('js-batch-summary');
            const batchWarnEl = document.getElementById('js-batch-warn');
            const cntBooksEl = document.getElementById('js-cnt-books');
            const cntAddrEl = document.getElementById('js-cnt-addr');
            const cntSlipsEl = document.getElementById('js-cnt-slips');

            if (batchBar) {
                const baseLabelsUrl = batchBar.dataset.labelsUrl || '';
                const baseSlipsUrl = batchBar.dataset.slipsUrl || '';

                const getAllBoxes = () => Array.from(document.querySelectorAll('.js-shipment-check'));
                const getCheckedBoxes = () => getAllBoxes().filter((cb) => cb.checked);

                function normalizeBranchKey(raw) {
                    const clean = String(raw || '').trim().toLowerCase().replace(/\s+/g, ' ');
                    if (!clean) return '';
                    if (clean === 'riau') return 'riau bandung';
                    if (clean === 'paskal') return 'paskal bandung';
                    return clean;
                }

                function buildBranchDropdown() {
                    if (!branchSelect) return;
                    const counts = new Map();
                    const labels = new Map();

                    getAllBoxes().forEach((cb) => {
                        const raw = (cb.dataset.branch || '').trim();
                        const norm = normalizeBranchKey(raw);
                        const key = norm === '' ? '__none__' : norm;
                        counts.set(key, (counts.get(key) || 0) + 1);
                        if (key !== '__none__' && !labels.has(key)) {
                            labels.set(key, norm === 'riau bandung' ? 'Riau Bandung' :
                                (norm === 'paskal bandung' ? 'Paskal Bandung' : raw));
                        }
                    });

                    while (branchSelect.options.length > 1) {
                        branchSelect.remove(1);
                    }

                    Array.from(counts.entries())
                        .sort((a, b) => a[0].localeCompare(b[0]))
                        .forEach(([key, total]) => {
                            const opt = document.createElement('option');
                            opt.value = key;
                            opt.textContent = key === '__none__' ?
                                `Cabang belum diset (${total})` :
                                `${labels.get(key) || key} (${total})`;
                            branchSelect.appendChild(opt);
                        });
                }

                function makeBatchUrl(basePath, ids, extra = {}) {
                    const url = new URL(basePath, window.location.origin);
                    url.searchParams.set('ids', ids.join(','));
                    Object.entries(extra).forEach(([k, v]) => url.searchParams.set(k, v));
                    return url.toString();
                }

                function updateBatchBar() {
                    const all = getAllBoxes();
                    const checked = getCheckedBoxes();
                    const total = checked.length;

                    all.forEach((cb) => {
                        const tr = cb.closest('tr[data-student-id]');
                        if (tr) tr.classList.toggle('is-checked', cb.checked);
                    });

                    if (selectAll) {
                        selectAll.disabled = all.length === 0;
                        selectAll.checked = all.length > 0 && total === all.length;
                        selectAll.indeterminate = total > 0 && total < all.length;
                    }

                    batchBar.hidden = total === 0;

                    const addressGroups = new Set();
                    let missingCodeCount = 0;
                    let blankBranchCount = 0;

                    checked.forEach((cb) => {
                        const norm = normalizeBranchKey(cb.dataset.branch || '');
                        if (cb.dataset.hasCode !== '1') missingCodeCount++;

                        if (norm !== '' && norm !== 'online') {
                            addressGroups.add('branch:' + norm);
                        } else {
                            if (norm === '') blankBranchCount++;
                            addressGroups.add('shipment:' + cb.value);
                        }
                    });

                    const addrCount = addressGroups.size;
                    const ids = checked.map((cb) => cb.value);

                    if (batchCountEl) batchCountEl.textContent = `${total} dipilih`;
                    if (cntBooksEl) cntBooksEl.textContent = String(total);
                    if (cntAddrEl) cntAddrEl.textContent = String(addrCount);
                    if (cntSlipsEl) cntSlipsEl.textContent = String(total);

                    if (batchSummaryEl) {
                        batchSummaryEl.textContent =
                            `${total} Label Buku · ${addrCount} Label Alamat · ${total} Slip Kode`;
                    }

                    if (batchWarnEl) {
                        const warnings = [];
                        if (missingCodeCount > 0) {
                            warnings.push(`${missingCodeCount} belum ada kode e-book`);
                        }
                        if (blankBranchCount > 0) {
                            warnings.push(`${blankBranchCount} cabang belum diset`);
                        }
                        if (warnings.length > 0) {
                            batchWarnEl.textContent = `(${warnings.join(' · ')})`;
                            batchWarnEl.hidden = false;
                        } else {
                            batchWarnEl.textContent = '';
                            batchWarnEl.hidden = true;
                        }
                    }

                    const disabled = total === 0;
                    [btnBooks, btnAddr, btnSlips].forEach((btn) => {
                        if (!btn) return;
                        btn.setAttribute('aria-disabled', disabled ? 'true' : 'false');
                    });

                    if (!disabled) {
                        if (btnBooks && baseLabelsUrl) {
                            btnBooks.href = makeBatchUrl(baseLabelsUrl, ids, {
                                type: 'books'
                            });
                        }
                        if (btnAddr && baseLabelsUrl) {
                            btnAddr.href = makeBatchUrl(baseLabelsUrl, ids, {
                                type: 'address'
                            });
                        }
                        if (btnSlips && baseSlipsUrl) {
                            btnSlips.href = makeBatchUrl(baseSlipsUrl, ids);
                        }
                    }
                }

                [btnBooks, btnAddr, btnSlips].forEach((btn) => {
                    if (!btn) return;
                    btn.addEventListener('click', (e) => {
                        if (btn.getAttribute('aria-disabled') === 'true') {
                            e.preventDefault();
                        }
                    });
                });

                document.addEventListener('change', (e) => {
                    if (e.target && e.target.classList && e.target.classList.contains(
                            'js-shipment-check')) {
                        if (branchSelect) branchSelect.value = '';
                        updateBatchBar();
                    }
                });

                if (selectAll) {
                    selectAll.addEventListener('change', () => {
                        getAllBoxes().forEach((cb) => {
                            cb.checked = selectAll.checked;
                        });
                        if (branchSelect) branchSelect.value = '';
                        updateBatchBar();
                    });
                }

                if (branchSelect) {
                    branchSelect.addEventListener('change', () => {
                        const target = branchSelect.value;
                        if (!target) return;

                        getAllBoxes().forEach((cb) => {
                            const norm = normalizeBranchKey(cb.dataset.branch || '');
                            const key = norm === '' ? '__none__' : norm;
                            cb.checked = key === target;
                        });
                        updateBatchBar();
                    });
                }

                if (btnClear) {
                    btnClear.addEventListener('click', () => {
                        getAllBoxes().forEach((cb) => {
                            cb.checked = false;
                        });
                        if (branchSelect) branchSelect.value = '';
                        updateBatchBar();
                    });
                }

                buildBranchDropdown();
                updateBatchBar();
            }

            // 6. Ekspor CSV (baris peserta yang tampil)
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
                            'Buku & Qty', 'Kode E-book', 'Status Slip / Kardus', 'Ekspedisi',
                            'No. Resi', 'Tgl. Kirim', 'Status', 'Total Pengiriman'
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
                            r.dataset.ebookCodes || '',
                            r.dataset.codeState || '',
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
