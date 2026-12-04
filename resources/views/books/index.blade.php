@extends('layouts.lms')

@section('title', 'List buku')

@section('content')
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/library.css') }}">
    @endpush

    <div class="library-page">

        {{-- PAGE HEADER --}}
        <div class="library-header">

            <div>
                <div class="library-eyebrow">
                    COLLECTION
                </div>

                <h2>Library</h2>

                <p>
                    Kelola dan atur semua flipbook milikmu.
                </p>
            </div>

            <a href="{{ route('books.create') }}" class="btn-upload-book">

                <i class="bi bi-plus-lg"></i>
                Upload Book

            </a>

        </div>
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @include('books.partials.folders')

        <hr class="my-4">

        <h5 class="fw-bold mb-3">
            List Buku
        </h5>

        {{-- SUCCESS MESSAGE --}}
        @if (session('success'))
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-1"></i>
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning">
                {{ session('warning') }}
            </div>
        @endif

        {{-- SEARCH & FILTER --}}
        <form action="{{ route('books.index') }}" method="GET" class="library-filter">

            <div class="search-wrapper">

                <i class="bi bi-search"></i>

                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul buku...">

            </div>

            <div class="filter-wrapper">

                <i class="bi bi-folder"></i>

                <select name="folder">

                    <option value="">
                        Semua folder
                    </option>

                    @foreach ($folders as $folder)
                        <option value="{{ $folder->id }}" {{ request('folder') == $folder->id ? 'selected' : '' }}>

                            {{ $folder->name }}

                        </option>
                    @endforeach

                </select>

            </div>

            <button type="submit" class="btn-search">

                <i class="bi bi-search"></i>
                Search

            </button>

            @if (request('search') || request('folder'))
                <a href="{{ route('books.index') }}" class="btn-reset" title="Reset filter">

                    <i class="bi bi-arrow-counterclockwise"></i>

                </a>
            @endif

        </form>

        {{-- COLLECTION INFO --}}
        <div class="collection-info">

            <div>
                <i class="bi bi-collection me-1"></i>

                <strong>{{ $books->total() }}</strong> buku
            </div>

            <span>
                <i class="bi bi-list-ul me-1"></i>
                List View
            </span>

        </div>

        {{-- BOOK LIST --}}
        <div class="book-list">

            @forelse ($books as $book)
                <div class="book-item">

                    {{-- BOOK THUMBNAIL --}}
                    <div class="book-cover">

                        @if ($book->thumbnail_path)
                            <img src="{{ route('books.thumbnail', $book) }}" alt="{{ $book->title }}" loading="lazy">
                        @else
                            <div class="book-cover-empty">

                                <i class="bi bi-file-earmark-pdf"></i>

                                <span>PDF</span>

                            </div>
                        @endif

                    </div>

                    {{-- BOOK CONTENT --}}
                    <div class="book-content">

                        {{-- TOP INFORMATION --}}
                        <div class="book-top">

                            <div class="book-badges">

                                {{-- FOLDER --}}
                                @if ($book->folder)
                                    <span class="folder-badge">

                                        <i class="bi bi-folder"></i>
                                        {{ $book->folder->name }}

                                    </span>
                                @else
                                    <span class="folder-badge">

                                        <i class="bi bi-folder"></i>
                                        Tanpa Folder

                                    </span>
                                @endif

                                {{-- PASSWORD --}}
                                @if ($book->password)
                                    <span class="protected-badge">

                                        <i class="bi bi-lock-fill"></i>
                                        Protected

                                    </span>
                                @endif

                            </div>
                            {{-- VISIBILITY --}}
                            <span class="visibility-badge">

                                <i class="bi bi-shield-lock"></i>

                                {{ ucfirst($book->visibility ?? 'private') }}

                            </span>

                        </div>

                        {{-- TITLE --}}
                        <h4 class="book-title">

                            {{ $book->title }}

                        </h4>

                        {{-- DESCRIPTION --}}
                        <p class="book-description">

                            {{ \Illuminate\Support\Str::limit($book->description ?: 'Tidak ada deskripsi.', 150) }}

                        </p>

                        {{-- METADATA --}}
                        <div class="book-metadata">

                            <span>

                                <i class="bi bi-book"></i>

                                @if ($book->total_pages > 0)
                                    {{ $book->total_pages }} halaman
                                @else
                                    Belum diproses
                                @endif

                            </span>

                            <span>

                                <i class="bi bi-calendar3"></i>

                                {{ $book->created_at->format('d M Y') }}

                            </span>

                            @if ($book->file_size)
                                <span>

                                    <i class="bi bi-hdd"></i>

                                    {{ number_format($book->file_size / 1048576, 2) }} MB

                                </span>
                            @endif

                        </div>

                        {{-- BOOK ACTIONS --}}
                        <div class="book-actions">

                            {{-- OPEN BOOK --}}
                            <a href="{{ route('books.read', $book) }}" class="action-open">

                                <i class="bi bi-book-half"></i>
                                Open Book

                            </a>

                            {{-- EDIT BOOK
                            <a href="{{ route('books.read', $book) }}" class="action-open">

                                <i class="bi bi-book-half"></i>
                                Open Studio

                            </a> --}}
                            @if ($book->allow_download)
                                <a href="{{ route('books.download', $book) }}" class="action-link">

                                    <i class="bi bi-download"></i>
                                    Download

                                </a>
                            @endif

                            <div class="action-spacer"></div>

                            {{-- DELETE BOOK --}}
                            <form action="{{ route('books.destroy', $book) }}" method="POST" class="delete-form"
                                onsubmit="return confirm('Yakin ingin menghapus buku ini?')">

                                @csrf
                                @method('DELETE')

                                <button type="submit" class="action-delete">

                                    <i class="bi bi-trash3"></i>
                                    Delete

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            @empty

                {{-- EMPTY STATE --}}
                <div class="library-empty">

                    <div class="empty-icon">

                        <i class="bi bi-journal-bookmark"></i>

                    </div>

                    <h5>Belum ada buku</h5>

                    <p>
                        Upload PDF untuk mulai membuat
                        koleksi flipbook milikmu.
                    </p>

                    <a href="{{ route('books.create') }}" class="btn-upload-book">

                        <i class="bi bi-plus-lg"></i>
                        Upload Book

                    </a>

                </div>
            @endforelse

        </div>

        {{-- PAGINATION --}}
        <div class="library-pagination">

            {{ $books->withQueryString()->links('pagination::bootstrap-5') }}

        </div>

    </div>

@endsection


@push('styles')
    <style>
        /* ==============================
                                           LIBRARY PAGE
                                        ============================== */

        .library-page {
            --library-primary: #2563eb;
            --library-primary-dark: #1d4ed8;
            --library-text: #1e293b;
            --library-muted: #64748b;
            --library-border: #e2e8f0;

            padding: 24px 12px;
        }

        .library-page a {
            text-decoration: none;
        }

        /* ==============================
                                           PAGE HEADER
                                        ============================== */

        .library-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 28px;
        }

        .library-eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.8px;
            color: var(--library-primary);
            margin-bottom: 7px;
        }

        .library-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: var(--library-text);
            margin-bottom: 5px;
        }

        .library-header p {
            color: var(--library-muted);
            font-size: 14px;
            margin: 0;
        }

        .btn-upload-book {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 11px 20px;
            background: var(--library-primary);
            color: white;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            transition: .2s;
        }

        .btn-upload-book:hover {
            color: white;
            background: var(--library-primary-dark);
        }

        /* ==============================
                                           SEARCH & FILTER
                                        ============================== */

        .library-filter {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 15px;
            border: 1px solid var(--library-border);
            background: white;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .search-wrapper {
            flex: 2;
            min-width: 220px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 15px;
            background: #f8fafc;
            border: 1px solid var(--library-border);
            border-radius: 8px;
        }

        .search-wrapper i {
            color: #94a3b8;
            font-size: 16px;
        }

        .search-wrapper input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-size: 14px;
            color: var(--library-text);
        }

        .filter-wrapper {
            flex: 1;
            min-width: 180px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 15px;
            background: #f8fafc;
            border: 1px solid var(--library-border);
            border-radius: 8px;
        }

        .filter-wrapper i {
            color: var(--library-muted);
        }

        .filter-wrapper select {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-size: 14px;
            color: var(--library-text);
            cursor: pointer;
        }

        .search-wrapper:focus-within,
        .filter-wrapper:focus-within {
            border-color: var(--library-primary);
        }

        .btn-search {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #1e293b;
            color: white;
            border: none;
            padding: 12px 25px;
            font-size: 14px;
            border-radius: 8px;
            transition: .2s;
        }

        .btn-search:hover {
            background: #334155;
        }

        .btn-reset {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 44px;
            height: 44px;
            border: 1px solid var(--library-border);
            border-radius: 8px;
            color: var(--library-muted);
        }

        /* ==============================
                                           COLLECTION INFORMATION
                                        ============================== */

        .collection-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--library-muted);
            margin-bottom: 15px;
            font-size: 13px;
        }

        /* ==============================
                                           BOOK LIST
                                        ============================== */

        .book-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .book-item {
            display: flex;
            align-items: stretch;
            gap: 25px;
            background: #ffffff;
            border: 1px solid var(--library-border);
            border-radius: 14px;
            padding: 22px;
            transition: border-color .2s, box-shadow .2s;
        }

        .book-item:hover {
            border-color: #bfdbfe;
            box-shadow: 0 7px 25px rgba(37, 99, 235, .06);
        }

        /* ==============================
                                           BOOK COVER
                                        ============================== */

        .book-cover {
            flex: 0 0 135px;
            width: 135px;
            height: 190px;
            overflow: hidden;
            background: #f1f5f9;
            border-radius: 8px;
            border: 1px solid var(--library-border);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .book-cover img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .book-cover-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .book-cover-empty i {
            font-size: 45px;
            color: #ef4444;
        }

        .book-cover-empty span {
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: 2px;
        }

        /* ==============================
                                           BOOK CONTENT
                                        ============================== */

        .book-content {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .book-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 13px;
        }

        .book-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .folder-badge,
        .protected-badge,
        .visibility-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }

        .folder-badge {
            background: #eff6ff;
            color: #2563eb;
        }

        .protected-badge {
            background: #fff7df;
            color: #a16207;
        }

        .visibility-badge {
            background: #f1f5f9;
            color: #64748b;
        }

        .book-title {
            font-size: 20px;
            font-weight: 700;
            line-height: 1.5;
            color: var(--library-text);
            overflow-wrap: anywhere;
            margin: 0 0 5px;
        }

        .book-description {
            font-size: 14px;
            color: var(--library-muted);
            overflow-wrap: anywhere;
            margin-bottom: 15px;
        }

        .book-metadata {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            color: var(--library-muted);
            font-size: 13px;
            margin-bottom: 20px;
        }

        .book-metadata span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .book-metadata i {
            color: #94a3b8;
            font-size: 15px;
        }

        /* ==============================
                                           BOOK ACTIONS
                                        ============================== */

        .book-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            margin-top: auto;
            padding-top: 15px;
            border-top: 1px solid #edf2f7;
        }

        .action-open {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 17px;
            background: var(--library-primary);
            color: white;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .action-open:hover {
            background: var(--library-primary-dark);
            color: white;
        }

        .action-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--library-muted);
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .action-link:hover {
            color: var(--library-primary);
        }

        .action-spacer {
            flex: 1;
        }

        .delete-form {
            margin: 0;
        }

        .action-delete {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: none;
            background: transparent;
            color: #dc2626;
            font-size: 13px;
            padding: 8px;
            border-radius: 6px;
            transition: .2s;
        }

        .action-delete:hover {
            background: #fef2f2;
        }

        /* ==============================
                                           EMPTY STATE
                                        ============================== */

        .library-empty {
            text-align: center;
            padding: 65px 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            background: white;
        }

        .empty-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: var(--library-primary);
            border-radius: 50%;
            font-size: 32px;
        }

        .library-empty h5 {
            font-weight: 700;
            color: var(--library-text);
        }

        .library-empty p {
            color: var(--library-muted);
            font-size: 14px;
            margin-bottom: 22px;
        }

        .library-pagination {
            margin-top: 25px;
        }

        /* ==============================
                                           RESPONSIVE
                                        ============================== */

        @media (max-width: 768px) {

            .library-page {
                padding: 15px 0;
            }

            .library-header h2 {
                font-size: 24px;
            }

            .library-filter {
                flex-direction: column;
                align-items: stretch;
            }

            .search-wrapper,
            .filter-wrapper {
                min-width: 0;
                width: 100%;
            }

            .book-item {
                gap: 15px;
                padding: 15px;
            }

            .book-cover {
                flex: 0 0 100px;
                width: 100px;
                height: 145px;
            }

            .book-title {
                font-size: 17px;
            }

            .book-description {
                font-size: 12px;
            }

            .book-metadata {
                gap: 10px;
                font-size: 11px;
            }

            .book-actions {
                gap: 12px;
            }

            .action-spacer {
                display: none;
            }

        }

        @media (max-width: 480px) {

            .book-item {
                flex-direction: column;
            }

            .book-cover {
                width: 100%;
                height: 200px;
                flex: none;
            }

            .book-actions {
                justify-content: flex-start;
            }

            .action-open {
                width: 100%;
            }

        }
    </style>
@endpush
