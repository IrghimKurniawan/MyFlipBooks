@extends('layouts.lms')

@section('title', $deck->title . ' - Flashcards')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/minigame-themes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/flashcard-game.css') }}">
@endpush

@section('content')
    <div class="fc-header-bar">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fc-badge-lang">{{ $deck->language }}</span>
                <span class="fc-badge-cat">{{ $deck->category }}</span>
            </div>
            <h4 class="mb-0 fw-bold text-dark">{{ $deck->title }}</h4>
        </div>

        <div class="d-flex gap-2">
            @if ($canEdit)
                <a href="{{ route('minigames.flashcards.edit', $deck, false) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Edit Kartu
                </a>
            @endif
            <a href="{{ route('minigames.flashcards.index', [], false) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Daftar Deck
            </a>
        </div>
    </div>

    <div class="fc-stage-wrapper" id="fcStageWrapper">
        <div class="fc-stage-topbar">
            <div class="d-flex align-items-center gap-2">
                <span class="fc-counter-pill" id="fcCounter">1 of {{ $cardsPayload->count() }}</span>
                <span class="fc-score-pill">
                    <i class="bi bi-check-lg"></i> <span id="fcMasteredCount">0</span> / {{ $cardsPayload->count() }}
                </span>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" id="fcToggleSubBtn" class="btn btn-sm btn-outline-secondary"
                    title="Sembunyikan Pinyin / Pelafalan untuk latihan baca karakter">
                    <i class="bi bi-eye-slash me-1"></i> Sembunyikan Pelafalan
                </button>

                <button type="button" id="fcShuffleBtn" class="btn btn-sm btn-outline-secondary" title="Acak urutan kartu">
                    <i class="bi bi-shuffle me-1"></i> Acak
                </button>

                <button type="button" id="fcResetBtn" class="btn btn-sm btn-outline-secondary" title="Ulang dari awal">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>

                <button type="button" id="fcFullscreenBtn" class="btn btn-sm btn-outline-dark" title="Layar Penuh">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>
            </div>
        </div>

        <div class="fc-stage-arena">
            <div class="fc-card-scene" id="fcCardScene" title="Klik kartu atau tekan Spasi untuk membalik">
                <div class="fc-card-inner">
                    <div class="fc-card-face fc-card-front">
                        <span class="fc-face-label">Depan</span>
                                                <div class="fc-front-main" id="fcFrontMain"></div>
                        <div class="fc-front-sub" id="fcFrontSub"></div>
                        <span class="fc-tap-hint">Klik kartu atau tekan Spasi untuk Flip</span>
                    </div>

                    <div class="fc-card-face fc-card-back">
                        <span class="fc-face-label">Belakang</span>
                        <div class="fc-back-title" id="fcBackTitle"></div>
                        <div class="fc-back-detail" id="fcBackDetail"></div>
                        <div class="fc-back-example" id="fcBackExample"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="fc-stage-controls">
            <button type="button" id="fcMasteredBtn" class="btn btn-outline-success btn-sm">
                <i class="bi bi-check-circle me-1"></i> Tandai Paham
            </button>

            <div class="fc-nav-center">
                <button type="button" id="fcPrevBtn" class="btn btn-outline-secondary">
                    <i class="bi bi-chevron-left"></i> Prev
                </button>

                <button type="button" id="fcFlipBtn" class="fc-btn-flip">
                    <i class="bi bi-arrow-repeat me-1"></i> Flip
                </button>

                <button type="button" id="fcNextBtn" class="btn btn-outline-secondary">
                    Next <i class="bi bi-chevron-right"></i>
                </button>
            </div>

            <div class="small text-muted d-none d-md-block">
                Shortcut: <kbd>Spasi</kbd> Flip &bull; <kbd>&larr;</kbd> <kbd>&rarr;</kbd> Pindah
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/minigame-theme.js') }}"></script>
    <script>
        window.flashcardDeckCards = {{ \Illuminate\Support\Js::from($cardsPayload) }};
    </script>
    @vite('resources/js/flashcard-game.js')
@endpush
