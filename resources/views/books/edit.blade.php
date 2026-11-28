@extends('layouts.main')

@section('title', 'Edit Book - MyFlipbook')

@section('content')

    <div class="container-fluid py-4">

        <div class="mb-4">
            <a href="{{ route('books.index') }}" class="text-decoration-none text-muted">
                <i class="bi bi-arrow-left"></i> Kembali ke My Books
            </a>

            <h3 class="fw-bold mt-3">Edit Book</h3>
            <p class="text-secondary">Perbarui informasi buku.</p>
        </div>

        <div class="card main-card p-4" style="max-width: 800px;">

            <form action="{{ route('books.update', $book) }}" method="POST">

                @csrf
                @method('PUT')

                {{-- JUDUL --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold">Judul Buku</label>

                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title', $book->title) }}" maxlength="255" required>

                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- FOLDER --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        <i class="bi bi-folder me-1"></i>
                        Folder Buku
                    </label>

                    <select name="folder_id" class="form-select @error('folder_id') is-invalid @enderror">

                        <option value="">Tanpa Folder</option>

                        @foreach ($folders as $folder)
                            <option value="{{ $folder->id }}"
                                {{ old('folder_id', $book->folder_id) == $folder->id ? 'selected' : '' }}>

                                {{ $folder->name }}

                            </option>
                        @endforeach

                    </select>

                    @error('folder_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <small class="text-muted">
                        Pilih folder untuk mengatur lokasi buku.
                    </small>
                </div>

                {{-- DESKRIPSI --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold">Deskripsi</label>

                    <textarea name="description" rows="4" maxlength="1000"
                        class="form-control @error('description') is-invalid @enderror">{{ old('description', $book->description) }}</textarea>

                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- ACTION --}}
                <div class="d-flex justify-content-end gap-2">

                    <a href="{{ route('books.index') }}" class="btn btn-light">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

@endsection
