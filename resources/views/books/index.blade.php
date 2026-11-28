
@extends('layouts.main')

@section('title', 'My Books - MyFlipbook')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">My Books</h3>
        <p class="text-secondary mb-0">
            Kelola semua flipbook milikmu.
        </p>
    </div>

    <a href="{{ route('books.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Add New Book
    </a>
</div>

<form method="GET" action="{{ route('books.index') }}" class="card main-card p-3 mb-4">
    <div class="row g-2">
        <div class="col-md-6">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Cari judul buku..."
                value="{{ request('search') }}"
            >
        </div>

        <div class="col-md-4">
            <select name="category" class="form-select">
                <option value="">Semua kategori</option>

                @foreach($categories as $category)
                    <option value="{{ $category->id }}"
                        {{ request('category') == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2 d-grid">
            <button class="btn btn-dark">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
    </div>
</form>

@if($books->count())
    <div class="row g-3">
        @foreach($books as $book)
            <div class="col-md-6 col-xl-4">
                <div class="card main-card h-100">
                    <div class="bg-light d-flex align-items-center justify-content-center"
                         style="height: 180px;">
                        <i class="bi bi-file-earmark-pdf text-danger"
                           style="font-size: 65px;"></i>
                    </div>

                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge bg-primary-subtle text-primary">
                                {{ $book->category->name ?? 'Tanpa kategori' }}
                            </span>

                            <span class="badge bg-secondary-subtle text-secondary">
                                {{ ucfirst($book->visibility) }}
                            </span>
                        </div>

                        <h5 class="fw-bold">{{ $book->title }}</h5>

                        <p class="text-secondary small">
                            {{ Str::limit($book->description, 100) ?: 'Belum ada deskripsi.' }}
                        </p>

                        <div class="small text-secondary mb-3">
                            <i class="bi bi-file-earmark me-1"></i>
                            {{ $book->total_pages }} halaman
                        </div>

                        <div class="d-flex gap-2">
                            <a href="{{ route('books.edit', $book) }}"
                               class="btn btn-outline-primary btn-sm flex-fill">
                                <i class="bi bi-pencil"></i> Edit
                            </a>

                            <form action="{{ route('books.destroy', $book) }}"
                                  method="POST"
                                  onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                                @csrf
                                @method('DELETE')

                                <button class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $books->links() }}
    </div>
@else
    <div class="card main-card text-center p-5">
        <i class="bi bi-journal-plus text-secondary"
           style="font-size: 55px;"></i>

        <h5 class="mt-3">Belum ada buku</h5>

        <p class="text-secondary">
            Mulai dengan menambahkan buku pertamamu.
        </p>

        <a href="{{ route('books.create') }}" class="btn btn-primary mx-auto">
            Tambahkan Buku
        </a>
    </div>
@endif

@endsection
