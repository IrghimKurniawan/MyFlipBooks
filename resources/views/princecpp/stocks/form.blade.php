@extends('layouts.lms')

@section('title', $stock->exists ? 'Edit Stok Buku' : 'Tambah Stok Buku')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
@endpush

@section('content')

    @php
        $matchedMaster = $matchedMaster ?? null;
        $baseOpening = $stock->exists ? (int) $stock->opening_stock : 0;

        $ebooks = collect($ebooks ?? []);
        $selectedBookId = (string) old('book_id', $stock->book_id ?? '');
        $groupedEbooks = $ebooks->groupBy(fn($eb) => (string) ($eb->folder_name ?? 'Tanpa Folder'));
        $selectedEbook =
            $selectedBookId !== '' ? $ebooks->first(fn($eb) => (string) $eb->id === $selectedBookId) : null;

        $ebookPayload = $ebooks
            ->map(
                fn($eb) => [
                    'id' => (string) $eb->id,
                    'title' => (string) $eb->title,
                    'folder_name' => (string) ($eb->folder_name ?? 'Tanpa Folder'),
                    'isbn' => ($eb->isbn ?? '') !== '' ? (string) $eb->isbn : '',
                ],
            )
            ->values()
            ->all();
    @endphp

    <div class="cpp-module">

        <div class="cpp-page-heading">
            <div>
                <h1>{{ $stock->exists ? 'Edit Stok Buku' : 'Tambah Stok Buku' }}</h1>
                <p>Scan barcode ISBN untuk menarik data otomatis dari Master ISBN, atau isi manual.</p>
            </div>

            <a href="{{ route('princecpp.stocks.index', [], false) }}" class="btn btn-outline-secondary">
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

        <form id="cpp-stock-form" class="cpp-surface cpp-form" method="POST"
            data-lookup-url="{{ route('princecpp.isbns.lookup', [], false) }}"
            data-is-edit="{{ $stock->exists ? '1' : '0' }}" data-base-opening="{{ $baseOpening }}"
            action="{{ $stock->exists
                ? route('princecpp.stocks.update', $stock, false)
                : route('princecpp.stocks.store', [], false) }}">

            @csrf
            @if ($stock->exists)
                @method('PUT')
            @endif

            <h2>Informasi Buku</h2>

            <div class="cpp-form-grid">

                <div style="grid-column: 1 / -1;">
                    <label class="form-label" for="isbn">
                        ISBN / Barcode
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                        <input type="text" class="form-control" id="isbn" name="isbn"
                            value="{{ old('isbn', $stock->isbn) }}" maxlength="50"
                            placeholder="Scan barcode atau ketik ISBN lalu tekan Enter / klik Tarik Data..."
                            autocomplete="off" @if (!$stock->exists && !old('book_name', $stock->book_name)) autofocus @endif>
                        <button type="button" class="btn btn-outline-primary" id="btn-lookup-isbn">
                            <i class="bi bi-search"></i> Tarik Data ISBN
                        </button>
                    </div>

                    <div id="cpp-isbn-status" class="small mt-2">
                        @if ($matchedMaster)
                            <span class="text-success fw-semibold">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Terhubung ke Master ISBN: {{ $matchedMaster->book_name }} ({{ $matchedMaster->isbn }})
                            </span>
                        @elseif (old('isbn', $stock->isbn))
                            <span class="text-warning fw-semibold">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                ISBN belum terdaftar di Master ISBN.
                            </span>
                        @else
                            <span class="text-muted">Opsional untuk buku tanpa ISBN. Scanner otomatis menekan Enter dan
                                menarik data buku.</span>
                        @endif
                    </div>

                    <div id="cpp-save-master-wrap" class="mt-2" @if ($matchedMaster) hidden @endif>
                        <input type="hidden" name="save_to_master" value="0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="save_to_master" name="save_to_master"
                                value="1" @checked((string) old('save_to_master', '1') === '1')>
                            <label class="form-check-label small" for="save_to_master">
                                Sekalian simpan ke <strong>Master ISBN</strong> (jika ISBN belum terdaftar)
                            </label>
                        </div>
                    </div>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label" for="book_name">
                        Nama Buku *
                    </label>
                    <input type="text" class="form-control" id="book_name" name="book_name"
                        value="{{ old('book_name', $stock->book_name) }}" maxlength="255" required>
                </div>

                <div>
                    <label class="form-label" for="type">
                        Bahasa
                    </label>

                    @php
                        $languages = config('folder.languages', []);
                        $selectedType = old('type', $stock->type);
                    @endphp

                    <select class="form-select" id="type" name="type">

                        <option value="">Pilih Bahasa</option>

                        {{-- Pertahankan data lama jika tidak ada di config --}}
                        @if ($selectedType && !in_array($selectedType, $languages))
                            <option value="{{ $selectedType }}" selected>
                                {{ $selectedType }}
                            </option>
                        @endif

                        @foreach ($languages as $code => $language)
                            <option value="{{ $language }}" @selected($selectedType === $language)>

                                {{ $language }}

                            </option>
                        @endforeach

                    </select>
                </div>

                <div>
                    <label class="form-label" for="vendor">
                        Vendor
                    </label>
                    <input type="text" class="form-control" id="vendor" name="vendor"
                        value="{{ old('vendor', $stock->vendor) }}" maxlength="255">
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label" for="book_id">
                        Pasangan E-book <span class="text-muted fw-normal">(Opsional)</span>
                    </label>

                    @if ($ebooks->isNotEmpty())
                        <input type="search" class="form-control form-control-sm mb-2" id="ebook_search"
                            placeholder="Filter daftar e-book berdasarkan judul, folder, atau ISBN..." autocomplete="off">
                    @endif

                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-journal-bookmark"></i></span>
                        <select class="form-select @error('book_id') is-invalid @enderror" id="book_id" name="book_id">
                            <option value="">— Tidak ditautkan (buku fisik saja / belum ada e-book) —</option>
                            @foreach ($groupedEbooks as $folderName => $folderBooks)
                                <optgroup label="{{ $folderName }}">
                                    @foreach ($folderBooks as $eb)
                                        <option value="{{ $eb->id }}" @selected($selectedBookId === (string) $eb->id)>
                                            {{ $eb->title }}@if (!empty($eb->isbn))
                                                — ISBN: {{ $eb->isbn }}
                                            @endif
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-outline-secondary" id="btn-clear-ebook"
                            @disabled($selectedBookId === '') title="Lepas tautan e-book">
                            <i class="bi bi-x-lg"></i> Lepas
                        </button>
                    </div>

                    @error('book_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror

                    <div id="cpp-ebook-status" class="small mt-2">
                        @if ($selectedEbook)
                            <span class="text-success fw-semibold">
                                <i class="bi bi-link-45deg me-1"></i>
                                Tertaut ke e-book: {{ $selectedEbook->title }}
                                (Folder: {{ $selectedEbook->folder_name ?? 'Tanpa Folder' }}@if (!empty($selectedEbook->isbn))
                                    · ISBN: {{ $selectedEbook->isbn }}
                                @endif)
                            </span>
                        @elseif ($ebooks->isEmpty())
                            <span class="text-muted">Belum ada data e-book di tabel books.</span>
                        @else
                            <span class="text-muted">Tautkan jika judul fisik berbeda dengan judul e-book (mis. "new
                                4" ↔ "CMHK 4 SK") agar otomatis tercentang saat membuat Pengiriman.</span>
                        @endif
                    </div>
                </div>

            </div>

            <hr>

            <h2>Persediaan dan Harga</h2>

            <div class="cpp-form-grid cpp-form-stock-grid">

                <div>
                    <label class="form-label" for="stock_in">
                        Masuk *
                    </label>
                    <input type="number" class="form-control" id="stock_in" name="stock_in" min="0"
                        max="2147483647" step="1" value="{{ old('stock_in', $stock->stock_in ?? 0) }}" required>
                </div>

                <div>
                    <label class="form-label" for="stock_out">
                        Keluar *
                    </label>
                    <input type="number" class="form-control" id="stock_out" name="stock_out" min="0"
                        max="2147483647" step="1" value="{{ old('stock_out', $stock->stock_out ?? 0) }}" required>
                </div>

                <div>
                    <label class="form-label" for="selling_price">
                        Harga Jual (Rp) *
                    </label>
                    <input type="number" class="form-control" id="selling_price" name="selling_price" min="0"
                        max="9999999999999.99" step="0.01"
                        value="{{ old('selling_price', $stock->selling_price ?? 0) }}" required>
                </div>

            </div>

            <div class="cpp-calculation" aria-live="polite">
                <div>
                    <span>Stok Akhir</span>
                    <strong id="cpp-ending-preview">—</strong>
                </div>
                <div>
                    <span>Total Harga Jual</span>
                    <strong id="cpp-total-preview">—</strong>
                </div>
            </div>

            <p class="cpp-negative-warning text-danger small mt-2 mb-0" id="cpp-negative-warning" hidden>
                Stok akhir tidak boleh negatif.
            </p>

            <p class="text-muted small mt-2 mb-0">
                Hasil akhir dihitung kembali oleh database saat disimpan.
            </p>

            <div class="cpp-form-actions">
                <a class="btn btn-outline-secondary" href="{{ route('princecpp.stocks.index', [], false) }}">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary" id="cpp-stock-submit">
                    <i class="bi bi-check-lg"></i> Simpan
                </button>
            </div>

        </form>

    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('cpp-stock-form');
            const isbnInput = document.getElementById('isbn');
            const lookupBtn = document.getElementById('btn-lookup-isbn');
            const statusEl = document.getElementById('cpp-isbn-status');
            const saveMasterWrap = document.getElementById('cpp-save-master-wrap');
            const saveMasterCheckbox = document.getElementById('save_to_master');

            const ebookOptions = @json($ebookPayload);
            const ebookSearch = document.getElementById('ebook_search');
            const bookSelect = document.getElementById('book_id');
            const clearBookBtn = document.getElementById('btn-clear-ebook');
            const ebookStatusEl = document.getElementById('cpp-ebook-status');

            const inInput = document.getElementById('stock_in');
            const outInput = document.getElementById('stock_out');
            const priceInput = document.getElementById('selling_price');
            const endingPreview = document.getElementById('cpp-ending-preview');
            const totalPreview = document.getElementById('cpp-total-preview');
            const negativeWarning = document.getElementById('cpp-negative-warning');

            if (!form) return;

            // 1. Live preview Stok Akhir & Total Harga Jual
            const baseOpening = parseInt(form.dataset.baseOpening || '0', 10) || 0;
            const intFmt = new Intl.NumberFormat('id-ID');
            const moneyFmt = new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });

            function recalcPreview() {
                const stockIn = parseInt(inInput?.value || '0', 10) || 0;
                const stockOut = parseInt(outInput?.value || '0', 10) || 0;
                const price = parseFloat(priceInput?.value || '0') || 0;

                const ending = baseOpening + stockIn - stockOut;
                const total = ending * price;

                if (endingPreview) endingPreview.textContent = intFmt.format(ending);
                if (totalPreview) totalPreview.textContent = 'Rp ' + moneyFmt.format(total);
                if (negativeWarning) negativeWarning.hidden = ending >= 0;
            }

            [inInput, outInput, priceInput].forEach((el) => {
                if (el) el.addEventListener('input', recalcPreview);
            });
            recalcPreview();

            // 2. Pasangan E-book: filter cepat, status tautan, dan tombol lepas
            const ebookMap = new Map(ebookOptions.map((item) => [String(item.id), item]));
            let selectedBookId = bookSelect ? String(bookSelect.value || '') : '';

            function normalizeCode(value) {
                return String(value || '').replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
            }

            function formatEbookLabel(item) {
                return item.isbn ? `${item.title} — ISBN: ${item.isbn}` : item.title;
            }

            function updateEbookStatus(autoMatch = false) {
                if (clearBookBtn) clearBookBtn.disabled = selectedBookId === '';
                if (!ebookStatusEl) return;

                ebookStatusEl.textContent = '';

                const found = selectedBookId !== '' ? ebookMap.get(selectedBookId) : null;
                if (found) {
                    const span = document.createElement('span');
                    span.className = 'text-success fw-semibold';

                    const icon = document.createElement('i');
                    icon.className = 'bi bi-link-45deg me-1';
                    span.appendChild(icon);

                    const prefix = autoMatch ?
                        'Otomatis ditautkan berdasarkan ISBN: ' :
                        'Tertaut ke e-book: ';
                    const extra = found.isbn ?
                        ` (Folder: ${found.folder_name} · ISBN: ${found.isbn})` :
                        ` (Folder: ${found.folder_name})`;
                    span.appendChild(document.createTextNode(prefix + found.title + extra));
                    ebookStatusEl.appendChild(span);
                    return;
                }

                const span = document.createElement('span');
                span.className = 'text-muted';
                span.textContent = ebookOptions.length === 0 ?
                    'Belum ada data e-book di tabel books.' :
                    'Tautkan jika judul fisik berbeda dengan judul e-book (mis. "new 4" ↔ "CMHK 4 SK") agar otomatis tercentang saat membuat Pengiriman.';
                ebookStatusEl.appendChild(span);
            }

            function renderEbookOptions(keyword) {
                if (!bookSelect) return;

                const q = String(keyword || '').trim().toLowerCase();
                const filtered = q === '' ?
                    ebookOptions :
                    ebookOptions.filter((item) =>
                        item.title.toLowerCase().includes(q) ||
                        item.folder_name.toLowerCase().includes(q) ||
                        item.isbn.toLowerCase().includes(q)
                    );

                const hasSelectedInFiltered = selectedBookId === '' ||
                    filtered.some((item) => String(item.id) === selectedBookId);

                bookSelect.textContent = '';

                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = '— Tidak ditautkan (buku fisik saja / belum ada e-book) —';
                bookSelect.appendChild(emptyOpt);

                if (selectedBookId !== '' && !hasSelectedInFiltered) {
                    const pinnedItem = ebookMap.get(selectedBookId);
                    if (pinnedItem) {
                        const pinnedGroup = document.createElement('optgroup');
                        pinnedGroup.label = 'Terpilih saat ini';
                        const pinnedOpt = document.createElement('option');
                        pinnedOpt.value = pinnedItem.id;
                        pinnedOpt.textContent = formatEbookLabel(pinnedItem);
                        pinnedGroup.appendChild(pinnedOpt);
                        bookSelect.appendChild(pinnedGroup);
                    }
                }

                if (filtered.length === 0) {
                    const noMatchOpt = document.createElement('option');
                    noMatchOpt.value = '';
                    noMatchOpt.disabled = true;
                    noMatchOpt.textContent = 'Tidak ada e-book yang cocok dengan pencarian';
                    bookSelect.appendChild(noMatchOpt);
                } else {
                    const groups = new Map();
                    filtered.forEach((item) => {
                        if (!groups.has(item.folder_name)) {
                            groups.set(item.folder_name, []);
                        }
                        groups.get(item.folder_name).push(item);
                    });

                    groups.forEach((items, folderName) => {
                        const optgroup = document.createElement('optgroup');
                        optgroup.label = folderName;
                        items.forEach((item) => {
                            const opt = document.createElement('option');
                            opt.value = item.id;
                            opt.textContent = formatEbookLabel(item);
                            optgroup.appendChild(opt);
                        });
                        bookSelect.appendChild(optgroup);
                    });
                }

                bookSelect.value = selectedBookId;
            }

            function tryAutoLinkByIsbn(isbnValue) {
                if (!bookSelect || selectedBookId !== '' || ebookOptions.length === 0) return;

                const normTarget = normalizeCode(isbnValue);
                if (!normTarget) return;

                const matches = ebookOptions.filter((item) => item.isbn && normalizeCode(item.isbn) === normTarget);
                if (matches.length !== 1) return;

                selectedBookId = String(matches[0].id);
                if (ebookSearch) ebookSearch.value = '';
                renderEbookOptions('');
                updateEbookStatus(true);
            }

            if (bookSelect) {
                bookSelect.addEventListener('change', () => {
                    selectedBookId = String(bookSelect.value || '');
                    updateEbookStatus(false);
                });
            }

            if (ebookSearch) {
                ebookSearch.addEventListener('input', () => {
                    renderEbookOptions(ebookSearch.value);
                });
                ebookSearch.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                    }
                });
            }

            if (clearBookBtn && bookSelect) {
                clearBookBtn.addEventListener('click', () => {
                    selectedBookId = '';
                    bookSelect.value = '';
                    renderEbookOptions(ebookSearch ? ebookSearch.value : '');
                    updateEbookStatus(false);
                });
            }

            // 3. Lookup Barcode / ISBN
            if (!isbnInput || !lookupBtn || !statusEl) return;

            const isEdit = form.dataset.isEdit === '1';

            function setStatus(colorClass, iconClass, text, linkHref, linkLabel) {
                statusEl.textContent = '';
                const span = document.createElement('span');
                span.className = colorClass + ' fw-semibold';

                const icon = document.createElement('i');
                icon.className = 'bi ' + iconClass + ' me-1';
                span.appendChild(icon);
                span.appendChild(document.createTextNode(text));
                statusEl.appendChild(span);

                if (linkHref && linkLabel) {
                    statusEl.appendChild(document.createTextNode(' '));
                    const a = document.createElement('a');
                    a.href = linkHref;
                    a.className = 'ms-1 fw-semibold';
                    a.textContent = linkLabel;
                    statusEl.appendChild(a);
                }
            }

            function fillField(id, value) {
                const el = document.getElementById(id);
                if (!el || value === undefined || value === null) return;
                el.value = value;
                el.dispatchEvent(new Event('input', {
                    bubbles: true
                }));
            }

            async function lookupIsbn() {
                const raw = isbnInput.value.trim();
                if (!raw) {
                    if (saveMasterWrap) saveMasterWrap.hidden = false;
                    setStatus('text-muted', 'bi-info-circle',
                        'ISBN kosong. Isi atau scan jika buku memiliki ISBN.');
                    return;
                }

                lookupBtn.disabled = true;
                setStatus('text-muted', 'bi-hourglass-split', 'Mencari data ISBN...');

                try {
                    const url = form.dataset.lookupUrl + '?isbn=' + encodeURIComponent(raw);
                    const res = await fetch(url, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json().catch(() => ({}));

                    if (!res.ok || !data.ok) {
                        setStatus('text-danger', 'bi-exclamation-circle-fill', data.message ||
                            'Gagal mengecek ISBN.');
                        return;
                    }

                    isbnInput.value = data.isbn;
                    tryAutoLinkByIsbn(data.isbn);

                    if (data.found_master && data.master) {
                        const m = data.master;
                        fillField('book_name', m.book_name);
                        fillField('type', m.type);
                        fillField('vendor', m.vendor);
                        fillField('selling_price', m.selling_price);

                        if (saveMasterWrap) saveMasterWrap.hidden = true;

                        if (data.found_stock && data.stock && !isEdit) {
                            setStatus(
                                'text-warning',
                                'bi-exclamation-triangle-fill',
                                'Data ditarik dari Master ISBN, tapi buku ini sudah ada di Stok (Stok Akhir: ' +
                                data.stock.ending_stock + ').',
                                data.stock.edit_url,
                                'Buka Stok yang Sudah Ada'
                            );
                        } else {
                            setStatus(
                                'text-success',
                                'bi-check-circle-fill',
                                'Data ditarik dari Master ISBN: ' + m.book_name + ' (' + m.isbn + ').'
                            );
                        }
                    } else {
                        if (saveMasterWrap) saveMasterWrap.hidden = false;
                        if (saveMasterCheckbox) saveMasterCheckbox.checked = true;

                        setStatus(
                            'text-warning',
                            'bi-info-circle-fill',
                            'ISBN ' + data.isbn +
                            ' belum ada di Master ISBN. Lengkapi data di bawah — centang aktif agar otomatis ikut tersimpan ke Master ISBN.'
                        );

                        const nameEl = document.getElementById('book_name');
                        if (nameEl && !nameEl.value.trim()) nameEl.focus();
                    }
                } catch (err) {
                    setStatus('text-danger', 'bi-wifi-off', 'Koneksi gagal saat mengecek ISBN.');
                } finally {
                    lookupBtn.disabled = false;
                }
            }

            isbnInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    lookupIsbn();
                }
            });

            lookupBtn.addEventListener('click', lookupIsbn);
        });
    </script>
@endpush
