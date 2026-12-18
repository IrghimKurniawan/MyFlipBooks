@extends('layouts.lms')

@section('title', $stock->exists ? 'Edit Stok Buku' : 'Tambah Stok Buku')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
@endpush

@section('content')

    <div class="cpp-module">

        <div class="cpp-page-heading">
            <div>
                <h1>{{ $stock->exists ? 'Edit Stok Buku' : 'Tambah Stok Buku' }}</h1>
                <p>Lengkapi data buku dan persediaannya.</p>
            </div>

            <a href="{{ route('princecpp.stocks.index', [], false) }}" class="btn btn-outline-secondary">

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

        <form id="cpp-stock-form" class="cpp-surface cpp-form" method="POST"
            action="{{ $stock->exists
                ? route('princecpp.stocks.update', $stock, false)
                : route('princecpp.stocks.store', [], false) }}">

            @csrf

            @if ($stock->exists)
                @method('PUT')
            @endif

            <h2>Informasi Buku</h2>

            <div class="cpp-form-grid">

                <div>
                    <label class="form-label" for="code">
                        Kode Buku *
                    </label>

                    <input type="text" class="form-control" id="code" name="code"
                        value="{{ old('code', $stock->code) }}" maxlength="100" required>
                </div>

                <div>
                    <label class="form-label" for="book_name">
                        Nama Buku *
                    </label>

                    <input type="text" class="form-control" id="book_name" name="book_name"
                        value="{{ old('book_name', $stock->book_name) }}" maxlength="255" required>
                </div>

                <div>
                    <label class="form-label" for="type">
                        Jenis
                    </label>

                    <input type="text" class="form-control" id="type" name="type"
                        value="{{ old('type', $stock->type) }}" maxlength="255">
                </div>

                <div>
                    <label class="form-label" for="vendor">
                        Vendor
                    </label>

                    <input type="text" class="form-control" id="vendor" name="vendor"
                        value="{{ old('vendor', $stock->vendor) }}" maxlength="255">
                </div>

            </div>

            <hr>

            <h2>Persediaan dan Harga</h2>

            <div class="cpp-form-grid cpp-form-stock-grid">

                @foreach ([
            'minimum_stock' => 'Minimum Stock',
            'opening_stock' => 'Stok Awal',
            'stock_in' => 'Masuk',
            'stock_out' => 'Keluar',
        ] as $field => $label)
                    <div>
                        <label class="form-label" for="{{ $field }}">
                            {{ $label }} *
                        </label>

                        <input type="number" class="form-control" id="{{ $field }}" name="{{ $field }}"
                            min="0" max="2147483647" step="1" value="{{ old($field, $stock->{$field} ?? 0) }}"
                            required>
                    </div>
                @endforeach

                <div>
                    <label class="form-label" for="selling_price">
                        Harga Jual (Rp) *
                    </label>

                    <input type="number" class="form-control" id="selling_price" name="selling_price" min="0"
                        max="9999999999999.99" step="0.01"
                        value="{{ old('selling_price', $stock->selling_price ?? 0) }}" required>
                </div>

            </div>

            {{-- HASIL PERHITUNGAN OTOMATIS --}}

            <div class="cpp-calculation" aria-live="polite">

                <div>
                    <span>Stok Akhir</span>
                    <strong id="cpp-ending-preview">—</strong>
                </div>

                <div>
                    <span>Total Harga Jual</span>
                    <strong id="cpp-total-preview">—</strong>
                </div>

            </div>

            <p class="cpp-negative-warning text-danger small mt-2 mb-0" id="cpp-negative-warning" hidden>

                Stok akhir tidak boleh negatif.

            </p>

            <p class="text-muted small mt-2 mb-0">
                Hasil akhir dihitung kembali oleh database saat disimpan.
            </p>

            {{-- ACTION BUTTON --}}

            <div class="cpp-form-actions">

                <a class="btn btn-outline-secondary" href="{{ route('princecpp.stocks.index', [], false) }}">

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
    <script src="{{ asset('js/cpp-module.js') }}" defer></script>
@endpush
