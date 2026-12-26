@extends('layouts.lms')

@section('title', $shipment->exists ? 'Edit Pengiriman Buku' : 'Tambah Pengiriman Buku')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
    <style>
        .shp-item-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 120px auto;
            gap: 10px;
            align-items: start;
            padding: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }

        .shp-item-hint {
            font-size: 0.75rem;
            margin-top: 4px;
        }

        .shp-auto-date {
            background-color: #f8fafc !important;
            color: #334155 !important;
            font-weight: 600;
            cursor: not-allowed;
        }

        /* Blok Wajib Kode Akses E-book */
        .shp-code-section {
            background: #f8fafc;
            border: 1px solid #dbeafe;
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 18px;
        }

        .shp-code-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 12px;
        }

        .shp-code-header h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .shp-required-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.71rem;
            font-weight: 700;
            color: #1d4ed8;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
        }

        .shp-linked-box {
            background: #ffffff;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 14px;
        }

        .shp-linked-item {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .shp-linked-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .shp-linked-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.88rem;
            font-weight: 700;
            color: #0f172a;
            background: #f1f5f9;
            padding: 2px 8px;
            border-radius: 6px;
        }

        .shp-mode-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .shp-mode-option {
            position: relative;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px;
            border-radius: 11px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.15s ease;
            margin: 0;
        }

        .shp-mode-option:hover {
            border-color: #93c5fd;
            background: #f8fbff;
        }

        .shp-mode-option.is-active {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
        }

        .shp-mode-option.is-skip.is-active {
            border-color: #d97706;
            background: #fffbeb;
            box-shadow: 0 0 0 2px rgba(217, 119, 6, 0.14);
        }

        .shp-mode-option input[type="radio"] {
            margin-top: 3px;
            flex-shrink: 0;
        }

        .shp-mode-title {
            display: block;
            font-size: 0.83rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
        }

        .shp-mode-desc {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            margin-top: 2px;
            line-height: 1.3;
        }

        .shp-code-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
        }

        .shp-scope-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 12px;
        }

        .shp-scope-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 0.81rem;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            margin: 0;
            transition: all 0.15s ease;
        }

        .shp-scope-pill.is-active {
            border-color: #2563eb;
            background: #eff6ff;
            color: #1d4ed8;
        }

        .shp-sync-banner {
            border-radius: 9px;
            padding: 8px 11px;
            font-size: 0.76rem;
            margin-bottom: 10px;
            border: 1px solid transparent;
        }

        .shp-sync-banner.is-ok {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #065f46;
        }

        .shp-sync-banner.is-warn {
            background: #fffbeb;
            border-color: #fde68a;
            color: #92400e;
        }

        .shp-ebook-list {
            max-height: 240px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
        }

        .shp-ebook-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 9px 12px;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
            margin: 0;
            transition: background 0.12s ease;
        }

        .shp-ebook-item:last-child {
            border-bottom: none;
        }

        .shp-ebook-item:hover {
            background: #f8fafc;
        }

        .shp-ebook-item.is-auto-linked {
            background: #eff6ff;
        }

        .shp-ebook-item.is-auto-linked:hover {
            background: #dbeafe;
        }

        .shp-ebook-item input[type="checkbox"] {
            margin-top: 3px;
            flex-shrink: 0;
        }

        .shp-ebook-meta {
            min-width: 0;
            flex: 1 1 auto;
        }

        .shp-ebook-title-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }

        .shp-ebook-title {
            font-size: 0.82rem;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.3;
        }

        .shp-auto-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 1px 7px;
            border-radius: 999px;
            font-size: 0.67rem;
            font-weight: 700;
            background: #dbeafe;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .shp-ebook-sub {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
        }

        .shp-code-params {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
        }

        @media (max-width: 991px) {
            .shp-mode-grid {
                grid-template-columns: 1fr;
            }

            .shp-code-params {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {

            .shp-item-row,
            .shp-code-params {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')

    @php
        $initialItems = old('items');
        if ($initialItems === null) {
            $initialItems = $shipment->exists
                ? $shipment->items
                    ->map(
                        fn($item) => [
                            'cpp_book_stock_id' => $item->cpp_book_stock_id ? (string) $item->cpp_book_stock_id : '',
                            'qty' => (int) $item->qty,
                        ],
                    )
                    ->values()
                    ->all()
                : [['cpp_book_stock_id' => '', 'qty' => 1]];
        }
        if ($initialItems === []) {
            $initialItems = [['cpp_book_stock_id' => '', 'qty' => 1]];
        }

        $deletedItems = $shipment->exists
            ? $shipment->items->filter(fn($item) => $item->cpp_book_stock_id === null)
            : collect();

        $displayShippedAt = $shipment->shipped_at ?? now('Asia/Jakarta');
        $isAutoToday = !$shipment->exists || $shipment->shipped_at === null;
        $selectedStudentId = (string) old('student_id', $shipment->student_id);
        $selectedCourier = (string) old('courier', $shipment->courier);
        $selectedBranch = (string) old('branch', $shipment->branch);
        $initialAutofillInfo = $selectedStudentId !== '' ? $studentAutofill[$selectedStudentId] ?? null : null;

        // State Kode Akses E-book
        $todayWib = \Illuminate\Support\Carbon::today('Asia/Jakarta')->toDateString();
        $hasLinkedCodes = $linkedAccessCodes->isNotEmpty();
        $allowedAccessModes = $hasLinkedCodes ? ['keep', 'generate', 'existing'] : ['generate', 'existing', 'skip'];
        $defaultAccessMode = $hasLinkedCodes
            ? 'keep'
            : ($shipment->exists && $shipment->skip_access_code
                ? 'skip'
                : 'generate');
        $selectedAccessMode = (string) old('access_code_mode', $defaultAccessMode);
        if (!in_array($selectedAccessMode, $allowedAccessModes, true)) {
            $selectedAccessMode = $defaultAccessMode;
        }

        $selectedScopeType = (string) old('access_scope_type', 'books');
        if (!in_array($selectedScopeType, ['books', 'folder'], true)) {
            $selectedScopeType = 'books';
        }
        $oldBookIds = collect(old('access_book_ids', []))->map(fn($id) => (string) $id)->all();
        $selectedFolderId = (string) old('access_folder_id', '');
        $selectedExistingCodeId = (string) old('existing_access_code_id', '');
    @endphp

    <div class="cpp-module">

        <div class="cpp-page-heading">
            <div>
                <h1>{{ $shipment->exists ? 'Edit Pengiriman — ' . $shipment->shipment_code : 'Tambah Pengiriman Buku' }}
                </h1>
                <p>Pilih murid penerima, cabang, buku yang dikirim, dan kode akses e-book. Status <strong>Packing</strong>
                    ke atas otomatis memotong <strong>Stok Keluar</strong>.</p>
            </div>

            <a href="{{ route('princecpp.shipments.index', [], false) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($deletedItems->isNotEmpty())
            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Beberapa item lama ({{ $deletedItems->pluck('book_name')->implode(', ') }}) sudah dihapus dari tabel
                <strong>Stok Buku</strong> sehingga tidak lagi muncul pada dropdown buku.
            </div>
        @endif

        <form id="cpp-shipment-form" class="cpp-surface cpp-form" method="POST"
            data-is-edit="{{ $shipment->exists ? '1' : '0' }}"
            action="{{ $shipment->exists
                ? route('princecpp.shipments.update', $shipment, false)
                : route('princecpp.shipments.store', [], false) }}">

            @csrf
            @if ($shipment->exists)
                @method('PUT')
            @endif

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h2 class="mb-0">Penerima & Status</h2>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btn-autofill-profile">
                    <i class="bi bi-arrow-repeat"></i> Ambil dari Profil
                </button>
            </div>

            <div class="cpp-form-grid">
                <div>
                    <label class="form-label" for="student_id">Murid Penerima *</label>
                    <select class="form-select" id="student_id" name="student_id" required>
                        <option value="">-- Pilih Murid --</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected($selectedStudentId === (string) $student->id)>
                                {{ $student->name }}
                                ({{ $student->email }})
                                {{ $student->language ? ' — ' . $student->language : '' }}{{ method_exists($student, 'trashed') && $student->trashed() ? ' [Nonaktif]' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text text-muted" id="autofill-status-note">
                        @if ($shipment->exists)
                            Klik <strong>Ambil dari Profil</strong> jika ingin menyinkronkan ulang cabang, no. HP &
                            alamat peserta.
                        @elseif ($initialAutofillInfo && $initialAutofillInfo['source'] === 'marketing')
                            Cabang, no. HP & alamat terisi otomatis dari Profil / Data Marketing peserta.
                        @elseif ($initialAutofillInfo && $initialAutofillInfo['source'] === 'shipment')
                            Cabang, no. HP & alamat terisi otomatis dari pengiriman terakhir peserta.
                        @else
                            Saat memilih murid, cabang, no. HP & alamat otomatis ditarik dari Profil / Data Marketing
                            peserta.
                        @endif
                    </div>
                </div>

                <div>
                    <label class="form-label" for="status">Status Pengiriman *</label>
                    <select class="form-select" id="status" name="status" required>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected((string) old('status', $shipment->status ?? 'pending') === (string) $key)>
                                {{ $label }}
                                {{ $key === 'pending' ? '(belum potong stok)' : '(potong stok keluar)' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="branch">Cabang Peserta</label>
                    <select class="form-select" id="branch" name="branch">
                        <option value="">-- Pilih Cabang --</option>
                        @foreach ($branches as $branchOption)
                            <option value="{{ $branchOption }}" @selected($selectedBranch === $branchOption)>
                                {{ $branchOption }}
                            </option>
                        @endforeach
                    </select>
                    @if ($selectedBranch !== '' && !in_array($selectedBranch, $branches, true))
                        <div class="form-text text-warning">
                            Data lama: <strong>{{ $selectedBranch }}</strong>. Silakan pilih salah satu opsi cabang di atas
                            sebelum menyimpan.
                        </div>
                    @endif
                </div>

                <div>
                    <label class="form-label" for="courier">Ekspedisi / Kurir</label>
                    <select class="form-select" id="courier" name="courier">
                        <option value="">-- Pilih Ekspedisi --</option>
                        @foreach ($couriers as $courierOption)
                            <option value="{{ $courierOption }}" @selected($selectedCourier === $courierOption)>
                                {{ $courierOption }}
                            </option>
                        @endforeach
                    </select>
                    @if ($selectedCourier !== '' && !in_array($selectedCourier, $couriers, true))
                        <div class="form-text text-warning">
                            Data lama: <strong>{{ $selectedCourier }}</strong>. Silakan pilih salah satu opsi di atas
                            sebelum menyimpan.
                        </div>
                    @endif
                </div>

                <div>
                    <label class="form-label" for="tracking_number">No. Resi</label>
                    <input type="text" class="form-control" id="tracking_number" name="tracking_number"
                        value="{{ old('tracking_number', $shipment->tracking_number) }}" maxlength="100"
                        placeholder="Opsional, bisa diisi saat status Pengiriman">
                </div>

                <div>
                    <label class="form-label" for="recipient_phone">No. HP Penerima</label>
                    <input type="text" class="form-control" id="recipient_phone" name="recipient_phone"
                        value="{{ old('recipient_phone', $shipment->recipient_phone) }}" maxlength="40"
                        placeholder="Contoh: 0812xxxxxxxx">
                </div>

                <div>
                    <label class="form-label" for="shipped_at_display">Tanggal Kirim (Otomatis)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary">
                            <i class="bi bi-calendar-check"></i>
                        </span>
                        <input type="text" class="form-control shp-auto-date" id="shipped_at_display"
                            value="{{ $displayShippedAt->format('d/m/Y') }}" readonly disabled>
                    </div>
                    <div class="form-text text-muted">
                        {{ $isAutoToday
                            ? 'Otomatis mengikuti tanggal hari ini saat disimpan (tanpa input manual).'
                            : 'Tanggal kirim otomatis tersimpan.' }}
                    </div>
                </div>

                <div>
                    <label class="form-label" for="delivered_at">Tanggal Sampai</label>
                    <input type="date" class="form-control" id="delivered_at" name="delivered_at"
                        value="{{ old('delivered_at', $shipment->delivered_at?->format('Y-m-d')) }}">
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label" for="shipping_address">Alamat Pengiriman</label>
                    <textarea class="form-control" id="shipping_address" name="shipping_address" rows="2" maxlength="1000"
                        placeholder="Alamat lengkap penerima...">{{ old('shipping_address', $shipment->shipping_address) }}</textarea>
                </div>
            </div>

            <hr>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="mb-0">Daftar Buku dalam Paket</h2>
                    <div class="text-muted small">Scan barcode ISBN atau pilih buku — otomatis disinkronkan ke pilihan
                        <strong>Generate Kode Akses E-book</strong>.
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-item">
                    <i class="bi bi-plus-lg"></i> Tambah Baris Buku
                </button>
            </div>

            {{-- SCAN BARCODE ISBN CEPAT KE PAKET --}}
            <div class="input-group mb-2">
                <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                <input type="text" class="form-control" id="scan-book-isbn"
                    placeholder="Scan barcode / ISBN buku lalu Enter untuk menambah otomatis..." autocomplete="off">
                <button type="button" class="btn btn-outline-secondary" id="btn-scan-add">Tambahkan</button>
            </div>
            <div id="scan-add-feedback" class="small mb-3 d-none"></div>

            <div id="shipment-items-wrap" class="d-flex flex-column gap-2 mb-4"></div>

            {{-- BLOK WAJIB: KODE AKSES E-BOOK UNTUK DISELIPKAN KE KARDUS --}}
            <section class="shp-code-section" aria-labelledby="heading-ebook-code">
                <div class="shp-code-header">
                    <div>
                        <h2 id="heading-ebook-code">
                            <i class="bi bi-key text-primary"></i>
                            Kode Akses E-book
                        </h2>
                        <div class="text-muted small mt-1">
                            Dibuat atau dihubungkan langsung di sini agar kartu kode tidak lupa diselipkan ke dalam kardus.
                        </div>
                    </div>
                    <span class="shp-required-badge">
                        <i class="bi bi-shield-check"></i> Wajib dipilih
                    </span>
                </div>

                @if ($hasLinkedCodes)
                    <div class="shp-linked-box">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <span class="small fw-bold text-success">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Kode yang sudah terhubung ke pengiriman ini ({{ $linkedAccessCodes->count() }})
                            </span>
                            <a href="{{ route('princecpp.shipments.slip', $shipment, false) }}" target="_blank"
                                rel="noopener" class="btn btn-sm btn-outline-primary rounded-3">
                                <i class="bi bi-printer me-1"></i> Cetak Slip Kode
                            </a>
                        </div>

                        @foreach ($linkedAccessCodes as $lc)
                            <div class="shp-linked-item">
                                <div>
                                    <span class="shp-linked-code">{{ $lc->code }}</span>
                                    <span class="small text-dark fw-semibold ms-2">{{ $lc->scope_label }}</span>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        Pemakaian: {{ (int) $lc->used_count }}/{{ (int) $lc->max_uses }}
                                        @if ($lc->access_expires_at)
                                            · Aktif s/d
                                            {{ \Illuminate\Support\Carbon::parse($lc->access_expires_at)->timezone('Asia/Jakarta')->format('d M Y') }}
                                        @endif
                                        @if ($lc->expires_at)
                                            · Batas klaim
                                            {{ \Illuminate\Support\Carbon::parse($lc->expires_at)->timezone('Asia/Jakarta')->format('d M Y') }}
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    @if ((int) $lc->used_count >= (int) $lc->max_uses)
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary">Terpakai</span>
                                    @elseif (!$lc->is_active)
                                        <span class="badge rounded-pill bg-danger-subtle text-danger">Nonaktif</span>
                                    @else
                                        <span class="badge rounded-pill bg-success-subtle text-success">Aktif</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Pilihan Mode --}}
                <div class="shp-mode-grid" role="radiogroup" aria-label="Mode kode akses e-book">
                    @if ($hasLinkedCodes)
                        <label class="shp-mode-option {{ $selectedAccessMode === 'keep' ? 'is-active' : '' }}"
                            data-mode-card="keep">
                            <input type="radio" class="form-check-input" name="access_code_mode" value="keep"
                                @checked($selectedAccessMode === 'keep')>
                            <span>
                                <span class="shp-mode-title">Pertahankan Kode Saat Ini</span>
                                <span class="shp-mode-desc">Tidak menambah kode baru. Tetap gunakan kode yang terhubung di
                                    atas.</span>
                            </span>
                        </label>
                    @endif

                    <label class="shp-mode-option {{ $selectedAccessMode === 'generate' ? 'is-active' : '' }}"
                        data-mode-card="generate">
                        <input type="radio" class="form-check-input" name="access_code_mode" value="generate"
                            @checked($selectedAccessMode === 'generate')>
                        <span>
                            <span class="shp-mode-title">
                                {{ $hasLinkedCodes ? 'Tambah Kode Baru Lagi' : 'Generate Kode Baru Otomatis' }}
                            </span>
                            <span class="shp-mode-desc">
                                Kode <code>KL-XXXX-XXXX</code> otomatis dibuat saat klik Simpan & siap dicetak.
                            </span>
                        </span>
                    </label>

                    <label class="shp-mode-option {{ $selectedAccessMode === 'existing' ? 'is-active' : '' }}"
                        data-mode-card="existing">
                        <input type="radio" class="form-check-input" name="access_code_mode" value="existing"
                            @checked($selectedAccessMode === 'existing')>
                        <span>
                            <span class="shp-mode-title">
                                {{ $hasLinkedCodes ? 'Tambahkan Kode Siap Dipakai' : 'Pakai Kode yang Sudah Ada' }}
                            </span>
                            <span class="shp-mode-desc">
                                Pilih dari {{ $readyAccessCodes->count() }} kode aktif yang belum terhubung ke pengiriman.
                            </span>
                        </span>
                    </label>

                    @if (!$hasLinkedCodes)
                        <label class="shp-mode-option is-skip {{ $selectedAccessMode === 'skip' ? 'is-active' : '' }}"
                            data-mode-card="skip">
                            <input type="radio" class="form-check-input" name="access_code_mode" value="skip"
                                @checked($selectedAccessMode === 'skip')>
                            <span>
                                <span class="shp-mode-title">Tanpa Kode E-book</span>
                                <span class="shp-mode-desc">Khusus buku fisik tanpa e-book atau kirim ulang rusak. Wajib
                                    isi alasan.</span>
                            </span>
                        </label>
                    @endif
                </div>

                @error('access_code_mode')
                    <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror

                {{-- PANEL: GENERATE BARU --}}
                <div id="panel-code-generate"
                    class="shp-code-panel {{ $selectedAccessMode === 'generate' ? '' : 'd-none' }}">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <span class="small fw-bold text-dark">Cakupan E-book yang Dibuka *</span>
                        <span class="small text-muted" id="ebook-selected-count">
                            Dipilih: {{ count($oldBookIds) }} e-book
                        </span>
                    </div>

                    <div class="shp-scope-tabs" role="radiogroup" aria-label="Cakupan e-book">
                        <label class="shp-scope-pill {{ $selectedScopeType === 'books' ? 'is-active' : '' }}"
                            data-scope-pill="books">
                            <input type="radio" class="form-check-input m-0" name="access_scope_type" value="books"
                                @checked($selectedScopeType === 'books')>
                            <i class="bi bi-journal-bookmark"></i> Pilih E-book
                        </label>

                        <label class="shp-scope-pill {{ $selectedScopeType === 'folder' ? 'is-active' : '' }}"
                            data-scope-pill="folder">
                            <input type="radio" class="form-check-input m-0" name="access_scope_type" value="folder"
                                @checked($selectedScopeType === 'folder')>
                            <i class="bi bi-folder2-open"></i> Pilih Folder E-book
                        </label>
                    </div>

                    {{-- Scope: Per Buku --}}
                    <div id="scope-books-wrap" class="{{ $selectedScopeType === 'books' ? '' : 'd-none' }}">
                        <div id="ebook-sync-feedback" class="shp-sync-banner d-none" role="status" aria-live="polite">
                        </div>

                        @if ($books->isNotEmpty())
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                                <input type="search" class="form-control" id="ebook-search-input"
                                    placeholder="Cari judul e-book atau nama folder...">
                            </div>

                            <div class="shp-ebook-list" id="ebook-list-wrap">
                                @foreach ($books as $book)
                                    @php
                                        $searchHaystack = strtolower(
                                            trim($book->title . ' ' . $book->folder_name . ' ' . ($book->isbn ?? '')),
                                        );
                                    @endphp
                                    <label class="shp-ebook-item" data-search="{{ $searchHaystack }}"
                                        data-book-id="{{ $book->id }}" data-book-title="{{ $book->title }}"
                                        data-book-isbn="{{ $book->isbn ?? '' }}">
                                        <input type="checkbox" class="form-check-input ebook-checkbox"
                                            name="access_book_ids[]" value="{{ $book->id }}"
                                            @checked(in_array((string) $book->id, $oldBookIds, true))>
                                        <span class="shp-ebook-meta">
                                            <span class="shp-ebook-title-row">
                                                <span class="shp-ebook-title">{{ $book->title }}</span>
                                                <span class="shp-auto-badge d-none"></span>
                                            </span>
                                            <span class="shp-ebook-sub">
                                                Folder: {{ $book->folder_name }}
                                                @if (!empty($book->isbn))
                                                    · ISBN: {{ $book->isbn }}
                                                @endif
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-warning small mb-0">
                                Belum ada data e-book di tabel <strong>books</strong>.
                            </div>
                        @endif
                        @error('access_book_ids')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Scope: Per Folder --}}
                    <div id="scope-folder-wrap" class="{{ $selectedScopeType === 'folder' ? '' : 'd-none' }}">
                        <label class="form-label small fw-semibold" for="access_folder_id">Pilih Folder E-book *</label>
                        <select class="form-select @error('access_folder_id') is-invalid @enderror" id="access_folder_id"
                            name="access_folder_id" required>
                            <option value="">-- Pilih Folder E-book --</option>
                            @foreach ($folderOptions as $folder)
                                <option value="{{ $folder['id'] }}" @selected($selectedFolderId === (string) $folder['id'])
                                    @disabled($folder['book_count'] === 0)>
                                    {{ $folder['name'] }} ({{ $folder['book_count'] }}
                                    buku){{ $folder['book_count'] === 0 ? ' — kosong' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('access_folder_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Parameter Kode --}}
                    <div class="shp-code-params">
                        <div>
                            <label class="form-label small fw-semibold" for="access_max_uses">Maks. Pemakaian</label>
                            <input type="number" class="form-control @error('access_max_uses') is-invalid @enderror"
                                id="access_max_uses" name="access_max_uses" min="1" max="1000"
                                step="1" value="{{ old('access_max_uses', 1) }}">
                            <div class="form-text small">Default 1 untuk 1 murid.</div>
                            @error('access_max_uses')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label class="form-label small fw-semibold" for="access_expires_at">Aktif Akses s/d</label>
                            <input type="date" class="form-control @error('access_expires_at') is-invalid @enderror"
                                id="access_expires_at" name="access_expires_at" min="{{ $todayWib }}"
                                value="{{ old('access_expires_at') }}">
                            <div class="form-text small">Kosong = tanpa batas.</div>
                            @error('access_expires_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label class="form-label small fw-semibold" for="code_expires_at">Batas Klaim Kode</label>
                            <input type="date" class="form-control @error('code_expires_at') is-invalid @enderror"
                                id="code_expires_at" name="code_expires_at" min="{{ $todayWib }}"
                                value="{{ old('code_expires_at') }}">
                            <div class="form-text small">Kosong = tanpa batas.</div>
                            @error('code_expires_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label class="form-label small fw-semibold" for="access_code_label">Catatan / Batch</label>
                            <input type="text" class="form-control @error('access_code_label') is-invalid @enderror"
                                id="access_code_label" name="access_code_label" maxlength="150"
                                value="{{ old('access_code_label') }}" placeholder="Otomatis: Kirim #ID - Murid">
                            @error('access_code_label')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- PANEL: PAKAI KODE YANG SUDAH ADA --}}
                <div id="panel-code-existing"
                    class="shp-code-panel {{ $selectedAccessMode === 'existing' ? '' : 'd-none' }}">
                    @if ($readyAccessCodes->isNotEmpty())
                        <label class="form-label small fw-semibold" for="existing_access_code_id">
                            Pilih Kode Akses Siap Dipakai *
                        </label>
                        <select class="form-select @error('existing_access_code_id') is-invalid @enderror"
                            id="existing_access_code_id" name="existing_access_code_id" required>
                            <option value="">-- Pilih Kode Akses --</option>
                            @foreach ($readyAccessCodes as $rc)
                                @php
                                    $remaining = max(0, (int) $rc->max_uses - (int) $rc->used_count);
                                    $expNote = $rc->expires_at
                                        ? ' · Klaim s/d ' .
                                            \Illuminate\Support\Carbon::parse($rc->expires_at)
                                                ->timezone('Asia/Jakarta')
                                                ->format('d M Y')
                                        : '';
                                @endphp
                                <option value="{{ $rc->id }}" @selected($selectedExistingCodeId === (string) $rc->id)>
                                    {{ $rc->code }} — {{ $rc->scope_label }} (sisa {{ $remaining }}
                                    kuota{{ $expNote }}){{ $rc->label ? ' [' . $rc->label . ']' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text small">
                            Hanya menampilkan kode aktif yang belum terikat ke pengiriman lain.
                        </div>
                        @error('existing_access_code_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    @else
                        <div class="alert alert-info small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Belum ada kode siap pakai yang bebas. Pilih <strong>Generate Kode Baru Otomatis</strong> agar
                            kode langsung dibuat saat pengiriman disimpan.
                        </div>
                    @endif
                </div>

                {{-- PANEL: TANPA KODE E-BOOK --}}
                @if (!$hasLinkedCodes)
                    <div id="panel-code-skip" class="shp-code-panel {{ $selectedAccessMode === 'skip' ? '' : 'd-none' }}"
                        style="border-color: #fde68a; background: #fffdf5;">
                        <label class="form-label small fw-semibold text-warning-emphasis" for="skip_access_code_reason">
                            Alasan Pengiriman Tanpa Kode E-book *
                        </label>
                        <input type="text" class="form-control @error('skip_access_code_reason') is-invalid @enderror"
                            id="skip_access_code_reason" name="skip_access_code_reason" minlength="3" maxlength="255"
                            value="{{ old('skip_access_code_reason', $shipment->skip_access_code_reason) }}"
                            placeholder="Contoh: Kirim ulang buku rusak / buku fisik tidak memiliki versi e-book" required>
                        <div class="form-text small">
                            Pengiriman akan ditandai <strong>Tanpa Kode</strong> beserta alasannya agar tetap bisa diaudit.
                        </div>
                        @error('skip_access_code_reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @endif
            </section>

            <div class="mb-2">
                <label class="form-label" for="notes">Catatan</label>
                <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="1000"
                    placeholder="Catatan tambahan (opsional)...">{{ old('notes', $shipment->notes) }}</textarea>
            </div>

            <div class="cpp-form-actions">
                <a class="btn btn-outline-secondary" href="{{ route('princecpp.shipments.index', [], false) }}">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary" id="btn-submit-shipment">
                    <i class="bi bi-check-lg"></i>
                    <span id="submit-btn-label">Simpan Pengiriman</span>
                </button>
            </div>

        </form>

    </div>

@endsection

@push('scripts')
    @php
        $stocksPayload = $stocks
            ->map(function ($s) {
                $attrs = $s->getAttributes();

                return [
                    'id' => (int) $s->id,
                    'book_id' =>
                        array_key_exists('book_id', $attrs) && $attrs['book_id'] !== null
                            ? (int) $attrs['book_id']
                            : null,
                    'isbn' => (string) ($s->isbn ?? ''),
                    'book_name' => (string) $s->book_name,
                    'type' => (string) ($s->type ?? ''),
                    'ending_stock' => (int) $s->ending_stock,
                ];
            })
            ->values();
        $studentAutofillPayload = (object) $studentAutofill;
        $allocatedByStockPayload = (object) $allocatedByStock;
        $hasOldBookIds = count($oldBookIds) > 0;
    @endphp
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const stocks = @json($stocksPayload);
            const allocatedMap = @json($allocatedByStockPayload);
            const initialItems = @json($initialItems);
            const studentAutofill = @json($studentAutofillPayload);
            const hasOldBookIds = @json($hasOldBookIds);

            const form = document.getElementById('cpp-shipment-form');
            const isEditMode = form && form.dataset.isEdit === '1';
            const studentSelect = document.getElementById('student_id');
            const branchSelect = document.getElementById('branch');
            const phoneInput = document.getElementById('recipient_phone');
            const addressInput = document.getElementById('shipping_address');
            const autofillBtn = document.getElementById('btn-autofill-profile');
            const autofillNote = document.getElementById('autofill-status-note');

            const wrap = document.getElementById('shipment-items-wrap');
            const addBtn = document.getElementById('btn-add-item');
            const scanInput = document.getElementById('scan-book-isbn');
            const scanBtn = document.getElementById('btn-scan-add');
            const scanFeedback = document.getElementById('scan-add-feedback');
            const statusSelect = document.getElementById('status');

            // Elemen Kode Akses E-book
            const modeRadios = Array.from(document.querySelectorAll('input[name="access_code_mode"]'));
            const scopeRadios = Array.from(document.querySelectorAll('input[name="access_scope_type"]'));
            const panelGenerate = document.getElementById('panel-code-generate');
            const panelExisting = document.getElementById('panel-code-existing');
            const panelSkip = document.getElementById('panel-code-skip');
            const scopeBooksWrap = document.getElementById('scope-books-wrap');
            const scopeFolderWrap = document.getElementById('scope-folder-wrap');
            const ebookSearchInput = document.getElementById('ebook-search-input');
            const ebookItems = Array.from(document.querySelectorAll('.shp-ebook-item'));
            const ebookCheckboxes = Array.from(document.querySelectorAll('.ebook-checkbox'));
            const ebookCountEl = document.getElementById('ebook-selected-count');
            const ebookSyncFeedback = document.getElementById('ebook-sync-feedback');
            const submitBtnLabel = document.getElementById('submit-btn-label');

            const stockById = new Map(stocks.map((s) => [String(s.id), s]));
            const manualUncheckedBookIds = new Set();

            function normalizeIsbn(val) {
                return String(val || '').trim().replace(/[\s\-]+/g, '').toUpperCase();
            }

            function normalizeTitle(val) {
                return String(val || '')
                    .toLowerCase()
                    .replace(/\.(pdf|docx?|pptx?|xlsx?|epub)$/i, '')
                    .replace(/[\s\-_.:/\\()[\]]+/g, ' ')
                    .trim();
            }

            function methodLabel(method) {
                if (method === 'id') return 'Relasi';
                if (method === 'isbn') return 'ISBN';
                if (method === 'title') return 'Judul';
                return '';
            }

            function findMatchingEbooksForStock(stock) {
                if (!stock || ebookItems.length === 0) {
                    return {
                        method: null,
                        items: []
                    };
                }

                // 1. Paling akurat: relasi permanen book_id (jika kolomnya sudah ada di cpp_book_stocks)
                if (stock.book_id !== null && stock.book_id !== undefined && String(stock.book_id) !== '') {
                    const byId = ebookItems.filter(
                        (item) => String(item.dataset.bookId || '') === String(stock.book_id)
                    );
                    if (byId.length > 0) {
                        return {
                            method: 'id',
                            items: byId
                        };
                    }
                }

                // 2. Cocok berdasarkan ISBN (tanpa spasi & strip)
                const stockIsbn = normalizeIsbn(stock.isbn);
                if (stockIsbn !== '') {
                    const byIsbn = ebookItems.filter((item) => {
                        const itemIsbn = normalizeIsbn(item.dataset.bookIsbn || '');
                        return itemIsbn !== '' && itemIsbn === stockIsbn;
                    });
                    if (byIsbn.length > 0) {
                        return {
                            method: 'isbn',
                            items: byIsbn
                        };
                    }
                }

                // 3. Fallback: cocok berdasarkan judul / nama buku (case-insensitive)
                const stockTitle = normalizeTitle(stock.book_name);
                if (stockTitle !== '') {
                    const byTitle = ebookItems.filter((item) => {
                        const itemTitle = normalizeTitle(item.dataset.bookTitle || '');
                        return itemTitle !== '' && itemTitle === stockTitle;
                    });
                    if (byTitle.length > 0) {
                        return {
                            method: 'title',
                            items: byTitle
                        };
                    }
                }

                return {
                    method: null,
                    items: []
                };
            }

            function setEbookAutoBadge(item, isAuto, reason) {
                item.classList.toggle('is-auto-linked', isAuto);
                const badge = item.querySelector('.shp-auto-badge');
                if (!badge) return;

                if (isAuto) {
                    badge.textContent = reason ? 'Dari paket · ' + reason : 'Dari paket';
                    badge.classList.remove('d-none');
                } else {
                    badge.textContent = '';
                    badge.classList.add('d-none');
                }
            }

            function setSyncBanner(type, message) {
                if (!ebookSyncFeedback) return;
                if (!message) {
                    ebookSyncFeedback.className = 'shp-sync-banner d-none';
                    ebookSyncFeedback.textContent = '';
                    return;
                }
                ebookSyncFeedback.className = 'shp-sync-banner ' + (type === 'ok' ? 'is-ok' : 'is-warn');
                ebookSyncFeedback.textContent = message;
            }

            function setContainerDisabled(container, disabled) {
                if (!container) return;
                container.querySelectorAll('input, select, textarea').forEach((el) => {
                    el.disabled = disabled;
                });
            }

            function getSelectedMode() {
                const checked = modeRadios.find((r) => r.checked);
                return checked ? checked.value : '';
            }

            function getSelectedScope() {
                const checked = scopeRadios.find((r) => r.checked);
                return checked ? checked.value : 'books';
            }

            function getCurrentSelectedStocks() {
                if (!wrap) return [];
                const seen = new Set();
                const list = [];
                wrap.querySelectorAll('.item-stock-select').forEach((sel) => {
                    const id = String(sel.value || '');
                    if (!id || seen.has(id)) return;
                    const stock = stockById.get(id);
                    if (stock) {
                        seen.add(id);
                        list.push(stock);
                    }
                });
                return list;
            }

            function updateEbookCount() {
                if (!ebookCountEl) return;
                const scope = getSelectedScope();
                if (scope === 'folder') {
                    const folderSelect = document.getElementById('access_folder_id');
                    const opt = folderSelect && folderSelect.selectedOptions[0];
                    ebookCountEl.textContent = folderSelect && folderSelect.value && opt ?
                        'Cakupan: ' + opt.textContent.trim() :
                        'Belum pilih folder';
                    return;
                }
                const count = ebookCheckboxes.filter((cb) => cb.checked).length;
                ebookCountEl.textContent = 'Dipilih: ' + count + ' e-book';
            }

            function syncEbooksFromShipmentItems(options = {}) {
                const {
                    clearOverridesForStockId = null, notify = true
                } = options;

                if (getSelectedMode() !== 'generate' || getSelectedScope() !== 'books') {
                    return {
                        active: false,
                        matchedByStock: new Map(),
                        unmatchedNames: [],
                    };
                }

                // Jika user sengaja scan / memilih ulang buku tertentu, bersihkan override uncheck-nya
                if (clearOverridesForStockId !== null && clearOverridesForStockId !== '') {
                    const targetStock = stockById.get(String(clearOverridesForStockId));
                    if (targetStock) {
                        const m = findMatchingEbooksForStock(targetStock);
                        m.items.forEach((item) => {
                            manualUncheckedBookIds.delete(String(item.dataset.bookId || ''));
                        });
                    }
                }

                const selectedStocks = getCurrentSelectedStocks();
                const desiredMap = new Map();
                const matchedByStock = new Map();
                const unmatchedNames = [];

                selectedStocks.forEach((stock) => {
                    const res = findMatchingEbooksForStock(stock);
                    if (res.items.length === 0) {
                        unmatchedNames.push(stock.book_name);
                        return;
                    }

                    matchedByStock.set(String(stock.id), {
                        method: res.method,
                        titles: res.items.map((item) => String(item.dataset.bookTitle || '')),
                    });

                    res.items.forEach((item) => {
                        const bookId = String(item.dataset.bookId || '');
                        if (!desiredMap.has(bookId)) {
                            desiredMap.set(bookId, {
                                item,
                                method: res.method,
                                title: String(item.dataset.bookTitle || ''),
                            });
                        }
                    });
                });

                const activeMatchedTitles = [];

                ebookItems.forEach((item) => {
                    const cb = item.querySelector('.ebook-checkbox');
                    if (!cb) return;
                    const bookId = String(item.dataset.bookId || '');

                    if (desiredMap.has(bookId)) {
                        const entry = desiredMap.get(bookId);
                        if (!manualUncheckedBookIds.has(bookId)) {
                            if (!cb.checked) {
                                cb.checked = true;
                                cb.dataset.autoSynced = '1';
                            }
                            const isAuto = cb.dataset.autoSynced === '1';
                            setEbookAutoBadge(item, isAuto, methodLabel(entry.method));
                            if (cb.checked) {
                                activeMatchedTitles.push(entry.title + ' (' + methodLabel(entry.method) +
                                    ')');
                            }
                        } else {
                            setEbookAutoBadge(item, false, '');
                        }
                    } else {
                        if (cb.dataset.autoSynced === '1') {
                            cb.checked = false;
                            delete cb.dataset.autoSynced;
                        }
                        setEbookAutoBadge(item, false, '');
                    }
                });

                updateEbookCount();

                if (notify) {
                    if (selectedStocks.length === 0) {
                        setSyncBanner(null, '');
                    } else if (activeMatchedTitles.length > 0 && unmatchedNames.length === 0) {
                        setSyncBanner(
                            'ok',
                            'Tersinkron otomatis dari Daftar Buku: ' + activeMatchedTitles.join(', ') + '.'
                        );
                    } else if (activeMatchedTitles.length > 0 && unmatchedNames.length > 0) {
                        setSyncBanner(
                            'warn',
                            'Tersinkron: ' + activeMatchedTitles.join(', ') +
                            '. Belum ada e-book cocok untuk: ' + unmatchedNames.join(', ') +
                            ' — centang manual jika perlu.'
                        );
                    } else if (unmatchedNames.length > 0) {
                        setSyncBanner(
                            'warn',
                            'Belum ada e-book yang cocok otomatis (relasi/ISBN/judul) untuk: ' +
                            unmatchedNames.join(', ') +
                            '. Silakan centang e-book secara manual di bawah, atau hubungkan relasi e-book di Stok Buku.'
                        );
                    } else {
                        setSyncBanner(null, '');
                    }
                }

                return {
                    active: true,
                    matchedByStock,
                    unmatchedNames,
                };
            }

            function syncAccessCodePanels() {
                const mode = getSelectedMode();
                const scope = getSelectedScope();

                document.querySelectorAll('[data-mode-card]').forEach((card) => {
                    card.classList.toggle('is-active', card.dataset.modeCard === mode);
                });

                document.querySelectorAll('[data-scope-pill]').forEach((pill) => {
                    pill.classList.toggle('is-active', pill.dataset.scopePill === scope);
                });

                const isGen = mode === 'generate';
                const isExt = mode === 'existing';
                const isSkip = mode === 'skip';

                if (panelGenerate) panelGenerate.classList.toggle('d-none', !isGen);
                if (panelExisting) panelExisting.classList.toggle('d-none', !isExt);
                if (panelSkip) panelSkip.classList.toggle('d-none', !isSkip);

                setContainerDisabled(panelGenerate, !isGen);
                setContainerDisabled(panelExisting, !isExt);
                setContainerDisabled(panelSkip, !isSkip);

                if (isGen) {
                    const isBooks = scope === 'books';
                    if (scopeBooksWrap) scopeBooksWrap.classList.toggle('d-none', !isBooks);
                    if (scopeFolderWrap) scopeFolderWrap.classList.toggle('d-none', isBooks);
                    setContainerDisabled(scopeBooksWrap, !isBooks);
                    setContainerDisabled(scopeFolderWrap, isBooks);
                }

                if (submitBtnLabel) {
                    if (isGen) {
                        submitBtnLabel.textContent = isEditMode ?
                            'Simpan & Buat Kode E-book' :
                            'Simpan & Generate Kode';
                    } else if (isExt) {
                        submitBtnLabel.textContent = 'Simpan & Hubungkan Kode';
                    } else {
                        submitBtnLabel.textContent = 'Simpan Pengiriman';
                    }
                }

                updateEbookCount();
            }

            modeRadios.forEach((r) => {
                r.addEventListener('change', () => {
                    syncAccessCodePanels();
                    if (getSelectedMode() === 'generate' && getSelectedScope() === 'books') {
                        syncEbooksFromShipmentItems({
                            notify: true
                        });
                    }
                });
            });

            scopeRadios.forEach((r) => {
                r.addEventListener('change', () => {
                    syncAccessCodePanels();
                    if (getSelectedMode() === 'generate' && getSelectedScope() === 'books') {
                        syncEbooksFromShipmentItems({
                            notify: true
                        });
                    }
                });
            });

            ebookCheckboxes.forEach((cb) => {
                cb.addEventListener('change', () => {
                    const item = cb.closest('.shp-ebook-item');
                    const bookId = item ? String(item.dataset.bookId || '') : '';

                    if (!cb.checked) {
                        if (cb.dataset.autoSynced === '1') {
                            delete cb.dataset.autoSynced;
                            if (bookId) manualUncheckedBookIds.add(bookId);
                        }
                        if (item) setEbookAutoBadge(item, false, '');
                    } else if (bookId) {
                        manualUncheckedBookIds.delete(bookId);
                    }

                    updateEbookCount();
                });
            });

            const folderSelectEl = document.getElementById('access_folder_id');
            if (folderSelectEl) folderSelectEl.addEventListener('change', updateEbookCount);

            if (ebookSearchInput) {
                ebookSearchInput.addEventListener('input', () => {
                    const q = ebookSearchInput.value.trim().toLowerCase();
                    ebookItems.forEach((item) => {
                        const haystack = item.dataset.search || '';
                        item.classList.toggle('d-none', q !== '' && !haystack.includes(q));
                    });
                });
            }

            if (form) {
                form.addEventListener('submit', (e) => {
                    const mode = getSelectedMode();
                    if (mode === 'generate' && getSelectedScope() === 'books') {
                        const checkedCount = ebookCheckboxes.filter((cb) => cb.checked).length;
                        if (checkedCount === 0) {
                            e.preventDefault();
                            alert(
                                'Pilih minimal 1 e-book untuk dibuatkan kode akses, atau ganti ke opsi "Pilih Folder E-book".');
                            if (ebookSearchInput) ebookSearchInput.focus();
                            return;
                        }
                    }

                    if (mode === 'existing' && !document.getElementById('existing_access_code_id')) {
                        e.preventDefault();
                        alert('Belum ada kode akses siap pakai. Pilih "Generate Kode Baru Otomatis".');
                    }
                });
            }

            // Autofill Profil Peserta
            function setAutofillNote(message, className) {
                if (!autofillNote) return;
                autofillNote.className = 'form-text ' + (className || 'text-muted');
                autofillNote.textContent = message;
            }

            function applyStudentAutofill(clearWhenEmpty) {
                if (!studentSelect) return;
                const sid = String(studentSelect.value || '');
                if (!sid) {
                    if (clearWhenEmpty) {
                        if (branchSelect) branchSelect.value = '';
                        if (phoneInput) phoneInput.value = '';
                        if (addressInput) addressInput.value = '';
                    }
                    setAutofillNote('Pilih murid untuk menarik data cabang, no. HP & alamat otomatis.',
                        'text-muted');
                    return;
                }

                const info = studentAutofill[sid];
                if (!info || info.source === 'none') {
                    if (clearWhenEmpty) {
                        if (branchSelect) branchSelect.value = '';
                        if (phoneInput) phoneInput.value = '';
                        if (addressInput) addressInput.value = '';
                    }
                    setAutofillNote('Belum ada data Profil / Marketing untuk peserta ini. Silakan isi manual.',
                        'text-muted');
                    return;
                }

                if (branchSelect && (clearWhenEmpty || info.branch)) {
                    branchSelect.value = info.branch || '';
                }
                if (phoneInput && (clearWhenEmpty || info.phone)) {
                    phoneInput.value = info.phone || '';
                }
                if (addressInput && (clearWhenEmpty || info.address)) {
                    addressInput.value = info.address || '';
                }

                const sourceLabel = info.source === 'marketing' ?
                    'Profil / Data Marketing peserta' :
                    'riwayat pengiriman terakhir peserta';

                if (!info.branch && !info.phone && !info.address) {
                    setAutofillNote('Data ' + sourceLabel +
                        ' ditemukan tetapi cabang, no. HP & alamat masih kosong.', 'text-muted');
                } else {
                    let note = 'Data cabang, no. HP & alamat diisi otomatis dari ' + sourceLabel + '.';
                    if (info.raw_branch && !info.branch) {
                        note += ' (Cabang lama "' + info.raw_branch + '" belum sesuai opsi dropdown.)';
                    }
                    setAutofillNote(note, 'text-success');
                }
            }

            if (studentSelect) {
                studentSelect.addEventListener('change', () => {
                    if (!isEditMode) {
                        applyStudentAutofill(true);
                    }
                });
            }

            if (autofillBtn) {
                autofillBtn.addEventListener('click', () => {
                    if (!studentSelect || !studentSelect.value) {
                        setAutofillNote('Pilih murid penerima terlebih dahulu sebelum menarik data.',
                            'text-danger');
                        return;
                    }
                    applyStudentAutofill(false);
                });
            }

            if (!wrap || !addBtn) {
                syncAccessCodePanels();
                return;
            }

            let rowCounter = 0;

            function effectiveAvailable(stockId) {
                const s = stockById.get(String(stockId));
                if (!s) return 0;
                const alreadyHeld = parseInt(allocatedMap[String(stockId)] || 0, 10) || 0;
                return s.ending_stock + alreadyHeld;
            }

            function showScanFeedback(className, message) {
                if (!scanFeedback) return;
                scanFeedback.className = 'small mb-3 ' + className;
                scanFeedback.textContent = message;
            }

            function updateRowHint(rowEl) {
                const select = rowEl.querySelector('.item-stock-select');
                const qtyInput = rowEl.querySelector('.item-qty-input');
                const hint = rowEl.querySelector('.shp-item-hint');
                if (!select || !qtyInput || !hint) return;

                const stockId = select.value;
                if (!stockId) {
                    hint.className = 'shp-item-hint text-muted';
                    hint.textContent = 'Pilih buku untuk melihat sisa stok tersedia.';
                    return;
                }

                const avail = effectiveAvailable(stockId);
                const qty = parseInt(qtyInput.value, 10) || 0;
                const willDeduct = statusSelect && statusSelect.value !== 'pending';

                if (willDeduct && qty > avail) {
                    hint.className = 'shp-item-hint text-danger fw-semibold';
                    hint.textContent = 'Stok tidak cukup! Tersedia: ' + avail + ' unit (diminta: ' + qty +
                        ' unit).';
                } else {
                    hint.className = 'shp-item-hint text-muted';
                    hint.textContent = 'Stok tersedia untuk pengiriman ini: ' + avail + ' unit.';
                }
            }

            function refreshAllHints() {
                wrap.querySelectorAll('.shp-item-row').forEach(updateRowHint);
            }

            function createItemRow(selectedId, qtyValue) {
                const idx = rowCounter++;
                const row = document.createElement('div');
                row.className = 'shp-item-row';

                const left = document.createElement('div');
                const select = document.createElement('select');
                select.className = 'form-select item-stock-select';
                select.name = 'items[' + idx + '][cpp_book_stock_id]';
                select.required = true;

                const placeholderOpt = document.createElement('option');
                placeholderOpt.value = '';
                placeholderOpt.textContent = '-- Pilih Buku dari Stok --';
                select.appendChild(placeholderOpt);

                stocks.forEach((s) => {
                    const opt = document.createElement('option');
                    opt.value = String(s.id);
                    const avail = effectiveAvailable(s.id);
                    const meta = [s.isbn || 'Tanpa ISBN', s.type || ''].filter(Boolean).join(' · ');
                    opt.textContent = s.book_name + ' (' + meta + ') — Sisa: ' + avail + ' unit';
                    if (String(selectedId) === String(s.id)) opt.selected = true;
                    select.appendChild(opt);
                });

                const hint = document.createElement('div');
                hint.className = 'shp-item-hint text-muted';

                left.appendChild(select);
                left.appendChild(hint);

                const qtyWrap = document.createElement('div');
                const qtyInput = document.createElement('input');
                qtyInput.type = 'number';
                qtyInput.className = 'form-control item-qty-input';
                qtyInput.name = 'items[' + idx + '][qty]';
                qtyInput.min = '1';
                qtyInput.max = '100000';
                qtyInput.step = '1';
                qtyInput.required = true;
                qtyInput.value = String(Math.max(1, parseInt(qtyValue || 1, 10) || 1));
                qtyInput.placeholder = 'Qty';
                qtyInput.setAttribute('aria-label', 'Jumlah buku');
                qtyWrap.appendChild(qtyInput);

                const actionWrap = document.createElement('div');
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'btn btn-outline-danger';
                removeBtn.title = 'Hapus baris';
                removeBtn.innerHTML = '<i class="bi bi-trash"></i>';
                removeBtn.addEventListener('click', () => {
                    if (wrap.querySelectorAll('.shp-item-row').length <= 1) {
                        select.value = '';
                        qtyInput.value = '1';
                        updateRowHint(row);
                    } else {
                        row.remove();
                    }
                    syncEbooksFromShipmentItems({
                        notify: true
                    });
                });
                actionWrap.appendChild(removeBtn);

                select.addEventListener('change', () => {
                    updateRowHint(row);
                    syncEbooksFromShipmentItems({
                        clearOverridesForStockId: select.value || null,
                        notify: true,
                    });
                });
                qtyInput.addEventListener('input', () => updateRowHint(row));

                row.appendChild(left);
                row.appendChild(qtyWrap);
                row.appendChild(actionWrap);
                wrap.appendChild(row);
                updateRowHint(row);

                return row;
            }

            function addScannedBook() {
                if (!scanInput) return;
                const code = normalizeIsbn(scanInput.value);
                if (!code) {
                    scanInput.focus();
                    return;
                }

                const matched = stocks.find((s) => normalizeIsbn(s.isbn) === code);
                if (!matched) {
                    showScanFeedback('text-danger fw-semibold', 'ISBN ' + code +
                        ' tidak ditemukan di Daftar Stok Buku.');
                    scanInput.select();
                    return;
                }

                const rows = Array.from(wrap.querySelectorAll('.shp-item-row'));
                const existingRow = rows.find(
                    (r) => r.querySelector('.item-stock-select')?.value === String(matched.id)
                );

                let msg = '';
                if (existingRow) {
                    const qtyInput = existingRow.querySelector('.item-qty-input');
                    qtyInput.value = String((parseInt(qtyInput.value, 10) || 0) + 1);
                    updateRowHint(existingRow);
                    msg = 'Qty "' + matched.book_name + '" ditambah menjadi ' + qtyInput.value + '.';
                } else {
                    const emptyRow = rows.find((r) => !r.querySelector('.item-stock-select')?.value);
                    if (emptyRow) {
                        emptyRow.querySelector('.item-stock-select').value = String(matched.id);
                        emptyRow.querySelector('.item-qty-input').value = '1';
                        updateRowHint(emptyRow);
                    } else {
                        createItemRow(matched.id, 1);
                    }
                    msg = 'Buku "' + matched.book_name + '" ditambahkan ke paket.';
                }

                const syncRes = syncEbooksFromShipmentItems({
                    clearOverridesForStockId: matched.id,
                    notify: true,
                });

                let feedbackClass = 'text-success fw-semibold';
                if (syncRes.active) {
                    const matchedInfo = syncRes.matchedByStock.get(String(matched.id));
                    if (matchedInfo) {
                        msg += ' E-book "' + matchedInfo.titles.join(', ') +
                            '" otomatis dipilih (cocok ' + methodLabel(matchedInfo.method) + ').';
                    } else {
                        msg += ' Belum ada e-book dengan relasi/ISBN/judul yang cocok — centang manual di bawah.';
                        feedbackClass = 'text-warning-emphasis fw-semibold';
                    }
                }

                showScanFeedback(feedbackClass, msg);
                scanInput.value = '';
                scanInput.focus();
            }

            initialItems.forEach((it) => createItemRow(it.cpp_book_stock_id || '', it.qty || 1));

            syncAccessCodePanels();
            if (
                !hasOldBookIds &&
                getSelectedMode() === 'generate' &&
                getSelectedScope() === 'books' &&
                getCurrentSelectedStocks().length > 0
            ) {
                syncEbooksFromShipmentItems({
                    notify: true
                });
            }

            addBtn.addEventListener('click', () => createItemRow('', 1));
            if (statusSelect) statusSelect.addEventListener('change', refreshAllHints);

            if (scanInput && scanBtn) {
                scanInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        addScannedBook();
                    }
                });
                scanBtn.addEventListener('click', addScannedBook);
            }
        });
    </script>
@endpush
