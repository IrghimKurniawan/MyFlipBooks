@extends('layouts.lms')

@section('title', ($book->title ?? 'Detail Buku') . ' — Detail Buku Digital')

@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\Carbon;

    $bId        = $book->id;
    $title      = $book->title ?? 'Tanpa Judul';
    $desc       = trim((string) ($book->description ?? ''));
    $statusText = ucfirst($book->status ?? 'Uploaded');

    // Ambil nama folder secara aman
    $folderName = 'Umum';
    if (!empty($book->folder) && !empty($book->folder->name)) {
        $folderName = $book->folder->name;
    } elseif (!empty($book->folder_id) && Schema::hasTable('folders')) {
        $fRow = DB::table('folders')->where('id', $book->folder_id)->first();
        if ($fRow && !empty($fRow->name)) {
            $folderName = $fRow->name;
        }
    }

    // Hitung total halaman tanpa memicu class BookPage jika belum ada
    $totalPages = (int) (
        $book->pages_count
        ?? $book->page_count
        ?? $book->total_pages
        ?? (Schema::hasTable('book_pages') ? DB::table('book_pages')->where('book_id', $bId)->count() : 0)
    );
    if ($totalPages < 1) {
        $totalPages = 1;
    }

    // Format ukuran file
    $rawSize = $book->file_size ?? $book->size ?? null;
    if (is_numeric($rawSize) && $rawSize > 0) {
        $sizeText = number_format($rawSize / 1048576, 2, '.', ',') . ' MB';
    } elseif (!empty($rawSize)) {
        $sizeText = (string) $rawSize;
    } else {
        $sizeText = '-';
    }

    // Tanggal unggah & update
    $uploadedAt = !empty($book->created_at)
        ? Carbon::parse($book->created_at)->timezone('Asia/Jakarta')->format('d M Y')
        : '-';
    $updatedAt = !empty($book->updated_at)
        ? Carbon::parse($book->updated_at)->timezone('Asia/Jakarta')->format('d M Y')
        : $uploadedAt;

    // Total dibaca / views
    $viewsCount = (int) ($book->views_count ?? $book->views ?? $book->read_count ?? 0);

    // Deteksi semua route yang tersedia
    $backUrl = Route::has('books.index') ? route('books.index', [], false) : url('/books');

    $readUrl = '#';
    foreach (['books.read', 'books.flipbook', 'books.viewer', 'books.studio'] as $rRead) {
        if (Route::has($rRead)) {
            try {
                $readUrl = route($rRead, $bId, false);
                break;
            } catch (\Throwable $e) {}
        }
    }

    $editUrl = null;
    foreach (['books.edit', 'books.studio'] as $rEdit) {
        if (Route::has($rEdit)) {
            try {
                $editUrl = route($rEdit, $bId, false);
                break;
            } catch (\Throwable $e) {}
        }
    }

    $pdfUrl = null;
    foreach (['books.pdf', 'books.stream', 'books.file', 'books.download'] as $rPdf) {
        if (Route::has($rPdf)) {
            try {
                $pdfUrl = route($rPdf, $bId, false);
                break;
            } catch (\Throwable $e) {}
        }
    }

    $downloadUrl = Route::has('books.download')
        ? route('books.download', $bId, false)
        : $pdfUrl;

    $deleteUrl = null;
    if (Route::has('books.destroy')) {
        try {
            $deleteUrl = route('books.destroy', $bId, false);
        } catch (\Throwable $e) {}
    }

    $hasPassword = !empty($book->password);
@endphp

@section('content')
<style>
    .bd-wrapper {
        background-color: #F8FAFC;
        min-height: calc(100vh - 64px);
    }
    .bd-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .bd-cover-stage {
        background: linear-gradient(180deg, #F1F5F9 0%, #E2E8F0 100%);
        border-radius: 0.85rem;
        border: 1px solid #E2E8F0;
        padding: 28px 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }
    .bd-book-3d {
        width: 190px;
        height: 256px;
        background: #FFFFFF;
        border-radius: 4px 12px 12px 4px;
        box-shadow: 10px 14px 28px -6px rgba(15, 23, 42, 0.22), 0 2px 6px rgba(15, 23, 42, 0.08);
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .bd-spine-effect {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            90deg,
            rgba(255, 255, 255, 0.45) 0%,
            rgba(15, 23, 42, 0.14) 5%,
            rgba(255, 255, 255, 0.2) 9%,
            rgba(0, 0, 0, 0) 18%
        );
        z-index: 2;
        pointer-events: none;
    }
    .bd-pdf-badge-corner {
        position: absolute;
        bottom: 14px;
        right: 16px;
        background: #EF4444;
        color: #FFFFFF;
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        padding: 3px 8px;
        border-radius: 5px;
        box-shadow: 0 4px 10px rgba(239, 68, 68, 0.35);
        z-index: 3;
    }
    .bd-metric-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 0.9rem;
        padding: 16px 18px;
        height: 100%;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .bd-metric-card:hover {
        border-color: #CBD5E1;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }
    .bd-preview-item {
        width: 148px;
        border: 1px solid #E2E8F0;
        border-radius: 0.85rem;
        background: #F8FAFC;
        padding: 12px;
        text-align: center;
        transition: all 0.18s ease;
        cursor: pointer;
    }
    .bd-preview-item:hover {
        border-color: #3B82F6;
        background: #EFF6FF;
        transform: translateY(-2px);
    }
    .bd-preview-thumb {
        width: 104px;
        height: 142px;
        margin: 0 auto 10px;
        background: #FFFFFF;
        border-radius: 4px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.08);
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .bd-timeline-item {
        position: relative;
        padding-left: 22px;
    }
    .bd-timeline-item::before {
        content: "";
        position: absolute;
        left: 0;
        top: 5px;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background-color: #94A3B8;
    }
    .bd-timeline-item.active::before {
        background-color: #10B981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.18);
    }
    .bd-wrapper .btn-primary,
    .bd-wrapper .btn-primary:hover,
    .bd-wrapper a.btn-primary {
        color: #FFFFFF !important;
    }
</style>

<div class="bd-wrapper py-4 px-2 px-md-4">
    <div class="container-fluid" style="max-width: 1380px;">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-3" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- 1. BREADCRUMB & HEADER --}}
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ $backUrl }}" class="text-decoration-none text-muted">Library</a>
                </li>
                <li class="breadcrumb-item text-muted">{{ $folderName }}</li>
                <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">Detail Buku Digital</li>
            </ol>
        </nav>

        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1" style="letter-spacing: -0.02em;">{{ $title }}</h1>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Detail buku digital</span>
                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.72rem;">
                        {{ $statusText }}
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ $backUrl }}" class="btn btn-white bg-white border rounded-3 px-3 py-2 small fw-semibold text-dark shadow-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
                <button type="button" id="btnShareBook" class="btn btn-white bg-white border rounded-3 px-3 py-2 small fw-semibold text-dark shadow-sm">
                    <i class="bi bi-share me-1"></i> Bagikan
                </button>
                @if ($deleteUrl)
                    <div class="dropdown">
                        <button class="btn btn-white bg-white border rounded-3 px-2 py-2 small text-dark shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi lainnya">
                            <i class="bi bi-three-dots"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-3">
                            @if ($editUrl)
                                <li>
                                    <a class="dropdown-item small" href="{{ $editUrl }}">
                                        <i class="bi bi-pencil me-2 text-primary"></i>Edit Buku
                                    </a>
                                </li>
                            @endif
                            <li>
                                <form action="{{ $deleteUrl }}" method="POST" onsubmit="return confirm('Hapus buku {{ addslashes($title) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item small text-danger">
                                        <i class="bi bi-trash me-2"></i>Hapus Buku
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        {{-- 2. GRID UTAMA: KIRI (COVER + AKSI + STATUS) & KANAN (INFO + METRIK + PREVIEW + STATISTIK) --}}
        <div class="row g-4">

            {{-- KOLOM KIRI --}}
            <div class="col-12 col-lg-4 col-xl-3">
                <div class="bd-card p-3 p-md-4">
                    {{-- Mockup Cover 3D --}}
                    <div class="bd-cover-stage mb-3">
                        <div class="bd-book-3d">
                            <div class="bd-spine-effect"></div>

                            @if ($pdfUrl && !$hasPassword)
                                <canvas id="mainCoverCanvas" class="position-absolute top-0 start-0 w-100 h-100" style="object-fit: cover; z-index: 1;"></canvas>
                            @endif

                            {{-- Fallback tampilan cover sebelum PDF ter-render --}}
                            <div id="mainCoverFallback" class="text-center px-3" style="z-index: 1;">
                                <p class="fw-bold text-dark text-uppercase mb-2" style="font-size: 0.95rem; letter-spacing: 0.03em;">
                                    {{ \Illuminate\Support\Str::limit($title, 26) }}
                                </p>
                                <div class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px;">
                                    <i class="bi bi-file-earmark-pdf fs-3 text-danger"></i>
                                </div>
                                <div class="text-muted" style="font-size: 0.68rem;">Flipbook Preview</div>
                            </div>
                        </div>

                        <span class="bd-pdf-badge-corner">PDF</span>
                    </div>

                    {{-- Tombol Aksi Utama --}}
                    <div class="d-grid gap-2 mb-4">
                        @if ($readUrl !== '#')
                            <a href="{{ $readUrl }}" class="btn btn-primary rounded-3 py-2 fw-semibold text-white shadow-sm">
                                <i class="bi bi-book me-2"></i>Baca Flipbook
                            </a>
                        @elseif ($pdfUrl)
                            <a href="{{ $pdfUrl }}" target="_blank" class="btn btn-primary rounded-3 py-2 fw-semibold text-white shadow-sm">
                                <i class="bi bi-book me-2"></i>Baca Flipbook
                            </a>
                        @endif

                        @if ($editUrl)
                            <a href="{{ $editUrl }}" class="btn btn-white bg-white border rounded-3 py-2 fw-semibold text-dark">
                                <i class="bi bi-pencil me-2 text-secondary"></i>Edit Buku
                            </a>
                        @endif

                        @if ($downloadUrl)
                            <a href="{{ $downloadUrl }}" class="btn btn-link text-decoration-none text-dark fw-semibold small py-1">
                                <i class="bi bi-download me-1 text-secondary"></i> Unduh PDF
                            </a>
                        @endif
                    </div>

                    <hr class="text-muted opacity-25 my-3">

                    {{-- Status & Info --}}
                    <div>
                        <h6 class="fw-bold text-dark small mb-3">Status &amp; Info</h6>

                        <div class="d-flex align-items-center justify-content-between py-1 small">
                            <span class="text-muted">Folder</span>
                            <span class="badge bg-light text-dark border fw-semibold">{{ $folderName }}</span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between py-1 small">
                            <span class="text-muted">Status</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold">{{ $statusText }}</span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between py-1 small">
                            <span class="text-muted">Total Halaman</span>
                            <span class="fw-semibold text-dark">{{ $totalPages }} Halaman</span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between py-1 small">
                            <span class="text-muted">Ukuran</span>
                            <span class="fw-semibold text-dark">{{ $sizeText }}</span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between py-1 small">
                            <span class="text-muted">Tanggal Unggah</span>
                            <span class="fw-semibold text-dark">{{ $uploadedAt }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN --}}
            <div class="col-12 col-lg-8 col-xl-9 d-flex flex-column gap-4">

                {{-- Kartu Informasi Buku --}}
                <div class="bd-card p-4">
                    <h6 class="fw-bold text-dark mb-2">Informasi Buku</h6>
                    <div class="fw-bold text-dark mb-1" style="font-size: 0.95rem;">{{ $title }}</div>
                    <p class="text-muted small mb-0">
                        @if ($desc !== '')
                            {{ $desc }}
                        @else
                            Tidak ada deskripsi.
                            @if ($editUrl)
                                Klik <a href="{{ $editUrl }}" class="text-decoration-none fw-semibold">Edit Buku</a> untuk menambahkan deskripsi singkat tentang flipbook ini.
                            @endif
                        @endif
                    </p>
                </div>

                {{-- 4 Kartu Metrik Ringkas --}}
                <div class="row g-3">
                    <div class="col-6 col-xl-3">
                        <div class="bd-metric-card">
                            <div class="d-flex align-items-center gap-2 text-muted small mb-2">
                                <i class="bi bi-file-earmark-text"></i>
                                <span>Total Halaman</span>
                            </div>
                            <div class="h5 fw-bold text-dark mb-0">{{ $totalPages }} Halaman</div>
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="bd-metric-card">
                            <div class="d-flex align-items-center gap-2 text-muted small mb-2">
                                <i class="bi bi-hdd"></i>
                                <span>Ukuran File</span>
                            </div>
                            <div class="h5 fw-bold text-dark mb-0">{{ $sizeText }}</div>
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="bd-metric-card">
                            <div class="d-flex align-items-center gap-2 text-muted small mb-2">
                                <i class="bi bi-folder2"></i>
                                <span>Folder</span>
                            </div>
                            <div class="h5 fw-bold text-dark text-truncate mb-0">{{ $folderName }}</div>
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="bd-metric-card">
                            <div class="d-flex align-items-center gap-2 text-muted small mb-2">
                                <i class="bi bi-eye"></i>
                                <span>Total Dibaca</span>
                            </div>
                            <div class="h5 fw-bold text-dark mb-0">{{ $viewsCount }}x</div>
                        </div>
                    </div>
                </div>

                {{-- Kartu Pratinjau Halaman / Pages Preview --}}
                <div class="bd-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="fw-bold text-dark mb-0">
                            Pratinjau Halaman / Pages Preview ({{ $totalPages }} Halaman)
                        </h6>
                        @if ($pdfUrl && !$hasPassword)
                            <span class="small text-muted">Klik halaman untuk memperbesar</span>
                        @endif
                    </div>

                    <div id="pagesPreviewGrid" class="d-flex flex-wrap gap-3">
                        @for ($p = 1; $p <= min($totalPages, 12); $p++)
                            <div class="bd-preview-item" data-page-num="{{ $p }}">
                                <div class="bd-preview-thumb">
                                    <canvas id="previewCanvas-{{ $p }}" class="w-100 h-100" style="object-fit: cover;"></canvas>
                                    <span class="preview-placeholder small text-muted position-absolute">Hal {{ $p }}</span>
                                </div>
                                <div class="fw-semibold text-dark" style="font-size: 0.78rem;">
                                    {{ $p === 1 ? 'Halaman 1 (Cover)' : "Halaman {$p} (Isi)" }}
                                </div>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    <i class="bi bi-zoom-in me-1"></i>Buka Preview
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>

                {{-- Kartu Statistik Pembaca & Riwayat --}}
                <div class="bd-card p-4">
                    <h6 class="fw-bold text-dark mb-3">Statistik Pembaca &amp; Riwayat</h6>

                    <div class="row g-4 align-items-center">
                        <div class="col-12 col-md-5">
                            <div class="rounded-3 bg-light border p-3">
                                <div class="small text-muted mb-1">Total Views:</div>
                                <div class="h4 fw-bold text-dark mb-2">{{ $viewsCount }}</div>
                                {{-- Sparkline SVG ringan --}}
                                <svg viewBox="0 0 220 48" class="w-100" style="height: 44px; overflow: visible;">
                                    <defs>
                                        <linearGradient id="sparkGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#3B82F6" stop-opacity="0.22"/>
                                            <stop offset="100%" stop-color="#3B82F6" stop-opacity="0"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M0,42 C35,40 55,22 90,26 C125,30 155,10 212,12 L212,48 L0,48 Z" fill="url(#sparkGrad)"/>
                                    <path d="M0,42 C35,40 55,22 90,26 C125,30 155,10 212,12" fill="none" stroke="#2563EB" stroke-width="2.5" stroke-linecap="round"/>
                                    <circle cx="212" cy="12" r="4" fill="#2563EB"/>
                                </svg>
                            </div>
                        </div>

                        <div class="col-12 col-md-7">
                            <div class="d-flex flex-column gap-3">
                                <div class="bd-timeline-item active">
                                    <div class="fw-semibold text-dark small">Buku berhasil diunggah</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">{{ $uploadedAt }}</div>
                                </div>
                                <div class="bd-timeline-item">
                                    <div class="fw-semibold text-dark small">Flipbook diproses</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">{{ $updatedAt }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- MODAL ZOOM PREVIEW HALAMAN --}}
<div class="modal fade" id="pageZoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h6 class="modal-title fw-bold mb-0" id="pageZoomTitle">Pratinjau Halaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-light text-center p-4">
                <canvas id="zoomPageCanvas" class="img-fluid rounded shadow-sm bg-white"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    // Tombol Bagikan (Salin URL halaman ini)
    document.getElementById('btnShareBook')?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            alert('Tautan detail buku berhasil disalin ke clipboard!');
        } catch (e) {
            prompt('Salin tautan buku ini:', window.location.href);
        }
    });

    const pdfUrl = @json(!$hasPassword ? $pdfUrl : null);
    const maxPreviewPages = {{ min($totalPages, 12) }};

    if (!pdfUrl || !window.pdfjsLib) return;

    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

    let loadedPdf = null;

    try {
        loadedPdf = await pdfjsLib.getDocument({ url: pdfUrl, withCredentials: true }).promise;

        // 1. Render Cover Utama (Halaman 1)
        const page1 = await loadedPdf.getPage(1);
        const mainCanvas = document.getElementById('mainCoverCanvas');
        if (mainCanvas) {
            const vp1 = page1.getViewport({ scale: 380 / page1.getViewport({ scale: 1 }).width });
            mainCanvas.width = vp1.width;
            mainCanvas.height = vp1.height;
            await page1.render({ canvasContext: mainCanvas.getContext('2d'), viewport: vp1 }).promise;

            const fallback = document.getElementById('mainCoverFallback');
            if (fallback) fallback.style.display = 'none';
        }

        // 2. Render Thumbnail Pratinjau Halaman
        const limit = Math.min(loadedPdf.numPages, maxPreviewPages);
        for (let p = 1; p <= limit; p++) {
            const page = await loadedPdf.getPage(p);
            const thumbCanvas = document.getElementById(`previewCanvas-${p}`);
            if (!thumbCanvas) continue;

            const vp = page.getViewport({ scale: 220 / page.getViewport({ scale: 1 }).width });
            thumbCanvas.width = vp.width;
            thumbCanvas.height = vp.height;
            await page.render({ canvasContext: thumbCanvas.getContext('2d'), viewport: vp }).promise;

            const placeholder = thumbCanvas.parentElement?.querySelector('.preview-placeholder');
            if (placeholder) placeholder.style.display = 'none';
        }
    } catch (err) {
        console.warn('Gagal memuat preview PDF:', err);
    }

    // 3. Klik Kartu Halaman untuk Zoom di Modal
    const zoomModalEl = document.getElementById('pageZoomModal');
    const zoomModal = zoomModalEl && window.bootstrap ? new bootstrap.Modal(zoomModalEl) : null;

    document.querySelectorAll('.bd-preview-item').forEach((item) => {
        item.addEventListener('click', async () => {
            if (!loadedPdf || !zoomModal) return;
            const pageNum = parseInt(item.dataset.pageNum, 10);
            if (!pageNum || pageNum > loadedPdf.numPages) return;

            document.getElementById('pageZoomTitle').textContent = `Pratinjau Halaman ${pageNum} — {{ addslashes($title) }}`;
            zoomModal.show();

            const page = await loadedPdf.getPage(pageNum);
            const zoomCanvas = document.getElementById('zoomPageCanvas');
            const vp = page.getViewport({ scale: 720 / page.getViewport({ scale: 1 }).width });
            zoomCanvas.width = vp.width;
            zoomCanvas.height = vp.height;
            await page.render({ canvasContext: zoomCanvas.getContext('2d'), viewport: vp }).promise;
        });
    });
});
</script>
@endsection