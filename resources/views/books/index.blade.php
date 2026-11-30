@extends('layouts.main')

@section('title', 'My Books - MyFlipbook')

@section('content')

    <div class="container-fluid py-4">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">My Books</h3>
                <p class="text-secondary mb-0">
                    Kelola semua flipbook milikmu.
                </p>
            </div>

            <a href="{{ route('books.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Upload Book
            </a>
        </div>

        {{-- NOTIFICATION --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- SEARCH & FILTER --}}
        <form method="GET" action="{{ route('books.index') }}" class="card main-card p-3 mb-4">

            <div class="row g-2">

                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Cari judul buku..."
                        value="{{ request('search') }}">
                </div>

                <div class="col-md-4">
                    <select name="folder" class="form-select">

                        <option value="">Semua folder</option>

                        @foreach ($folders as $folder)
                            <option value="{{ $folder->id }}" {{ request('folder') == $folder->id ? 'selected' : '' }}>

                                {{ $folder->name }}

                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-search me-1"></i> Search
                    </button>
                </div>

            </div>
        </form>

        {{-- BOOK LIST --}}
        @if ($books->count())

            <div class="row g-3">

                @foreach ($books as $book)
                    <div class="col-md-6 col-xl-4">

                        <div class="card main-card h-100 book-card">

                            {{-- BOOK COVER --}}
                            <div class="bg-light d-flex align-items-center justify-content-center"
                                style="height: 180px; overflow: hidden;">


                                @if ($book->thumbnail_path)
                                    <img src="{{ route('books.thumbnail', $book) }}" alt="{{ $book->title }}"
                                        loading="lazy"
                                        style="
            width: 100%;
            height: 100%;
            object-fit: contain;
        ">
                                @else
                                    <i class="bi bi-file-earmark-pdf text-danger" style="font-size: 65px;">
                                    </i>
                                @endif


                            </div>

                            {{-- BOOK DETAILS --}}
                            <div class="card-body">

                                <div class="d-flex justify-content-between align-items-center mb-2">

                                    <span class="badge bg-warning-subtle text-dark">
                                        <i class="bi bi-folder me-1"></i>
                                        {{ $book->folder->name ?? 'Tanpa Folder' }}
                                    </span>

                                    <span class="badge bg-secondary-subtle text-secondary">
                                        {{ ucfirst($book->visibility) }}
                                    </span>

                                </div>

                                <h5 class="fw-bold">
                                    {{ $book->title }}
                                </h5>

                                <p class="text-secondary small">
                                    {{ \Illuminate\Support\Str::limit($book->description, 100) ?: 'Belum ada deskripsi.' }}
                                </p>

                                <div class="small text-secondary mb-3">

                                    <i class="bi bi-file-earmark me-1"></i>

                                    @if ($book->total_pages > 0)
                                        {{ $book->total_pages }} halaman
                                    @else
                                        Belum diproses
                                    @endif

                                    <span class="mx-2">•</span>

                                    <i class="bi bi-calendar3 me-1"></i>
                                    {{ $book->created_at->format('d M Y') }}

                                </div>

                                {{-- ACTION --}}
                                <div class="d-flex gap-2">
                                    @if ($book->password)
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-lock-fill me-1"></i>
                                            Protected
                                        </span>
                                    @else
                                        <span class="badge bg-light text-secondary">
                                            <i class="bi bi-unlock me-1"></i>
                                            Unprotected
                                        </span>
                                    @endif

                                    <a href="{{ route('books.read', ['book' => $book->id]) }}"
                                        class="btn btn-primary btn-sm flex-fill">

                                        <i class="bi bi-book-half"></i> Open Book

                                    </a>

                                    <a href="{{ route('books.edit', $book) }}" class="btn btn-outline-primary btn-sm">

                                        <i class="bi bi-pencil"></i>

                                    </a>

                                    <form action="{{ route('books.destroy', $book) }}" method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus buku ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>

                                    </form>

                                </div>

                            </div>

                        </div>

                    </div>
                @endforeach

            </div>

            {{-- PAGINATION --}}
            <div class="mt-4">
                {{ $books->links() }}
            </div>
        @else
            <div class="card main-card text-center p-5">

                <i class="bi bi-journal-plus text-secondary" style="font-size: 55px;"></i>

                <h5 class="mt-3">Belum ada buku</h5>

                <p class="text-secondary">
                    Mulai dengan menambahkan buku pertamamu.
                </p>

                <a href="{{ route('books.create') }}" class="btn btn-primary mx-auto">

                    Tambahkan Buku

                </a>

            </div>

        @endif

    </div>

@endsection

@push('styles')
    <style>
        .book-card {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            transition: all .2s ease;
        }

        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, .08);
        }
    </style>
@endpush
