<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="referrer" content="no-referrer">

    <meta name="robots" content="noindex, nofollow">

    <title>{{ $book->title }} - MyFlipbook</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    @vite('resources/js/shared-reader.js')

    <link rel="stylesheet" href="{{ asset('css/shared-reader.css') }}">

</head>

<body class="shared-reader-body">

    <div class="shared-reader-app">

        {{-- ==========================
            HEADER
        ========================== --}}

        <header class="shared-header">

            <div class="shared-brand">

                <i class="bi bi-book-half"></i>

                <span>MyFlipbook</span>

            </div>

            <div class="shared-book-title">

                {{ $book->title }}

            </div>

            <div class="shared-header-actions">

                @if ($book->allow_download)
                    <a href="{{ route('share.download', $token) }}" class="btn btn-outline-primary btn-sm"
                        title="Download PDF">

                        <i class="bi bi-download"></i>

                        <span class="d-none d-sm-inline">
                            Download
                        </span>

                    </a>
                @endif

                <button type="button" id="sharedFullscreen" class="btn btn-light btn-sm" title="Fullscreen"
                    aria-label="Fullscreen">

                    <i class="bi bi-arrows-fullscreen"></i>

                </button>

            </div>

        </header>


        {{-- ==========================
            FLIPBOOK STAGE
        ========================== --}}
        {{-- ==========================
    ANNOTATION TOOLBAR
========================== --}}

        <div class="shared-annotation-toolbar">

            <div class="annotation-group">

                <button type="button" id="sharedReadTool" class="btn btn-primary btn-sm" aria-pressed="true"
                    title="Read Mode">

                    <i class="bi bi-book me-1"></i>
                    Read

                </button>

                <button type="button" id="sharedPenTool" class="btn btn-outline-secondary btn-sm" aria-pressed="false"
                    title="Pen Mode" disabled>

                    <i class="bi bi-pencil-fill me-1"></i>
                    Pen

                </button>

            </div>

            <div class="annotation-separator"></div>


            {{-- PEN COLOR --}}

            <div class="annotation-group">

                <label for="sharedAnnotationColor" class="annotation-label">

                    Color

                </label>

                <input type="color" id="sharedAnnotationColor" class="shared-color-picker" value="#ef4444"
                    title="Pen Color">

            </div>


            {{-- PEN SIZE --}}

            <div class="annotation-group">

                <label for="sharedAnnotationSize" class="annotation-label">

                    Size

                </label>

                <input type="range" id="sharedAnnotationSize" class="shared-pen-size" min="1" max="15"
                    value="3">

                <span id="sharedAnnotationSizeValue" class="annotation-size-value">

                    3

                </span>

            </div>

            <div class="annotation-separator"></div>


            {{-- UNDO REDO --}}

            <div class="annotation-group">

                <button type="button" id="sharedUndoAnnotation" class="btn btn-outline-secondary btn-sm" title="Undo"
                    aria-label="Undo annotation" disabled>

                    <i class="bi bi-arrow-counterclockwise"></i>

                </button>

                <button type="button" id="sharedRedoAnnotation" class="btn btn-outline-secondary btn-sm" title="Redo"
                    aria-label="Redo annotation" disabled>

                    <i class="bi bi-arrow-clockwise"></i>

                </button>

            </div>


            {{-- CLEAR ANNOTATION --}}

            <button type="button" id="sharedClearAnnotations" class="btn btn-outline-danger btn-sm"
                title="Clear Annotations" disabled>

                <i class="bi bi-trash me-1"></i>

                Clear

            </button>


            {{-- ANNOTATION STATUS --}}

            <div id="sharedAnnotationStatus" class="shared-annotation-status" aria-live="polite">

                <i class="bi bi-circle-fill"></i>

                <span>Read Mode</span>

            </div>

        </div>


        <main class="reader-stage shared-stage">

            <div id="loadingMessage" class="shared-loading" role="status">

                <div class="spinner-border text-primary"></div>

                <h6 class="mt-3">

                    Preparing your flipbook...

                </h6>

                <p id="loadingProgress" class="small text-muted">

                    Loading PDF

                </p>

            </div>

            <div id="errorMessage" class="alert alert-danger d-none">
            </div>

            <div id="bookReader" data-book-id="{{ $book->id }}" data-pdf-url="{{ route('share.file', $token) }}"
                data-audio-hotspots="{{ $audioData->toJson() }}" data-video-hotspots="{{ $videoData->toJson() }}"
                hidden>

                <div id="bookContainer"></div>

            </div>

        </main>


        {{-- ==========================
            AUDIO PLAYER
        ========================== --}}

        <div id="audioPlayerBar" class="audio-player-bar" hidden>

            <div class="audio-player-label">

                <i class="bi bi-headphones"></i>

                <span id="audioPlayingTitle">
                    Audio Player
                </span>

            </div>

            <audio id="bookAudioPlayer" controls preload="none" controlsList="nodownload">
            </audio>

            <button type="button" id="closeAudioPlayer" class="btn btn-light btn-sm"
                aria-label="Close audio player">

                <i class="bi bi-x-lg"></i>

            </button>

        </div>


        {{-- ==========================
            NAVIGATION TOOLBAR
        ========================== --}}

        <footer class="shared-toolbar">

            <div class="shared-navigation">

                <button type="button" id="firstPage" class="btn btn-light" title="First Page"
                    aria-label="First Page" disabled>

                    <i class="bi bi-chevron-bar-left"></i>

                </button>

                <button type="button" id="prevPage" class="btn btn-light" title="Previous Page"
                    aria-label="Previous Page" disabled>

                    <i class="bi bi-chevron-left"></i>

                </button>

                <div id="pageCounter" class="shared-page-counter" aria-live="polite">

                    0 / 0

                </div>

                <button type="button" id="nextPage" class="btn btn-light" title="Next Page"
                    aria-label="Next Page" disabled>

                    <i class="bi bi-chevron-right"></i>

                </button>

                <button type="button" id="lastPage" class="btn btn-light" title="Last Page"
                    aria-label="Last Page" disabled>

                    <i class="bi bi-chevron-bar-right"></i>

                </button>

            </div>

            <div class="shared-page-jump">

                <input type="number" id="jumpPageInput" class="form-control form-control-sm" min="1"
                    value="1" aria-label="Page number" disabled>

                <button type="button" id="jumpPageButton" class="btn btn-primary btn-sm" disabled>

                    Go

                </button>

            </div>

        </footer>

        <div class="shared-bottom-label">

            Powered by MyFlipbook

        </div>

    </div>


    {{-- ==========================
        EXISTING LOCAL VIDEO MODAL
    ========================== --}}

    @include('books.partials.video-player')

</body>

</html>
