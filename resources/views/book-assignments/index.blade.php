@extends('layouts.lms')
@section('title', 'Assign Buku')

@php
    use Illuminate\Support\Carbon;

    $totalAssignmentsCount = $assignments instanceof \Illuminate\Pagination\AbstractPaginator
        ? $assignments->total()
        : $assignments->count();

    $pengajarCount = $recipients->where('role', 'pengajar')->count();
    $muridCount    = $recipients->where('role', '!=', 'pengajar')->count();
    $oldRecipients = array_map('strval', (array) old('recipient_ids', []));

    $oldBookIds = array_values(array_unique(array_filter(array_map(
        'strval',
        array_merge((array) old('book_ids', []), old('book_id') ? [(string) old('book_id')] : [])
    ))));

    $foldersList = collect($folderOptions ?? []);
    if ($foldersList->isEmpty()) {
        $foldersList = $books
            ->filter(fn ($b) => !empty($b->folder_id) && !empty($b->folder_name))
            ->map(fn ($b) => ['id' => (string) $b->folder_id, 'name' => (string) $b->folder_name])
            ->unique('id')
            ->values();
    }

    $fallbackLabels = $books
        ->filter(fn ($b) => empty($b->folder_id) && !empty($b->display_language))
        ->pluck('display_language')
        ->unique()
        ->values();

    $assignedLangsMap = $recipientAssignedLanguagesMap ?? [];
@endphp

@section('content')
<style>
    .ab2-wrapper {
        background-color: #F8FAFC;
        min-height: calc(100vh - 64px);
    }
    .ab2-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .ab2-stat-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        padding: 18px 20px;
        height: 100%;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.02);
    }
    .ab2-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.7rem;
        background: #EFF6FF;
        color: #2563EB;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        margin-bottom: 12px;
    }
    .ab2-mini-cover {
        width: 38px;
        height: 50px;
        border-radius: 4px;
        background: linear-gradient(135deg, #2563EB 0%, #1E3A8A 100%);
        color: #FFFFFF;
        font-size: 0.58rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
    }
    .ab2-recipient-box {
        border: 1px solid #E2E8F0;
        border-radius: 0.85rem;
        background: #F8FAFC;
        max-height: 230px;
        overflow-y: auto;
        padding: 10px;
    }
    .ab2-group-title {
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #64748B;
        padding: 4px 6px;
    }
    .ab2-recipient-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 7px 10px;
        border-radius: 0.6rem;
        cursor: pointer;
        transition: background-color 0.15s ease;
        margin-bottom: 2px;
    }
    .ab2-recipient-row:hover {
        background-color: #EFF6FF;
    }
    .ab2-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        color: #1E293B;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .ab2-pill button {
        border: 0;
        background: transparent;
        color: #64748B;
        padding: 0;
        line-height: 1;
        font-size: 0.85rem;
    }
    .ab2-pill button:hover {
        color: #EF4444;
    }
    .ab2-preset-btn {
        border: 1px solid #E2E8F0;
        background: #FFFFFF;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 0.6rem;
        transition: all 0.15s ease;
    }
    .ab2-preset-btn:hover {
        border-color: #93C5FD;
        background: #F8FAFC;
    }
    .ab2-preset-btn.active {
        background: #2563EB;
        border-color: #2563EB;
        color: #FFFFFF;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
    }
    .ab2-wrapper .btn-primary,
    .ab2-wrapper .btn-primary:hover {
        color: #FFFFFF !important;
    }
    #assignmentsTable th,
    #assignmentsTable td,
    #bookCatalogTable th,
    #bookCatalogTable td {
        white-space: nowrap !important;
        padding-left: 0.65rem !important;
        padding-right: 0.65rem !important;
        font-size: 0.8rem;
    }
    #assignmentsTable th:first-child,
    #assignmentsTable td:first-child,
    #bookCatalogTable th:first-child,
    #bookCatalogTable td:first-child {
        padding-left: 0.85rem !important;
    }
    #assignmentsTable th:last-child,
    #assignmentsTable td:last-child,
    #bookCatalogTable th:last-child,
    #bookCatalogTable td:last-child {
        padding-right: 0.85rem !important;
    }
</style>

<div class="ab2-wrapper py-4 px-2 px-md-4">
    <div class="container-fluid" style="max-width: 1440px;">

        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ route('learning.books.index', [], false) }}" class="text-decoration-none text-muted">Library</a>
                </li>
                <li class="breadcrumb-item text-muted">Assign Akses</li>
                <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">Assign Buku</li>
            </ol>
        </nav>

        {{-- Page Header --}}
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1" style="letter-spacing: -0.02em;">Assign Buku</h1>
                <p class="text-muted small mb-0">
                    Berikan akses buku pembelajaran kepada {{ $admin ? 'pengajar dan peserta' : 'peserta' }}.
                </p>
            </div>
            <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-white bg-white border rounded-3 px-3 py-2 small fw-semibold text-primary shadow-sm align-self-start align-self-md-auto">
                <i class="bi bi-book me-1"></i> Buku Pembelajaran
            </a>
        </div>

        {{-- Alerts --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                @foreach ($errors->all() as $error)
                    <div><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $error }}</div>
                @endforeach
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- GRID UTAMA: KIRI (FORM ASSIGNMENT BARU) & KANAN (3 STAT CARDS + LIST BUKU + DAFTAR ASSIGNMENT) --}}
        <div class="row g-4 align-items-start">

            {{-- KOLOM KIRI: ASSIGNMENT BARU --}}
            <div class="col-12 col-lg-5 col-xl-4">
                <div class="ab2-card p-4">
                    <div class="mb-3">
                        <h5 class="fw-bold text-dark fs-6 mb-1">
                            <i class="bi bi-book me-2 text-primary"></i>Assignment Baru
                        </h5>
                        <p class="text-muted small mb-0">Buat penugasan akses buku baru</p>
                    </div>

                    @if ($books->isEmpty())
                        <div class="alert alert-light border small text-muted mb-3">
                            {{ $admin ? 'Belum ada buku yang tersedia.' : 'Belum ada buku yang diberikan oleh WRM atau AA.' }}
                        </div>
                    @endif

                    <form action="{{ route('book-assignments.store', [], false) }}" method="POST" id="assignmentCreateForm">
                        @csrf

                        <div id="selectedBookIdsInputs">
                            @foreach ($oldBookIds as $oldBookId)
                                <input type="hidden" name="book_ids[]" value="{{ $oldBookId }}">
                            @endforeach
                        </div>

                        {{-- Dropdown Bahasa di Section Assignment Baru --}}
                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label small fw-semibold text-dark mb-0" for="assignmentLanguageFilter">
                                    Bahasa
                                </label>
                                <span class="badge bg-primary-subtle text-primary" id="selectedBooksCountBadge">
                                    {{ count($oldBookIds) }} buku dipilih
                                </span>
                            </div>
                            <select id="assignmentLanguageFilter" class="form-select rounded-3 bg-light border">
                                <option value="">Semua Bahasa</option>
                                @foreach ($foldersList as $folder)
                                    <option value="{{ $folder['name'] }}" data-folder-id="{{ $folder['id'] }}">
                                        {{ $folder['name'] }}
                                    </option>
                                @endforeach
                                @foreach ($fallbackLabels as $label)
                                    @if (!$foldersList->pluck('name')->contains($label))
                                        <option value="{{ $label }}">{{ $label }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        {{-- 1. Pilih Penerima --}}
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                Pilih Penerima <span class="text-danger">*</span>
                            </label>

                            <div class="position-relative mb-2">
                                <i class="bi bi-search text-muted position-absolute top-50 start-0 translate-middle-y ms-3 small"></i>
                                <input
                                    type="text"
                                    id="recipientSearchInput"
                                    class="form-control form-control-sm rounded-3 bg-light border ps-5 py-2"
                                    placeholder="Cari pengajar atau peserta..."
                                >
                            </div>

                            <div id="selectedPillsContainer" class="d-flex flex-wrap gap-1 mb-2"></div>

                            <div class="ab2-recipient-box" id="recipientsListBox">
                                @foreach ($recipients->groupBy('role') as $role => $members)
                                    @php
                                        $roleLabel = $role === 'pengajar' ? 'Pengajar' : 'Murid';
                                        $groupHeading = $role === 'pengajar' ? 'PENGAJAR' : 'MURID / PESERTA';
                                    @endphp
                                    <div class="recipient-group mb-2">
                                        <div class="ab2-group-title">{{ $groupHeading }}</div>
                                        @foreach ($members as $member)
                                            @php
                                                $memberLang = (string) ($member->language ?? '');
                                                $assignedLangs = $assignedLangsMap[$member->id] ?? [];
                                                $assignedLangsStr = implode('|', $assignedLangs);
                                            @endphp
                                            <label
                                                class="ab2-recipient-row recipient-item"
                                                for="recipient-{{ $member->id }}"
                                                data-search="{{ strtolower($member->name . ' ' . $roleLabel . ' ' . $memberLang . ' ' . $assignedLangsStr) }}"
                                                data-language="{{ $memberLang }}"
                                                data-assigned-languages="{{ $assignedLangsStr }}"
                                            >
                                                <span class="d-flex align-items-center gap-2">
                                                    <input
                                                        type="checkbox"
                                                        name="recipient_ids[]"
                                                        class="form-check-input recipient-checkbox mt-0"
                                                        value="{{ $member->id }}"
                                                        id="recipient-{{ $member->id }}"
                                                        data-name="{{ $member->name }}"
                                                        data-role="{{ $roleLabel }}"
                                                        data-language="{{ $memberLang }}"
                                                        @checked(in_array((string) $member->id, $oldRecipients, true))
                                                    >
                                                    <span class="small fw-medium text-dark">
                                                        {{ $member->name }}
                                                        @if ($memberLang !== '')
                                                            <span class="text-muted fw-normal">({{ $memberLang }})</span>
                                                        @endif
                                                    </span>
                                                </span>
                                                <span class="badge bg-white text-secondary border fw-normal" style="font-size: 0.68rem;">
                                                    {{ $roleLabel }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endforeach

                                @if ($recipients->isEmpty())
                                    <p class="text-muted small m-2">Belum ada penerima aktif.</p>
                                @endif
                            </div>
                            <div class="form-text text-muted mt-1" style="font-size: 0.74rem;">
                                Bisa memilih beberapa akun aktif sekaligus (maks. 200 akun).
                            </div>
                        </div>

                        {{-- 2. Durasi Akses Buku (Preset Hari + Kalender) --}}
                        <div class="mb-4">
                            <label for="expires_at" class="form-label small fw-semibold text-dark">
                                Durasi Akses Buku <span class="text-danger">*</span>
                            </label>

                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <button type="button" class="ab2-preset-btn" data-days="7">7 Hari</button>
                                <button type="button" class="ab2-preset-btn" data-days="14">14 Hari</button>
                                <button type="button" class="ab2-preset-btn active" data-days="30">30 Hari</button>
                                <button type="button" class="ab2-preset-btn" data-days="90">90 Hari</button>

                                <div class="flex-grow-1" style="min-width: 145px;">
                                    <input
                                        type="date"
                                        id="expires_at"
                                        name="expires_at"
                                        class="form-control form-control-sm rounded-3 @error('expires_at') is-invalid @enderror"
                                        value="{{ old('expires_at', now()->addDays(30)->format('Y-m-d')) }}"
                                        min="{{ now()->addDay()->format('Y-m-d') }}"
                                        max="{{ now()->addDays(365)->format('Y-m-d') }}"
                                        required
                                    >
                                </div>
                            </div>

                            @error('expires_at')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror

                            <div class="form-text text-muted mt-1" id="duration-helper" style="font-size: 0.75rem;">
                                <i class="bi bi-info-circle me-1"></i>
                                Akses berlaku hingga pukul 23:59 WIB pada tanggal yang dipilih (<span id="duration-days-count" class="fw-semibold text-primary">30 hari</span> dari hari ini).
                            </div>
                        </div>

                        <button class="btn btn-primary w-100 rounded-3 py-2 fw-semibold text-white shadow-sm" type="submit" @disabled($books->isEmpty() || $recipients->isEmpty())>
                            <i class="bi bi-send me-1"></i> Assign Buku
                        </button>
                    </form>
                </div>
            </div>

            {{-- KOLOM KANAN: 3 STAT CARDS + LIST BUKU + DAFTAR ASSIGNMENT --}}
            <div class="col-12 col-lg-7 col-xl-8 d-flex flex-column gap-4">

                {{-- 3 Kartu Statistik --}}
                <div class="row g-3">
                    <div class="col-12 col-sm-4">
                        <div class="ab2-stat-card">
                            <div class="ab2-stat-icon">
                                <i class="bi bi-journal-check"></i>
                            </div>
                            <div class="small fw-semibold text-muted mb-1">Total Assignment Aktif</div>
                            <div class="h4 fw-bold text-dark mb-1">{{ $totalAssignmentsCount }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Akses buku aktif</div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-4">
                        <div class="ab2-stat-card">
                            <div class="ab2-stat-icon">
                                <i class="bi bi-person-badge"></i>
                            </div>
                            <div class="small fw-semibold text-muted mb-1">Pengajar Terdaftar</div>
                            <div class="h4 fw-bold text-dark mb-1">{{ $pengajarCount }} Pengajar</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Akun pengajar aktif</div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-4">
                        <div class="ab2-stat-card">
                            <div class="ab2-stat-icon">
                                <i class="bi bi-people"></i>
                            </div>
                            <div class="small fw-semibold text-muted mb-1">Peserta Terdaftar</div>
                            <div class="h4 fw-bold text-dark mb-1">{{ $muridCount }} Murid</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Akun peserta aktif</div>
                        </div>
                    </div>
                </div>

                {{-- Tabel List Buku (Multi-Select Checkbox + Folder/Bahasa dari Library) --}}
                <div class="ab2-card p-4" id="bookCatalogCard">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark fs-6 mb-1">List Buku</h5>
                            <p class="small text-muted mb-0">
                                Filter berdasarkan folder bahasa di Library lalu centang satu atau beberapa buku untuk di-assign.
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <select id="bookCatalogLanguageFilter" class="form-select form-select-sm rounded-3 bg-light border py-2" style="width: 175px;">
                                <option value="">Semua Folder / Bahasa</option>
                                @foreach ($foldersList as $folder)
                                    <option value="{{ $folder['name'] }}" data-folder-id="{{ $folder['id'] }}">
                                        {{ $folder['name'] }}
                                    </option>
                                @endforeach
                                @foreach ($fallbackLabels as $label)
                                    @if (!$foldersList->pluck('name')->contains($label))
                                        <option value="{{ $label }}">{{ $label }}</option>
                                    @endif
                                @endforeach
                            </select>

                            <div class="position-relative" style="min-width: 185px;">
                                <i class="bi bi-search text-muted position-absolute top-50 start-0 translate-middle-y ms-3 small"></i>
                                <input type="text" id="bookCatalogSearchInput" class="form-control form-control-sm rounded-3 bg-light border ps-5 py-2" placeholder="Cari judul buku...">
                            </div>

                            <button type="button" id="clearSelectedBooksBtn" class="btn btn-outline-secondary btn-sm rounded-3 py-2 px-2">
                                Bersihkan Pilihan
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 290px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0" id="bookCatalogTable">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th class="py-2" style="width: 48px;">
                                        <input
                                            type="checkbox"
                                            id="selectAllVisibleBooks"
                                            class="form-check-input"
                                            title="Pilih semua buku yang tampil"
                                        >
                                    </th>
                                    <th class="py-2">Buku</th>
                                    <th class="py-2">Folder / Bahasa</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($books as $book)
                                    @php
                                        $folderId = (string) ($book->folder_id ?? '');
                                        $bookBadgeLabel = (string) ($book->display_language ?? $book->folder_name ?? $book->language ?? '');
                                        $isPreselected = in_array((string) $book->id, $oldBookIds, true);
                                    @endphp
                                    <tr
                                        class="catalog-book-row {{ $isPreselected ? 'table-active' : '' }}"
                                        data-book-id="{{ $book->id }}"
                                        data-book-title="{{ $book->title }}"
                                        data-folder-id="{{ $folderId }}"
                                        data-language="{{ $bookBadgeLabel }}"
                                        data-search="{{ strtolower($book->title . ' ' . $bookBadgeLabel) }}"
                                    >
                                        <td class="py-2">
                                            <input
                                                type="checkbox"
                                                class="form-check-input catalog-book-checkbox"
                                                value="{{ $book->id }}"
                                                data-book-id="{{ $book->id }}"
                                                data-book-title="{{ $book->title }}"
                                                data-folder-id="{{ $folderId }}"
                                                data-book-language="{{ $bookBadgeLabel }}"
                                                aria-label="Pilih {{ $book->title }}"
                                                @checked($isPreselected)
                                            >
                                        </td>
                                        <td class="py-2">
                                            <label class="d-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                                                <div class="ab2-mini-cover" style="width: 28px; height: 38px; font-size: 0.48rem;">PDF</div>
                                                <span class="fw-semibold text-dark small">{{ $book->title }}</span>
                                            </label>
                                        </td>
                                        <td class="py-2">
                                            <span class="badge bg-light text-dark border fw-normal">
                                                {{ $bookBadgeLabel !== '' ? $bookBadgeLabel : '-' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4 small">
                                            Belum ada data buku.
                                        </td>
                                    </tr>
                                @endforelse
                                <tr id="catalogNoMatchRow" style="display: none;">
                                    <td colspan="3" class="text-center text-muted py-4 small">
                                        Tidak ada buku yang sesuai dengan filter folder/bahasa atau pencarian.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tabel Daftar Assignment --}}
                <div class="ab2-card p-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark fs-6 mb-1">Daftar Assignment</h5>
                            <p class="small text-muted mb-0">
                                Assignment dari pengajar mengikuti assignment asal. Jika assignment asal dicabut, turunannya ikut dicabut.
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <select id="assignmentLanguageTableFilter" class="form-select form-select-sm rounded-3 bg-light border py-2" style="width: 165px;">
                                <option value="">Semua Bahasa</option>
                                @foreach ($foldersList as $folder)
                                    <option value="{{ $folder['name'] }}">{{ $folder['name'] }}</option>
                                @endforeach
                                @foreach ($fallbackLabels as $label)
                                    @if (!$foldersList->pluck('name')->contains($label))
                                        <option value="{{ $label }}">{{ $label }}</option>
                                    @endif
                                @endforeach
                            </select>

                            <div class="position-relative" style="min-width: 180px;">
                                <i class="bi bi-search text-muted position-absolute top-50 start-0 translate-middle-y ms-3 small"></i>
                                <input type="text" id="assignmentSearchInput" class="form-control form-control-sm rounded-3 bg-light border ps-5 py-2" placeholder="Cari assignment...">
                            </div>

                            <select id="assignmentStatusFilter" class="form-select form-select-sm rounded-3 bg-light border py-2" style="width: 130px;">
                                <option value="all">Semua Status</option>
                                <option value="berlaku">Berlaku</option>
                                <option value="expired">Expired</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="assignmentsTable">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th class="py-3">Buku</th>
                                    <th class="py-3">Bahasa</th>
                                    <th class="py-3">Penerima</th>
                                    <th class="py-3">Diberikan oleh</th>
                                    <th class="py-3">Sumber</th>
                                    <th class="py-3">Tanggal Assign</th>
                                    <th class="py-3">Berlaku Sampai</th>
                                    <th class="py-3">Status Durasi</th>
                                    <th class="py-3 text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($assignments as $assignment)
                                    @php
                                        $expiry = $assignment->expires_at ? Carbon::parse($assignment->expires_at) : null;
                                        $expired = $expiry && $expiry->isPast();
                                        $defaultEditDate = ($expiry && !$expired)
                                            ? $expiry->copy()->timezone('Asia/Jakarta')->format('Y-m-d')
                                            : now()->addDays(30)->format('Y-m-d');
                                        $rowLangLabel = (string) ($assignment->book_language_label ?? '');
                                        $sourceType = (string) ($assignment->source_type ?? 'staff');
                                        $sourceLabel = (string) ($assignment->source_label ?? 'Staff');
                                        $sourceName = (string) ($assignment->source_name ?? $assignment->grantor_name ?? '-');
                                    @endphp
                                    <tr
                                        class="assignment-row"
                                        data-language="{{ $rowLangLabel }}"
                                        data-search="{{ strtolower($assignment->title . ' ' . $rowLangLabel . ' ' . $assignment->recipient_name . ' ' . $assignment->grantor_name . ' ' . $sourceLabel . ' ' . $sourceName) }}"
                                        data-status="{{ $expired ? 'expired' : 'berlaku' }}"
                                    >
                                        <td class="py-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="ab2-mini-cover" style="width: 30px; height: 40px; font-size: 0.5rem;">PDF</div>
                                                <span class="fw-semibold text-dark small">{{ $assignment->title }}</span>
                                            </div>
                                        </td>

                                        <td class="py-3">
                                            <span class="badge bg-light text-dark border fw-normal">
                                                {{ $rowLangLabel !== '' ? $rowLangLabel : '-' }}
                                            </span>
                                        </td>

                                        <td class="py-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="small fw-medium text-dark">{{ $assignment->recipient_name }}</span>
                                                <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.68rem;">
                                                    {{ ucfirst($assignment->recipient_role) }}
                                                </span>
                                            </div>
                                        </td>

                                        <td class="py-3 small text-dark">{{ $assignment->grantor_name }}</td>

                                        <td class="py-3">
                                            @if ($sourceType === 'admin')
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-normal">
                                                    Admin
                                                </span>
                                            @elseif ($sourceType === 'pengajar')
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-normal">
                                                    {{ $sourceLabel }} ({{ $sourceName }})
                                                </span>
                                            @else
                                                <span class="badge bg-light text-dark border fw-normal">
                                                    Staff
                                                </span>
                                            @endif
                                        </td>

                                        <td class="py-3 small text-muted">
                                            {{ Carbon::parse($assignment->created_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                        </td>

                                        <td class="py-2 small">
                                            @if ($expiry)
                                                <span class="fw-medium text-dark">
                                                    {{ $expiry->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                                </span>
                                                @unless ($expired)
                                                    <span class="text-muted ms-1">({{ $expiry->diffForHumans() }})</span>
                                                @endunless
                                            @else
                                                <span class="text-muted">Tanpa batas durasi</span>
                                            @endif
                                        </td>

                                        <td class="py-2">
                                            @if ($expired)
                                                <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle">
                                                    <i class="bi bi-clock-history me-1"></i>Expired
                                                </span>
                                            @else
                                                <span class="badge rounded-pill bg-success text-white">
                                                    <i class="bi bi-check-circle me-1"></i>Berlaku
                                                </span>
                                            @endif
                                        </td>

                                        <td class="py-2 text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <button
                                                    type="button"
                                                    class="btn btn-outline-primary btn-sm rounded-3 py-1 px-2 text-nowrap edit-assignment-duration-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editAssignmentDurationModal"
                                                    data-update-url="{{ route('book-assignments.update', ['assignmentId' => $assignment->id], false) }}"
                                                    data-book-title="{{ $assignment->title }}"
                                                    data-recipient-name="{{ $assignment->recipient_name }}"
                                                    data-expires-date="{{ $defaultEditDate }}"
                                                >
                                                    <i class="bi bi-pencil-square me-1"></i>Edit Durasi
                                                </button>

                                                <form
                                                    action="{{ route('book-assignments.destroy', ['assignmentId' => $assignment->id], false) }}"
                                                    method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm('Cabut akses buku ini? Assignment turunannya juga akan dicabut.')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-3 py-1 px-2 text-nowrap">
                                                        <i class="bi bi-trash me-1"></i>{{ $expired ? 'Hapus' : 'Cabut Akses' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-5 small">
                                            Belum ada assignment buku.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($assignments instanceof \Illuminate\Pagination\AbstractPaginator && $assignments->hasPages())
                        <div class="mt-3">
                            {{ $assignments->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Durasi Assignment --}}
<div class="modal fade" id="editAssignmentDurationModal" tabindex="-1" aria-labelledby="editAssignmentDurationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="POST" id="editAssignmentDurationForm">
                @csrf
                @method('PATCH')

                <div class="modal-header border-bottom-0 pb-2">
                    <div>
                        <h5 class="modal-title fw-bold fs-6 text-dark" id="editAssignmentDurationModalLabel">
                            Edit Durasi Akses Buku
                        </h5>
                        <p class="text-muted small mb-0" id="editAssignmentMetaText">Perbarui tanggal berakhir akses</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body pt-2">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <button type="button" class="ab2-preset-btn edit-duration-preset" data-days="7">7 Hari</button>
                        <button type="button" class="ab2-preset-btn edit-duration-preset" data-days="14">14 Hari</button>
                        <button type="button" class="ab2-preset-btn edit-duration-preset" data-days="30">30 Hari</button>
                        <button type="button" class="ab2-preset-btn edit-duration-preset" data-days="90">90 Hari</button>
                    </div>

                    <label for="edit_expires_at" class="form-label small fw-semibold text-dark">
                        Berlaku Sampai Tanggal <span class="text-danger">*</span>
                    </label>
                    <input
                        type="date"
                        id="edit_expires_at"
                        name="expires_at"
                        class="form-control rounded-3"
                        min="{{ now()->addDay()->format('Y-m-d') }}"
                        max="{{ now()->addDays(365)->format('Y-m-d') }}"
                        required
                    >
                    <div class="form-text text-muted mt-2" id="edit-duration-helper" style="font-size: 0.75rem;">
                        Akses berlaku hingga pukul 23:59 WIB pada tanggal yang dipilih (<span id="edit-duration-days-count" class="fw-semibold text-primary">30 hari</span> dari hari ini).
                    </div>
                </div>

                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border rounded-3 btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 btn-sm px-3 fw-semibold text-white">
                        Simpan Durasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/access-assignment-books.js')
@endpush
