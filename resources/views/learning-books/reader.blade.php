@extends('layouts.lms')
@section('title', 'Baca Buku')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/assigned-books.css') }}">
@endpush
@section('content')
<div class="ab-page" id="assignedBookReader" data-pdf-url="{{ route('learning.books.file', $book, false) }}" data-worker-url="{{ asset('vendor/pdfjs/pdf.worker.min.mjs') }}">
    <div class="ab-heading">
        <div><h3>{{ $book->title }}</h3><p>Mode baca · Buku Pembelajaran</p></div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-outline-secondary">Kembali</a>
            @if($book->allow_download)<a href="{{ route('learning.books.download', $book, false) }}" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i> Download</a>@endif
        </div>
    </div>
    <div class="ab-panel">
        <div class="ab-controls">
            <button id="abPrev" type="button" class="btn btn-outline-secondary" disabled><i class="bi bi-chevron-left"></i> Prev</button>
            <span id="abCounter" aria-live="polite">Memuat...</span>
            <button id="abNext" type="button" class="btn btn-outline-secondary" disabled>Next <i class="bi bi-chevron-right"></i></button>
        </div>
        <div id="abStatus" class="text-center py-3" role="status">Memuat flipbook...</div>
        <div id="abStage" class="ab-stage"><div id="abFlipbook"></div></div>
    </div>
    @if($book->audioHotspots->isNotEmpty() || $book->videoHotspots->isNotEmpty())
    <div class="ab-panel mt-3">
        <h5>Media Buku</h5><p class="small text-muted">Audio dan video tersedia sesuai halaman asal.</p>
        @foreach($book->audioHotspots as $audio)
            <div class="ab-media mb-3" data-media-page="{{ $audio->page_number }}" hidden>
                <p class="mb-1">Halaman {{ $audio->page_number }} · {{ $audio->title ?? 'Audio' }}</p>
                <audio controls preload="none" @if($audio->loop) loop @endif src="{{ route('learning.books.audio', ['book'=>$book->id,'hotspot'=>$audio->id], false) }}"></audio>
            </div>
        @endforeach
        @foreach($book->videoHotspots as $video)
            @if($video->video_path)
            <div class="ab-media mb-3" data-media-page="{{ $video->page_number }}" hidden>
                <p class="mb-1">Halaman {{ $video->page_number }} · {{ $video->title ?? 'Video' }}</p>
                <video controls playsinline preload="none" src="{{ route('learning.books.video', ['book'=>$book->id,'hotspot'=>$video->id], false) }}"></video>
            </div>
            @endif
        @endforeach
        <p class="small text-muted mb-0" id="abNoMedia" hidden>Tidak ada media pada halaman ini.</p>
    </div>
    @endif
</div>
@endsection
@push('scripts')
@vite('resources/js/assigned-book-reader.js')
@endpush
