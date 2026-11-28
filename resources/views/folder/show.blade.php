@extends('layouts.main')

@section('title', $folder->name . ' - MyFlipbook')

@section('content')

    <div class="container-fluid py-4">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="{{ route('folders.index') }}" class="text-decoration-none text-muted small">
                    <i class="bi bi-arrow-left me-1"></i>
                    Back to My Folders
                </a>

                <div class="d-flex align-items-center gap-3 mt-3">
                    <div class="folder-icon">
                        <i class="bi bi-folder-fill"></i>
                    </div>

                    <div>
                        <h3 class="fw-bold mb-1">{{ $folder->name }}</h3>
                        <p class="text-muted mb-0">
                            {{ $folder->description ?: 'No description' }}
                        </p>
                    </div>
                </div>
            </div>

            <a href="{{ route('books.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>
                Upload Book
            </a>
        </div>

        {{-- NOTIFICATION --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- BOOK COUNT --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h5 class="fw-bold mb-1">Books in this folder</h5>
                <p class="text-muted small mb-0">
                    {{ $books->total() }} books available
                </p>
            </div>
        </div>

        {{-- BOOK LIST --}}
        <div class="row g-4">

            @forelse($books as $book)
                <div class="col-md-6 col-lg-4 col-xl-3">

                    <div class="card border-0 shadow-sm h-100 book-card">

                        {{-- COVER --}}
                        <div class="book-cover">

                            @if ($book->thumbnail_path)
                                <img src="{{ asset('storage/' . $book->thumbnail_path) }}" alt="{{ $book->title }}">
                            @else
                                <div class="default-cover">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                    <span>PDF BOOK</span>
                                </div>
                            @endif

                        </div>

                        {{-- DETAILS --}}
                        <div class="card-body">

                            <h6 class="fw-bold mb-2">
                                {{ $book->title }}
                            </h6>

                            <p class="text-muted small mb-3">
                                {{ $book->description ?: 'No description available.' }}
                            </p>

                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-light text-secondary">
                                    <i class="bi bi-file-earmark-pdf me-1"></i>
                                    PDF
                                </span>

                                <span class="text-muted small">
                                    {{ $book->total_pages }} Pages
                                </span>
                            </div>

                        </div>

                        {{-- ACTION --}}
                        <a href="{{ route('books.read', ['book' => $book->id]) }}" class="btn btn-primary w-100">

                            <i class="bi bi-book-half me-1"></i>
                            Open Book

                        </a>

                    </div>

                </div>

            @empty

                <div class="col-12">
                    <div class="text-center py-5 bg-white rounded-3 shadow-sm">

                        <i class="bi bi-book empty-icon"></i>

                        <h5 class="fw-bold mt-3">This folder is empty</h5>

                        <p class="text-muted">
                            Upload your first book to this folder.
                        </p>

                        <a href="{{ route('books.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>
                            Upload First Book
                        </a>

                    </div>
                </div>
            @endforelse

        </div>

        {{-- PAGINATION --}}
        <div class="mt-4">
            {{ $books->links() }}
        </div>

    </div>

@endsection

@push('styles')
    <style>
        .folder-icon {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #fff4d6;
            color: #d6a447;
            font-size: 28px;
            flex-shrink: 0;
        }

        .book-card {
            border-radius: 14px;
            overflow: hidden;
            transition: all .2s ease;
        }

        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, .08) !important;
        }

        .book-cover {
            height: 210px;
            background: #f5f6fa;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .default-cover {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #dc3545;
        }

        .default-cover i {
            font-size: 55px;
        }

        .default-cover span {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .empty-icon {
            font-size: 55px;
            color: #adb5bd;
        }
    </style>
@endpush
