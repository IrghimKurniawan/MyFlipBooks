@extends('layouts.lms')

@section('title', 'List Buku — Library')

@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\Carbon;

    $folderItems = isset($folders)
        ? collect($folders)
        : (Schema::hasTable('folders')
            ? DB::table('folders')->where('user_id', auth()->id())->orderBy('name')->get()
            : collect());

    $bookItems = isset($books)
        ? collect($books instanceof \Illuminate\Pagination\AbstractPaginator ? $books->items() : $books)
        : (Schema::hasTable('books')
            ? DB::table('books')->where('user_id', auth()->id())->orderByDesc('id')->get()
            : collect());

    $selectedFolderParam = request('folder_id', request('folder', 'all'));
    $searchParam = request('search', request('q', ''));
    $selectedFolderParam = is_scalar($selectedFolderParam) ? (string) $selectedFolderParam : 'all';
    $searchParam = is_scalar($searchParam) ? (string) $searchParam : '';
    $libraryUrl = route('books.index', [], false);

    $routeBookStore = Route::has('books.store') ? route('books.store', [], false) : url('/books');
    $routeFolderStore = Route::has('folders.store') ? route('folders.store', [], false) : url('/folders');

    $folderColorPalette = ['amber', 'emerald', 'indigo', 'purple', 'rose'];

    $foldersPayload = [
        [
            'id' => 'all',
            'name' => 'Semua Buku',
            'color' => 'amber',
            'isSystem' => true,
            'deleteUrl' => null,
        ],
    ];

    foreach ($folderItems as $idx => $f) {
        $fId = (string) ($f->id ?? $idx);
        $deleteFolderUrl = null;
        if (Route::has('folders.destroy')) {
            try {
                $deleteFolderUrl = route('folders.destroy', $f->id, false);
            } catch (\Throwable $e) {
                $deleteFolderUrl = null;
            }
        }

        $foldersPayload[] = [
            'id' => $fId,
            'name' => $f->name ?? 'Folder',
            'color' => $folderColorPalette[($idx + 1) % count($folderColorPalette)],
            'isSystem' => false,
            'deleteUrl' => $deleteFolderUrl,
        ];
    }

    $booksPayload = [];
    foreach ($bookItems as $b) {
        $bId = $b->id;
        $folderId = isset($b->folder_id) && $b->folder_id !== null ? (string) $b->folder_id : 'all';
        $title = $b->title ?? 'Tanpa Judul';
        $desc = $b->description ?? 'Tidak ada deskripsi.';
        $pages =
            $b->pages_count ??
            ($b->page_count ??
                ($b->total_pages ??
                    (Schema::hasTable('book_pages') ? DB::table('book_pages')->where('book_id', $bId)->count() : 0)));

        $rawSize = $b->file_size ?? ($b->size ?? null);
        if (is_numeric($rawSize) && $rawSize > 0) {
            $sizeText = number_format($rawSize / 1048576, 2, ',', '.') . ' MB';
        } elseif (!empty($rawSize)) {
            $sizeText = (string) $rawSize;
        } else {
            $sizeText = '-';
        }

        $createdAt = !empty($b->created_at)
            ? Carbon::parse($b->created_at)->timezone('Asia/Jakarta')->format('d M Y')
            : '-';
        $timestamp = !empty($b->created_at) ? Carbon::parse($b->created_at)->timestamp : (int) $bId;

        $isPrivate = ($b->visibility ?? 'private') === 'private';
        $language = $b->language ?? 'Umum';

        $openUrl = route('books.read', $bId, false);

        $deleteUrl = null;
        if (Route::has('books.destroy')) {
            try {
                $deleteUrl = route('books.destroy', $bId, false);
            } catch (\Throwable $e) {
            }
        }

        // Gunakan thumbnail tersimpan; jangan membuka PDF besar di Library.
        $thumbnailUrl =
            !empty($b->thumbnail_path) && empty($b->password) && Route::has('books.thumbnail')
                ? route('books.thumbnail', $bId, false)
                : null;

        $booksPayload[] = [
            'id' => (string) $bId,
            'title' => $title,
            'description' => $desc,
            'folderId' => $folderId,
            'language' => $language,
            'pages' => (int) $pages,
            'size' => $sizeText,
            'uploadedAt' => $createdAt,
            'timestamp' => $timestamp,
            'isPrivate' => $isPrivate,
            'openUrl' => $openUrl,
            'deleteUrl' => $deleteUrl,
            'thumbnailUrl' => $thumbnailUrl,
            'hasPassword' => !empty($b->password),
        ];
    }
@endphp

@section('content')
    <style>
        .lib-wrapper {
            background-color: #F8FAFC;
            min-height: calc(100vh - 64px);
        }

        .lib-eyebrow {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #2563EB;
        }

        .lib-folder-card {
            border: 1px solid #E2E8F0;
            border-radius: 1rem;
            background: #FFFFFF;
            transition: all 0.18s ease;
            cursor: pointer;
        }

        .lib-folder-card:hover {
            border-color: #93C5FD;
            box-shadow: 0 4px 14px -2px rgba(15, 23, 42, 0.05);
        }

        .lib-folder-card.active {
            background-color: rgba(239, 246, 255, 0.85);
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        .lib-folder-icon {
            width: 44px;
            height: 44px;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: transform 0.18s ease;
        }

        .lib-folder-card:hover .lib-folder-icon {
            transform: scale(1.05);
        }

        .lib-book-card {
            border: 1px solid #E2E8F0;
            border-radius: 1rem;
            background: #FFFFFF;
            transition: all 0.2s ease;
            overflow: hidden;
        }

        .lib-book-card:hover {
            border-color: #93C5FD;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
            transform: translateY(-2px);
        }

        .lib-cover-stage {
            height: 205px;
            background: linear-gradient(180deg, #F1F5F9 0%, #E2E8F0 100%);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-bottom: 1px solid #F1F5F9;
        }

        .lib-book-mockup {
            width: 126px;
            height: 164px;
            border-radius: 3px 10px 10px 3px;
            box-shadow: 6px 8px 18px -4px rgba(15, 23, 42, 0.24), inset 3px 0 6px rgba(255, 255, 255, 0.25);
            position: relative;
            overflow: hidden;
            transition: transform 0.25s ease;
        }

        .lib-book-card:hover .lib-book-mockup {
            transform: translateY(-4px) scale(1.03);
        }

        .book-spine-effect {
            background: linear-gradient(90deg,
                    rgba(255, 255, 255, 0.32) 0%,
                    rgba(0, 0, 0, 0.20) 6%,
                    rgba(255, 255, 255, 0.14) 10%,
                    rgba(0, 0, 0, 0) 20%);
        }

        .pdf-fallback-title {
            transition: opacity 0.25s ease;
        }

        .lib-cover-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.55) 0%, rgba(15, 23, 42, 0.1) 50%, transparent 100%);
            opacity: 0;
            transition: opacity 0.2s ease;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 14px;
            z-index: 4;
        }

        .lib-book-card:hover .lib-cover-overlay {
            opacity: 1;
        }

        .lib-view-toggle {
            background-color: #F1F5F9;
            padding: 4px;
            border-radius: 0.75rem;
            border: 1px solid #E2E8F0;
        }

        .lib-view-btn {
            border: 0;
            background: transparent;
            color: #64748B;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 0.55rem;
            transition: all 0.15s ease;
        }

        .lib-view-btn.active {
            background: #FFFFFF;
            color: #0F172A;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        }

        .lib-dropzone {
            border: 2px dashed #CBD5E1;
            border-radius: 0.85rem;
            background-color: #F8FAFC;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .lib-dropzone:hover,
        .lib-dropzone.dragover {
            border-color: #2563EB;
            background-color: #EFF6FF;
        }

        .lib-wrapper .btn-primary,
        .lib-wrapper .btn-primary:hover,
        .lib-wrapper .btn-primary:focus,
        .lib-wrapper table a.btn-primary {
            color: #FFFFFF !important;
        }
    </style>

    <div class="lib-wrapper py-4 px-2 px-md-3">
        <div class="container-fluid" style="max-width: 1440px;">

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                    @foreach ($errors->all() as $error)
                        <div><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $error }}</div>
                    @endforeach
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            {{-- 1. PAGE HEADER --}}
            <div class="d-flex flex-column flex-sm-row align-items-sm-end justify-content-between gap-3 mb-4 pb-1">
                <div>
                    <div class="lib-eyebrow d-inline-flex align-items-center gap-2 mb-1">
                        <span class="rounded-circle bg-primary d-inline-block" style="width: 6px; height: 6px;"></span>
                        <span>COLLECTION</span>
                    </div>
                    <h1 class="h2 fw-bold text-dark mb-1" style="letter-spacing: -0.02em;">Library</h1>
                    <p class="text-muted small mb-0">Kelola dan atur semua flipbook milikmu.</p>
                </div>

                <div class="d-flex align-items-center gap-2 align-self-start align-self-sm-auto">
                    <button type="button"
                        class="btn btn-white bg-white border rounded-3 px-3 py-2 fw-semibold small text-dark shadow-sm"
                        data-bs-toggle="modal" data-bs-target="#newFolderModal">
                        <i class="bi bi-folder-plus text-secondary me-1"></i> + New Folder
                    </button>
                    <button type="button" class="btn btn-primary rounded-3 px-3 py-2 fw-semibold small shadow-sm"
                        data-bs-toggle="modal" data-bs-target="#uploadBookModal">
                        <i class="bi bi-cloud-arrow-up me-1"></i> + Upload Book
                    </button>
                </div>
            </div>

            {{-- 2. SEKSI FOLDERS --}}
            <section class="mb-5">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span
                            class="rounded-3 bg-white border d-inline-flex align-items-center justify-content-center text-secondary"
                            style="width: 28px; height: 28px;">
                            <i class="bi bi-folder2"></i>
                        </span>
                        <h2 class="h6 fw-bold text-dark mb-0">Folders</h2>
                        <span id="folderCountBadge" class="badge rounded-pill bg-white text-secondary border fw-semibold">
                            {{ count($foldersPayload) }} folder
                        </span>
                    </div>

                    <button type="button"
                        class="btn btn-sm bg-primary-subtle text-primary border border-primary-subtle fw-semibold rounded-3 px-3"
                        data-bs-toggle="modal" data-bs-target="#newFolderModal">
                        <i class="bi bi-plus-lg me-1"></i> New Folder
                    </button>
                </div>

                <div id="foldersGrid" class="row g-3"></div>
            </section>

            {{-- 3. SEKSI LIST BUKU --}}
            <section>
                <div class="d-flex align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-bold text-dark mb-0">List Buku</h2>
                    <span id="activeFolderLabel"
                        class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle d-none">
                        Semua Buku
                    </span>
                </div>

                <div class="card border shadow-sm rounded-4 mb-4">
                    <div class="card-body p-3">
                        <div
                            class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                            <div
                                class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 flex-grow-1">
                                <div class="position-relative flex-grow-1" style="min-width: 220px;">
                                    <i
                                        class="bi bi-search text-muted position-absolute top-50 start-0 translate-middle-y ms-3"></i>
                                    <input type="text" id="searchBookInput" value="{{ $searchParam }}"
                                        placeholder="Cari judul buku..."
                                        class="form-control bg-light border rounded-3 ps-5 pe-4">
                                    <button type="button" id="clearSearchBtn"
                                        class="btn btn-link btn-sm text-muted position-absolute top-50 end-0 translate-middle-y me-1 text-decoration-none {{ empty($searchParam) ? 'd-none' : '' }}"
                                        title="Hapus pencarian">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>

                                <div style="min-width: 190px;">
                                    <select id="folderSelectFilter"
                                        class="form-select bg-light border rounded-3 fw-medium text-dark">
                                        @foreach ($foldersPayload as $f)
                                            <option value="{{ $f['id'] }}" @selected((string) $selectedFolderParam === (string) $f['id'])>
                                                {{ $f['id'] === 'all' ? 'Semua folder' : $f['name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div style="min-width: 150px;">
                                    <select id="sortSelect"
                                        class="form-select bg-light border rounded-3 fw-medium text-dark">
                                        <option value="newest">Terbaru</option>
                                        <option value="az">Judul A-Z</option>
                                    </select>
                                </div>
                            </div>

                            <div
                                class="d-flex align-items-center justify-content-between justify-content-sm-end gap-3 pt-2 pt-lg-0 border-top border-lg-0">
                                <span class="small fw-semibold text-muted d-flex align-items-center gap-1">
                                    <i class="bi bi-book"></i>
                                    <span id="bookCounterText">{{ count($booksPayload) }} buku</span>
                                </span>

                                <div class="lib-view-toggle d-inline-flex align-items-center gap-1" role="group"
                                    aria-label="Tampilan Koleksi">
                                    <button type="button" id="gridViewBtn"
                                        class="lib-view-btn active d-inline-flex align-items-center gap-1">
                                        <i class="bi bi-grid-fill text-primary"></i>
                                        <span>Grid View</span>
                                    </button>
                                    <button type="button" id="listViewBtn"
                                        class="lib-view-btn d-inline-flex align-items-center gap-1">
                                        <i class="bi bi-list-ul"></i>
                                        <span>List View</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="booksContainer"></div>

                @if (isset($books) && $books instanceof \Illuminate\Pagination\AbstractPaginator && $books->hasPages())
                    <div class="mt-4">
                        {{ $books->withQueryString()->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </section>

        </div>
    </div>

    {{-- MODAL 1: + UPLOAD BOOK --}}
    <div class="modal fade" id="uploadBookModal" tabindex="-1" aria-labelledby="uploadBookModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom px-4 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span
                            class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center"
                            style="width: 36px; height: 36px;">
                            <i class="bi bi-cloud-arrow-up fs-5"></i>
                        </span>
                        <div>
                            <h5 class="modal-title fw-bold fs-6 mb-0" id="uploadBookModalLabel">Upload Book</h5>
                            <small class="text-muted">Unggah file PDF untuk dikonversi menjadi flipbook</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form id="uploadForm" action="{{ $routeBookStore }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div id="pdfDropzone" class="lib-dropzone p-4 text-center mb-3" role="button" tabindex="0"
                            aria-label="Pilih file PDF">
                            <input type="file" id="pdfFileInput" name="pdf" accept=".pdf,application/pdf"
                                class="visually-hidden" tabindex="-1" required>
                            <div class="rounded-3 bg-white border shadow-sm d-inline-flex align-items-center justify-content-center text-primary mb-2"
                                style="width: 44px; height: 44px;">
                                <i class="bi bi-file-earmark-arrow-up fs-4"></i>
                            </div>
                            <p id="pdfFileNameLabel" class="fw-semibold text-dark small mb-1">
                                Klik untuk memilih file PDF atau seret ke area ini
                            </p>
                            <p class="text-muted mb-0" style="font-size: 0.75rem;">Mendukung format .PDF</p>
                        </div>

                        <div class="mb-3">
                            <label for="bookTitleInput" class="form-label small fw-semibold">Judul Flipbook <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="bookTitleInput" name="title" class="form-control rounded-3"
                                placeholder="Masukkan judul buku..." value="{{ old('title') }}" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-6">
                                <label for="bookFolderSelect" class="form-label small fw-semibold">Simpan ke
                                    Folder</label>
                                <select id="bookFolderSelect" name="folder_id" class="form-select rounded-3">
                                    <option value="">Tanpa Folder</option>
                                    @foreach ($folderItems as $f)
                                        <option value="{{ $f->id }}" @selected((string) old('folder_id') === (string) $f->id)>
                                            {{ $f->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="bookPasswordInput" class="form-label small fw-semibold">Password Buku
                                    (Opsional)</label>
                                <input type="password" id="bookPasswordInput" name="password"
                                    autocomplete="new-password" class="form-control rounded-3"
                                    placeholder="Kosongkan jika tanpa password">
                            </div>
                        </div>

                        <div class="mb-0">
                            <label for="bookDescInput" class="form-label small fw-semibold">Deskripsi (Opsional)</label>
                            <textarea id="bookDescInput" name="description" rows="2" class="form-control rounded-3"
                                placeholder="Keterangan singkat materi buku...">{{ old('description') }}</textarea>
                        </div>
                        <div id="uploadError" class="alert alert-danger mt-3 mb-0 d-none" role="alert"
                            style="white-space: pre-line;"></div>

                        <div id="uploadProgressContainer" class="border rounded-3 bg-light p-3 mt-3 d-none"
                            aria-live="polite">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong id="uploadStatus" class="small">Menyiapkan upload...</strong>
                                <span id="uploadPercent" class="small fw-bold text-primary">0%</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Progress upload PDF" aria-valuemin="0"
                                aria-valuemax="100" aria-valuenow="0" style="height: 10px;">
                                <div id="uploadProgressBar"
                                    class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%">
                                </div>
                            </div>
                            <div id="uploadBytes" class="small text-muted mt-2">0 MB</div>
                            <div id="uploadHint" class="small text-muted mt-1">Jangan tutup halaman selama proses upload.
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top px-4 py-3">
                        <button type="button" id="closeUploadButton" class="btn btn-light rounded-3 fw-semibold"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="button" id="cancelButton" class="btn btn-outline-danger rounded-3 d-none">Batalkan
                            Upload</button>
                        <button type="submit" id="uploadButton" class="btn btn-primary rounded-3 fw-semibold px-4">
                            <i class="bi bi-check-lg me-1"></i> Upload &amp; Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL 2: + NEW FOLDER --}}
    <div class="modal fade" id="newFolderModal" tabindex="-1" aria-labelledby="newFolderModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" style="max-width: 420px;">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom px-4 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span
                            class="rounded-3 bg-warning-subtle text-warning-emphasis d-inline-flex align-items-center justify-content-center"
                            style="width: 36px; height: 36px;">
                            <i class="bi bi-folder-plus fs-5"></i>
                        </span>
                        <div>
                            <h5 class="modal-title fw-bold fs-6 mb-0" id="newFolderModalLabel">Buat Folder Baru</h5>
                            <small class="text-muted">Kelompokkan koleksi flipbook</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form action="{{ $routeFolderStore }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <label for="folderNameInput" class="form-label small fw-semibold">Nama Folder <span
                                class="text-danger">*</span></label>
                        <input type="text" id="folderNameInput" name="name" class="form-control rounded-3"
                            placeholder="Contoh: Bahasa Mandarin HSK 1" required>
                    </div>
                    <div class="modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-light rounded-3 fw-semibold"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 fw-semibold px-4">
                            <i class="bi bi-folder-plus me-1"></i> Buat Folder
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <form id="deleteBookForm" method="POST" class="d-none">
        @csrf
        @method('DELETE')
    </form>

    <script>
        function renderThumbnails() {
            document.querySelectorAll('img.lib-thumbnail').forEach(img => {
                const fallback = img.parentElement?.querySelector('.pdf-fallback-title');
                const loaded = () => {
                    if (img.naturalWidth > 0 && fallback) fallback.style.opacity = '0';
                };
                const failed = () => {
                    img.style.display = 'none';
                    if (fallback) fallback.style.opacity = '1';
                };
                img.addEventListener('load', loaded, {
                    once: true
                });
                img.addEventListener('error', failed, {
                    once: true
                });
                if (img.complete) img.naturalWidth > 0 ? loaded() : failed();
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            const foldersData = @json($foldersPayload);
            const booksData = @json($booksPayload);

            let activeFolderId = @json($selectedFolderParam);
            let searchKeyword = @json($searchParam);
            let sortBy = 'newest';
            let viewMode = 'grid';

            const folderThemes = {
                amber: {
                    bg: 'bg-warning-subtle border-warning-subtle',
                    text: 'text-warning-emphasis'
                },
                emerald: {
                    bg: 'bg-success-subtle border-success-subtle',
                    text: 'text-success'
                },
                indigo: {
                    bg: 'bg-primary-subtle border-primary-subtle',
                    text: 'text-primary'
                },
                purple: {
                    bg: 'bg-info-subtle border-info-subtle',
                    text: 'text-info-emphasis'
                },
                rose: {
                    bg: 'bg-danger-subtle border-danger-subtle',
                    text: 'text-danger'
                },
            };

            const coverGradients = [
                'linear-gradient(135deg, #2563EB 0%, #1E1B4B 100%)',
                'linear-gradient(135deg, #059669 0%, #064E3B 100%)',
                'linear-gradient(135deg, #4F46E5 0%, #312E81 100%)',
                'linear-gradient(135deg, #0284C7 0%, #0F172A 100%)',
                'linear-gradient(135deg, #D97706 0%, #78350F 100%)',
            ];

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function renderFolders() {
                const grid = document.getElementById('foldersGrid');
                const folderSelectFilter = document.getElementById('folderSelectFilter');
                const activeLabel = document.getElementById('activeFolderLabel');

                grid.innerHTML = foldersData.map((folder) => {
                    const isSelected = String(activeFolderId) === String(folder.id);
                    const count = folder.id === 'all' ?
                        booksData.length :
                        booksData.filter((b) => String(b.folderId) === String(folder.id)).length;

                    const theme = folderThemes[folder.color] || folderThemes.amber;

                    return `
                <div class="col-12 col-sm-6 col-lg-3">
                    <div data-folder-id="${escapeHtml(folder.id)}" class="lib-folder-card ${isSelected ? 'active' : ''} p-3 d-flex align-items-center gap-3 h-100">
                        <div class="lib-folder-icon border ${theme.bg} ${theme.text}">
                            <i class="bi bi-folder-fill fs-5"></i>
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <p class="fw-bold small ${isSelected ? 'text-primary' : 'text-dark'} text-truncate mb-0">
                                    ${escapeHtml(folder.name)}
                                </p>
                                ${isSelected ? '<span class="rounded-circle bg-primary flex-shrink-0" style="width: 7px; height: 7px;"></span>' : ''}
                            </div>
                            <p class="small ${isSelected ? 'text-primary' : 'text-muted'} mb-0 mt-1" style="font-size: 0.78rem;">
                                ${count} flipbook
                            </p>
                        </div>
                    </div>
                </div>
            `;
                }).join('');

                grid.querySelectorAll('.lib-folder-card').forEach((card) => {
                    card.addEventListener('click', () => {
                        selectFolder(card.dataset.folderId);
                    });
                });

                if (folderSelectFilter) {
                    folderSelectFilter.value = activeFolderId;
                }

                const activeFolderObj = foldersData.find((f) => String(f.id) === String(activeFolderId));
                if (activeFolderObj && activeFolderId !== 'all') {
                    activeLabel.textContent = activeFolderObj.name;
                    activeLabel.classList.remove('d-none');
                } else {
                    activeLabel.classList.add('d-none');
                }
            }

            function renderBooks() {
                const container = document.getElementById('booksContainer');

                let filtered = booksData.filter((book) => {
                    const matchFolder = activeFolderId === 'all' || String(book.folderId) === String(
                        activeFolderId);
                    const kw = searchKeyword.toLowerCase();
                    const matchSearch = !kw ||
                        book.title.toLowerCase().includes(kw) ||
                        book.description.toLowerCase().includes(kw);
                    return matchFolder && matchSearch;
                });

                if (sortBy === 'az') {
                    filtered.sort((a, b) => a.title.localeCompare(b.title));
                } else {
                    filtered.sort((a, b) => b.timestamp - a.timestamp);
                }

                document.getElementById('bookCounterText').textContent = `${filtered.length} buku`;

                if (filtered.length === 0) {
                    const isFiltered = booksData.length > 0 && (searchKeyword !== '' || activeFolderId !== 'all');
                    container.innerHTML = `
                <div class="bg-white rounded-4 border border-2 border-dashed py-5 px-4 text-center">
                    <div class="rounded-4 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                        <i class="bi bi-book fs-2"></i>
                    </div>
                    <h3 class="h5 fw-bold text-dark">${isFiltered ? 'Tidak ada buku yang cocok' : 'Belum ada buku'}</h3>
                    <p class="text-muted small mx-auto mb-4" style="max-width: 420px;">
                        ${isFiltered
                            ? 'Coba ubah kata kunci pencarian atau pilih folder lain untuk melihat koleksi buku.'
                            : 'Upload PDF untuk mulai membuat koleksi flipbook milikmu.'}
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        ${isFiltered
                            ? '<button type="button" id="btnResetFilters" class="btn btn-light border rounded-3 fw-semibold px-3">Reset Filter</button>'
                            : ''}
                        <button type="button" class="btn btn-primary rounded-3 fw-semibold px-4" data-bs-toggle="modal" data-bs-target="#uploadBookModal">
                            <i class="bi bi-plus-lg me-1"></i> Upload Book
                        </button>
                    </div>
                </div>
            `;

                    document.getElementById('btnResetFilters')?.addEventListener('click', () => {
                        activeFolderId = 'all';
                        searchKeyword = '';
                        document.getElementById('searchBookInput').value = '';
                        document.getElementById('clearSearchBtn').classList.add('d-none');
                        renderFolders();
                        renderBooks();
                    });
                    return;
                }

                if (viewMode === 'grid') {
                    container.innerHTML = `
                <div class="row g-4">
                    ${filtered.map((book, index) => {
                        const folderObj = foldersData.find((f) => String(f.id) === String(book.folderId));
                        const folderName = folderObj && folderObj.id !== 'all' ? folderObj.name : 'Umum';
                        const gradient = coverGradients[index % coverGradients.length];

                        return `
                                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                                        <div class="lib-book-card h-100 d-flex flex-column">
                                            <div class="lib-cover-stage p-4">
                                                <span class="badge bg-white text-dark border shadow-sm position-absolute top-0 start-0 m-3" style="z-index: 3; font-size: 0.7rem;">
                                                    <i class="bi bi-folder2 text-primary me-1"></i>${escapeHtml(folderName)}
                                                </span>

                                                <span class="badge bg-white text-secondary border position-absolute top-0 end-0 m-3" style="z-index: 3; font-size: 0.68rem;">
                                                    <i class="bi bi-lock-fill me-1"></i>${book.isPrivate ? 'Private' : 'Public'}
                                                </span>

                                                <div class="lib-book-mockup text-white d-flex flex-column justify-content-between" style="background: ${gradient};">
<<<<<<< HEAD
                                                    ${book.pdfUrl && !book.hasPassword
                                                        ? `<canvas data-pdf-url="${escapeHtml(book.pdfUrl)}" class="pdf-cover-canvas position-absolute top-0 start-0 w-100 h-100" style="object-fit: cover; z-index: 0;"></canvas>`
=======
                                                    ${book.thumbnailUrl && !book.hasPassword
                                                        ? `<img src="${escapeHtml(book.thumbnailUrl)}" alt="" loading="lazy" class="lib-thumbnail position-absolute top-0 start-0 w-100 h-100" style="object-fit: cover; z-index: 0;">`
>>>>>>> f9bbc907ec58448f57205c0c041dbb4dd52941ff
                                                        : ''}

                                                    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(180deg, rgba(15,23,42,0.48) 0%, rgba(15,23,42,0.04) 38%, rgba(15,23,42,0.04) 65%, rgba(15,23,42,0.58) 100%); z-index: 1; pointer-events: none;"></div>

                                                    <div class="book-spine-effect position-absolute top-0 start-0 w-100 h-100" style="z-index: 2; pointer-events: none;"></div>

                                                    <div class="position-relative d-flex align-items-center justify-content-between" style="z-index: 3; padding: 10px 11px;">
                                                        <span class="badge bg-dark bg-opacity-50 text-white border border-white border-opacity-25" style="font-size: 0.58rem; backdrop-filter: blur(2px);">WRM</span>
                                                        <span class="badge bg-dark bg-opacity-50 text-white" style="font-size: 0.6rem; backdrop-filter: blur(2px);">${book.pages} hal</span>
                                                    </div>

                                                    <div class="pdf-fallback-title position-relative my-auto" style="z-index: 3; padding: 0 11px;">
                                                        <p class="fw-bold mb-0" style="font-size: 0.75rem; line-height: 1.3; text-shadow: 0 1px 3px rgba(0,0,0,0.6); display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                                            ${escapeHtml(book.title)}
                                                        </p>
                                                    </div>

                                                    <div class="position-relative d-flex justify-content-between text-uppercase fw-semibold" style="z-index: 3; padding: 7px 11px; font-size: 0.56rem; letter-spacing: 0.04em; opacity: 0.92;">
                                                        <span>Flipbook</span>
                                                        <span>PDF</span>
                                                    </div>
                                                </div>

                                                <div class="lib-cover-overlay">
                                                    <a href="${escapeHtml(book.openUrl)}" class="btn btn-primary btn-sm rounded-3 fw-semibold text-white">
            <i class="bi bi-book me-1"></i> Open Book
        </a>
                                                </div>
                                            </div>

                                            <div class="p-3 d-flex flex-column justify-content-between flex-grow-1">
                                                <div class="mb-3">
                                                    <a href="${escapeHtml(book.openUrl)}" class="text-decoration-none text-dark fw-bold d-block mb-1" style="font-size: 0.92rem; line-height: 1.35;">
                                                        ${escapeHtml(book.title)}
                                                    </a>
                                                    <p class="text-muted small mb-0 text-truncate">${escapeHtml(book.description)}</p>
                                                </div>

                                                <div>
                                                    <div class="d-flex align-items-center justify-content-between text-muted border-top pt-2 mb-2" style="font-size: 0.75rem;">
                                                        <span><i class="bi bi-file-earmark-text me-1"></i>${book.pages} halaman</span>
                                                        <span><i class="bi bi-calendar3 me-1"></i>${escapeHtml(book.uploadedAt)}</span>
                                                        <span>${escapeHtml(book.size)}</span>
                                                    </div>

                                                    <div class="d-flex align-items-center justify-content-between gap-2 pt-1">
                                                        <a href="${escapeHtml(book.openUrl)}" class="btn btn-primary btn-sm rounded-3 fw-semibold flex-grow-1">
                                                            <i class="bi bi-book me-1"></i> Open Book
                                                        </a>
                                                        ${book.deleteUrl
                                                            ? `<button type="button" data-delete-url="${escapeHtml(book.deleteUrl)}" data-book-title="${escapeHtml(book.title)}" class="btn btn-outline-danger btn-sm rounded-3 btn-delete-book" title="Hapus buku">
                                                           <i class="bi bi-trash"></i>
                                                       </button>`
                                                            : ''}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                `;
                    }).join('')}
                </div>
            `;
                } else {
                    container.innerHTML = `
                <div class="card border shadow-sm rounded-4 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-uppercase small text-muted">
                                <tr>
                                    <th class="ps-4 py-3">Judul Flipbook</th>
                                    <th class="py-3">Folder</th>
                                    <th class="py-3 text-end">Halaman</th>
                                    <th class="py-3 text-end">Ukuran</th>
                                    <th class="py-3">Diunggah</th>
                                    <th class="pe-4 py-3 text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${filtered.map((book, index) => {
                                    const folderObj = foldersData.find((f) => String(f.id) === String(book.folderId));
                                    const folderName = folderObj && folderObj.id !== 'all' ? folderObj.name : 'Umum';
                                    const gradient = coverGradients[index % coverGradients.length];

                                    return `
                                                <tr>
                                                    <td class="ps-4 py-3">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <div class="position-relative rounded-2 text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm overflow-hidden" style="width: 36px; height: 48px; font-size: 0.65rem; background: ${gradient};">
<<<<<<< HEAD
                                                                ${book.pdfUrl && !book.hasPassword
                                                                    ? `<canvas data-pdf-url="${escapeHtml(book.pdfUrl)}" class="pdf-cover-canvas position-absolute top-0 start-0 w-100 h-100" style="object-fit: cover; z-index: 0;"></canvas>`
=======
                                                                ${book.thumbnailUrl && !book.hasPassword
                                                                    ? `<img src="${escapeHtml(book.thumbnailUrl)}" alt="" loading="lazy" class="lib-thumbnail position-absolute top-0 start-0 w-100 h-100" style="object-fit: cover; z-index: 0;">`
>>>>>>> f9bbc907ec58448f57205c0c041dbb4dd52941ff
                                                                    : ''}
                                                                <div class="book-spine-effect position-absolute top-0 start-0 w-100 h-100" style="z-index: 1; pointer-events: none;"></div>
                                                                <span class="pdf-fallback-title position-relative" style="z-index: 2;">PDF</span>
                                                            </div>
                                                            <div>
                                                                <a href="${escapeHtml(book.openUrl)}" class="fw-bold text-dark text-decoration-none d-block">
                                                                    ${escapeHtml(book.title)}
                                                                </a>
                                                                <small class="text-muted">${escapeHtml(book.description)}</small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="py-3">
                                                        <span class="badge bg-light text-dark border">
                                                            <i class="bi bi-folder2 text-primary me-1"></i>${escapeHtml(folderName)}
                                                        </span>
                                                    </td>
                                                    <td class="py-3 text-end fw-medium">${book.pages} hal</td>
                                                    <td class="py-3 text-end text-muted small">${escapeHtml(book.size)}</td>
                                                    <td class="py-3 text-muted small">${escapeHtml(book.uploadedAt)}</td>
                                                    <td class="pe-4 py-3 text-end">
                                                        <div class="d-inline-flex align-items-center gap-2">
                                                            <a href="${escapeHtml(book.openUrl)}" class="btn btn-primary btn-sm rounded-3 fw-semibold">
                                                                <i class="bi bi-book me-1"></i> Open Book
                                                            </a>
                                                            ${book.deleteUrl
                                                                ? `<button type="button" data-delete-url="${escapeHtml(book.deleteUrl)}" data-book-title="${escapeHtml(book.title)}" class="btn btn-outline-danger btn-sm rounded-3 btn-delete-book">
                                                               <i class="bi bi-trash"></i>
                                                           </button>`
                                                                : ''}
                                                        </div>
                                                    </td>
                                                </tr>
                                            `;
                                }).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
                }

                container.querySelectorAll('.btn-delete-book').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const title = btn.dataset.bookTitle;
                        if (confirm(
                                `Hapus buku "${title}" beserta seluruh halaman dan assignment terkait?`
                            )) {
                            const form = document.getElementById('deleteBookForm');
                            form.action = btn.dataset.deleteUrl;
                            form.submit();
                        }
                    });
                });

                renderThumbnails();
            }

            function selectFolder(folderId) {
                activeFolderId = folderId;
                renderFolders();
                renderBooks();
            }

            renderFolders();
            renderBooks();

            const searchInput = document.getElementById('searchBookInput');
            const clearSearchBtn = document.getElementById('clearSearchBtn');
            searchInput?.addEventListener('input', (e) => {
                searchKeyword = e.target.value.trim();
                if (searchKeyword.length > 0) {
                    clearSearchBtn.classList.remove('d-none');
                } else {
                    clearSearchBtn.classList.add('d-none');
                }
                renderBooks();
            });

            clearSearchBtn?.addEventListener('click', () => {
                searchKeyword = '';
                searchInput.value = '';
                clearSearchBtn.classList.add('d-none');
                renderBooks();
            });

            document.getElementById('folderSelectFilter')?.addEventListener('change', (e) => {
                selectFolder(e.target.value);
            });

            document.getElementById('sortSelect')?.addEventListener('change', (e) => {
                sortBy = e.target.value;
                renderBooks();
            });

            const gridViewBtn = document.getElementById('gridViewBtn');
            const listViewBtn = document.getElementById('listViewBtn');
            gridViewBtn?.addEventListener('click', () => {
                viewMode = 'grid';
                gridViewBtn.classList.add('active');
                listViewBtn.classList.remove('active');
                renderBooks();
            });
            listViewBtn?.addEventListener('click', () => {
                viewMode = 'list';
                listViewBtn.classList.add('active');
                gridViewBtn.classList.remove('active');
                renderBooks();
            });

            // Upload PDF dengan progress asli dari browser.
            const form = document.getElementById('uploadForm');
            const modal = document.getElementById('uploadBookModal');
            const dropzone = document.getElementById('pdfDropzone');
            const pdfInput = document.getElementById('pdfFileInput');
            const pdfLabel = document.getElementById('pdfFileNameLabel');
            const titleInput = document.getElementById('bookTitleInput');
            const uploadButton = document.getElementById('uploadButton');
            const cancelButton = document.getElementById('cancelButton');
            const closeButton = document.getElementById('closeUploadButton');
            const progress = document.getElementById('uploadProgressContainer');
            const bar = document.getElementById('uploadProgressBar');
            const percent = document.getElementById('uploadPercent');
            const bytes = document.getElementById('uploadBytes');
            const status = document.getElementById('uploadStatus');
            const hint = document.getElementById('uploadHint');
            const errorBox = document.getElementById('uploadError');
            const initialButton = uploadButton.innerHTML;
            let xhr = null;
            let saving = false;

            const formatMB = n => (n / 1048576).toFixed(2) + ' MB';

            function showUploadError(message) {
                errorBox.textContent = message;
                errorBox.classList.remove('d-none');
            }

            function clearUploadError() {
                errorBox.textContent = '';
                errorBox.classList.add('d-none');
            }

            function setProgress(value) {
                const n = Math.max(0, Math.min(100, value));
                bar.style.width = n + '%';
                percent.textContent = n + '%';
                bar.parentElement.setAttribute('aria-valuenow', String(n));
            }

            function setBusy(busy) {
                uploadButton.disabled = busy;
                closeButton.disabled = busy;
                cancelButton.classList.toggle('d-none', !busy);
                cancelButton.disabled = false;
                modal.querySelectorAll('.btn-close').forEach(el => el.disabled = busy);
                form.querySelectorAll('input, select, textarea').forEach(el => el.disabled = busy);
                dropzone.setAttribute('aria-disabled', String(busy));
                uploadButton.innerHTML = busy ?
                    '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span> Mengupload...' :
                    initialButton;
            }

            function finishError(message) {
                xhr = null;
                saving = false;
                setBusy(false);
                bar.classList.remove('progress-bar-animated', 'progress-bar-striped');
                bar.classList.add('bg-danger');
                status.textContent = 'Upload belum berhasil';
                hint.textContent = 'Periksa pesan di atas. File dapat dipilih ulang atau dicoba kembali.';
                showUploadError(message);
            }

            function checkFile(file) {
                if (!file) return 'Pilih file PDF terlebih dahulu.';
                if (!/\.pdf$/i.test(file.name)) return 'File harus berformat PDF (.pdf).';
                if (!file.size) return 'File PDF kosong.';
                return null;
            }

            function updateSelectedFile() {
                if (xhr) return;
                clearUploadError();
                progress.classList.add('d-none');
                const file = pdfInput.files[0];
                const error = checkFile(file);
                if (error) {
                    pdfInput.value = '';
                    pdfLabel.textContent = 'Klik untuk memilih file PDF atau seret ke area ini';
                    if (file) showUploadError(error);
                    return;
                }
                pdfLabel.textContent = `${file.name} (${formatMB(file.size)})`;
                if (!titleInput.value.trim()) {
                    titleInput.value = file.name.replace(/\.pdf$/i, '').replace(/[-_]/g, ' ');
                }
            }

            dropzone.addEventListener('click', event => {
                if (!xhr && event.target !== pdfInput) pdfInput.click();
            });
            dropzone.addEventListener('keydown', event => {
                if (!xhr && event.target === dropzone && ['Enter', ' '].includes(event.key)) {
                    event.preventDefault();
                    pdfInput.click();
                }
            });
            pdfInput.addEventListener('change', updateSelectedFile);
            pdfInput.addEventListener('invalid', () => showUploadError('Pilih file PDF terlebih dahulu.'));

            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropzone.addEventListener(eventName, event => {
                    event.preventDefault();
                    if (xhr) return;
                    dropzone.classList.toggle('dragover', ['dragenter', 'dragover'].includes(
                        eventName));
                    if (eventName === 'drop') {
                        const files = event.dataTransfer?.files;
                        if (!files?.length) return;
                        if (files.length !== 1) {
                            showUploadError('Pilih satu PDF untuk setiap upload.');
                            return;
                        }
                        pdfInput.files = files;
                        updateSelectedFile();
                    }
                });
            });

            modal.addEventListener('hide.bs.modal', event => {
                if (xhr) event.preventDefault();
            });
            window.addEventListener('beforeunload', event => {
                if (xhr) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
            cancelButton.addEventListener('click', () => {
                if (xhr && !saving) xhr.abort();
            });

            form.addEventListener('submit', event => {
                event.preventDefault();
                if (xhr) return;
                clearUploadError();
                const file = pdfInput.files[0];
                const error = checkFile(file);
                if (error) {
                    showUploadError(error);
                    return;
                }
                if (!titleInput.value.trim()) {
                    showUploadError('Judul buku wajib diisi.');
                    return;
                }

                // FormData harus dibuat sebelum input dinonaktifkan.
                const data = new FormData(form);
                const request = new XMLHttpRequest();
                xhr = request;
                saving = false;
                progress.classList.remove('d-none');
                bar.classList.remove('bg-danger', 'bg-success');
                bar.classList.add('progress-bar-striped', 'progress-bar-animated');
                setProgress(0);
                bytes.textContent = `0 MB / ${formatMB(file.size)} (ukuran PDF)`;
                status.textContent = 'Mengupload PDF...';
                hint.textContent = 'Jangan tutup halaman selama proses upload.';
                setBusy(true);

                request.upload.addEventListener('progress', e => {
                    if (!e.lengthComputable) {
                        percent.textContent = '...';
                        bytes.textContent = `${formatMB(e.loaded)} dikirim`;
                        return;
                    }
                    setProgress(Math.min(99, Math.floor(e.loaded / e.total * 100)));
                    bytes.textContent = `${formatMB(e.loaded)} / ${formatMB(e.total)} (request)`;
                });
                request.upload.addEventListener('load', () => {
                    saving = true;
                    setProgress(100);
                    status.textContent = 'Menyimpan buku ke server...';
                    hint.textContent = 'Transfer selesai. Menunggu konfirmasi server.';
                    cancelButton.disabled = true;
                    uploadButton.innerHTML =
                        '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span> Menyimpan...';
                });

                request.addEventListener('load', () => {
                    let result = null;
                    try {
                        result = JSON.parse(request.responseText);
                    } catch (_) {}
                    const http = request.status;
                    if (http === 422) {
                        const errors = Object.values(result?.errors ?? {}).flat().filter(v =>
                            typeof v === 'string');
                        finishError(errors.join('\n') || result?.message ||
                            'Validasi upload gagal. Periksa data dan ukuran PDF.');
                        return;
                    }
                    if (http === 413) {
                        finishError(
                            'PDF melebihi batas upload server (HTTP 413). Periksa konfigurasi PHP dan web server.'
                            );
                        return;
                    }
                    if (http === 419 || http === 401) {
                        finishError('Sesi login berakhir. Refresh halaman dan login kembali.');
                        return;
                    }
                    if (http === 403) {
                        finishError('Akun tidak memiliki izin upload buku (HTTP 403).');
                        return;
                    }
                    if (http < 200 || http >= 300 || result?.success === false) {
                        finishError(
                            `Upload belum berhasil (HTTP ${http}). ${http >= 500 ? 'Periksa storage/logs/laravel.log.' : 'Periksa respons server.'}`
                            );
                        return;
                    }
                    // Controller lama redirect ke Library. XHR mengikuti redirect secara otomatis.
                    // Jangan menganggap halaman login atau halaman error HTML sebagai upload sukses.
                    if (!result) {
                        const doc = new DOMParser().parseFromString(request.responseText,
                            'text/html');
                        const failure = doc.querySelector('.lib-wrapper .alert-danger');
                        if (failure) {
                            finishError(failure.textContent.trim());
                            return;
                        }
                        if (!doc.querySelector('.lib-wrapper') || !doc.querySelector(
                                '.lib-wrapper .alert-success')) {
                            finishError(
                                'Server tidak memberikan konfirmasi upload. Periksa Library sebelum mengulang agar buku tidak terduplikasi.'
                                );
                            return;
                        }
                    } else if (result.success !== true) {
                        finishError(
                            'Respons server belum mengonfirmasi keberhasilan. Periksa Library sebelum mengulang.'
                            );
                        return;
                    }
                    xhr = null;
                    saving = false;
                    setProgress(100);
                    bar.classList.remove('progress-bar-animated', 'progress-bar-striped');
                    bar.classList.add('bg-success');
                    status.textContent = 'Upload berhasil!';
                    hint.textContent = 'Memuat ulang Library...';
                    window.location.assign(@json($libraryUrl));
                });
                request.addEventListener('error', () => finishError(
                    'Koneksi terputus. Periksa Library sebelum mengulang upload.'));
                request.addEventListener('abort', () => finishError(
                    'Upload dibatalkan dari browser. Periksa Library sebelum mengulang.'));
                request.addEventListener('timeout', () => finishError(
                    'Server tidak merespons. Periksa Library dan log server.'));

                try {
                    request.open('POST', form.action, true);
                    request.setRequestHeader('Accept', 'application/json');
                    request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                    request.send(data);
                } catch (error) {
                    finishError('Tidak dapat mengirim upload. Periksa koneksi atau konfigurasi URL.');
                }
            });
        });
    </script>
@endsection
