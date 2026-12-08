@extends('layouts.lms')

@section('title', 'Teaching Mode')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/teacher-reader.css') }}">
@endpush

@section('content')

    <div class="teacher-reader reader-wrapper">

        {{-- ============================
             HEADER
        ============================ --}}

        <div class="tr-header">

            <div>

                <div class="tr-mode-label">
                    <i class="bi bi-person-video3"></i>
                    Teaching Mode
                </div>

                <h3>{{ $book->title }}</h3>

                <p>
                    Gunakan tools untuk menjelaskan materi pembelajaran.
                </p>

            </div>

            <div class="d-flex gap-2 flex-wrap">

                <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-outline-secondary">

                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali

                </a>

                @if ($book->allow_download)
                    <a href="{{ route('learning.books.download', $book, false) }}" class="btn btn-outline-primary">

                        <i class="bi bi-download me-1"></i>
                        Download

                    </a>
                @endif

            </div>

        </div>


        {{-- ============================
             BOOK READER
        ============================ --}}

        <div id="bookReader" data-book-id="teacher_{{ auth()->id() }}_{{ $book->id }}"
            data-pdf-url="{{ route('learning.books.file', $book, false) }}"
            data-worker-url="{{ asset('vendor/pdfjs/pdf.worker.min.mjs') }}" data-needs-metadata="0"
            data-audio-hotspots="{{ $audioData->toJson() }}" data-video-hotspots="{{ $videoData->toJson() }}">


            {{-- ============================
                 ANNOTATION TOOLBAR
            ============================ --}}

            <div class="tr-toolbar">

                <div class="tr-tool-group">

                    {{-- READ MODE --}}

                    <button type="button" id="readTool" class="btn btn-primary btn-sm">

                        <i class="bi bi-book"></i>
                        Read

                    </button>


                    {{-- PEN --}}

                    <button type="button" id="penTool" class="btn btn-outline-secondary btn-sm">

                        <i class="bi bi-pencil"></i>
                        Pen

                    </button>


                    {{-- ERASER --}}

                    <button type="button" id="eraserTool" class="btn btn-outline-secondary btn-sm">

                        <i class="bi bi-eraser"></i>
                        Eraser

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


                {{-- CLEAR ANNOTATION --}}

                <div class="tr-tool-group">

                    <button type="button" id="clearAnnotations" class="btn btn-outline-danger btn-sm">

                        <i class="bi bi-trash3"></i>
                        Clear Page

                    </button>

                    <button type="button" id="clearStageAnnotations" class="btn btn-outline-danger btn-sm">

                        <i class="bi bi-trash3"></i>
                        Clear Area

                    </button>

                </div>


                {{-- FULLSCREEN --}}

                <button type="button" id="fullscreenBtn" class="btn btn-dark btn-sm">

                    <i class="bi bi-arrows-fullscreen"></i>
                    Fullscreen

                </button>

            </div>


            {{-- ============================
                 DRAWING SETTINGS
            ============================ --}}

            <div class="tr-settings">

                {{-- COLOR --}}

                <div class="tr-setting">

                    <label for="annotationColor">
                        <i class="bi bi-palette"></i>
                        Warna
                    </label>

                    <input type="color" id="annotationColor" class="form-control form-control-color" value="#ff0000">

                </div>


                {{-- DRAWING SHAPE --}}

                <div class="tr-setting">

                    <label for="annotationShape">
                        Bentuk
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
                        Ketebalan
                    </label>

                    <input type="range" id="annotationSize" class="form-range tr-brush-size" min="1" max="30"
                        value="4">

                    <span id="annotationSizeValue">
                        4
                    </span>

                </div>


                {{-- STATUS --}}

                <div class="tr-status" id="annotationStatus">

                    Mode: Read

                </div>

            </div>


            {{-- ============================
                 FLIPBOOK STAGE
            ============================ --}}

            <div class="reader-stage">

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


                {{-- DRAWING AREA OUTSIDE BOOK --}}

                <canvas id="stageAnnotationCanvas" class="stage-annotation-canvas">

                </canvas>

            </div>


            {{-- ============================
                 PAGE NAVIGATION
            ============================ --}}

            <div class="tr-navigation">

                <button type="button" id="prevPage" class="btn btn-outline-secondary" disabled>

                    <i class="bi bi-chevron-left"></i>
                    Previous

                </button>

                <div class="text-center">

                    <div id="pageCounter" class="fw-bold">

                        0 / 0

                    </div>

                    <small id="totalPages" class="text-muted">

                        0 halaman

                    </small>

                </div>

                <button type="button" id="nextPage" class="btn btn-outline-secondary" disabled>

                    Next
                    <i class="bi bi-chevron-right"></i>

                </button>

            </div>


            {{-- ============================
                 AUDIO PLAYER
            ============================ --}}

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


            {{-- ============================
                 VIDEO PLAYER MODAL
            ============================ --}}

            <div class="modal fade" id="videoPlayerModal" tabindex="-1" aria-labelledby="videoPlayerTitle"
                aria-hidden="true">

                <div class="modal-dialog modal-xl modal-dialog-centered">

                    <div class="modal-content">

                        <div class="modal-header">

                            <h5 class="modal-title" id="videoPlayerTitle">

                                Video Buku

                            </h5>

                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">

                            </button>

                        </div>

                        <div id="videoPlayerContent" class="modal-body tr-video-player">

                        </div>

                    </div>

                </div>

            </div>

            <div id="videoHotspotStatus" class="small mt-2">
            </div>

        </div>

        <div class="tr-information">

            <i class="bi bi-info-circle"></i>

            Anotasi digunakan untuk kegiatan mengajar
            dan tidak mengubah buku master.

        </div>

    </div>

@endsection

@push('scripts')
    @vite('resources/js/flipbook.js')
@endpush
