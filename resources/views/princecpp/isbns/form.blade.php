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

        @php
            $languageOptions = $languages ?? config('folder.languages', []);
            $selectedType = (string) old('type', $isbnItem->type ?? '');
        @endphp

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
                    <input type="text" class="form-control @error('isbn') is-invalid @enderror" id="isbn"
                        name="isbn" value="{{ old('isbn', $isbnItem->isbn) }}" maxlength="50"
                        placeholder="Scan barcode atau ketik ISBN..." autofocus required>
                    <div class="form-text small">Spasi dan tanda strip (-) otomatis dibersihkan saat disimpan.</div>
                    @error('isbn')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label" for="book_name">
                        Nama Buku *
                    </label>
                    <input type="text" class="form-control @error('book_name') is-invalid @enderror" id="book_name"
                        name="book_name" value="{{ old('book_name', $isbnItem->book_name) }}" maxlength="255" required>
                    @error('book_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="type">
                        Bahasa
                    </label>
                    <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                        <option value="">— Pilih Bahasa —</option>

                        @foreach ($languageOptions as $code => $label)
                            <option value="{{ $code }}" @selected($selectedType === (string) $code)>
                                {{ $label }} ({{ strtoupper($code) }})
                            </option>
                        @endforeach
                    </select>
                    @error('type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="vendor">
                        Vendor
                    </label>
                    <input type="text" class="form-control @error('vendor') is-invalid @enderror" id="vendor"
                        name="vendor" value="{{ old('vendor', $isbnItem->vendor) }}" maxlength="255">
                    @error('vendor')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="selling_price">
                        Harga Jual Default (Rp) *
                    </label>
                    <input type="number" class="form-control @error('selling_price') is-invalid @enderror"
                        id="selling_price" name="selling_price" min="0" max="9999999999999.99" step="0.01"
                        value="{{ old('selling_price', $isbnItem->selling_price ?? 0) }}" required>
                    @error('selling_price')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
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
