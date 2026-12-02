{{-- @extends('layouts.main')

@section('title', $book->title . ' - MyFlipbook Reader')

@section('content') --}}

<div class="reader-wrapper">

    {{-- READER TOOLBAR --}}
    <div class="reader-toolbar">

        <a href="{{ route('books.index') }}" class="btn btn-light">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>

        <div class="reader-title">
            {{ $book->title }}
        </div>

        <div class="reader-actions">

            <button type="button" id="prevPage" class="btn btn-light" disabled>
                <i class="bi bi-chevron-left"></i>
            </button>

            <span id="pageCounter">Memuat...</span>

            <button type="button" id="nextPage" class="btn btn-light" disabled>
                <i class="bi bi-chevron-right"></i>
            </button>

            <button type="button" id="fullscreenBtn" class="btn btn-light">
                <i class="bi bi-fullscreen"></i>
            </button>


            {{-- ANNOTATION TOOLBAR --}}
            <div class="annotation-toolbar d-flex flex-wrap gap-2 align-items-center">
                {{-- UNDO --}}
                <button type="button" id="undoAnnotation" class="btn btn-outline-secondary btn-sm"
                    title="Undo (Ctrl + Z)" disabled>

                    <i class="bi bi-arrow-counterclockwise"></i>
                    Undo

                </button>

                {{-- REDO --}}
                <button type="button" id="redoAnnotation" class="btn btn-outline-secondary btn-sm"
                    title="Redo (Ctrl + Y)" disabled>

                    <i class="bi bi-arrow-clockwise"></i>
                    Redo

                </button>

                {{-- PILIHAN WARNA --}}
                <div class="annotation-control">

                    <label for="annotationColor">
                        Warna
                    </label>

                    <input type="color" id="annotationColor" class="form-control form-control-color" value="#000000"
                        title="Pilih warna tinta">

                </div>

                {{-- PILIHAN BENTUK --}}
                <div class="annotation-control">

                    <label for="annotationShape">
                        Bentuk
                    </label>

                    <select id="annotationShape" class="form-select form-select-sm">

                        <option value="freehand">Freehand</option>
                        <option value="line">Garis</option>
                        <option value="rectangle">Kotak</option>
                        <option value="ellipse">Lingkaran</option>
                        <option value="arrow">Panah</option>

                    </select>

                </div>

                {{-- UKURAN PEN --}}
                <div class="annotation-control">

                    <label for="annotationSize">
                        Size: <span id="annotationSizeValue">3</span> px
                    </label>

                    <input type="range" id="annotationSize" class="form-range" min="1" max="40"
                        value="3">

                </div>


                <button type="button" id="readTool" class="btn btn-primary btn-sm">
                    <i class="bi bi-hand-index"></i> Read
                </button>

                <button type="button" id="penTool" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-pencil"></i> Pen
                </button>

                <button type="button" id="eraserTool" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-eraser"></i> Eraser
                </button>

                <button type="button" id="clearAnnotations" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash"></i> Clear Page
                </button>

                {{-- CLEAR AREA --}}
                <button type="button" id="clearStageAnnotations" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash"></i> Clear Area
                </button>

                <span id="annotationStatus" class="text-muted small">
                    Mode: Read
                </span>

            </div>

        </div>

    </div>

    {{-- READER STAGE --}}
    <div class="reader-stage">

        {{-- CANVAS ANOTASI LUAR BUKU --}}
        <canvas id="stageAnnotationCanvas"></canvas>

        {{-- LOADING --}}
        <div id="loadingMessage">

            <div class="spinner-border text-primary"></div>

            <p class="mt-3">
                Sedang memuat buku...
            </p>

        </div>

        {{-- ERROR MESSAGE --}}
        <div id="errorMessage" class="alert alert-danger d-none">
        </div>

        {{-- PDF READER --}}

        @php
            $audioData = $book->audioHotspots
                ->map(function ($audio) use ($book) {
                    return [
                        'id' => $audio->id,
                        'page' => $audio->page_number,
                        'title' => $audio->title,
                        'x' => $audio->position_x,
                        'y' => $audio->position_y,
                        'loop' => $audio->loop,
                        'url' => route('books.audio.file', [$book, $audio]),
                        'positionUrl' => route('books.audio.position', [$book, $audio]),
                    ];
                })
                ->values();
        @endphp
        @php

            $videoData = $book->videoHotspots
                ->map(function ($video) use ($book) {
                    return [
                        'id' => $video->id,

                        'page' => $video->page_number,

                        'title' => $video->title,

                        'x' => $video->position_x,

                        'y' => $video->position_y,

                        'size' => $video->size,

                        'url' => route('books.video.file', [$book, $video]),

                        'positionUrl' => route('books.video.update', [$book, $video]),
                    ];
                })
                ->values();

        @endphp


        <div id="bookReader" data-book-id="{{ $book->id }}" data-pdf-url="{{ route('books.file', $book) }}"
            data-pages-url="{{ route('books.pages.update', $book) }}" data-csrf-token="{{ csrf_token() }}"
            data-needs-metadata="{{ !$book->thumbnail_path || !$book->total_pages ? '1' : '0' }}"
            data-audio-hotspots="{{ $audioData->toJson() }}" data-video-hotspots="{{ $videoData->toJson() }}">

            <div id="bookContainer"></div>

        </div>


    </div>

    {{-- AUDIO PLAYER --}}
    <div id="audioPlayerBar" class="audio-player-bar" hidden>

        <div class="audio-player-information">

            <div class="audio-playing-icon">

                <i class="bi bi-music-note-beamed"></i>

            </div>

            <div>

                <small>NOW PLAYING</small>

                <strong id="audioPlayingTitle">
                    Audio
                </strong>

            </div>

        </div>

        <audio id="bookAudioPlayer" controls preload="none" controlsList="nodownload">
        </audio>

        <button type="button" id="closeAudioPlayer" class="btn btn-light btn-sm" title="Close audio">

            <i class="bi bi-x-lg"></i>

        </button>

    </div>


    {{-- READER FOOTER --}}
    <div class="reader-footer">

        <span>MyFlipbook Reader</span>

        <span id="totalPages"></span>

    </div>

</div>

{{-- @endsection --}}


@push('styles')
    <style>
        .reader-wrapper {
            min-height: calc(100vh - 100px);
            background: #e9edf3;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .reader-toolbar {
            background: #fff;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            border-bottom: 1px solid #eee;
        }

        .reader-title {
            font-weight: 600;
            color: #333;
        }

        .reader-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        #pageCounter {
            min-width: 75px;
            text-align: center;
            font-size: 14px;
        }

        /* READER STAGE */

        .reader-stage {
            flex: 1;
            min-height: 650px;
            padding: 30px 15px;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            isolation: isolate;
            overflow: hidden;
        }

        #loadingMessage {
            text-align: center;
            color: #555;
            position: relative;
            z-index: 3;
        }

        #errorMessage {
            position: relative;
            z-index: 3;
        }

        #bookReader {
            display: none;
            width: 100%;
            position: relative;
            z-index: 2;
            justify-content: center;
            align-items: center;
        }

        #bookContainer {
            position: relative;
            margin: auto;
        }

        /* PDF PAGE */

        .flipbook-page {
            position: relative;
            background: #fff;
            overflow: hidden;
        }

        .flipbook-page>canvas:first-child {
            display: block;
            width: 100%;
            height: 100%;
        }

        /* ANNOTATION TOOLBAR */

        .annotation-toolbar {
            margin: 0;
        }

        .annotation-toolbar button {
            min-width: 90px;
        }

        /* ANOTASI DALAM PDF */

        .annotation-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 5;
            cursor: crosshair;
            touch-action: none;
            pointer-events: none;
        }

        .annotation-canvas.drawing-active {
            pointer-events: auto;
        }

        /* ANOTASI LUAR PDF */

        #stageAnnotationCanvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            cursor: crosshair;
            pointer-events: none;
            touch-action: none;
        }

        #stageAnnotationCanvas.drawing-active {
            pointer-events: auto;
        }

        /* NONAKTIFKAN INTERAKSI FLIP SAAT MENGGAMBAR */

        .reader-stage.annotation-drawing #bookReader,
        .reader-stage.annotation-drawing #bookReader * {
            pointer-events: none;
        }

        /* CANVAS PDF TETAP BISA DICORET */

        .reader-stage.annotation-drawing #bookReader .annotation-canvas.drawing-active {
            pointer-events: auto;
        }

        /* FOOTER */

        .reader-footer {
            padding: 12px 20px;
            background: white;
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #777;
            border-top: 1px solid #eee;
        }

        /* RESPONSIVE */

        @media(max-width: 768px) {

            .reader-stage {
                min-height: 500px;
                padding: 15px 5px;
            }

            .reader-toolbar {
                justify-content: center;
            }

            .reader-title {
                width: 100%;
                text-align: center;
                order: -1;
            }

            .reader-actions {
                justify-content: center;
            }

            .annotation-toolbar {
                justify-content: center;
            }

        }

        /* Annotation settings */

        .annotation-control {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 5px 10px;
            background: #f8f9fa;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }

        .annotation-control label {
            font-size: 11px;
            font-weight: 600;
            color: #6c757d;
        }

        #annotationColor {
            width: 42px;
            height: 30px;
            padding: 3px;
            cursor: pointer;
        }

        #annotationShape {
            min-width: 110px;
            cursor: pointer;
        }

        #annotationSize {
            width: 110px;
            margin-bottom: 0;
            cursor: pointer;
        }

        #annotationSizeValue {
            font-weight: 700;
            color: #0d6efd;
        }

        .annotation-toolbar {
            flex-wrap: wrap;
            align-items: center;
        }
    </style>
@endpush


@push('scripts')
    @vite('resources/js/flipbook.js')
@endpush
