
@extends('layouts.main')

@section('title', 'Add Book - MyFlipbook')

@section('content')

<div class="mb-4">
    <a href="{{ route('books.index') }}" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i> Kembali ke My Books
    </a>

    <h3 class="fw-bold mt-3">Add New Book</h3>
    <p class="text-secondary">Tambahkan informasi buku baru.</p>
</div>

<div class="card main-card p-4" style="max-width: 800px;">
    <form action="{{ route('books.store') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label class="form-label fw-semibold">Judul Buku</label>

            <input type="text"
                   name="title"
                   class="form-control @error('title') is-invalid @enderror"
                   value="{{ old('title') }}"
                   placeholder="Masukkan judul buku">

            @error('title')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Kategori</label>

            <select name="category_id"
                    class="form-select @error('category_id') is-invalid @enderror">
                <option value="">Pilih kategori (opsional)</option>

                @foreach($categories as $category)
                    <option value="{{ $category->id }}"
                        {{ old('category_id') == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            @error('category_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Deskripsi</label>

            <textarea name="description"
                      rows="4"
                      class="form-control @error('description') is-invalid @enderror"
                      placeholder="Ceritakan isi buku...">{{ old('description') }}</textarea>

            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('books.index') }}"
               class="btn btn-light">
                Batal
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Buku
            </button>
        </div>
    </form>
</div>

@endsection
