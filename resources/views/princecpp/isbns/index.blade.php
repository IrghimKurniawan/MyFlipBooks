@extends('layouts.lms')

@section('title', 'Master ISBN Buku')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
@endpush

@section('content')

    <div class="cpp-module">

        <div class="cpp-page-heading">
            <div>
                <h1>ISBN Buku</h1>
                <p>{{ $isbns->total() }} data master ISBN untuk auto-isi & scan barcode stok</p>
            </div>

            <a href="{{ route('princecpp.isbns.create', [], false) }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah ISBN
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <section class="cpp-surface cpp-list">

            <div class="cpp-list-heading">
                <h2>Daftar Master ISBN</h2>

                <form method="GET" action="{{ route('princecpp.isbns.index', [], false) }}" class="cpp-search">
                    <input type="search" name="search" aria-label="Cari ISBN" class="form-control"
                        value="{{ $search }}" placeholder="Scan ISBN / cari nama buku atau vendor...">

                    <select name="type" class="form-select w-auto">
                        <option value="">Semua Bahasa</option>
                        @foreach ($types as $item)
                            <option value="{{ $item }}" @selected($type === $item)>{{ $item }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="bi bi-search"></i>
                    </button>

                    @if ($search !== '' || $type !== '')
                        <a href="{{ route('princecpp.isbns.index', [], false) }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="cpp-table-scroll">
                <table class="cpp-data-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>ISBN / Barcode</th>
                            <th>Nama Buku</th>
                            <th>Bahasa</th>
                            <th>Harga Jual</th>
                            <th>Vendor</th>
                            <th>Status Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($isbns as $item)
                            <tr>
                                <td>{{ $isbns->firstItem() + $loop->index }}</td>
                                <td class="cpp-code text-nowrap">{{ $item->isbn }}</td>
                                <td class="cpp-book-title">{{ $item->book_name }}</td>
                                <td>{{ $item->type ?: '-' }}</td>
                                <td class="cpp-money">Rp {{ number_format($item->selling_price, 2, ',', '.') }}</td>
                                <td>{{ $item->vendor ?: '-' }}</td>
                                <td class="text-nowrap">
                                    @if ($item->stocks_count > 0)
                                        <span class="badge rounded-pill bg-success-subtle text-success">
                                            Di Stok ({{ $item->stocks_count }})
                                        </span>
                                    @else
                                        <a href="{{ route('princecpp.stocks.create', ['isbn' => $item->isbn], false) }}"
                                            class="badge rounded-pill bg-secondary-subtle text-secondary text-decoration-none">
                                            + Masukkan ke Stok
                                        </a>
                                    @endif
                                </td>
                                <td>
                                    <div class="cpp-row-actions">
                                        <a href="{{ route('princecpp.isbns.edit', $item, false) }}"
                                            class="btn btn-sm btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form method="POST" action="{{ route('princecpp.isbns.destroy', $item, false) }}"
                                            onsubmit="return confirm('Hapus master ISBN {{ $item->isbn }}? Data stok buku yang sudah ada tetap aman.')">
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
                                <td colspan="8" class="cpp-empty-state">
                                    <i class="bi bi-upc-scan"></i>
                                    {{ $search !== '' || $type !== '' ? 'Tidak ada data ISBN yang cocok.' : 'Belum ada data Master ISBN.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($isbns->hasPages())
                <div class="cpp-pagination">
                    {{ $isbns->links('pagination::bootstrap-5') }}
                </div>
            @endif

        </section>

    </div>

@endsection
