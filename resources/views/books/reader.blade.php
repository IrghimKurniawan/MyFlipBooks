@extends('layouts.main')

@section('title', $book->title . ' - MyFlipbook Reader')

@section('content')

    <div class="reader-wrapper">

        <div class="reader-toolbar">
            <a href="{{ route('books.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>

            <div class="reader-title">
                {{ $book->title }}
            </div>

            <div class="reader-actions">
                <button id="prevPage" class="btn btn-light" disabled>
                    <i class="bi bi-chevron-left"></i>
                </button>

                <span id="pageCounter">Memuat...</span>

                <button id="nextPage" class="btn btn-light" disabled>
                    <i class="bi bi-chevron-right"></i>
                </button>

                <button id="fullscreenBtn" class="btn btn-light">
                    <i class="bi bi-fullscreen"></i>
                </button>
            </div>
        </div>

        <div class="reader-stage">

            <div id="loadingMessage">
                <div class="spinner-border text-primary"></div>
                <p class="mt-3">Sedang memuat buku...</p>
            </div>

            <div id="errorMessage" class="alert alert-danger d-none"></div>

            {{-- PDF READER --}}
            <div id="bookReader" data-pdf-url="{{ route('books.file', $book) }}">

                <div id="bookContainer"></div>

            </div>

        </div>

        <div class="reader-footer">
            <span>MyFlipbook Reader</span>
            <span id="totalPages"></span>
        </div>

    </div>

@endsection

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
            gap: 10px;
        }

        #pageCounter {
            min-width: 75px;
            text-align: center;
            font-size: 14px;
        }

        .reader-stage {
            flex: 1;
            min-height: 650px;
            padding: 30px 15px;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        #loadingMessage {
            text-align: center;
            color: #555;
        }

        #bookReader {
            display: none;
            width: 100%;
            justify-content: center;
            align-items: center;
        }

        #bookContainer {
            position: relative;
            margin: auto;
        }

        .flipbook-page {
            background: #fff;
            overflow: hidden;
        }

        .flipbook-page canvas {
            display: block;
            width: 100%;
            height: 100%;
        }

        .reader-footer {
            padding: 12px 20px;
            background: white;
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #777;
            border-top: 1px solid #eee;
        }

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
        }
    </style>
@endpush

@push('scripts')
    @vite('resources/js/flipbook.js')
@endpush
