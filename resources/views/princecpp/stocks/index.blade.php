@extends('layouts.lms')

@section('title', 'Stok Buku')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
@endpush

@section('content')

    <div class="cpp-module">

        <div class="cpp-page-heading">
            <div>
                <h1>Stok Buku</h1>
                <p>{{ $stocks->total() }} judul sesuai pencarian</p>
            </div>

            <a href="{{ route('princecpp.stocks.create', [], false) }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah Buku
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- IMPORT EXCEL --}}

        <section class="cpp-surface cpp-import">

            <div class="cpp-import-heading">
                <span class="cpp-icon-box">
                    <i class="bi bi-file-earmark-spreadsheet"></i>
                </span>

                <div>
                    <h2>Import Excel</h2>
                    <p>Format XLSX / XLS, maksimal 10 MB.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('princecpp.stocks.import', [], false) }}" enctype="multipart/form-data"
                class="cpp-import-form"
                onsubmit="return confirm('Import akan memperbarui stok dengan kode yang sama. Lanjutkan?')">

                @csrf

                <input type="file" name="file" id="cpp-stock-file" aria-label="File Excel" class="form-control"
                    accept=".xlsx,.xls" required>

                <button class="btn btn-success text-nowrap" type="submit">
                    <i class="bi bi-upload"></i> Import
                </button>

            </form>

        </section>

        {{-- DAFTAR BUKU --}}

        <section class="cpp-surface cpp-list">

            <div class="cpp-list-heading">

                <h2>Daftar Stok</h2>

                <form method="GET" action="{{ route('princecpp.stocks.index', [], false) }}" class="cpp-search">

                    <input type="search" name="search" aria-label="Cari buku" class="form-control"
                        value="{{ $search }}" placeholder="Cari nama atau kode buku...">
                    <select name="type" class="form-select w-auto">

                        <option value="">Semua Jenis</option>

                        @foreach ($types as $item)
                            <option value="{{ $item }}" @selected($type === $item)>

                                {{ $item }}

                            </option>
                        @endforeach

                    </select>

                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="bi bi-search"></i>
                    </button>

                    @if ($search !== '')
                        <a href="{{ route('princecpp.stocks.index', [], false) }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif

                </form>

            </div>

            <div class="cpp-table-scroll">

                <table class="cpp-data-table cpp-stock-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode</th>
                            <th>Nama Buku</th>
                            <th>Minimum Stock</th>
                            <th>Jenis</th>
                            <th>Stok Awal</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Stok Akhir</th>
                            <th>Harga Jual</th>
                            <th>Total Harga Jual</th>
                            <th>Vendor</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($stocks as $stock)
                            <tr>
                                <td>{{ $stocks->firstItem() + $loop->index }}</td>

                                <td class="cpp-code">{{ $stock->code }}</td>

                                <td class="cpp-book-title">
                                    {{ $stock->book_name }}
                                </td>

                                <td class="cpp-number">
                                    {{ number_format($stock->minimum_stock, 0, ',', '.') }}
                                </td>

                                <td>{{ $stock->type ?: '-' }}</td>

                                <td class="cpp-number">
                                    {{ number_format($stock->opening_stock, 0, ',', '.') }}
                                </td>

                                <td class="cpp-number">
                                    {{ number_format($stock->stock_in, 0, ',', '.') }}
                                </td>

                                <td class="cpp-number">
                                    {{ number_format($stock->stock_out, 0, ',', '.') }}
                                </td>

                                <td class="cpp-number">
                                    <span
                                        class="cpp-stock-badge
                                    {{ $stock->ending_stock <= $stock->minimum_stock ? 'cpp-stock-low' : 'cpp-stock-ok' }}">

                                        {{ number_format($stock->ending_stock, 0, ',', '.') }}

                                    </span>
                                </td>

                                <td class="cpp-money">
                                    Rp {{ number_format($stock->selling_price, 2, ',', '.') }}
                                </td>

                                <td class="cpp-money">
                                    Rp {{ number_format($stock->total_selling_price, 2, ',', '.') }}
                                </td>

                                <td>{{ $stock->vendor ?: '-' }}</td>

                                <td>

                                    <div class="cpp-row-actions">

                                        <a href="{{ route('princecpp.stocks.edit', $stock, false) }}"
                                            class="btn btn-sm btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form method="POST"
                                            action="{{ route('princecpp.stocks.destroy', $stock, false) }}"
                                            onsubmit="return confirm('Hapus data stok buku ini?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="13" class="cpp-empty-state">
                                    <i class="bi bi-inbox"></i>

                                    {{ $search !== '' ? 'Tidak ada buku yang cocok.' : 'Belum ada data stok buku.' }}
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            @if ($stocks->hasPages())
                <div class="cpp-pagination">
                    {{ $stocks->links('pagination::bootstrap-5') }}
                </div>
            @endif

        </section>

    </div>

@endsection
