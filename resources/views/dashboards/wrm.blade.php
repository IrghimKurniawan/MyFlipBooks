@extends('layouts.lms')
@section('title', 'Dashboard WRM')

@php
    use Illuminate\Support\Carbon;

    $formatBytes = function ($bytes) {
        $bytes = (float) ($bytes ?? 0);
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2, ',', '.') . ' KB';
        }
        return number_format($bytes, 0, ',', '.') . ' B';
    };

    $totalBytes = (int) ($totalStorageBytes ?? 0);
    $folders = collect($folderSummaries ?? []);
    $topFolderData = $topFolder ?? null;
    $uploads = collect($recentUploads ?? []);
    $roleActivities = collect($roleGrantActivities ?? []);
    $staff = $staffStats ?? ['total' => 0, 'aktif' => 0, 'nonaktif_atau_kedaluwarsa' => 0];
    $pengajar = $pengajarStats ?? ['total' => 0, 'aktif' => 0, 'nonaktif_atau_kedaluwarsa' => 0];
    $murid = $muridStats ?? ['total' => 0, 'aktif' => 0, 'nonaktif_atau_kedaluwarsa' => 0];

    $donutColors = ['#0F172A', '#EF4444', '#6366F1', '#10B981', '#F59E0B', '#0EA5E9'];
    $gradientStops = [];
    $cursor = 0.0;
    foreach ($folders as $i => $f) {
        $pct = max(0.0, min(100.0, (float) ($f['percent'] ?? 0)));
        if ($pct > 0) {
            $color = $donutColors[$i % count($donutColors)];
            $end = min(100.0, $cursor + $pct);
            $gradientStops[] = "{$color} {$cursor}% {$end}%";
            $cursor = $end;
        }
    }
    if (empty($gradientStops)) {
        $gradientStops[] = '#E2E8F0 0% 100%';
    } elseif ($cursor < 100.0) {
        $gradientStops[] = "#E2E8F0 {$cursor}% 100%";
    }
    $donutBg = 'conic-gradient(' . implode(', ', $gradientStops) . ')';
@endphp

@section('content')
<style>
    .wrm-dash-wrap {
        background-color: #F8FAFC;
        min-height: calc(100vh - 64px);
    }
    .wrm-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .wrm-stat-box {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        padding: 18px 20px;
        height: 100%;
    }
    .wrm-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.7rem;
        background: #EFF6FF;
        color: #2563EB;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        margin-bottom: 12px;
    }
    .wrm-donut-outer {
        width: 190px;
        height: 190px;
        border-radius: 999px;
        background: {{ $donutBg }};
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        position: relative;
    }
    .wrm-donut-inner {
        width: 132px;
        height: 132px;
        border-radius: 999px;
        background: #FFFFFF;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 8px;
    }
    .wrm-progress-track {
        height: 7px;
        border-radius: 999px;
        background: #E2E8F0;
        overflow: hidden;
    }
    .wrm-progress-fill {
        height: 100%;
        border-radius: 999px;
    }
    .wrm-activity-item {
        padding: 10px 12px;
        border-radius: 0.75rem;
        border: 1px solid #F1F5F9;
        background: #F8FAFC;
    }
</style>

<div class="wrm-dash-wrap py-4 px-2 px-md-4">
    <div class="container-fluid" style="max-width: 1440px;">

        {{-- Header --}}
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1" style="letter-spacing: -0.02em;">Dashboard</h1>
                <p class="text-muted small mb-0">
                    Selamat datang, <span class="fw-semibold text-dark">{{ auth()->user()->name ?? 'WRM' }}</span>. Berikut ringkasan kapasitas buku dan pengguna aktif.
                </p>
            </div>
            <button type="button" onclick="window.location.reload()" class="btn btn-white bg-white border rounded-3 px-3 py-2 small fw-semibold text-dark shadow-sm align-self-start align-self-sm-auto">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh Data
            </button>
        </div>

        {{-- 3 Kartu Statistik Role --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="wrm-stat-box">
                    <div class="wrm-stat-icon"><i class="bi bi-shield-check"></i></div>
                    <div class="small fw-semibold text-muted mb-1">Jumlah Staff (AA)</div>
                    <div class="d-flex align-items-baseline gap-2 mb-2">
                        <span class="h3 fw-bold text-dark mb-0">{{ $staff['total'] }}</span>
                        <span class="small text-muted">AA</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between small pt-2 border-top">
                        <span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>{{ $staff['aktif'] }} aktif</span>
                        <span class="text-muted">{{ $staff['nonaktif_atau_kedaluwarsa'] }} tidak aktif / kedaluwarsa</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="wrm-stat-box">
                    <div class="wrm-stat-icon"><i class="bi bi-person-badge"></i></div>
                    <div class="small fw-semibold text-muted mb-1">Jumlah Pengajar</div>
                    <div class="d-flex align-items-baseline gap-2 mb-2">
                        <span class="h3 fw-bold text-dark mb-0">{{ $pengajar['total'] }}</span>
                        <span class="small text-muted">Pengajar</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between small pt-2 border-top">
                        <span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>{{ $pengajar['aktif'] }} aktif</span>
                        <span class="text-muted">{{ $pengajar['nonaktif_atau_kedaluwarsa'] }} tidak aktif / kedaluwarsa</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="wrm-stat-box">
                    <div class="wrm-stat-icon"><i class="bi bi-people"></i></div>
                    <div class="small fw-semibold text-muted mb-1">Jumlah Murid / Peserta</div>
                    <div class="d-flex align-items-baseline gap-2 mb-2">
                        <span class="h3 fw-bold text-dark mb-0">{{ $murid['total'] }}</span>
                        <span class="small text-muted">Murid</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between small pt-2 border-top">
                        <span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>{{ $murid['aktif'] }} aktif</span>
                        <span class="text-muted">{{ $murid['nonaktif_atau_kedaluwarsa'] }} tidak aktif / kedaluwarsa</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Grid Konten Utama --}}
        <div class="row g-4 align-items-start">

            {{-- Kolom Kiri: Storage Penggunaan Buku --}}
            <div class="col-12 col-lg-7">
                <div class="wrm-card p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-4">
                        <div>
                            <h5 class="fw-bold text-dark fs-6 mb-1">Storage Penggunaan Buku</h5>
                            <p class="text-muted small mb-0">Distribusi kapasitas penyimpanan PDF per folder</p>
                        </div>
                        <span class="badge bg-light text-dark border fw-semibold px-3 py-2">
                            {{ $formatBytes($totalBytes) }}
                        </span>
                    </div>

                    <div class="row g-4 align-items-center mb-4">
                        <div class="col-12 col-sm-5">
                            <div class="wrm-donut-outer">
                                <div class="wrm-donut-inner">
                                    <span class="text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 0.05em;">TERPAKAI</span>
                                    <span class="fw-bold text-dark fs-6 mt-1">{{ $formatBytes($totalBytes) }}</span>
                                    <span class="text-muted" style="font-size: 0.7rem;">Kuota belum diatur</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-7">
                            <div class="d-flex flex-column gap-3">
                                @forelse ($folders as $i => $f)
                                    @php $dotColor = $donutColors[$i % count($donutColors)]; @endphp
                                    <div class="d-flex align-items-center justify-content-between border-bottom pb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="rounded-circle d-inline-block" style="width: 8px; height: 8px; background: {{ $dotColor }};"></span>
                                            <div>
                                                <div class="small fw-semibold text-dark">{{ $f['name'] }}</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $f['book_count'] }} buku</div>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="small fw-bold text-dark">{{ number_format($f['percent'], 1, ',', '.') }}%</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $formatBytes($f['bytes']) }}</div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted small mb-0">Belum ada data folder buku.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small pt-3 border-top">
                        <div>
                            <span class="text-muted">Folder terbesar:</span>
                            <span class="fw-bold text-dark">
                                {{ $topFolderData ? $topFolderData['name'] . ' (' . $formatBytes($topFolderData['bytes']) . ')' : '-' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-muted">Kuota PDF:</span>
                            <span class="fw-bold text-dark">Belum diatur</span>
                        </div>
                    </div>
                    <div class="text-muted mt-2" style="font-size: 0.72rem;">
                        Dihitung dari metadata ukuran PDF, bukan seluruh penggunaan disk server. Persentase grafik menunjukkan komposisi ukuran PDF.
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Koleksi Buku + Aktivitas Unggahan Terbaru + Aktivitas Pemberian Akses Role --}}
            <div class="col-12 col-lg-5 d-flex flex-column gap-4">

                {{-- Ringkasan Koleksi Buku --}}
                <div class="wrm-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h5 class="fw-bold text-dark fs-6 mb-0">Ringkasan Koleksi Buku</h5>
                        <a href="{{ route('books.index', [], false) }}" class="small fw-semibold text-primary text-decoration-none">Lihat Semua</a>
                    </div>
                    <div class="text-muted small mb-3">
                        {{ $uploads->count() }} judul buku · {{ $formatBytes($totalBytes) }}
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @foreach ($folders as $i => $f)
                            @php
                                $barColor = $donutColors[$i % count($donutColors)];
                                $barWidth = max(2, min(100, (float) ($f['percent'] ?? 0)));
                            @endphp
                            <div>
                                <div class="d-flex align-items-center justify-content-between small mb-1">
                                    <span class="fw-semibold text-dark">
                                        <span class="rounded-circle d-inline-block me-1" style="width: 7px; height: 7px; background: {{ $barColor }};"></span>
                                        {{ $f['name'] }} <span class="text-muted fw-normal">({{ $f['book_count'] }} Buku)</span>
                                    </span>
                                    <span class="fw-semibold text-dark">{{ $formatBytes($f['bytes']) }}</span>
                                </div>
                                <div class="wrm-progress-track">
                                    <div class="wrm-progress-fill" style="width: {{ $barWidth }}%; background: {{ $barColor }};"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Aktivitas Unggahan Terbaru --}}
                <div class="wrm-card p-4">
                    <div class="mb-3">
                        <h5 class="fw-bold text-dark fs-6 mb-1">Aktivitas Unggahan Terbaru</h5>
                        <p class="text-muted small mb-0">{{ $uploads->count() }} buku terakhir yang tercatat</p>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @forelse ($uploads as $up)
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                        <i class="bi bi-file-earmark-text"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="small fw-bold text-dark text-truncate">{{ $up->title }}</div>
                                        <div class="text-muted" style="font-size: 0.73rem;">
                                            Folder: {{ $up->folder_label }} · {{ $formatBytes($up->size_bytes) }}
                                        </div>
                                    </div>
                                </div>
                                <span class="text-muted flex-shrink-0" style="font-size: 0.72rem;">
                                    {{ Carbon::parse($up->created_at)->diffForHumans() }}
                                </span>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">Belum ada unggahan buku terbaru.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Aktivitas Pemberian Akses Role (AA, Pengajar, Murid) --}}
                <div class="wrm-card p-4">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark fs-6 mb-1">Aktivitas Pemberian Akses Role</h5>
                            <p class="text-muted small mb-0">Akses role untuk AA, Pengajar, dan Murid</p>
                        </div>
                        <a href="{{ route('wrm.users.index', [], false) }}" class="small fw-semibold text-primary text-decoration-none">
                            Kelola Akses
                        </a>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        @forelse ($roleActivities as $act)
                            @php
                                $badgeClass = match ($act->role_key) {
                                    'aa' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                    'pengajar' => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                    default => 'bg-primary-subtle text-primary border-primary-subtle',
                                };
                            @endphp
                            <div class="wrm-activity-item d-flex align-items-center justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="small fw-bold text-dark text-truncate">{{ $act->name }}</span>
                                        <span class="badge border fw-semibold {{ $badgeClass }}" style="font-size: 0.68rem;">
                                            {{ $act->role_badge }}
                                        </span>
                                        @if (!$act->is_active || $act->is_expired)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-normal" style="font-size: 0.66rem;">
                                                {{ !$act->is_active ? 'Nonaktif' : 'Kedaluwarsa' }}
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-normal" style="font-size: 0.66rem;">
                                                Aktif
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        Masa akses: {{ $act->expiry_label }}
                                    </div>
                                </div>
                                <span class="text-muted flex-shrink-0 text-end" style="font-size: 0.72rem;">
                                    {{ Carbon::parse($act->timestamp)->diffForHumans() }}
                                </span>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">Belum ada aktivitas pemberian akses role AA, Pengajar, atau Murid.</p>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>
@php
    $matchedMkt = $mktByEmail[strtolower(trim((string) ($item->email ?? '')))] ?? ($mktById[$item->id ?? 0] ?? null);
@endphp
@if ($matchedMkt)
    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailPesertaModal{{ $matchedMkt->id }}">
        Detail Lengkap
    </button>
@endif

@include('partials.peserta-baru-completeness-table', ['targetRole' => 'wrm'])
@endsection
