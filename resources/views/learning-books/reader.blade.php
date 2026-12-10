<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $book->title }} - Reading Mode</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="{{ asset('css/student-reader.css') }}">

</head>

<body class="student-reader-body">

    <div class="sr-reader" id="assignedBookReader" data-pdf-url="{{ route('learning.books.file', $book, false) }}"
        data-worker-url="{{ asset('vendor/pdfjs/pdf.worker.min.mjs') }}">


        {{-- ============================
             TOP TOOLBAR
        ============================ --}}

        <header class="sr-toolbar">

            <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-outline-secondary btn-sm">

                <i class="bi bi-arrow-left me-1"></i>

                Kembali

            </a>


            {{-- BOOK TITLE --}}

            <div class="sr-book-title">

                <h6>{{ $book->title }}</h6>

                <small>

                    <i class="bi bi-book me-1"></i>

                    Reading Mode

                </small>

            </div>


            {{-- MEDIA BOOK --}}

            @if ($book->audioHotspots->isNotEmpty() || $book->videoHotspots->isNotEmpty())

                <details class="sr-media-menu" id="abMediaMenu">

                    <summary class="btn btn-outline-secondary btn-sm">

                        <i class="bi bi-headphones me-1"></i>

                        Media Buku

                    </summary>

                    <div class="sr-media-panel">

                        <h6>Media Buku</h6>

                        <p class="small text-muted">

                            Audio dan video pada halaman aktif.

                        </p>


                        {{-- AUDIO --}}

                        @foreach ($book->audioHotspots as $audio)
                            <div class="sr-media" data-media-page="{{ $audio->page_number }}" hidden>

                                <p>

                                    <i class="bi bi-music-note-beamed"></i>

                                    {{ $audio->title ?? 'Audio' }}

                                </p>

                                <small class="text-muted">

                                    Halaman {{ $audio->page_number }}

                                </small>

                                <audio controls preload="none" @if ($audio->loop) loop @endif
                                    src="{{ route(
                                        'learning.books.audio',
                                        [
                                            'book' => $book->id,
                                            'hotspot' => $audio->id,
                                        ],
                                        false,
                                    ) }}">

                                </audio>

                            </div>
                        @endforeach


                        {{-- VIDEO --}}

                        @foreach ($book->videoHotspots as $video)
                            @if ($video->video_path)
                                <div class="sr-media" data-media-page="{{ $video->page_number }}" hidden>

                                    <p>

                                        <i class="bi bi-camera-video"></i>

                                        {{ $video->title ?? 'Video' }}

                                    </p>

                                    <small class="text-muted">

                                        Halaman {{ $video->page_number }}

                                    </small>

                                    <video controls playsinline preload="none"
                                        src="{{ route(
                                            'learning.books.video',
                                            [
                                                'book' => $book->id,
                                                'hotspot' => $video->id,
                                            ],
                                            false,
                                        ) }}">

                                    </video>

                                </div>
                            @endif
                        @endforeach


                        <p id="abNoMedia" class="small text-muted mb-0">

                            Tidak ada media pada halaman ini.

                        </p>

                    </div>

                </details>

            @endif


            {{-- DOWNLOAD --}}

            @if ($book->allow_download)
                <a href="{{ route('learning.books.download', $book, false) }}" class="btn btn-outline-secondary btn-sm"
                    title="Download Buku">

                    <i class="bi bi-download"></i>

                </a>
            @endif


            {{-- FULLSCREEN --}}

            <button type="button" id="abFullscreen" class="btn sr-primary-btn btn-sm">

                <i class="bi bi-arrows-fullscreen me-1"></i>

                Fullscreen

            </button>

        </header>


        {{-- ============================
             READER WORKSPACE
        ============================ --}}

        <main class="sr-workspace">


            {{-- SIDE PREVIOUS --}}

            <button type="button" id="abSidePrev" class="sr-side-arrow sr-side-prev" aria-label="Halaman sebelumnya"
                disabled>

                <i class="bi bi-chevron-left"></i>

            </button>


            {{-- BOOK VIEWPORT --}}

            <div id="abStage" class="sr-viewport">

                <div id="abSurface" class="sr-stage">


                    {{-- LOADING --}}

                    <div id="abStatus" class="sr-loading" role="status">

                        <div class="spinner-border text-primary" aria-hidden="true">

                        </div>

                        <h6 class="mt-3 mb-1">

                            Memuat buku...

                        </h6>

                        <small class="text-muted">

                            Menyiapkan halaman pembelajaran.

                        </small>

                    </div>


                    {{-- FLIPBOOK --}}

                    <div id="abFlipbook" hidden></div>

                </div>

            </div>


            {{-- SIDE NEXT --}}

            <button type="button" id="abSideNext" class="sr-side-arrow sr-side-next" aria-label="Halaman berikutnya"
                disabled>

                <i class="bi bi-chevron-right"></i>

            </button>

        </main>


        {{-- ============================
             BOTTOM NAVIGATION
        ============================ --}}

        <footer class="sr-bottom">

            <div class="sr-navigation">


                {{-- PAGE NAVIGATION --}}

                <div class="sr-page-controls">

                    <button type="button" id="abPrev" class="btn btn-outline-secondary btn-sm" disabled>

                        <i class="bi bi-chevron-left"></i>

                        Previous

                    </button>


                    <div class="sr-page-info">

                        <strong id="abCounter" aria-live="polite">

                            0 / 0

                        </strong>

                        <small id="abTotalPages">

                            0 halaman

                        </small>

                    </div>


                    <button type="button" id="abNext" class="btn btn-outline-secondary btn-sm" disabled>

                        Next

                        <i class="bi bi-chevron-right"></i>

                    </button>

                </div>


                {{-- ZOOM CONTROLS --}}

                <div class="sr-zoom-controls">

                    <span id="abZoomValue">

                        100%

                    </span>


                    {{-- ZOOM IN --}}

                    <button type="button" id="abZoomIn" class="btn btn-outline-secondary btn-sm" title="Zoom In"
                        aria-label="Zoom In" disabled>

                        <i class="bi bi-zoom-in"></i>

                    </button>


                    {{-- FIT --}}

                    <button type="button" id="abFit" class="btn btn-outline-secondary btn-sm" title="Fit to Screen"
                        disabled>

                        <i class="bi bi-aspect-ratio me-1"></i>

                        Fit

                    </button>

                </div>

            </div>

        </footer>

    </div>


    @vite('resources/js/assigned-book-reader.js')

</body>

</html>
