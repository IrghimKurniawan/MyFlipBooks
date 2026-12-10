@extends('layouts.lms')

@section('title', 'Mini Games - Match Up')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/flashcard-game.css') }}">
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1 fw-bold">Match Up</h4>
            <p class="text-muted small mb-0">
                Jodohkan pasangan Tanya-Jawab, Pola Kalimat, Pecahan Kalimat, Partikel, atau Kosakata bergambar untuk Kids.
            </p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('minigames.flashcards.index', [], false) }}" class="btn btn-outline-secondary">
                <i class="bi bi-layers"></i> Flashcard
            </a>
            <a href="{{ route('minigames.match-up.create', [], false) }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Buat Set Match Up
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('minigames.match-up.index', [], false) }}" class="card mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Cari Judul / Bahasa</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                    placeholder="Contoh: Tanya Jawab, Mandarin...">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tipe Pasangan</label>
                <select name="topic_type" class="form-select">
                    <option value="">Semua Tipe</option>
                    @foreach ($topicTypes as $key => $label)
                        <option value="{{ $key }}" @selected(request('topic_type') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Level</label>
                <select name="audience_level" class="form-select">
                    <option value="">Semua Level</option>
                    @foreach ($audienceLevels as $key => $label)
                        <option value="{{ $key }}" @selected(request('audience_level') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100">Filter</button>
                <a href="{{ route('minigames.match-up.index', [], false) }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    @if ($sets->isEmpty())
        <div class="card text-center py-5">
            <p class="text-muted mb-3">Belum ada set Match Up.</p>
            <div>
                <a href="{{ route('minigames.match-up.create', [], false) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Buat Set Match Up
                </a>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($sets as $item)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge bg-secondary">{{ $item->language }}</span>
                                <span class="badge bg-light text-dark border">
                                    {{ $audienceLevels[$item->audience_level] ?? $item->audience_level }}
                                </span>
                            </div>

                            <h5 class="fw-bold mb-1">{{ $item->title }}</h5>
                            <div class="small text-muted mb-2">
                                {{ $topicTypes[$item->topic_type] ?? $item->topic_type }} &bull; {{ $item->pairs_count }} pasangan
                            </div>

                            @if ($item->description)
                                <p class="small text-secondary mb-3">{{ $item->description }}</p>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                            <a href="{{ route('minigames.match-up.play', $item, false) }}" class="btn btn-sm btn-success">
                                <i class="bi bi-play-fill"></i> Mainkan
                            </a>
                            <a href="{{ route('minigames.match-up.edit', $item, false) }}"
                                class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <form action="{{ route('minigames.match-up.destroy', $item, false) }}" method="POST"
                                class="d-inline" onsubmit="return confirm('Hapus set Match Up ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-3">
            {{ $sets->links() }}
        </div>
    @endif
@endsection
