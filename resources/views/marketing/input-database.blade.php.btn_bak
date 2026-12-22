@extends('layouts.lms')

@php
    $items = collect($recordsList ?? []);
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

@section('content')
<style>
    .mkt-db-scroll { max-height: 280px; overflow: auto; }
    .mkt-db-table th, .mkt-db-table td { padding: 6px 8px; font-size: 0.78rem; white-space: nowrap; }
</style>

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
                                    <option value="">-- Pilih Cabang --</option>
                                    @foreach ($branches as $br)
                                        <option value="{{ $br }}" @selected(old('branch') === $br)>{{ $br }}</option>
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
                            <button type="submit" class="btn btn-primary btn-sm px-3">Simpan Data</button>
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
                            <button type="submit" class="btn btn-success btn-sm fw-semibold">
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
                        <span class="badge bg-light text-dark border rounded-pill px-2 py-1">{{ $totalCount }}</span>
                    </div>

                    <div class="table-responsive mkt-db-scroll">
                        <table class="table table-sm table-bordered align-middle mb-0 mkt-db-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama / PIC</th>
                                    <th>Tanggal</th>
                                    <th>Cabang</th>
                                    <th>{{ $meta['extra_label'] }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $row)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $row->full_name }}</div>
                                            <div class="text-muted">{{ $row->phone ?: '-' }}</div>
                                        </td>
                                        <td>{{ optional($row->event_date ?? $row->created_at)->format('d M Y') }}</td>
                                        <td>{{ $row->branch ?: '-' }}</td>
                                        <td>
                                            @if ($category === 'closing')
                                                Rp {{ number_format((float) ($row->closing_amount ?? 0), 0, ',', '.') }}
                                            @elseif ($category === 'after_sales')
                                                {{ $row->survey_rating ? $row->survey_rating . '/5' : '-' }}
                                            @elseif ($category === 'corporate_trial')
                                                {{ $row->organization_name ?: '-' }} ({{ $row->participant_count ?? 0 }})
                                            @else
                                                {{ $row->platform_source ?: ($row->language_program ?: '-') }}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">Belum ada data pada {{ $meta['title'] }}.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($sheetRows->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="fw-bold mb-0">Hasil Sheet Terakhir: {{ $sheetFileName ?: 'Sheet' }}</h6>
                        <div class="text-muted small">{{ $sheetRows->count() }} baris sesuai kolom file yang di-upload.</div>
                    </div>
                </div>
                <div class="table-responsive mkt-db-scroll">
                    <table class="table table-sm table-bordered table-striped align-middle mb-0 mkt-db-table">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                @foreach ($sheetColumns as $col)
                                    <th>{{ str_replace('_', ' ', $col) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sheetRows as $idx => $sRow)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    @foreach ($sheetColumns as $col)
                                        <td>{{ $sRow[$col] ?? '-' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection