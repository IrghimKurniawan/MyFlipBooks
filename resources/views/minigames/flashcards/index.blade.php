@extends('layouts.lms')

@section('title', 'Mini Games - Flashcards')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/flashcard-game.css') }}">
@endpush

@section('content')
    <div class="fc-header-bar">
        <div>
            <h4 class="mb-1 fw-bold text-dark">Mini Games: Flashcards</h4>
            <p class="text-muted small mb-0">
                Latihan kepekaan bunyi (tone/minimal pairs), karakter mirip, klasifier/satuan, dan kosakata lintas bahasa.
            </p>
        </div>

        @if ($canManage)
            <a href="{{ route('minigames.flashcards.create', [], false) }}" class="btn fc-btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Buat Deck Flashcard
            </a>
        @endif
    </div>

    <div class="card mb-4">
        <form method="GET" action="{{ route('minigames.flashcards.index', [], false) }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Cari Judul Deck</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                    placeholder="Contoh: Tone Pairs Mandarin HSK 1...">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Bahasa</label>
                <select name="language" class="form-select">
                    <option value="">Semua Bahasa</option>
                    @foreach ($languages as $lang)
                        <option value="{{ $lang }}" @selected(request('language') === $lang)>{{ $lang }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Kategori Latihan</label>
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn fc-btn-primary w-100">Filter</button>
                @if (request()->hasAny(['search', 'language', 'category']))
                    <a href="{{ route('minigames.flashcards.index', [], false) }}" class="btn btn-outline-secondary"
                        title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if ($decks->isEmpty())
        <div class="card text-center py-5">
            <i class="bi bi-card-text fs-1 text-muted mb-2"></i>
            <h6 class="fw-bold">Belum ada deck Flashcard</h6>
            <p class="text-muted small mb-0">
                @if ($canManage)
                    Klik tombol <strong>Buat Deck Flashcard</strong> untuk menambahkan materi latihan pertama.
                @else
                    Deck latihan akan muncul di sini setelah dibuat oleh Pengajar atau Staff.
                @endif
            </p>
        </div>
    @else
        <div class="row g-3">
            @foreach ($decks as $deck)
                @php
                    $canEditThis =
                        in_array(auth()->user()->role, ['wrm', 'aa'], true) ||
                        (auth()->user()->role === 'pengajar' && (int) $deck->created_by === (int) auth()->id());
                @endphp

                <div class="col-md-6 col-lg-4">
                    <div class="fc-deck-card">
                        <div>
                            <div class="d-flex flex-wrap gap-1 align-items-center justify-content-between">
                                <span class="fc-badge-lang">{{ $deck->language }}</span>
                                <span class="badge bg-light text-dark border">{{ $deck->cards_count }} Kartu</span>
                            </div>

                            <div class="mt-2">
                                <span class="fc-badge-cat">{{ $deck->category }}</span>
                            </div>

                            <h5 class="fc-deck-title">{{ $deck->title }}</h5>

                            <p class="fc-deck-desc">
                                {{ $deck->description ?: 'Latihan interaktif ' . $deck->category . ' bahasa ' . $deck->language . '.' }}
                            </p>
                        </div>

                        <div>
                            <div class="small text-muted mb-2">
                                <i class="bi bi-person me-1"></i> {{ $deck->creator->name ?? 'Pengajar' }}
                            </div>

                            <div class="d-flex gap-2">
                                <a href="{{ route('minigames.flashcards.play', $deck, false) }}"
                                    class="btn fc-btn-primary btn-sm flex-grow-1">
                                    <i class="bi bi-play-fill me-1"></i> Mulai Main
                                </a>

                                @if ($canEditThis)
                                    <a href="{{ route('minigames.flashcards.edit', $deck, false) }}"
                                        class="btn btn-outline-secondary btn-sm" title="Edit Deck">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form action="{{ route('minigames.flashcards.destroy', $deck, false) }}" method="POST"
                                        onsubmit="return confirm('Hapus deck flashcard ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Deck">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $decks->links() }}
        </div>
    @endif
@endsection
