@extends('layouts.lms')
@php $meta = $meta ?? $cfg ?? []; @endphp

@php
$items = (isset($recordsList) && $recordsList instanceof \Illuminate\Contracts\Pagination\Paginator) ? $recordsList->getCollection() : collect($recordsList ?? []);
    $totalCount = $totalCategoryCount ?? $items->count();
    $sheetRows = collect(session('imported_sheet_rows', []));
    $sheetFileName = session('imported_sheet_name');
    $sheetColumns = [];
    foreach ($sheetRows as $sr) {
        foreach (array_keys((array) $sr) as $colName) {
            if (!in_array($colName, $sheetColumns, true)) {
                $sheetColumns[] = $colName;
            }
        }
    }

    $catMeta = [
        'leads' => [
            'title' => 'Leads Semua Platform',
            'form_title' => 'Input Leads',
            'name_label' => 'Nama Leads / Kontak',
            'table_title' => 'Data Leads Semua Platform',
            'extra_label' => 'Sumber / Platform',
        ],
        'closing' => [
            'title' => 'Closing & Rate',
            'form_title' => 'Input Closing',
            'name_label' => 'Nama Klien / Peserta',
            'table_title' => 'Data Closing & Rate',
            'extra_label' => 'Nominal Closing',
        ],
        'after_sales' => [
            'title' => 'Survey After Sales',
            'form_title' => 'Input Survey After Sales',
            'name_label' => 'Nama Responden / Murid',
            'table_title' => 'Data Survey After Sales',
            'extra_label' => 'Rating Survey',
        ],
        'visitors' => [
            'title' => 'Database Pendatang',
            'form_title' => 'Input Pendatang',
            'name_label' => 'Nama Pendatang',
            'table_title' => 'Data Pendatang',
            'extra_label' => 'Cabang / Sumber',
        ],
        'corporate_trial' => [
            'title' => 'Corporate & Trial Class',
            'form_title' => 'Input Corporate / Trial',
            'name_label' => 'Nama PIC / Kontak',
            'table_title' => 'Data Corporate & Trial Class',
            'extra_label' => 'Instansi & Peserta',
        ],
    ];
    $meta = $catMeta[$category] ?? [
        'title' => $cfg['page_title'] ?? 'Database Marketing',
        'form_title' => 'Input Data',
        'name_label' => 'Nama',
        'table_title' => $cfg['page_title'] ?? 'Database Marketing',
        'extra_label' => 'Info',
    ];
@endphp

@section('title', $meta['title'])

<style id="mktLeadsTagColors">
    .mkt-db-table > :not(caption) > tr[data-row-tag="HOT"] > td {
        background-color: #fde8ea !important;
        color: #5c1218;
    }
    .mkt-db-table > :not(caption) > tr[data-row-tag="MINAT"] > td {
        background-color: #fff4cc !important;
        color: #4d3800;
    }
    .mkt-db-table > :not(caption) > tr[data-row-tag="CLOSING"] > td {
        background-color: #dcf5e6 !important;
        color: #0f3d21;
    }
    .mkt-db-table > :not(caption) > tr[data-row-tag="ZONK"] > td {
        background-color: #eceff1 !important;
        color: #37474f;
    }
    .mkt-db-table > :not(caption) > tr[data-row-tag=""] > td,
    .mkt-db-table > :not(caption) > tr:not([data-row-tag]) > td {
        background-color: #ffffff;
    }

    .mkt-tag-pill-hot     { background-color: #dc3545 !important; color: #fff !important; }
    .mkt-tag-pill-minat   { background-color: #ffc107 !important; color: #212529 !important; }
    .mkt-tag-pill-closing { background-color: #198754 !important; color: #fff !important; }
    .mkt-tag-pill-zonk    { background-color: #607d8b !important; color: #fff !important; }
    .mkt-tag-pill-none    { background-color: #e9ecef !important; color: #6c757d !important; }

    .mkt-tag-btn {
        cursor: pointer;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .mkt-inline-picker {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 3px;
        padding: 4px;
        background: #fff;
        border: 1px solid #0d6efd;
        border-radius: 6px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .14);
    }
    .mkt-inline-picker button {
        border: 0;
        border-radius: 4px;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 3px 6px;
        cursor: pointer;
    }
    .mkt-table-scroll,
    .table-responsive {
        max-height: 430px;
        overflow-y: auto;
    }
    .mkt-db-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
    }
</style>
@section('content')
<link rel="stylesheet" href="{{ asset('css/marketing-theme.css') }}">


<div class="container-fluid py-3 px-3 px-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-0">{{ $meta['title'] }}</h4>
            <div class="text-secondary small">
                Kategori aktif: <strong>{{ $category }}</strong> - Total data: <strong>{{ $totalCount }}</strong>
            </div>
        </div>
        <a href="{{ route('marketing.dashboard', ['tab' => $cfg['tab'] ?? $category]) }}" class="btn btn-outline-secondary btn-sm">
            Kembali ke Dashboard
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 mb-3 py-2 small">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 align-items-start mb-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-3">
                    <h6 class="fw-bold mb-2">{{ $meta['form_title'] }}</h6>
                    <form action="{{ route('marketing.database.store', $category) }}" method="POST">
                        @csrf
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1">{{ $meta['name_label'] }} <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control form-control-sm" value="{{ old('full_name') }}" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1">No. HP / WA</label>
                                <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone') }}">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1">Tanggal</label>
                                <input type="date" name="event_date" class="form-control form-control-sm" value="{{ old('event_date', now()->toDateString()) }}">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1">Cabang</label>
                                <select name="branch" class="form-select form-select-sm">
@php
    $branchOptions = [
        'Pajajaran',
        'Sholeh Iskandar',
        'Pondok Indah',
        'Fatmawati',
        'Taman Palem',
        'Kelapa Gading',
        'Riau',
        'Paskal',
        'Taman Soka',
    ];
    $selectedBranch = request('cabang', request('branch', 'all'));
@endphp
<option value="all" @selected($selectedBranch === 'all' || $selectedBranch === '')>Semua Cabang</option>
@foreach ($branchOptions as $br)
    <option value="{{ $br }}" @selected($selectedBranch === $br)>{{ $br }}</option>
@endforeach
</select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1">Program / Bahasa</label>
                                <input type="text" name="language_program" class="form-control form-control-sm" value="{{ old('language_program') }}">
                            </div>

                            @if ($category === 'closing')
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">Nominal Closing (Rp)</label>
                                    <input type="number" step="0.01" min="0" name="closing_amount" class="form-control form-control-sm" value="{{ old('closing_amount') }}">
                                </div>
                            @elseif ($category === 'after_sales')
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">Rating (1 - 5)</label>
                                    <select name="survey_rating" class="form-select form-select-sm">
                                        <option value="">-- Rating --</option>
                                        @for ($r = 5; $r >= 1; $r--)
                                            <option value="{{ $r }}" @selected(old('survey_rating') == $r)>{{ $r }}/5</option>
                                        @endfor
                                    </select>
                                </div>
                            @elseif ($category === 'corporate_trial')
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">Perusahaan / Instansi</label>
                                    <input type="text" name="organization_name" class="form-control form-control-sm" value="{{ old('organization_name') }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">Jumlah Peserta</label>
                                    <input type="number" min="1" name="participant_count" class="form-control form-control-sm" value="{{ old('participant_count') }}">
                                </div>
                            @else
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">Sumber / Platform</label>
                                    <input type="text" name="platform_source" class="form-control form-control-sm" value="{{ old('platform_source') }}">
                                </div>
                            @endif

                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1">Catatan</label>
                                <textarea name="notes" rows="2" class="form-control form-control-sm">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                        <div class="mt-3 d-flex justify-content-end">
                            <button type="submit" class="btn mkt-btn-navy btn-sm px-3">Simpan Data</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body p-3">
                    <h6 class="fw-bold mb-1">Import Excel / CSV ({{ $meta['title'] }})</h6>
                    <form action="{{ route('marketing.database.import', $category) }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-center">
                        @csrf
                        <div class="col-md-7">
                            <input type="file" name="excel_file" accept=".xlsx,.xls,.csv,.txt" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-5 d-grid">
                            <button type="submit" class="btn mkt-btn-navy btn-sm fw-semibold">
                                <i class="bi bi-upload me-1"></i> Import File
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0">{{ $meta['table_title'] }}</h6>
                        
                    </div>

                    <div id="aboveTableTotal" class="d-flex align-items-center justify-content-end mb-2 small text-muted"><span class="me-2">Total data:</span><span class="badge bg-light text-dark border rounded-pill px-2 py-1">{{ $totalCount }}</span></div>
@if (($category ?? '') === 'leads')
<div id="tagSummaryBar" class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 small">
    @php
        $__col = collect($recordsList ?? $items ?? []);
        $__norm = function ($r) {
            $raw = data_get($r, 'tag')
                ?? data_get($r, 'meta.tag')
                ?? data_get($r, 'payload.tag')
                ?? data_get($r, 'notes')
                ?? '';
            $t = strtoupper(preg_replace('/\s+/', ' ', trim((string) $raw)));
            if (str_contains($t, 'HOT')) return 'HOT';
            if (str_contains($t, 'CLOSING')) return 'CLOSING';
            if (str_contains($t, 'MINAT')) return 'MINAT';
            return '';
        };
        $__mapped = $__col->map($__norm);
        $__hot = $__mapped->filter(fn($v) => $v === 'HOT')->count();
        $__minat = $__mapped->filter(fn($v) => $v === 'MINAT')->count();
        $__closing = $__mapped->filter(fn($v) => $v === 'CLOSING')->count();
    @endphp
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge text-bg-danger">HOT: {{ $__hot }}</span>
        <span class="badge text-bg-warning text-dark">MINAT: {{ $__minat }}</span>
        <span class="badge text-bg-success">CLOSING: {{ $__closing }}</span>
    </div>
</div>
@endif
<div class="table-responsive mkt-db-scroll">
                        <table class="table table-sm table-bordered align-middle mb-0 mkt-db-table">
                            <thead class="table-light">
                                <tr data-row-tag="{{ ($category ?? '') === 'leads' ? strtoupper(trim((string)($row->status ?? (($row->is_closing ?? false) ? 'CLOSING' : '')))) : '' }}">
                                    <th>Nama / PIC</th>
                                    <th>Tanggal</th>
                                    <th>Cabang</th>
                                    <th>{{ $meta['extra_label'] }}</th>
                                @if (($category ?? '') === 'leads')
                                        <th class="mkt-th-tag text-center" style="width: 110px;">Tag</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
@php
    $monthLabels = $monthLabels ?? [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
    ];
    $monthCounts = $monthCounts ?? collect();
    $selectedMonth = $selectedMonth ?? 'all';
    $perPage = $perPage ?? 100;
    $activeYear = substr((string) ($selectedMonth !== 'all' ? $selectedMonth : ($monthCounts->keys()->first() ?? now()->format('Y-m'))), 0, 4);
    $rowOffset = (method_exists($recordsList ?? null, 'firstItem') && $recordsList->firstItem()) ? $recordsList->firstItem() : 1;
@endphp
<div id="monthFilterRow" class="mt-2 mb-2"><form method="GET" id="headerMonthForm" class="d-flex align-items-center gap-2 m-0">
    @foreach (request()->except(['bulan', 'per_page', 'page']) as $qk => $qv)
        @if (is_scalar($qv))
            <input type="hidden" name="{{ $qk }}" value="{{ $qv }}">
        @endif
    @endforeach
    <select name="bulan" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
        @php
            $fullMonths = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ];
            $countsByYm = collect($monthCounts ?? []);
            $activeYear = preg_match('/^\d{4}-\d{2}$/', (string) ($selectedMonth ?? ''))
                ? substr((string) $selectedMonth, 0, 4)
                : (preg_match('/^\d{4}-\d{2}$/', (string) ($countsByYm->keys()->first() ?? ''))
                    ? substr((string) $countsByYm->keys()->first(), 0, 4)
                    : now()->format('Y'));
        @endphp
        <option value="all" @selected(($selectedMonth ?? 'all') === 'all')>Semua Bulan</option>
        @foreach ($fullMonths as $mm => $mName)
            @php
                $ym = $activeYear . '-' . $mm;
                $cnt = (int) ($countsByYm[$ym] ?? 0);
            @endphp
            <option value="{{ $ym }}" @selected(($selectedMonth ?? '') === $ym)>
                {{ $mName }} {{ $activeYear }}
            </option>
        @endforeach
    </select>
</form></div>

                                @forelse ($items as $row)
                                    <tr >
        @continue(!is_object($row) && !is_array($row))
                                        <td>
                                            <div class="fw-semibold">{{ data_get($row, 'full_name', '-') }}</div>
                                            <div class="text-muted">{{ data_get($row, 'phone') ?: '-' }}</div>
                                        
@php
    $__tagSrc = strtoupper(preg_replace('/\s+/', ' ', trim((string) (
        data_get($row, 'tag')
        ?? data_get($row, 'meta.tag')
        ?? data_get($row, 'payload.tag')
        ?? ''
    ))));
    $__tagLabel = str_contains($__tagSrc, 'HOT') ? 'HOT'
        : (str_contains($__tagSrc, 'CLOSING') ? 'CLOSING'
        : (str_contains($__tagSrc, 'MINAT') ? 'MINAT' : ''));
    $__tagClass = $__tagLabel === 'HOT' ? 'text-bg-danger'
        : ($__tagLabel === 'CLOSING' ? 'text-bg-success'
        : 'text-bg-warning text-dark');
@endphp
@if ($__tagLabel !== '')
    @if (($category ?? '') === 'leads')
    <div class="mt-1"><span id="rowTagBadge" class="badge {{ $__tagClass }}">{{ $__tagLabel }}</span></div>
@endif
@endif</td>
                                        <td>{{ optional($row->event_date ?? $row->created_at)->format('d M Y') }}</td>
                                        <td>{{ data_get($row, 'branch') ?: '-' }}</td>
                                        <td>
                                            @if ($category === 'closing')
                                                Rp {{ number_format((float) (data_get($row, 'closing_amount') ?? 0), 0, ',', '.') }}
                                            @elseif ($category === 'after_sales')
                                                {{ $row->survey_rating ? $row->survey_rating . '/5' : '-' }}
                                            @elseif ($category === 'corporate_trial')
                                                {{ $row->organization_name ?: '-' }} ({{ $row->participant_count ?? 0 }})
                                            @else
                                                {{ $row->platform_source ?: ($row->language_program ?: '-') }}
                                            @endif
                                        </td>
@if (($category ?? '') === 'leads')
    @php
        $__rowTag = strtoupper(trim((string) ($row->status ?? '')));
        if (!in_array($__rowTag, ['HOT', 'MINAT', 'CLOSING', 'ZONK'], true)) {
            $__rowTag = ($row->is_closing ?? false) ? 'CLOSING' : '';
        }
    @endphp
    <td class="mkt-tag-cell"><button type="button"
                                class="badge rounded-pill border-0 px-2 py-1 mkt-tag-btn mkt-tag-pill-{{ $__rowTag !== '' ? strtolower($__rowTag) : 'none' }}"
                                data-record-id="{{ $row->id ?? '' }}"
                                data-tag="{{ $__rowTag }}"
                                onclick="mktOpenTagEditor(this)"
                                title="Klik untuk ubah tag">
                            {{ $__rowTag !== '' ? $__rowTag : '-' }}
                        </button>
                    </td>
@endif
                                    </tr>
                                @empty
                                    <tr >
                                        <td colspan="4" class="text-center text-muted py-3">Belum ada data pada {{ $meta['title'] }}.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
<div class="d-flex align-items-center justify-content-end gap-2 mt-3">
    <button type="button"
            class="btn btn-sm btn-outline-danger text-nowrap"
            data-bs-toggle="modal"
            data-bs-target="#deleteImportModal">
        Hapus Import
    </button>
</div>

                </div>
            </div>
        </div>
    </div>

    {{-- Tabel ganda Hasil Sheet Terakhir dinonaktifkan agar hanya 1 tabel utama yang tampil --}}

<div class="modal fade" id="leadDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="leadDetailTitle">Detail Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Tanggal</dt><dd class="col-sm-9" id="ldDate">-</dd>
                    <dt class="col-sm-3">No. HP / WA</dt><dd class="col-sm-9" id="ldPhone">-</dd>
                    <dt class="col-sm-3">Cabang</dt><dd class="col-sm-9" id="ldBranch">-</dd>
                    <dt class="col-sm-3">Bahasa / Program</dt><dd class="col-sm-9" id="ldLang">-</dd>
                    <dt class="col-sm-3">Sumber / Platform</dt><dd class="col-sm-9" id="ldPlatform">-</dd>
                    <dt class="col-sm-3">Status</dt><dd class="col-sm-9" id="ldStatus">-</dd>
                    <dt class="col-sm-3">Catatan / PIC / Tag</dt><dd class="col-sm-9" style="white-space:pre-line" id="ldNotes">-</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('leadDetailModal');
    if (!modalEl) return;
    modalEl.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;
        const d = btn.dataset;
        document.getElementById('leadDetailTitle').textContent = d.name || 'Detail Data';
        document.getElementById('ldDate').textContent = d.date || '-';
        document.getElementById('ldPhone').textContent = d.phone || '-';
        document.getElementById('ldBranch').textContent = d.branch || '-';
        document.getElementById('ldLang').textContent = d.lang || '-';
        document.getElementById('ldPlatform').textContent = d.platform || '-';
        document.getElementById('ldStatus').textContent = d.status || '-';
        document.getElementById('ldNotes').textContent = d.notes || '-';
    });
});
</script>

<div class="modal fade" id="deleteImportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('marketing.database.delete-batch', ['category' => $category]) }}" class="modal-content">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h5 class="modal-title text-danger">Hapus Data Import</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mode Hapus</label>
                    <select name="mode" class="form-select form-select-sm" id="deleteModeSelect">
                        <option value="month">Hapus 1 Bulan Penuh (event_date)</option>
                        <option value="id_range">Hapus Rentang ID Batch (lebih aman)</option>
                    </select>
                </div>
                <div class="mb-3" id="deleteMonthWrap">
                    <label class="form-label small fw-semibold">Bulan</label>
                    <select name="bulan" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        @foreach (($monthCounts ?? collect()) as $ym => $cnt)
                            <option value="{{ $ym }}" @selected(($selectedMonth ?? '') === $ym)>{{ $ym }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3 d-none" id="deleteRangeWrap">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Min ID</label>
                        <input type="number" name="min_id" class="form-control form-control-sm" min="1" placeholder="mis. 8674">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Max ID</label>
                        <input type="number" name="max_id" class="form-control form-control-sm" min="1" placeholder="mis. 17079">
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Ketik <code>HAPUS</code> untuk konfirmasi</label>
                    <input type="text" name="confirm_text" class="form-control form-control-sm" required autocomplete="off" placeholder="HAPUS">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-danger">Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeEl = document.getElementById('deleteModeSelect');
    const monthWrap = document.getElementById('deleteMonthWrap');
    const rangeWrap = document.getElementById('deleteRangeWrap');
    if (!modeEl || !monthWrap || !rangeWrap) return;
    const sync = () => {
        const isRange = modeEl.value === 'id_range';
        monthWrap.classList.toggle('d-none', isRange);
        rangeWrap.classList.toggle('d-none', !isRange);
    };
    modeEl.addEventListener('change', sync);
    sync();
});
</script>
<script id="mktLeadsTagPickerJs">
(function () {
    const ALLOWED = ['HOT', 'MINAT', 'CLOSING', 'ZONK'];
    const updateUrlTemplate = "{{ Route::has('marketing.database.update-tag') ? route('marketing.database.update-tag', ['category' => 'leads', 'record' => '__ID__'], false) : '' }}";
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    let activeEditor = null;

    function normTag(v) {
        const up = (v || '').toString().trim().toUpperCase();
        return ALLOWED.includes(up) ? up : '';
    }

    function paintBtnAndRow(btn, tag) {
        const clean = normTag(tag);
        btn.dataset.tag = clean;
        btn.textContent = clean || '-';
        btn.classList.remove(
            'mkt-tag-pill-hot',
            'mkt-tag-pill-minat',
            'mkt-tag-pill-closing',
            'mkt-tag-pill-zonk',
            'mkt-tag-pill-none'
        );
        if (clean) {
            btn.classList.add('mkt-tag-pill-' + clean.toLowerCase());
        } else {
            btn.classList.add('mkt-tag-pill-none');
        }
        const tr = btn.closest('tr');
        if (tr) {
            tr.setAttribute('data-row-tag', clean);
        }
    }

    function closeEditor() {
        if (!activeEditor) return;
        activeEditor.picker.remove();
        activeEditor.btn.style.display = '';
        activeEditor = null;
    }

    async function saveTag(btn, nextTag) {
        const prev = normTag(btn.dataset.tag);
        const clean = normTag(nextTag);

        if (!updateUrlTemplate || !btn.dataset.recordId) {
            paintBtnAndRow(btn, clean);
            closeEditor();
            return;
        }

        const url = updateUrlTemplate.replace('__ID__', btn.dataset.recordId);
        btn.disabled = true;
        try {
            const res = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ tag: clean || null }),
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            paintBtnAndRow(btn, clean);
            closeEditor();
        } catch (err) {
            paintBtnAndRow(btn, prev);
            closeEditor();
            alert('Gagal menyimpan tag: ' + err.message);
        } finally {
            btn.disabled = false;
        }
    }

    window.mktOpenTagEditor = function (btn) {
        const td = btn.closest('td');
        if (!td) return;
        if (activeEditor && activeEditor.btn === btn) {
            closeEditor();
            return;
        }
        closeEditor();

        const picker = document.createElement('div');
        picker.className = 'mkt-inline-picker';
        const items = [
            { label: 'HOT', val: 'HOT', cls: 'mkt-tag-pill-hot' },
            { label: 'MINAT', val: 'MINAT', cls: 'mkt-tag-pill-minat' },
            { label: 'CLOSING', val: 'CLOSING', cls: 'mkt-tag-pill-closing' },
            { label: 'ZONK', val: 'ZONK', cls: 'mkt-tag-pill-zonk' },
            { label: '-', val: '', cls: 'mkt-tag-pill-none' },
        ];
        items.forEach((it) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = it.label;
            b.className = it.cls;
            b.addEventListener('click', (e) => {
                e.stopPropagation();
                saveTag(btn, it.val);
            });
            picker.appendChild(b);
        });

        btn.style.display = 'none';
        td.appendChild(picker);
        activeEditor = { picker, btn };
    };

    document.addEventListener('click', (e) => {
        if (!activeEditor) return;
        if (!activeEditor.picker.contains(e.target) && e.target !== activeEditor.btn) {
            closeEditor();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.mkt-tag-btn').forEach((btn) => {
            paintBtnAndRow(btn, btn.dataset.tag || '');
        });
    });
})();
</script>
@endsection