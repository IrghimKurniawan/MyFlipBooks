@extends('layouts.lms')

@section('title', 'Dashboard WRM')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/wrm-dashboard.css') }}">
@endpush

@section('content')
<div class="wrm-overview">
    <div class="wrm-welcome">
        <div>
            <h1>Dashboard</h1>
            <p>Selamat datang, <strong>{{ auth()->user()->name }}</strong>. Berikut ringkasan kapasitas buku dan pengguna aktif.</p>
        </div>
        <div class="wrm-actions">
            <a href="{{ route('wrm.dashboard', [], false) }}" class="btn wrm-btn-light">
                <i class="bi bi-arrow-clockwise"></i> Refresh Data
            </a>
            {{-- <a href="{{ route('books.create', [], false) }}" class="btn wrm-btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah Buku
            </a> --}}
        </div>
    </div>

    <section class="wrm-kpis" aria-label="Statistik Pengguna">
        @foreach ($stats as $stat)
            <article class="wrm-card">
                <div class="wrm-kpi-top">
                    <div>
                        <p class="wrm-kpi-label">{{ $stat['label'] }}</p>
                        <div class="wrm-kpi-number">{{ number_format($stat['total'], 0, ',', '.') }} <span>{{ $stat['unit'] }}</span></div>
                    </div>
                    <div class="wrm-icon wrm-icon-{{ $stat['color'] }}"><i class="bi {{ $stat['icon'] }}"></i></div>
                </div>
                <div class="wrm-kpi-bottom">
                    <span class="wrm-active"><i class="bi bi-check-circle"></i> {{ $stat['active'] }} aktif</span>
                    <span>{{ $stat['total'] - $stat['active'] }} tidak aktif / kedaluwarsa</span>
                </div>
            </article>
        @endforeach
    </section>

    <section class="wrm-main-grid">
        <article class="wrm-card wrm-storage-card">
            <div class="wrm-card-heading">
                <div>
                    <h2>Storage Penggunaan Buku</h2>
                    <p>Distribusi kapasitas penyimpanan PDF per folder</p>
                </div>
                <span class="wrm-storage-chip"><i class="bi bi-hdd"></i> {{ $usedSize }}@if ($capacitySize) / {{ $capacitySize }}@endif</span>
            </div>
            <div class="wrm-storage-layout">
                <div class="wrm-donut" role="img" aria-label="Ukuran PDF {{ $usedSize }}; {{ $usedPercent !== null ? number_format($usedPercent, 1, ',', '.') . ' persen kuota' : 'kuota belum diatur' }}">
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <circle cx="60" cy="60" r="44" fill="none" stroke="#eef2f7" stroke-width="19" />
                        @foreach ($segments as $segment)
                            @if ($segment['percent'] > 0)
                                <circle class="wrm-donut-segment" cx="60" cy="60" r="44" pathLength="100" fill="none"
                                    stroke="{{ $segment['color'] }}" stroke-width="19"
                                    stroke-dasharray="{{ $segment['percent'] }} {{ max(0, 100 - $segment['percent']) }}"
                                    stroke-dashoffset="{{ -$segment['offset'] }}" transform="rotate(-90 60 60)">
                                    <title>{{ $segment['label'] }}: {{ $segment['size'] }} ({{ number_format($segment['percent'], 1, ',', '.') }}%)</title>
                                </circle>
                            @endif
                        @endforeach
                    </svg>
                    <div class="wrm-donut-center">
                        <span>TERPAKAI</span>
                        <strong>{{ $usedPercent !== null ? number_format($usedPercent, 1, ',', '.') . '%' : $usedSize }}</strong>
                        <small>{{ $usedPercent !== null ? $usedSize : 'Kuota belum diatur' }}</small>
                    </div>
                </div>
                <div class="wrm-legend">
                    @forelse ($segments as $segment)
                        <div class="wrm-legend-row">
                            <span class="wrm-dot" style="background: {{ $segment['color'] }}"></span>
                            <div class="wrm-legend-name">
                                <strong>{{ $segment['label'] }}</strong>
                                <small>{{ $segment['count'] !== null ? $segment['count'] . ' buku' : 'Sisa kuota PDF' }}</small>
                            </div>
                            <div class="wrm-legend-value">
                                <strong>{{ number_format($segment['percent'], 1, ',', '.') }}%</strong>
                                <small>{{ $segment['size'] }}</small>
                            </div>
                        </div>
                    @empty
                        <p class="wrm-empty">Belum ada data buku.</p>
                    @endforelse
                </div>
            </div>
            <div class="wrm-storage-footer">
                @if ($largest && $largest['bytes'] > 0)
                    <span><span class="wrm-dot" style="background: {{ $largest['color'] }}"></span> Folder terbesar: <strong>{{ $largest['label'] }} ({{ $largest['size'] }})</strong></span>
                @else
                    <span>Belum ada ukuran buku tercatat.</span>
                @endif
                <span>Kuota PDF: <strong>{{ $capacitySize ?? 'Belum diatur' }}</strong></span>
            </div>
            @if ($usedPercent !== null && $usedPercent > 100)
                <p class="wrm-warning">Pemakaian PDF telah melebihi kuota yang dikonfigurasi.</p>
            @endif
            <p class="wrm-note">Dihitung dari metadata ukuran PDF, bukan seluruh penggunaan disk server. @if (!$capacitySize || $usedPercent > 100) Persentase grafik menunjukkan komposisi ukuran PDF.@endif</p>
        </article>

        <div class="wrm-side-grid">
            <article class="wrm-card">
                <div class="wrm-card-heading wrm-compact-heading">
                    <div><h2>Ringkasan Koleksi Buku</h2><p>{{ $totalBooks }} judul buku · {{ $usedSize }}</p></div>
                    <a class="wrm-text-link" href="{{ route('books.index', [], false) }}">Lihat Semua</a>
                </div>
                <div class="wrm-collection">
                    @forelse ($categories as $category)
                        <div>
                            <div class="wrm-progress-heading">
                                <span><span class="wrm-dot" style="background: {{ $category['color'] }}"></span> {{ $category['label'] }} ({{ $category['count'] }} Buku)</span>
                                <strong>{{ $category['size'] }}</strong>
                            </div>
                            <div class="wrm-progress-track" role="progressbar" aria-label="Porsi ukuran {{ $category['label'] }}" aria-valuenow="{{ round($category['share'], 1) }}" aria-valuemin="0" aria-valuemax="100">
                                <div style="width: {{ $category['share'] }}%; background: {{ $category['color'] }}"></div>
                            </div>
                        </div>
                    @empty
                        <p class="wrm-empty">Belum ada koleksi buku.</p>
                    @endforelse
                </div>
            </article>

            <article class="wrm-card">
                <div class="wrm-card-heading wrm-compact-heading">
                    <div><h2>Aktivitas Unggahan Terbaru</h2><p>5 buku terakhir yang tercatat</p></div>
                </div>
                <div class="wrm-recent">
                    @forelse ($recentBooks as $book)
                        <div class="wrm-recent-row">
                            <div class="wrm-recent-icon"><i class="bi bi-file-earmark-pdf"></i></div>
                            <div class="wrm-recent-info">
                                <strong>{{ $book['title'] }}</strong>
                                <small>Folder: {{ $book['folder'] }} · {{ $book['size'] }}</small>
                            </div>
                            <small class="wrm-recent-time">{{ $book['time'] }}</small>
                        </div>
                    @empty
                        <p class="wrm-empty">Belum ada unggahan buku.</p>
                    @endforelse
                </div>
            </article>
        </div>
    </section>
</div>
@endsection
