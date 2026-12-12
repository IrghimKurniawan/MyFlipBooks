<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $book->title }} - Teaching Mode</title>

    {{-- BOOTSTRAP --}}

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    {{-- BOOTSTRAP ICONS --}}

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    {{-- TEACHER READER CSS --}}

    <link rel="stylesheet" href="{{ asset('css/teacher-reader.css') }}">

</head>

<body class="teaching-body">

    <div class="teacher-reader reader-wrapper">

        {{-- ==============================
             BOOK READER
        ============================== --}}

        <div id="bookReader" data-book-id="teacher_{{ auth()->id() }}_{{ $book->id }}"
            data-pdf-url="{{ route('learning.books.file', $book, false) }}"
            data-worker-url="{{ asset('vendor/pdfjs/pdf.worker.min.mjs') }}" data-needs-metadata="0"
            data-audio-hotspots="{{ $audioData->toJson() }}" data-video-hotspots="{{ $videoData->toJson() }}">


            {{-- ==============================
                 TOP TOOLBAR
            ============================== --}}

            <div class="tr-toolbar">

                {{-- BACK BUTTON --}}

                <a href="{{ route('learning.books.index', [], false) }}"
                    class="btn btn-outline-secondary btn-sm tr-back">

                    <i class="bi bi-arrow-left"></i>

                    Kembali

                </a>


                {{-- DRAWING TOOLS --}}

                <div class="tr-tool-group">

                    <button type="button" id="readTool" class="btn btn-primary btn-sm">

                        <i class="bi bi-book"></i>
                        Read

                    </button>

                    <button type="button" id="penTool" class="btn btn-outline-secondary btn-sm">

                        <i class="bi bi-pencil"></i>
                        Pen

                    </button>

                    <button type="button" id="highlightTool" class="btn btn-outline-secondary btn-sm"
                        title="Stabilo kuning transparan" aria-pressed="false">
                        <i class="bi bi-highlighter"></i> Stabilo
                    </button>

                    <button type="button" id="eraserTool" class="btn btn-outline-secondary btn-sm">

                        <i class="bi bi-eraser"></i>
                        Eraser

                    </button>

                </div>


                <div class="tr-tool-group">
                    <button type="button" id="teacherNotesTool" class="btn btn-outline-secondary btn-sm"
                        aria-controls="teacherNotesPanel" aria-expanded="false" disabled>
                        <i class="bi bi-sticky"></i> Notes
                    </button>
                </div>

                {{-- UNDO / REDO --}}

                <div class="tr-tool-group">

                    <button type="button" id="undoAnnotation" class="btn btn-outline-secondary btn-sm"
                        title="Undo (Ctrl + Z)" disabled>

                        <i class="bi bi-arrow-counterclockwise"></i>
                        Undo

                    </button>

                    <button type="button" id="redoAnnotation" class="btn btn-outline-secondary btn-sm"
                        title="Redo (Ctrl + Y)" disabled>

                        <i class="bi bi-arrow-clockwise"></i>
                        Redo

                    </button>

                </div>


                {{-- CLEAR GLOBAL ANNOTATION --}}

                <div class="tr-tool-group">

                    <button type="button" id="clearStageAnnotations" class="btn btn-outline-secondary btn-sm"
                        title="Hapus seluruh anotasi">

                        <i class="bi bi-trash3"></i>
                        Clear Canvas

                    </button>

                    {{-- Kompatibilitas JavaScript Studio lama --}}

                    <button type="button" id="clearAnnotations" hidden>
                    </button>

                </div>


                {{-- ANNOTATION COLOR --}}

                <div class="tr-setting">

                    <label for="annotationColor">
                        Warna:
                    </label>

                    <input type="color" id="annotationColor" value="#ff0000">

                </div>


                {{-- ANNOTATION SHAPE --}}

                <div class="tr-setting">

                    <label for="annotationShape">
                        Bentuk:
                    </label>

                    <select id="annotationShape" class="form-select form-select-sm">

                        <option value="freehand">
                            Freehand
                        </option>

                        <option value="line">
                            Garis
                        </option>

                        <option value="rectangle">
                            Kotak
                        </option>

                        <option value="ellipse">
                            Lingkaran / Oval
                        </option>

                        <option value="arrow">
                            Panah
                        </option>

                    </select>

                </div>


                {{-- BRUSH SIZE --}}

                <div class="tr-setting">

                    <label for="annotationSize">
                        Ketebalan:
                    </label>

                    <input type="range" id="annotationSize" class="form-range tr-brush-size" min="1"
                        max="30" value="4">

                    <span id="annotationSizeValue">
                        4
                    </span>

                </div>


                {{-- ANNOTATION STATUS --}}

                <span id="annotationStatus" class="tr-status">

                    Mode: Read

                </span>


                {{-- DOWNLOAD BOOK --}}

                @if ($book->allow_download)
                    <a href="{{ route('learning.books.download', $book, false) }}"
                        class="btn btn-outline-secondary btn-sm" title="Download Buku">

                        <i class="bi bi-download"></i>

                    </a>
                @endif


                {{-- FULLSCREEN --}}

                <button type="button" id="fullscreenBtn" class="btn btn-dark btn-sm">

                    <i class="bi bi-arrows-fullscreen"></i>

                    Fullscreen

                </button>

            </div>


            {{-- ==============================
                 BOOK WORKSPACE
            ============================== --}}

            <div class="tr-workspace">


                {{-- LEFT NAVIGATION --}}

                <button type="button" id="sidePrev" class="tr-side-arrow tr-side-prev"
                    aria-label="Halaman sebelumnya" disabled>

                    <i class="bi bi-chevron-left"></i>

                </button>


                {{-- BOOK VIEWPORT --}}

                <div class="tr-viewport" id="teacherViewport">

                    <div class="reader-stage" id="readerStage">


                        {{-- LOADING MESSAGE --}}

                        <div id="loadingMessage" class="tr-loading">

                            <div class="spinner-border text-primary" role="status">

                                <span class="visually-hidden">
                                    Loading...
                                </span>

                            </div>

                            <h6 class="mt-3">

                                Memuat buku pembelajaran...

                            </h6>

                            <small class="text-muted">

                                Harap tunggu proses rendering PDF.

                            </small>

                        </div>


                        {{-- ERROR MESSAGE --}}

                        <div id="errorMessage" class="alert alert-danger d-none">

                        </div>


                        {{-- FLIPBOOK CONTAINER --}}

                        <div id="bookContainer" style="display: none;">

                        </div>


                        {{-- ==============================
                             GLOBAL ANNOTATION CANVAS

                             Satu canvas untuk seluruh
                             area buku dan background.
                        ============================== --}}

                        <canvas id="stageAnnotationCanvas" class="stage-annotation-canvas global-annotation-canvas"
                            aria-label="Area anotasi pengajar">

                        </canvas>


                    </div>

                </div>


                {{-- RIGHT NAVIGATION --}}

                <button type="button" id="sideNext" class="tr-side-arrow tr-side-next"
                    aria-label="Halaman berikutnya" disabled>

                    <i class="bi bi-chevron-right"></i>

                </button>

            </div>


            {{-- ==============================
                 FLOATING BOTTOM NAVIGATION
            ============================== --}}

            <div class="tr-navigation">


                {{-- PAGE CONTROLS --}}

                <div class="tr-page-controls">

                    <button type="button" id="prevPage" class="btn btn-outline-secondary btn-sm"
                        title="Halaman sebelumnya" disabled>

                        <i class="bi bi-chevron-left"></i>

                        Previous

                    </button>


                    <div class="tr-page-info">

                        <strong id="pageCounter">

                            0 / 0

                        </strong>

                        <small id="totalPages">

                            0 halaman

                        </small>

                    </div>


                    <button type="button" id="nextPage" class="btn btn-outline-secondary btn-sm"
                        title="Halaman berikutnya" disabled>

                        Next

                        <i class="bi bi-chevron-right"></i>

                    </button>

                </div>


                {{-- ZOOM CONTROLS --}}

                <div class="tr-zoom-controls">

                    <button type="button" id="zoomOut" class="btn btn-outline-secondary btn-sm" title="Zoom Out"
                        disabled>

                        <i class="bi bi-dash-lg"></i>

                    </button>


                    <span id="zoomValue">

                        100%

                    </span>


                    <button type="button" id="zoomIn" class="btn btn-outline-secondary btn-sm" title="Zoom In"
                        disabled>

                        <i class="bi bi-plus-lg"></i>

                    </button>


                    <button type="button" id="zoomReset" class="btn btn-outline-secondary btn-sm"
                        title="Fit to Screen" disabled>

                        <i class="bi bi-aspect-ratio me-1"></i>

                        Fit

                    </button>

                </div>

            </div>


            {{-- NOTES: per halaman, khusus pengajar --}}
            <section id="teacherNotesPanel" class="tr-notes-panel" aria-labelledby="teacherNotesTitle" hidden>
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h6 id="teacherNotesTitle" class="mb-0 fw-bold">
                        <i class="bi bi-sticky me-1"></i> Catatan Pengajar
                    </h6>
                    <button type="button" id="teacherNotesClose" class="btn-close"
                        aria-label="Tutup catatan"></button>
                </div>
                <label for="teacherNotesPage" class="form-label small mb-1">Halaman</label>
                <select id="teacherNotesPage" class="form-select form-select-sm mb-2"></select>
                <label for="teacherNotesText" class="visually-hidden">Isi catatan</label>
                <textarea id="teacherNotesText" class="form-control form-control-sm" rows="5" maxlength="4000"
                    placeholder="Tulis catatan kecil di sini..."></textarea>
                <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                    <small id="teacherNotesStatus" role="status" class="text-muted">Tersimpan di browser
                        ini.</small>
                    <button type="button" id="teacherNotesSave" class="btn btn-dark btn-sm">Simpan</button>
                </div>
            </section>

            {{-- ==============================
                 AUDIO PLAYER
            ============================== --}}

            <div id="audioPlayerBar" class="tr-audio-player" hidden>

                <div class="d-flex align-items-center justify-content-between mb-2">

                    <div>

                        <i class="bi bi-music-note-beamed me-1"></i>

                        <strong id="audioPlayingTitle">

                            Audio Buku

                        </strong>

                    </div>

                    <button type="button" id="closeAudioPlayer" class="btn-close" aria-label="Tutup audio">

                    </button>

                </div>


                <audio id="bookAudioPlayer" controls preload="none" class="w-100">

                </audio>


                <div id="audioHotspotStatus" class="small mt-2">

                </div>

            </div>


            {{-- ==============================
                 VIDEO PLAYER MODAL
            ============================== --}}

            <div class="modal fade" id="videoPlayerModal" tabindex="-1" aria-labelledby="videoPlayerTitle"
                aria-hidden="true">

                <div class="modal-dialog modal-xl modal-dialog-centered">

                    <div class="modal-content">

                        <div class="modal-header">

                            <h5 class="modal-title" id="videoPlayerTitle">

                                Video Buku

                            </h5>

                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Tutup video">

                            </button>

                        </div>


                        <div id="videoPlayerContent" class="modal-body tr-video-player">

                        </div>

                    </div>

                </div>

            </div>


            <div id="videoHotspotStatus" class="small">

            </div>

        </div>

    </div>


    {{-- ==============================
         BOOTSTRAP JAVASCRIPT
    ============================== --}}

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    {{-- FLIPBOOK JAVASCRIPT --}}

    @vite('resources/js/flipbook.js')

</body>

</html>
