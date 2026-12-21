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

        @media (max-width: 640px) {
            .shp-item-row {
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
        $selectedCourier = (string) old('courier', $shipment->courier);
        $selectedBranch = (string) old('branch', $shipment->branch);
    @endphp

    <div class="cpp-module">

        <div class="cpp-page-heading">
            <div>
                <h1>{{ $shipment->exists ? 'Edit Pengiriman — ' . $shipment->shipment_code : 'Tambah Pengiriman Buku' }}
                </h1>
                <p>Pilih murid penerima, cabang, buku yang dikirim, dan status. Status <strong>Packing</strong> ke atas
                    otomatis memotong <strong>Stok Keluar</strong>.</p>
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
            action="{{ $shipment->exists
                ? route('princecpp.shipments.update', $shipment, false)
                : route('princecpp.shipments.store', [], false) }}">

            @csrf
            @if ($shipment->exists)
                @method('PUT')
            @endif

            <h2>Penerima & Status</h2>

            <div class="cpp-form-grid">
                <div>
                    <label class="form-label" for="student_id">Murid Penerima *</label>
                    <select class="form-select" id="student_id" name="student_id" required>
                        <option value="">-- Pilih Murid --</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected((string) old('student_id', $shipment->student_id) === (string) $student->id)>
                                {{ $student->name }}
                                ({{ $student->email }}){{ $student->language ? ' — ' . $student->language : '' }}{{ method_exists($student, 'trashed') && $student->trashed() ? ' [Nonaktif]' : '' }}
                            </option>
                        @endforeach
                    </select>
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
                    <div class="text-muted small">Scan barcode ISBN untuk langsung menambahkan buku ke daftar pengiriman.
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-item">
                    <i class="bi bi-plus-lg"></i> Tambah Baris Buku
                </button>
            </div>

            {{-- SCAN BARCODE ISBN CEPAT KE PAKET --}}
            <div class="input-group mb-3">
                <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                <input type="text" class="form-control" id="scan-book-isbn"
                    placeholder="Scan barcode / ISBN buku lalu Enter untuk menambah otomatis..." autocomplete="off">
                <button type="button" class="btn btn-outline-secondary" id="btn-scan-add">Tambahkan</button>
            </div>
            <div id="scan-add-feedback" class="small mb-3 d-none"></div>

            <div id="shipment-items-wrap" class="d-flex flex-column gap-2 mb-3"></div>

            <div class="mb-2">
                <label class="form-label" for="notes">Catatan</label>
                <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="1000"
                    placeholder="Catatan tambahan (opsional)...">{{ old('notes', $shipment->notes) }}</textarea>
            </div>

            <div class="cpp-form-actions">
                <a class="btn btn-outline-secondary" href="{{ route('princecpp.shipments.index', [], false) }}">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> Simpan Pengiriman
                </button>
            </div>

        </form>

    </div>

@endsection

@push('scripts')
    @php
        $stocksPayload = $stocks
            ->map(
                fn($s) => [
                    'id' => (int) $s->id,
                    'isbn' => (string) ($s->isbn ?? ''),
                    'book_name' => (string) $s->book_name,
                    'type' => (string) ($s->type ?? ''),
                    'ending_stock' => (int) $s->ending_stock,
                ],
            )
            ->values();
    @endphp
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const stocks = @json($stocksPayload);
            const allocatedMap = @json($allocatedByStock);
            const initialItems = @json($initialItems);

            const wrap = document.getElementById('shipment-items-wrap');
            const addBtn = document.getElementById('btn-add-item');
            const scanInput = document.getElementById('scan-book-isbn');
            const scanBtn = document.getElementById('btn-scan-add');
            const scanFeedback = document.getElementById('scan-add-feedback');
            const statusSelect = document.getElementById('status');

            if (!wrap || !addBtn) return;

            const stockById = new Map(stocks.map((s) => [String(s.id), s]));
            let rowCounter = 0;

            function normalizeIsbn(val) {
                return String(val || '').trim().replace(/[\s\-]+/g, '').toUpperCase();
            }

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
                        return;
                    }
                    row.remove();
                });
                actionWrap.appendChild(removeBtn);

                select.addEventListener('change', () => updateRowHint(row));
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
                const existingRow = rows.find((r) => r.querySelector('.item-stock-select')?.value === String(matched
                    .id));

                if (existingRow) {
                    const qtyInput = existingRow.querySelector('.item-qty-input');
                    qtyInput.value = String((parseInt(qtyInput.value, 10) || 0) + 1);
                    updateRowHint(existingRow);
                    showScanFeedback('text-success fw-semibold', 'Qty "' + matched.book_name +
                        '" ditambah menjadi ' + qtyInput.value + '.');
                } else {
                    const emptyRow = rows.find((r) => !r.querySelector('.item-stock-select')?.value);
                    if (emptyRow) {
                        emptyRow.querySelector('.item-stock-select').value = String(matched.id);
                        emptyRow.querySelector('.item-qty-input').value = '1';
                        updateRowHint(emptyRow);
                    } else {
                        createItemRow(matched.id, 1);
                    }
                    showScanFeedback('text-success fw-semibold', 'Buku "' + matched.book_name +
                        '" ditambahkan ke paket.');
                }

                scanInput.value = '';
                scanInput.focus();
            }

            initialItems.forEach((it) => createItemRow(it.cpp_book_stock_id || '', it.qty || 1));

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
