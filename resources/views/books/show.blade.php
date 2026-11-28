@extends('layouts.main')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">{{ $book->title }}</h3>
            <p class="text-muted mb-0">Detail buku digital</p>
        </div>

        <a href="{{ route('books.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <div class="row">
                <div class="col-md-3 text-center mb-3">
                    <div class="bg-light rounded p-5">
                        <i class="bi bi-file-earmark-pdf text-danger"
                           style="font-size: 80px;"></i>
                    </div>
                </div>

                <div class="col-md-9">
                    <h4 class="fw-bold">{{ $book->title }}</h4>

                    <p class="text-muted">
                        {{ $book->description ?? 'Tidak ada deskripsi.' }}
                    </p>

                    <hr>

                    <p>
                        <strong>Folder:</strong>
                        {{ $book->folder->name ?? 'Tanpa Folder' }}
                    </p>

                    <p>
                        <strong>Total halaman:</strong>
                        {{ $book->total_pages }}
                    </p>

                    <p>
                        <strong>Status:</strong>
                        {{ ucfirst($book->processing_status) }}
                    </p>

                    <p>
                        <strong>Ukuran file:</strong>
                        {{ $book->file_size
                            ? number_format($book->file_size / 1048576, 2) . ' MB'
                            : '-' }}
                    </p>

                    <a href="{{ route('books.edit', $book) }}"
                       class="btn btn-primary">
                        <i class="bi bi-pencil"></i> Edit Buku
                    </a>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection