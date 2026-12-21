@extends('layouts.lms')
@section('title', 'Kode Akses Buku')

@push('styles')
    <style>
        .bac-stat-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 20px;
        }

        .bac-code-pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: #1e3a8a;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 4px 10px;
            display: inline-block;
        }

        .bac-book-checklist {
            max-height: 240px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px;
            background: #f8fafc;
        }

        .bac-book-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 10px;
            border-radius: 8px;
            background: #ffffff;
            border: 1px solid #f1f5f9;
            margin-bottom: 6px;
            cursor: pointer;
        }

        .bac-book-item:last-child {
            margin-bottom: 0;
        }

        .bac-book-item:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
        }

        .bac-generated-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 14px;
            padding: 16px 20px;
        }

        .bac-table thead th {
            font-size: 0.78rem;
            font-weight: 600;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
            padding: 11px 14px;
        }

        .bac-table tbody td {
            padding: 12px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }
    </style>
@endpush

@section('content')
    @php
        $generated = session('generated_codes');
        $todayWib = \Illuminate\Support\Carbon::today('Asia/Jakarta')->toDateString();
    @endphp

    <div class="py-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h4 class="fw-bold text-dark mb-1">Kode Akses Buku</h4>
                <p class="text-muted small mb-0">
                    Generate kode unik untuk dikirim ke murid agar mereka otomatis mendapat akses buku tanpa assign manual
                    satu per satu.
                </p>
            </div>
            <button type="button" class="btn btn-primary rounded-3 px-3 fw-semibold" data-bs-toggle="modal"
                data-bs-target="#generateCodeModal">
                <i class="bi bi-plus-lg me-1"></i> Generate Kode Baru
            </button>
        </div>

        @if (session('error'))
            <div class="alert alert-danger rounded-3 small mb-3">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger rounded-3 small mb-3">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        {{-- Hasil Generate Kode Baru --}}
        @if (!empty($generated['codes']))
            @php
                $allCodesText = implode("\n", $generated['codes']);
            @endphp
            <div class="bac-generated-box mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div>
                        <div class="fw-bold text-success small">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            {{ count($generated['codes']) }} Kode Baru Siap Dikirim
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">
                            Cakupan: <strong>{{ $generated['scope'] }}</strong>
                            @if (!empty($generated['access_expires_at']))
                                · Aktif s/d {{ $generated['access_expires_at'] }}
                            @else
                                · Tanpa batas waktu
                            @endif
                            @if (!empty($generated['expires_at']))
                                · Klaim s/d {{ $generated['expires_at'] }}
                            @endif
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-success rounded-3 px-3 btn-copy-text"
                        data-copy="{{ $allCodesText }}">
                        <i class="bi bi-clipboard me-1"></i> Copy Semua Kode
                    </button>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($generated['codes'] as $cStr)
                        <button type="button" class="bac-code-pill border-success bg-white text-success btn-copy-text"
                            style="cursor: pointer;" title="Klik untuk copy" data-copy="{{ $cStr }}">
                            {{ $cStr }} <i class="bi bi-clipboard ms-1" style="font-size: 0.75rem;"></i>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Ringkasan Angka --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <div class="bac-stat-card">
                    <div class="text-muted small mb-1">Total Kode Dibuat</div>
                    <div class="fs-4 fw-bold text-dark">{{ number_format($totalCodes) }}</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="bac-stat-card">
                    <div class="text-muted small mb-1">Kode Siap Dipakai</div>
                    <div class="fs-4 fw-bold text-primary">{{ number_format($readyCodes) }}</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="bac-stat-card">
                    <div class="text-muted small mb-1">Total Klaim Berhasil</div>
                    <div class="fs-4 fw-bold text-success">{{ number_format($totalRedemptions) }}</div>
                </div>
            </div>
        </div>

        {{-- Tabel Kode --}}
        <div class="card border-0 shadow-sm rounded-4 p-0 overflow-hidden">
            <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="fw-bold text-dark small">Daftar Kode Akses</div>
                <form method="GET" action="{{ route('book-access-codes.index', [], false) }}"
                    class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 220px;">
                        <span class="input-group-text bg-white border-end-0 text-muted rounded-start-3">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" value="{{ $search }}"
                            class="form-control border-start-0 rounded-end-3" placeholder="Cari kode atau catatan...">
                    </div>

                    <select name="status" class="form-select form-select-sm rounded-3" style="width: 150px;"
                        onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($status === 'active')>Siap Dipakai</option>
                        <option value="used" @selected($status === 'used')>Kuota Habis</option>
                        <option value="expired" @selected($status === 'expired')>Kedaluwarsa</option>
                        <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    </select>

                    <button type="submit" class="btn btn-sm btn-outline-primary rounded-3">Cari</button>
                    @if ($search !== '' || $status !== '')
                        <a href="{{ route('book-access-codes.index', [], false) }}"
                            class="btn btn-sm btn-outline-secondary rounded-3">Reset</a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="table bac-table align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Kode Unik</th>
                            <th>Catatan / Batch</th>
                            <th>Cakupan Buku</th>
                            <th class="text-center">Pemakaian</th>
                            <th>Aktif Akses</th>
                            <th>Batas Klaim</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($codes as $c)
                            @php
                                $items = $itemsByCode->get($c->id, collect());
                                $redemptions = $redemptionsByCode->get($c->id, collect());
                                $isClaimExpired =
                                    $c->expires_at && \Illuminate\Support\Carbon::parse($c->expires_at)->isPast();
                                $isAccessExpired =
                                    $c->access_expires_at &&
                                    \Illuminate\Support\Carbon::parse($c->access_expires_at)->isPast();
                                $isExpired = $isClaimExpired || $isAccessExpired;
                                $isFull = (int) $c->used_count >= (int) $c->max_uses;

                                if (!$c->is_active) {
                                    $statusLabel = 'Nonaktif';
                                    $statusClass = 'bg-secondary-subtle text-secondary';
                                } elseif ($isFull) {
                                    $statusLabel = 'Terpakai';
                                    $statusClass = 'bg-primary-subtle text-primary';
                                } elseif ($isExpired) {
                                    $statusLabel = 'Kedaluwarsa';
                                    $statusClass = 'bg-danger-subtle text-danger';
                                } else {
                                    $statusLabel = 'Siap Dipakai';
                                    $statusClass = 'bg-success-subtle text-success';
                                }

                                if ($c->folder_id) {
                                    $folderObj = $folderMap->get((int) $c->folder_id);
                                    $scopeDisplay = 'Folder: ' . ($folderObj->name ?? '#' . $c->folder_id);
                                } else {
                                    $scopeDisplay =
                                        $items->count() === 1
                                            ? $items->first()->title
                                            : $items->count() . ' buku pilihan';
                                }

                                if (!empty($c->access_expires_at)) {
                                    $accessDisplay =
                                        's/d ' .
                                        \Illuminate\Support\Carbon::parse($c->access_expires_at)
                                            ->timezone('Asia/Jakarta')
                                            ->format('d M Y');
                                } elseif (!empty($c->access_days)) {
                                    $accessDisplay = $c->access_days . ' hari sejak klaim';
                                } else {
                                    $accessDisplay = 'Tanpa batas';
                                }

                                $waMessage = "Halo! Berikut kode akses buku pembelajaran Kukche Languages kamu:\n\nKode: {$c->code}\nBuku: {$scopeDisplay}\nAktif Akses: {$accessDisplay}\n\nCara pakai:\n1. Login ke LMS Kukche Languages\n2. Buka menu Buku Pembelajaran\n3. Klik tombol \"Klaim Kode Buku\" lalu masukkan kode di atas.";
                            @endphp
                            <tr>
                                <td class="text-nowrap">
                                    <span class="bac-code-pill">{{ $c->code }}</span>
                                    <button type="button" class="btn btn-sm btn-link text-secondary p-1 ms-1 btn-copy-text"
                                        title="Copy kode" data-copy="{{ $c->code }}">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-link text-success p-1 btn-copy-text"
                                        title="Copy pesan siap kirim WA" data-copy="{{ $waMessage }}">
                                        <i class="bi bi-whatsapp"></i>
                                    </button>
                                </td>
                                <td class="text-muted">
                                    {{ $c->label ?: '-' }}
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $scopeDisplay }}</div>
                                    @if (!$c->folder_id && $items->count() > 1)
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ \Illuminate\Support\Str::limit($items->pluck('title')->implode(', '), 55) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    <button type="button"
                                        class="btn btn-sm btn-light border rounded-pill px-2 py-0 fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#redemptionModal-{{ $c->id }}">
                                        {{ $c->used_count }} / {{ $c->max_uses }}
                                    </button>
                                </td>
                                <td class="text-nowrap text-muted">
                                    {{ $accessDisplay }}
                                </td>
                                <td class="text-nowrap text-muted">
                                    {{ $c->expires_at ? \Illuminate\Support\Carbon::parse($c->expires_at)->timezone('Asia/Jakarta')->format('d M Y') : 'Tidak ada' }}
                                </td>
                                <td>
                                    <span
                                        class="badge rounded-pill fw-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <form action="{{ route('book-access-codes.toggle', $c->id, false) }}" method="POST"
                                        class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="btn btn-sm btn-outline-secondary rounded-3 py-0 px-2 me-1"
                                            title="{{ $c->is_active ? 'Nonaktifkan kode' : 'Aktifkan kode' }}">
                                            <i class="bi {{ $c->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('book-access-codes.destroy', $c->id, false) }}" method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Hapus kode {{ $c->code }}? Akses buku yang sudah telanjur diklaim murid tetap aktif.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 py-0 px-2"
                                            title="Hapus kode">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    Belum ada kode akses buku. Klik <strong>Generate Kode Baru</strong> untuk membuat kode
                                    pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($codes->hasPages())
                <div class="p-3 border-top">
                    {{ $codes->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Riwayat Pemakai per Kode --}}
    @foreach ($codes as $c)
        @php
            $redemptions = $redemptionsByCode->get($c->id, collect());
        @endphp
        <div class="modal fade" id="redemptionModal-{{ $c->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header border-bottom">
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0">Pemakai Kode {{ $c->code }}</h6>
                            <small class="text-muted">{{ $c->used_count }} dari {{ $c->max_uses }} kuota
                                terpakai</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-3">
                        @forelse ($redemptions as $r)
                            <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                                <div>
                                    <div class="fw-semibold text-dark small">{{ $r->name }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $r->email }}</div>
                                </div>
                                <div class="text-end">
                                    <div class="badge bg-success-subtle text-success rounded-pill">{{ $r->books_granted }}
                                        buku</div>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        {{ \Illuminate\Support\Carbon::parse($r->redeemed_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted small py-4">
                                Belum ada murid yang mengklaim kode ini.
                            </div>
                        @endforelse
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                            data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    {{-- Modal Generate Kode Baru --}}
    <div class="modal fade" id="generateCodeModal" tabindex="-1" aria-labelledby="generateCodeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form method="POST" action="{{ route('book-access-codes.store', [], false) }}">
                    @csrf
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold fs-6 text-dark" id="generateCodeModalLabel">
                            <i class="bi bi-key text-primary me-1"></i> Generate Kode Akses Buku
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-3">
                        {{-- Pilih Cakupan --}}
                        <div>
                            <label class="form-label small fw-semibold mb-1">Cakupan Akses Buku</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="scope_type" id="scopeBooks"
                                        value="books" @checked(old('scope_type', 'books') === 'books')>
                                    <label class="form-check-label small" for="scopeBooks">Pilih Buku Tertentu (bisa lebih
                                        dari 1)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="scope_type" id="scopeFolder"
                                        value="folder" @checked(old('scope_type') === 'folder')>
                                    <label class="form-check-label small" for="scopeFolder">1 Folder Penuh</label>
                                </div>
                            </div>
                        </div>

                        {{-- Panel Pilih Buku --}}
                        <div id="scopeBooksPanel">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label small fw-semibold mb-0">Pilih Buku <span
                                        class="text-danger">*</span></label>
                                <input type="text" id="bookChecklistSearch"
                                    class="form-control form-control-sm rounded-3" style="max-width: 220px;"
                                    placeholder="Cari judul buku / folder...">
                            </div>
                            <div class="bac-book-checklist" id="bookChecklist">
                                @forelse ($books as $b)
                                    <label class="bac-book-item"
                                        data-search="{{ strtolower($b->title . ' ' . $b->folder_name) }}">
                                        <input type="checkbox" class="form-check-input m-0 book-id-checkbox"
                                            name="book_ids[]" value="{{ $b->id }}" @checked(in_array($b->id, (array) old('book_ids', [])))>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="small fw-semibold text-dark text-truncate">{{ $b->title }}
                                            </div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $b->folder_name }}
                                            </div>
                                        </div>
                                    </label>
                                @empty
                                    <div class="text-muted small text-center py-3">Belum ada buku di Library.</div>
                                @endforelse
                            </div>
                        </div>

                        {{-- Panel Pilih Folder --}}
                        <div id="scopeFolderPanel" style="display: none;">
                            <label for="folderSelect" class="form-label small fw-semibold mb-1">Pilih Folder <span
                                    class="text-danger">*</span></label>
                            <select name="folder_id" id="folderSelect" class="form-select rounded-3">
                                <option value="">-- Pilih Folder --</option>
                                @foreach ($folderOptions as $fo)
                                    <option value="{{ $fo['id'] }}" @selected((string) old('folder_id') === (string) $fo['id'])>
                                        {{ $fo['name'] }} ({{ $fo['book_count'] }} buku)
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small">Membuka semua buku yang berada di dalam folder tersebut saat murid
                                mengklaim kode.</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <label for="codeQuantity" class="form-label small fw-semibold mb-1">Jumlah Kode</label>
                                <input type="number" name="quantity" id="codeQuantity" class="form-control rounded-3"
                                    value="{{ old('quantity', 1) }}" min="1" max="100" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="codeMaxUses" class="form-label small fw-semibold mb-1">Kuota / Kode</label>
                                <input type="number" name="max_uses" id="codeMaxUses" class="form-control rounded-3"
                                    value="{{ old('max_uses', 1) }}" min="1" max="1000" required>
                                <div class="form-text" style="font-size: 0.7rem;">1 = sekali pakai</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="codeAccessExpiresAt" class="form-label small fw-semibold mb-1">Aktif
                                    Akses</label>
                                <input type="date" name="access_expires_at" id="codeAccessExpiresAt"
                                    class="form-control rounded-3" value="{{ old('access_expires_at') }}"
                                    min="{{ $todayWib }}" data-default-min="{{ $todayWib }}">
                                <div class="form-text" style="font-size: 0.7rem;">Opsional (kosong = permanen)</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="codeExpiresAt" class="form-label small fw-semibold mb-1">Batas Klaim</label>
                                <input type="date" name="expires_at" id="codeExpiresAt"
                                    class="form-control rounded-3" value="{{ old('expires_at') }}"
                                    min="{{ $todayWib }}">
                                <div class="form-text" style="font-size: 0.7rem;">Opsional</div>
                            </div>
                        </div>

                        <div>
                            <label for="codeLabel" class="form-label small fw-semibold mb-1">Catatan / Nama Batch
                                (Opsional)</label>
                            <input type="text" name="label" id="codeLabel" class="form-control rounded-3"
                                value="{{ old('label') }}" maxlength="150"
                                placeholder="Contoh: Kelas Korea Beginner - Batch Des 2026">
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 btn-sm px-4 fw-semibold">
                            <i class="bi bi-key me-1"></i> Generate Kode
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // 1. Toggle Panel Buku vs Folder
            const scopeBooks = document.getElementById('scopeBooks');
            const scopeFolder = document.getElementById('scopeFolder');
            const booksPanel = document.getElementById('scopeBooksPanel');
            const folderPanel = document.getElementById('scopeFolderPanel');
            const folderSelect = document.getElementById('folderSelect');

            function syncScope() {
                const isFolder = scopeFolder && scopeFolder.checked;
                if (booksPanel) booksPanel.style.display = isFolder ? 'none' : '';
                if (folderPanel) folderPanel.style.display = isFolder ? '' : 'none';
                if (folderSelect) folderSelect.disabled = !isFolder;
                document.querySelectorAll('.book-id-checkbox').forEach((cb) => {
                    cb.disabled = isFolder;
                });
            }

            if (scopeBooks) scopeBooks.addEventListener('change', syncScope);
            if (scopeFolder) scopeFolder.addEventListener('change', syncScope);
            syncScope();

            // 2. Sinkronisasi batas min Aktif Akses >= Batas Klaim
            const claimExpiryInput = document.getElementById('codeExpiresAt');
            const accessExpiryInput = document.getElementById('codeAccessExpiresAt');

            function syncExpiryMin() {
                if (!claimExpiryInput || !accessExpiryInput) return;
                const defaultMin = accessExpiryInput.dataset.defaultMin || '';
                const claimVal = claimExpiryInput.value;
                accessExpiryInput.min = claimVal ? claimVal : defaultMin;
                if (claimVal && accessExpiryInput.value && accessExpiryInput.value < claimVal) {
                    accessExpiryInput.value = claimVal;
                }
            }

            if (claimExpiryInput) {
                claimExpiryInput.addEventListener('change', syncExpiryMin);
                syncExpiryMin();
            }

            // 3. Search checklist buku di modal
            const bookSearch = document.getElementById('bookChecklistSearch');
            if (bookSearch) {
                bookSearch.addEventListener('input', () => {
                    const q = bookSearch.value.trim().toLowerCase();
                    document.querySelectorAll('#bookChecklist .bac-book-item').forEach((item) => {
                        const hay = item.dataset.search || '';
                        item.style.display = (!q || hay.includes(q)) ? 'flex' : 'none';
                    });
                });
            }

            // 4. Copy ke clipboard (dengan fallback HTTP lokal)
            function copyToClipboard(text, btn) {
                const markDone = () => {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check2 text-success"></i>' + (btn.textContent.trim()
                        .length > 2 ? ' Tersalin!' : '');
                    setTimeout(() => {
                        btn.innerHTML = orig;
                    }, 1400);
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(markDone).catch(() => fallbackCopy(text, markDone));
                } else {
                    fallbackCopy(text, markDone);
                }
            }

            function fallbackCopy(text, cb) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                try {
                    document.execCommand('copy');
                } catch (e) {}
                document.body.removeChild(ta);
                cb();
            }

            document.querySelectorAll('.btn-copy-text').forEach((btn) => {
                btn.addEventListener('click', () => {
                    copyToClipboard(btn.dataset.copy || '', btn);
                });
            });

            // 5. Buka ulang modal jika ada error validasi saat submit
            @if ($errors->any())
                const modalEl = document.getElementById('generateCodeModal');
                if (modalEl && window.bootstrap) {
                    new bootstrap.Modal(modalEl).show();
                }
            @endif
        });
    </script>
@endpush
