@extends('layouts.lms')

@section('title', $role === 'pengajar' ? 'Assign Pengajar' : 'Assign Murid')

@section('content')

    @php
        $isTeacher = $role === 'pengajar';

        $pageTitle = $isTeacher ? 'Assign Pengajar' : 'Assign Murid';

        $indexRoute = $isTeacher ? 'access-assignments.teachers' : 'access-assignments.students';

        $languageOptions = $languages ?? [
            'Jerman' => 'Jerman',
            'Korea' => 'Korea',
            'Spanyol' => 'Spanyol',
            'Indonesia/BIPA' => 'Indonesia/BIPA',
            'Rusia' => 'Rusia',
            'Mandarin' => 'Mandarin',
            'Arab' => 'Arab',
            'Prancis' => 'Prancis',
            'Italia' => 'Italia',
            'Belanda' => 'Belanda',
            'Inggris' => 'Inggris',
            'Jepang' => 'Jepang',
        ];

        $resolveBookLanguage = function ($book) use ($languageOptions) {
            $rawLang = $book->language ?? ($book->program_language ?? ($book->bahasa ?? null));

            if (!$rawLang) {
                return '';
            }

            if (array_key_exists($rawLang, $languageOptions)) {
                return (string) $rawLang;
            }

            $matchedKey = array_search($rawLang, $languageOptions, true);
            return $matchedKey !== false ? (string) $matchedKey : (string) $rawLang;
        };

        $selectedAccountLang = $selectedAccount?->language ?? '';
        $defaultBookFilterLang = array_key_exists($selectedAccountLang, $languageOptions) ? $selectedAccountLang : '';
    @endphp

    <div class="container-fluid py-3">

        {{-- HEADER --}}

        <div class="mb-4">
            <h3 class="fw-bold text-dark">
                {{ $pageTitle }}
            </h3>

            <p class="text-muted">
                Kelola distribusi buku dan akses pembelajaran.
            </p>
        </div>


        {{-- NOTIFICATION --}}

        @if (session('success'))
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif


        <div class="row g-4">

            {{-- =====================================
                DAFTAR PENGGUNA
            ====================================== --}}

            <div class="col-lg-4">

                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-header bg-white p-3">

                        <h6 class="fw-bold mb-3">
                            <i class="bi bi-people me-2"></i>

                            Daftar {{ $isTeacher ? 'Pengajar' : 'Murid' }}
                        </h6>

                        <form method="GET" action="{{ route($indexRoute, [], false) }}">

                            <div class="input-group">

                                <input type="text" name="search" class="form-control" value="{{ request('search') }}"
                                    placeholder="Cari nama atau email...">

                                <button type="submit" class="btn btn-outline-primary">

                                    <i class="bi bi-search"></i>

                                </button>

                            </div>

                        </form>

                    </div>


                    {{-- ACCOUNT LIST --}}

                    <div class="list-group list-group-flush">

                        @forelse ($accounts as $account)
                            @php
                                $selected = $selectedAccount && $selectedAccount->id === $account->id;
                            @endphp

                            <a href="{{ route($indexRoute, array_merge(request()->only(['search', 'page']), ['user_id' => $account->id]), false) }}"
                                class="list-group-item list-group-item-action
                                p-3 {{ $selected ? 'bg-primary-subtle' : '' }}">

                                <div class="d-flex align-items-center gap-3">

                                    <i class="bi bi-person-circle fs-3 text-secondary"></i>

                                    <div class="flex-grow-1 overflow-hidden">

                                        <div class="fw-semibold text-dark">
                                            {{ $account->name }}
                                        </div>

                                        <small class="text-muted d-block text-truncate">
                                            {{ $account->email }}
                                        </small>

                                        <small class="text-muted">
                                            {{ $languageOptions[$account->language] ?? ($account->language ?? 'Belum ada bahasa') }}
                                        </small>

                                    </div>

                                    @if ($account->hasActiveAccess())
                                        <span class="badge bg-success">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            Nonaktif
                                        </span>
                                    @endif

                                </div>

                            </a>

                        @empty

                            <div class="text-center text-muted p-4">
                                Belum ada pengguna.
                            </div>
                        @endforelse

                    </div>

                    @if ($accounts->hasPages())
                        <div class="card-footer bg-white">
                            {{ $accounts->links() }}
                        </div>
                    @endif

                </div>

            </div>


            {{-- =====================================
                DETAIL PENGGUNA
            ====================================== --}}

            <div class="col-lg-8">

                @if ($selectedAccount)

                    {{-- PROFILE --}}

                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div class="card-body p-4">

                            <div class="d-flex align-items-center gap-3">

                                <div
                                    class="bg-primary-subtle text-primary
                                    rounded-3 p-3">

                                    <i class="bi bi-person-fill fs-3"></i>

                                </div>

                                <div class="flex-grow-1">

                                    <h5 class="fw-bold mb-1">
                                        {{ $selectedAccount->name }}
                                    </h5>

                                    <p class="text-muted mb-1">
                                        {{ $selectedAccount->email }}
                                    </p>

                                    <span class="badge bg-primary">
                                        {{ ucfirst($role) }}
                                    </span>

                                    <span class="badge bg-info text-dark ms-1">
                                        {{ $languageOptions[$selectedAccount->language] ?? ($selectedAccount->language ?? 'Belum ada bahasa') }}
                                    </span>

                                </div>

                                @if ($selectedAccount->hasActiveAccess())
                                    <span class="badge bg-success">
                                        Aktif
                                    </span>
                                @else
                                    <span class="badge bg-danger">
                                        Akses Nonaktif
                                    </span>
                                @endif

                            </div>

                            <hr>

                            <small class="text-muted">
                                Masa berlaku akun
                            </small>

                            <div class="fw-semibold">

                                {{ $selectedAccount->access_expires_at ? $selectedAccount->access_expires_at->format('d M Y') : 'Tanpa batas' }}

                            </div>

                        </div>

                    </div>


                    {{-- =====================================
                        PROGRAM BAHASA
                    ====================================== --}}

                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div class="card-body p-4">

                            <h6 class="fw-bold mb-3">
                                <i class="bi bi-translate me-2"></i>
                                Program Bahasa
                            </h6>

                            <form method="POST"
                                action="{{ route(
                                    'access-assignments.language',
                                    [
                                        'account' => $selectedAccount->id,
                                    ],
                                    false,
                                ) }}">

                                @csrf
                                @method('PATCH')

                                <div class="row g-3">

                                    <div class="col-md-8">

                                        <select name="language" class="form-select">

                                            <option value="">
                                                Pilih program bahasa
                                            </option>

                                            @foreach ($languageOptions as $code => $language)
                                                <option value="{{ $code }}" @selected(old('language', $selectedAccount->language) === $code)>

                                                    {{ $language }}

                                                </option>
                                            @endforeach

                                        </select>

                                    </div>

                                    <div class="col-md-4">

                                        <button type="submit" class="btn btn-primary w-100">

                                            <i class="bi bi-save me-1"></i>
                                            Simpan

                                        </button>

                                    </div>

                                </div>

                            </form>

                        </div>

                    </div>


                    {{-- =====================================
                        ASSIGN PENGAJAR PEMBIMBING
                        KHUSUS HALAMAN MURID
                    ====================================== --}}

                    @unless ($isTeacher)
                        <div class="card border-0 shadow-sm rounded-4 mb-4">

                            <div class="card-body p-4">

                                <h6 class="fw-bold mb-3">

                                    <i class="bi bi-person-plus me-2"></i>
                                    Assign Pengajar Pembimbing

                                </h6>

                                <form method="POST"
                                    action="{{ route(
                                        'access-assignments.teacher.store',
                                        [
                                            'account' => $selectedAccount->id,
                                        ],
                                        false,
                                    ) }}">

                                    @csrf

                                    <div class="row g-3">

                                        <div class="col-md-8">

                                            <select name="teacher_id" class="form-select" required>

                                                <option value="">
                                                    Pilih pengajar
                                                </option>

                                                @foreach ($teachers as $teacher)
                                                    @unless ($relatedUsers->contains('id', $teacher->id))
                                                        <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>

                                                            {{ $teacher->name }}

                                                            @if ($teacher->language)
                                                                —
                                                                {{ $languageOptions[$teacher->language] ?? $teacher->language }}
                                                            @endif

                                                        </option>
                                                    @endunless
                                                @endforeach

                                            </select>

                                        </div>

                                        <div class="col-md-4">

                                            <button type="submit" class="btn btn-primary w-100" @disabled(!$selectedAccount->hasActiveAccess())>

                                                <i class="bi bi-person-plus me-1"></i>
                                                Assign

                                            </button>

                                        </div>

                                    </div>

                                </form>

                            </div>

                        </div>
                    @endunless


                    {{-- =====================================
                        ASSIGN BUKU
                    ====================================== --}}

                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div class="card-body p-4">

                            <h6 class="fw-bold mb-3">

                                <i class="bi bi-bookmark-plus me-2"></i>
                                Assign Buku

                            </h6>

                            <form method="POST" action="{{ route('book-assignments.store', [], false) }}">

                                @csrf

                                <input type="hidden" name="recipient_ids[]" value="{{ $selectedAccount->id }}">

                                <div class="row g-3">

                                    <div class="col-md-7">

                                        <label for="assignBookSelect" class="form-label">
                                            Pilih Buku
                                        </label>

                                        <select name="book_id" id="assignBookSelect" class="form-select" required>

                                            <option value="">
                                                Pilih buku pembelajaran
                                            </option>

                                            @foreach ($books as $book)
                                                @php
                                                    $bookLangKey = $resolveBookLanguage($book);
                                                    $bookLangLabel =
                                                        $languageOptions[$bookLangKey] ?? ($bookLangKey ?: '-');
                                                @endphp
                                                <option value="{{ $book->id }}" data-language="{{ $bookLangKey }}"
                                                    @selected((string) old('book_id') === (string) $book->id)>

                                                    {{ $book->title }} ({{ $bookLangLabel }})

                                                </option>
                                            @endforeach

                                        </select>

                                    </div>

                                    <div class="col-md-5">

                                        <label class="form-label">
                                            Tanggal Berakhir
                                        </label>

                                        <input type="date" name="expires_at" class="form-control"
                                            min="{{ now()->addDay()->toDateString() }}"
                                            max="{{ now()->addDays(365)->toDateString() }}"
                                            value="{{ old('expires_at', now()->addDays(30)->toDateString()) }}" required>

                                    </div>

                                </div>

                                <div class="mt-3 text-end">

                                    <button type="submit" class="btn btn-primary" @disabled(!$selectedAccount->hasActiveAccess())>

                                        <i class="bi bi-plus-circle me-1"></i>
                                        Assign Buku

                                    </button>

                                </div>

                            </form>

                        </div>

                    </div>


                    {{-- =====================================
                        TABEL LIST BUKU (FILTER BAHASA & SELECT)
                    ====================================== --}}

                    <div class="card border-0 shadow-sm rounded-4 mb-4" id="assignableBooksPanel"
                        data-account-language="{{ $selectedAccountLang }}">

                        <div class="card-header bg-white p-4">

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">

                                <div>

                                    <h6 class="fw-bold mb-1">

                                        <i class="bi bi-collection me-2"></i>
                                        List Buku Pembelajaran

                                    </h6>

                                    <small class="text-muted">

                                        Pilih buku dari tabel untuk mengisi form Assign Buku di atas.

                                    </small>

                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2">

                                    <select id="bookLanguageFilter" class="form-select form-select-sm"
                                        style="width: auto; min-width: 170px;">

                                        <option value="">Semua Bahasa</option>

                                        @foreach ($languageOptions as $code => $language)
                                            <option value="{{ $code }}" @selected($defaultBookFilterLang === $code)>

                                                {{ $language }}

                                            </option>
                                        @endforeach

                                    </select>

                                    <input type="search" id="bookTitleSearch" class="form-control form-control-sm"
                                        placeholder="Cari judul buku..." style="width: auto; min-width: 180px;">

                                    @if ($defaultBookFilterLang !== '')
                                        <button type="button" id="resetBookLangToAccount"
                                            class="btn btn-outline-secondary btn-sm">
                                            Sesuai Akun
                                            ({{ $languageOptions[$defaultBookFilterLang] ?? $defaultBookFilterLang }})
                                        </button>
                                    @endif

                                </div>

                            </div>

                        </div>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle mb-0" id="assignableBooksTable">

                                <thead class="table-light">

                                    <tr>
                                        <th style="width: 64px;">Pilih</th>
                                        <th>Judul Buku</th>
                                        <th>Bahasa</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    @forelse ($books as $book)
                                        @php
                                            $bookLangKey = $resolveBookLanguage($book);
                                            $bookLangLabel = $languageOptions[$bookLangKey] ?? ($bookLangKey ?: '-');
                                        @endphp

                                        <tr class="assignable-book-row" data-book-id="{{ $book->id }}"
                                            data-language="{{ $bookLangKey }}"
                                            data-title="{{ mb_strtolower($book->title) }}">

                                            <td>

                                                <input type="radio" name="selected_book_row"
                                                    class="form-check-input book-row-radio" value="{{ $book->id }}"
                                                    aria-label="Pilih {{ $book->title }}">

                                            </td>

                                            <td class="fw-semibold">
                                                {{ $book->title }}
                                            </td>

                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    {{ $bookLangLabel }}
                                                </span>
                                            </td>

                                            <td class="text-end">

                                                <button type="button"
                                                    class="btn btn-outline-primary btn-sm select-book-btn"
                                                    data-book-id="{{ $book->id }}">
                                                    Pilih Buku
                                                </button>

                                            </td>

                                        </tr>

                                    @empty

                                        <tr>

                                            <td colspan="4" class="text-center text-muted py-4">
                                                Belum ada data buku.
                                            </td>

                                        </tr>
                                    @endforelse

                                    <tr id="noFilteredBooksRow" style="display: none;">

                                        <td colspan="4" class="text-center text-muted py-4">
                                            Tidak ada buku yang cocok dengan filter bahasa/pencarian.
                                        </td>

                                    </tr>

                                </tbody>

                            </table>

                        </div>

                    </div>


                    {{-- =====================================
                        DAFTAR BUKU ASSIGNMENT
                    ====================================== --}}

                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div class="card-header bg-white p-4">

                            <h6 class="fw-bold mb-0">

                                <i class="bi bi-bookshelf me-2"></i>
                                Buku yang Di-assign

                            </h6>

                        </div>

                        <div class="table-responsive">

                            <table class="table align-middle mb-0">

                                <thead class="table-light">

                                    <tr>
                                        <th>Judul Buku</th>
                                        <th>Assigned By</th>
                                        <th>Berakhir</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    @forelse ($assignments as $assignment)
                                        <tr>

                                            <td class="fw-semibold">
                                                {{ $assignment->title }}
                                            </td>

                                            <td>
                                                {{ $assignment->grantor_name }}
                                            </td>

                                            <td class="text-nowrap">

                                                {{ $assignment->expires_at ? \Carbon\Carbon::parse($assignment->expires_at)->format('d M Y') : 'Tanpa batas' }}

                                            </td>

                                            <td>

                                                @if ($activeAssignmentIds->contains($assignment->id))
                                                    <span class="badge bg-success">
                                                        Aktif
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary">
                                                        Tidak Aktif
                                                    </span>
                                                @endif

                                            </td>

                                            <td>

                                                <form method="POST"
                                                    action="{{ route(
                                                        'book-assignments.destroy',
                                                        [
                                                            'assignmentId' => $assignment->id,
                                                        ],
                                                        false,
                                                    ) }}"
                                                    onsubmit="return confirm('Cabut akses buku ini beserta assignment turunannya?')">

                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                                        title="Cabut akses buku">

                                                        <i class="bi bi-trash"></i>

                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                    @empty

                                        <tr>

                                            <td colspan="5" class="text-center text-muted py-4">

                                                Belum ada buku yang di-assign.

                                            </td>

                                        </tr>
                                    @endforelse

                                </tbody>

                            </table>

                        </div>

                    </div>


                    {{-- =====================================
                        RELASI PENGAJAR DAN MURID
                    ====================================== --}}

                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div class="card-header bg-white p-4">

                            <h6 class="fw-bold mb-0">

                                <i class="bi bi-diagram-3 me-2"></i>

                                {{ $isTeacher ? 'Daftar Murid Bimbingan' : 'Daftar Pengajar Pembimbing' }}

                                <span class="badge bg-primary ms-2">
                                    {{ $relatedUsers->count() }}
                                </span>

                            </h6>

                        </div>

                        <div class="table-responsive">

                            <table class="table align-middle mb-0">

                                <thead class="table-light">

                                    <tr>
                                        <th>Nama</th>
                                        <th>Bahasa</th>
                                        <th>Status</th>

                                        @unless ($isTeacher)
                                            <th>Aksi</th>
                                        @endunless
                                    </tr>

                                </thead>

                                <tbody>

                                    @forelse ($relatedUsers as $related)
                                        <tr>

                                            <td>

                                                <div class="fw-semibold">
                                                    {{ $related->name }}
                                                </div>

                                                <small class="text-muted">
                                                    {{ $related->email }}
                                                </small>

                                            </td>

                                            <td>

                                                {{ $languageOptions[$related->language] ?? ($related->language ?? '-') }}

                                            </td>

                                            <td>

                                                @if ($related->hasActiveAccess())
                                                    <span class="badge bg-success">
                                                        Aktif
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary">
                                                        Nonaktif
                                                    </span>
                                                @endif

                                            </td>

                                            @unless ($isTeacher)
                                                <td>

                                                    <form method="POST"
                                                        action="{{ route(
                                                            'access-assignments.teacher.destroy',
                                                            [
                                                                'account' => $selectedAccount->id,
                                                                'teacherId' => $related->id,
                                                            ],
                                                            false,
                                                        ) }}"
                                                        onsubmit="return confirm('Cabut relasi pengajar ini?')">

                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit" class="btn btn-outline-danger btn-sm">

                                                            <i class="bi bi-person-dash"></i>

                                                        </button>

                                                    </form>

                                                </td>
                                            @endunless

                                        </tr>

                                    @empty

                                        <tr>

                                            <td colspan="{{ $isTeacher ? 3 : 4 }}" class="text-center text-muted py-4">

                                                Belum ada
                                                {{ $isTeacher ? 'murid bimbingan' : 'pengajar pembimbing' }}.

                                            </td>

                                        </tr>
                                    @endforelse

                                </tbody>

                            </table>

                        </div>

                    </div>
                @else
                    <div class="card border-0 shadow-sm rounded-4">

                        <div class="card-body text-center py-5">

                            <i class="bi bi-people display-4 text-muted"></i>

                            <h5 class="mt-3">
                                Belum Ada Pengguna yang Dipilih
                            </h5>

                            <p class="text-muted">
                                Pilih pengguna untuk mengatur akses pembelajaran.
                            </p>

                        </div>

                    </div>

                @endif

            </div>

        </div>

    </div>

@endsection

@push('scripts')
    @vite('resources/js/access-assignment-books.js')
@endpush
