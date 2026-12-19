@extends('layouts.lms')

@section('title', 'Buku Pembelajaran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/assigned-books.css') }}">
@endpush

@section('content')

    <div class="ab-page">

        {{-- =================================
             PAGE HEADER
        ================================= --}}

        <div class="ab-heading d-flex flex-wrap align-items-end justify-content-between gap-3">

            <div>

                <div class="ab-eyebrow">

                    <span></span>

                    LEARNING COLLECTION

                </div>

                <h2>Buku Pembelajaran</h2>

                <p>
                    Daftar buku yang tersedia untuk
                    kegiatan pembelajaranmu.
                </p>

            </div>

            @if (auth()->user()->role === 'murid')
                <div>
                    <button type="button" class="btn ab-primary-btn d-inline-flex align-items-center gap-2"
                        data-bs-toggle="modal" data-bs-target="#redeemCodeModal">
                        <i class="bi bi-key"></i>
                        Klaim Kode Buku
                    </button>
                </div>
            @endif

        </div>


        {{-- =================================
             FOLDERS
        ================================= --}}

        <section class="ab-folder-section">

            <div class="ab-section-heading">

                <div class="d-flex align-items-center gap-2">

                    <i class="bi bi-folder2"></i>

                    <h6>Folders</h6>

                    <span class="ab-count-badge">
                        {{ $folders->count() }} folder
                    </span>

                </div>

            </div>


            <div class="ab-folder-grid">

                {{-- SEMUA BUKU --}}

                <a href="{{ route(
                    'learning.books.index',
                    [
                        'folder_id' => 'all',
                        'search' => $search,
                        'sort' => $sort,
                    ],
                    false,
                ) }}"
                    class="ab-folder-card
                   {{ $folderId === 'all' ? 'active' : '' }}">

                    <div class="ab-folder-icon">

                        <i class="bi bi-folder-fill"></i>

                    </div>

                    <div class="ab-folder-info">

                        <strong>Semua Buku</strong>

                        <small>
                            {{ $totalBooks }} flipbook
                        </small>

                    </div>

                    @if ($folderId === 'all')
                        <span class="ab-active-dot"></span>
                    @endif

                </a>


                {{-- FOLDER YANG DAPAT DIAKSES --}}

                @foreach ($folders as $folder)
                    <a href="{{ route(
                        'learning.books.index',
                        [
                            'folder_id' => $folder->id,
                            'search' => $search,
                            'sort' => $sort,
                        ],
                        false,
                    ) }}"
                        class="ab-folder-card
                       {{ (string) $folderId === (string) $folder->id ? 'active' : '' }}">

                        <div class="ab-folder-icon">

                            <i class="bi bi-folder-fill"></i>

                        </div>

                        <div class="ab-folder-info">

                            <strong>{{ $folder->name }}</strong>

                            <small>
                                {{ $folder->total }} flipbook
                            </small>

                        </div>

                        @if ((string) $folderId === (string) $folder->id)
                            <span class="ab-active-dot"></span>
                        @endif

                    </a>
                @endforeach


                {{-- TANPA FOLDER --}}

                @if ($unfiledCount > 0)

                    <a href="{{ route(
                        'learning.books.index',
                        [
                            'folder_id' => 'none',
                            'search' => $search,
                            'sort' => $sort,
                        ],
                        false,
                    ) }}"
                        class="ab-folder-card
                       {{ $folderId === 'none' ? 'active' : '' }}">

                        <div class="ab-folder-icon">

                            <i class="bi bi-folder"></i>

                        </div>

                        <div class="ab-folder-info">

                            <strong>Tanpa Folder</strong>

                            <small>
                                {{ $unfiledCount }} flipbook
                            </small>

                        </div>

                        @if ($folderId === 'none')
                            <span class="ab-active-dot"></span>
                        @endif

                    </a>

                @endif

            </div>

        </section>


        {{-- =================================
             LIST BOOK HEADER
        ================================= --}}

        <div class="ab-section-heading">

            <h6>List Buku</h6>

        </div>


        {{-- =================================
             SEARCH & FILTER
        ================================= --}}

        <div class="ab-toolbar">

            <form method="GET" action="{{ route('learning.books.index', [], false) }}" class="ab-filter-form">


                {{-- SEARCH --}}

                <div class="ab-search">

                    <i class="bi bi-search"></i>

                    <input type="search" name="search" value="{{ $search }}" class="form-control"
                        placeholder="Cari judul buku..." maxlength="255">

                </div>


                {{-- FOLDER FILTER --}}

                <select name="folder_id" class="form-select" onchange="this.form.submit()">

                    <option value="all">
                        Semua Folder
                    </option>

                    @foreach ($folders as $folder)
                        <option value="{{ $folder->id }}" @selected((string) $folderId === (string) $folder->id)>

                            {{ $folder->name }}

                        </option>
                    @endforeach

                    @if ($unfiledCount > 0)
                        <option value="none" @selected($folderId === 'none')>

                            Tanpa Folder

                        </option>
                    @endif

                </select>


                {{-- SORTING --}}

                <select name="sort" class="form-select" onchange="this.form.submit()">

                    <option value="newest" @selected($sort === 'newest')>

                        Terbaru

                    </option>

                    <option value="az" @selected($sort === 'az')>

                        Judul A-Z

                    </option>

                </select>


                <button type="submit" class="btn ab-primary-btn">

                    Cari

                </button>

                @if ($search || $folderId !== 'all' || $sort !== 'newest')
                    <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-outline-secondary">

                        Reset

                    </a>
                @endif

            </form>


            <div class="ab-view-controls">

                <span class="ab-book-counter">

                    <i class="bi bi-book"></i>

                    {{ $books->total() }} buku

                </span>


                {{-- VIEW TOGGLE --}}

                <div class="ab-view-toggle">

                    <button type="button" id="abGridView" class="ab-view-btn active" aria-pressed="true">

                        <i class="bi bi-grid-fill"></i>

                        Grid View

                    </button>

                    <button type="button" id="abListView" class="ab-view-btn" aria-pressed="false">

                        <i class="bi bi-list-ul"></i>

                        List View

                    </button>

                </div>

            </div>

        </div>


        {{-- =================================
             BOOK COLLECTION
        ================================= --}}

        <div id="abBooksContainer" class="ab-grid">

            @forelse ($books as $book)
                @php

                    $bookFolder = $folderNames->get($book->folder_id, 'Umum');

                    $fileSize = $book->file_size ? number_format($book->file_size / 1048576, 2, ',', '.') . ' MB' : '-';

                @endphp

                <article class="ab-book">


                    {{-- BOOK COVER --}}

                    <div class="ab-cover">

                        <span class="ab-folder-badge">

                            <i class="bi bi-folder2"></i>

                            {{ $bookFolder }}

                        </span>


                        @if ($book->password)
                            <span class="ab-lock-badge">

                                <i class="bi bi-lock-fill"></i>

                                Terkunci

                            </span>
                        @endif


                        {{-- BOOK MOCKUP --}}

                        <div class="ab-book-mockup">

                            <div class="ab-cover-fallback">

                                <span>LEARNING BOOK</span>

                                <i class="bi bi-book-half"></i>

                                <strong>
                                    {{ $book->title }}
                                </strong>

                            </div>


                            @if ($book->thumbnail_path && !$book->password)
                                <img src="{{ route('learning.books.thumbnail', $book, false) }}" class="ab-cover-image"
                                    alt="Cover {{ $book->title }}" loading="lazy" onerror="this.hidden = true">
                            @endif


                            <div class="ab-book-spine"></div>


                            <div class="ab-cover-top">

                                <span>PDF</span>

                                <span>
                                    {{ $book->total_pages ?? 0 }} hal
                                </span>

                            </div>


                            <div class="ab-cover-bottom">

                                <span>FLIPBOOK</span>

                                <span>LMS</span>

                            </div>

                        </div>

                    </div>


                    {{-- BOOK CONTENT --}}

                    <div class="ab-book-body">

                        <div class="ab-book-description">

                            <h5>

                                <a href="{{ route('learning.books.show', $book, false) }}">

                                    {{ $book->title }}

                                </a>

                            </h5>

                            <p>

                                {{ \Illuminate\Support\Str::limit($book->description ?: 'Tidak ada deskripsi.', 90) }}

                            </p>

                        </div>


                        <div class="ab-book-footer">

                            {{-- METADATA --}}

                            <div class="ab-book-meta">

                                <span>

                                    <i class="bi bi-file-earmark-text"></i>

                                    {{ $book->total_pages ?? 0 }} halaman

                                </span>

                                <span>

                                    <i class="bi bi-calendar3"></i>

                                    {{ $book->created_at ? $book->created_at->format('d M Y') : '-' }}

                                </span>

                                <span>

                                    {{ $fileSize }}

                                </span>

                            </div>


                            {{-- READ BUTTON --}}

                            <a href="{{ route('learning.books.show', $book, false) }}"
                                class="btn ab-primary-btn ab-open-btn">

                                @if (auth()->user()->role === 'pengajar')
                                    <i class="bi bi-person-video3 me-1"></i>

                                    Teaching Mode
                                @else
                                    <i class="bi bi-book-half me-1"></i>

                                    Baca Buku
                                @endif

                            </a>

                        </div>

                    </div>

                </article>

            @empty

                <div class="ab-empty">

                    <div class="ab-empty-icon">

                        <i class="bi bi-journal-bookmark"></i>

                    </div>

                    <h5>
                        {{ $search ? 'Buku tidak ditemukan' : 'Belum ada buku pembelajaran' }}
                    </h5>

                    <p>
                        Buku yang diberikan oleh administrator,
                        pengajar, atau melalui kode akses akan muncul di sini.
                    </p>

                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @if ($search || $folderId !== 'all')
                            <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-outline-secondary">
                                Lihat Semua Buku
                            </a>
                        @endif

                        @if (auth()->user()->role === 'murid')
                            <button type="button" class="btn ab-primary-btn" data-bs-toggle="modal"
                                data-bs-target="#redeemCodeModal">
                                <i class="bi bi-key me-1"></i>
                                Klaim Kode Buku
                            </button>
                        @endif
                    </div>

                </div>
            @endforelse

        </div>


        {{-- PAGINATION --}}

        @if ($books->hasPages())
            <div class="ab-pagination">

                {{ $books->links('pagination::bootstrap-5') }}

            </div>
        @endif

    </div>


    {{-- =================================
         MODAL KLAIM KODE BUKU (MURID)
    ================================= --}}

    @if (auth()->user()->role === 'murid')
        <div class="modal fade" id="redeemCodeModal" tabindex="-1" aria-labelledby="redeemCodeModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <form method="POST" action="{{ route('learning.books.redeem', [], false) }}">
                        @csrf
                        <div class="modal-header border-bottom">
                            <h5 class="modal-title fw-bold fs-6 text-dark" id="redeemCodeModalLabel">
                                <i class="bi bi-key text-primary me-1"></i> Klaim Kode Akses Buku
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body d-flex flex-column gap-3">
                            <p class="small text-muted mb-0">
                                Masukkan kode unik yang dikirim oleh admin untuk membuka akses buku pembelajaran secara
                                otomatis.
                            </p>
                            <div>
                                <label for="redeemCodeInput" class="form-label small fw-semibold">Kode Akses</label>
                                <input type="text" name="code" id="redeemCodeInput" value="{{ old('code') }}"
                                    class="form-control form-control-lg text-center rounded-3 @error('code') is-invalid @enderror"
                                    style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; letter-spacing: 0.08em; text-transform: uppercase;"
                                    placeholder="KL-XXXX-XXXX" maxlength="40" autocomplete="off" required>
                                @error('code')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="modal-footer border-top-0 pt-0">
                            <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                                data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn ab-primary-btn btn-sm px-4">
                                <i class="bi bi-unlock me-1"></i> Klaim Akses
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif


    {{-- =================================
         GRID & LIST VIEW
    ================================= --}}

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const container = document.getElementById('abBooksContainer');
            const gridButton = document.getElementById('abGridView');
            const listButton = document.getElementById('abListView');

            if (container && gridButton && listButton) {
                function setView(mode) {

                    const isList = mode === 'list';

                    container.classList.toggle('ab-list', isList);

                    gridButton.classList.toggle('active', !isList);
                    listButton.classList.toggle('active', isList);

                    gridButton.setAttribute('aria-pressed', String(!isList));
                    listButton.setAttribute('aria-pressed', String(isList));

                    try {
                        localStorage.setItem('assignedBooksView', mode);
                    } catch (error) {
                        console.warn(error);
                    }

                }

                let savedView = 'grid';

                try {
                    savedView = localStorage.getItem('assignedBooksView') || 'grid';
                } catch (error) {
                    console.warn(error);
                }

                setView(savedView);

                gridButton.addEventListener('click', function() {
                    setView('grid');
                });

                listButton.addEventListener('click', function() {
                    setView('list');
                });
            }

            const redeemInput = document.getElementById('redeemCodeInput');
            if (redeemInput) {
                redeemInput.addEventListener('input', function() {
                    redeemInput.value = redeemInput.value.toUpperCase().replace(/\s+/g, '');
                });
            }

        });
    </script>

    @if (auth()->user()->role === 'murid' && $errors->has('code'))
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const modalEl = document.getElementById('redeemCodeModal');
                    if (modalEl && window.bootstrap) {
                        new bootstrap.Modal(modalEl).show();
                    }
                });
            </script>
        @endpush
    @endif

@endsection
