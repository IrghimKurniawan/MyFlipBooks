@extends('layouts.lms')

@section('title', $isbnItem->exists ? 'Edit ISBN Buku' : 'Tambah ISBN Buku')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
@endpush

@section('content')

    <div class="cpp-module">

        <div class="cpp-page-heading">
            <div>
                <h1>{{ $isbnItem->exists ? 'Edit ISBN Buku' : 'Tambah ISBN Buku' }}</h1>
                <p>Arahkan kursor ke kolom ISBN lalu tembak barcode buku untuk input otomatis.</p>
            </div>

            <a href="{{ route('princecpp.isbns.index', [], false) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="cpp-isbn-form" class="cpp-surface cpp-form" method="POST"
            action="{{ $isbnItem->exists
                ? route('princecpp.isbns.update', $isbnItem, false)
                : route('princecpp.isbns.store', [], false) }}">

            @csrf
            @if ($isbnItem->exists)
                @method('PUT')
            @endif

            <h2>Identitas Buku</h2>

            <div class="cpp-form-grid">
                <div style="grid-column: 1 / -1;">
                    <label class="form-label" for="isbn">
                        ISBN / Barcode *
                    </label>
                    <input type="text" class="form-control" id="isbn" name="isbn"
                        value="{{ old('isbn', $isbnItem->isbn) }}" maxlength="50"
                        placeholder="Scan barcode atau ketik ISBN..." autofocus required>
                    <div class="form-text small">Spasi dan tanda strip (-) otomatis dibersihkan saat disimpan.</div>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label" for="book_name">
                        Nama Buku *
                    </label>
                    <input type="text" class="form-control" id="book_name" name="book_name"
                        value="{{ old('book_name', $isbnItem->book_name) }}" maxlength="255" required>
                </div>

                <div>
                    <label class="form-label" for="type">
                        Bahasa
                    </label>
                    <input type="text" class="form-control" id="type" name="type"
                        value="{{ old('type', $isbnItem->type) }}" maxlength="255"
                        placeholder="Contoh: Mandarin, Inggris, Korea, CN">
                </div>

                <div>
                    <label class="form-label" for="vendor">
                        Vendor
                    </label>
                    <input type="text" class="form-control" id="vendor" name="vendor"
                        value="{{ old('vendor', $isbnItem->vendor) }}" maxlength="255">
                </div>

                <div>
                    <label class="form-label" for="selling_price">
                        Harga Jual Default (Rp) *
                    </label>
                    <input type="number" class="form-control" id="selling_price" name="selling_price" min="0"
                        max="9999999999999.99" step="0.01"
                        value="{{ old('selling_price', $isbnItem->selling_price ?? 0) }}" required>
                </div>
            </div>

            <div class="cpp-form-actions">
                <a class="btn btn-outline-secondary" href="{{ route('princecpp.isbns.index', [], false) }}">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> Simpan
                </button>
            </div>

        </form>

    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const isbnInput = document.getElementById('isbn');
            if (isbnInput) {
                isbnInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const nameInput = document.getElementById('book_name');
                        if (nameInput) nameInput.focus();
                    }
                });
            }
        });
    </script>
@endpush
