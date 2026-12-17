@extends('layouts.lms')

@section('title', 'Dashboard CPP')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-dashboard.css') }}">
@endpush
<style>
    .memek{
        font-size: 100%;
    }
</style>
@section('content')
    <div class="cpp-dashboard">
        <div class="cpp-welcome">
            <h1>Selamat datang, {{ auth()->user()->name }}</h1>
            <p>Ringkasan stok buku dan grup pembelajaran.</p>
            <h1 class="memek">HEHEHE</h1>
        </div>

        <div class="cpp-dashboard-grid">
            <section class="cpp-panel" aria-labelledby="cpp-inventory-title">
                <div class="cpp-panel-heading">
                    <div>
                        <h2 id="cpp-inventory-title">Stok Buku</h2>
                        <p>Persediaan buku saat ini</p>
                    </div>
                    <a href="{{ route('princecpp.stocks.index', [], false) }}" class="cpp-panel-link">
                        Kelola stok <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="cpp-stock-metrics">
                    <div class="cpp-stat">
                        <span class="cpp-stat-icon cpp-icon-blue"><i class="bi bi-book" aria-hidden="true"></i></span>
                        <span class="cpp-stat-label">Judul Buku</span>
                        <strong>{{ number_format($stats['totalBooks'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="cpp-stat">
                        <span class="cpp-stat-icon cpp-icon-green"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                        <span class="cpp-stat-label">Total Persediaan</span>
                        <div class="cpp-stat-value">
                            <strong>{{ number_format($stats['totalStock'], 0, ',', '.') }}</strong>
                            <span>pcs</span>
                        </div>
                    </div>
                    <div class="cpp-stat">
                        <span class="cpp-stat-icon cpp-icon-amber"><i class="bi bi-exclamation-triangle"
                                aria-hidden="true"></i></span>
                        <span class="cpp-stat-label">Stok Minimum</span>
                        <strong>{{ number_format($stats['lowStock'], 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div class="cpp-table-heading">
                    <h3>Perlu perhatian</h3>
                    <span>Buku dengan stok mencapai atau di bawah minimum</span>
                </div>

                <div class="cpp-table-wrap">
                    <table class="cpp-stock-table">
                        <thead>
                            <tr>
                                <th scope="col">Buku</th>
                                <th scope="col">Stok</th>
                                <th scope="col">Minimum</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lowStockBooks as $book)
                                <tr>
                                    <td>
                                        <span class="cpp-book-name">{{ $book->book_name }}</span>
                                        <small>{{ $book->code }}</small>
                                    </td>
                                    <td class="cpp-stock-qty">{{ number_format($book->ending_stock, 0, ',', '.') }}</td>
                                    <td>{{ number_format($book->minimum_stock, 0, ',', '.') }}</td>
                                    <td>
                                        <span
                                            class="cpp-status {{ $book->ending_stock <= 0 ? 'cpp-status-empty' : 'cpp-status-low' }}">
                                            {{ $book->ending_stock <= 0 ? 'Habis' : 'Stok minimum' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="cpp-empty">
                                        <i class="bi {{ $stats['totalBooks'] ? 'bi-check-circle' : 'bi-inbox' }}"
                                            aria-hidden="true"></i>
                                        {{ $stats['totalBooks'] ? 'Semua buku memiliki stok di atas minimum.' : 'Belum ada data stok buku.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="cpp-panel" aria-labelledby="cpp-group-title">
                <div class="cpp-panel-heading">
                    <div>
                        <h2 id="cpp-group-title">Grup Pembelajaran</h2>
                        <p>Pengajar dan peserta LMS</p>
                    </div>
                </div>

                <div class="cpp-group-metrics">
                    <div class="cpp-group-stat">
                        <span class="cpp-stat-icon cpp-icon-purple"><i class="bi bi-people-fill"
                                aria-hidden="true"></i></span>
                        <span class="cpp-stat-label">Total Grup</span>
                        <strong>{{ number_format($stats['totalGroups'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="cpp-group-stat">
                        <span class="cpp-stat-icon cpp-icon-blue"><i class="bi bi-person-video3"
                                aria-hidden="true"></i></span>
                        <span class="cpp-stat-label">Total Pengajar LMS</span>
                        <strong>{{ number_format($stats['totalTeachers'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="cpp-group-stat">
                        <span class="cpp-stat-icon cpp-icon-green"><i class="bi bi-mortarboard"
                                aria-hidden="true"></i></span>
                        <span class="cpp-stat-label">Total Peserta LMS</span>
                        <strong>{{ number_format($stats['totalStudents'], 0, ',', '.') }}</strong>
                    </div>
                </div>

                <a href="{{ route('princecpp.groups.index', [], false) }}" class="cpp-group-button">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    Kelola grup
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </section>
        </div>
    </div>
@endsection
