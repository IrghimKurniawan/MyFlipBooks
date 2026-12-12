<style id="mg-mu-icon-only">
.card .d-flex:has(.btn-mg-play) a.btn:not(.btn-mg-play),
.card .d-flex:has(.btn-mg-play) button.btn:not(.btn-mg-play),
.card .d-flex:has(.btn-mg-play) form button {
    width: 34px !important;
    min-width: 34px !important;
    max-width: 34px !important;
    height: 34px !important;
    padding: 0 !important;
    border-radius: 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    overflow: hidden !important;
}
.card .d-flex:has(.btn-mg-play) .mg-btn-label {
    display: none !important;
}
</style>
<style id="mg-unified-card-actions">
.btn-mg-play,.btn-mg-play:link,.btn-mg-play:visited,.btn-mg-play span,.btn-mg-play i{display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:6px!important;height:34px!important;min-width:auto!important;width:auto!important;max-width:none!important;padding:0 14px!important;border-radius:8px!important;font-size:0.8125rem!important;font-weight:600!important;line-height:1!important;background-color:#0E345A!important;border:1px solid #0E345A!important;color:#ffffff!important;text-decoration:none!important;white-space:nowrap!important;box-sizing:border-box!important;flex:0 0 auto!important;margin:0!important;vertical-align:middle!important;}
.btn-mg-play:hover,.btn-mg-play:focus,.btn-mg-play:hover span,.btn-mg-play:hover i{background-color:#092440!important;border-color:#092440!important;color:#ffffff!important;}

.card .d-flex:has(.btn-mg-play),
.fc-deck-card .d-flex:has(.btn-mg-play),
[class*="card"] .d-flex:has(.btn-mg-play) {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    flex-wrap: nowrap !important;
    gap: 6px !important;
}

.card .d-flex:has(.btn-mg-play) > form,
.fc-deck-card .d-flex:has(.btn-mg-play) > form,
[class*="card"] .d-flex:has(.btn-mg-play) > form {
    display: inline-flex !important;
    align-items: center !important;
    margin: 0 !important;
    padding: 0 !important;
    flex: 0 0 auto !important;
}

.card .d-flex:has(.btn-mg-play) a.btn:not(.btn-mg-play),
.card .d-flex:has(.btn-mg-play) button.btn:not(.btn-mg-play),
.fc-deck-card .d-flex:has(.btn-mg-play) a.btn:not(.btn-mg-play),
.fc-deck-card .d-flex:has(.btn-mg-play) button.btn:not(.btn-mg-play) {
    width: 34px !important;
    min-width: 34px !important;
    max-width: 34px !important;
    height: 34px !important;
    padding: 0 !important;
    border-radius: 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    line-height: 1 !important;
    box-sizing: border-box !important;
    flex: 0 0 auto !important;
    margin: 0 !important;
    vertical-align: middle !important;
}

.card .d-flex:has(.btn-mg-play) .mg-btn-label {
    display: none !important;
}
</style>
<style>
.btn-mg-create,.btn-mg-create:link,.btn-mg-create:visited,.btn-mg-create span,.btn-mg-create i{display:inline-flex;align-items:center;gap:6px;background-color:#0E345A!important;border:1px solid #0E345A!important;color:#ffffff!important;font-weight:600;text-decoration:none;}
.btn-mg-create:hover,.btn-mg-create:hover span,.btn-mg-create:hover i{background-color:#092440!important;border-color:#092440!important;color:#ffffff!important;}
</style>
@extends('layouts.lms')

@section('title', 'Mini Games - Match Up')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/flashcard-game.css') }}">
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2"><a href="{{ route('minigames.index', [], false) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Mini Games</a><h4 class="mb-1 fw-bold">Match Up</h4></div>
            <p class="text-muted small mb-0">
                Jodohkan pasangan Tanya-Jawab, Pola Kalimat, Pecahan Kalimat, Partikel, atau Kosakata bergambar untuk Kids.
            </p>
        </div>

        <div class="d-flex gap-2">
                        <a href="{{ route('minigames.match-up.create', [], false) }}" class="btn btn-sm btn-mg-create"><i class="bi bi-plus-lg"></i><span>Buat Set Match Up</span></a>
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
                <a href="{{ route('minigames.match-up.create', [], false) }}" class="btn btn-sm btn-mg-create"><i class="bi bi-plus-lg"></i><span>Buat Set Match Up</span></a>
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
                            <a href="{{ route('minigames.match-up.play', $item, false) }}" class="btn btn-mg-play">
                                <i class="bi bi-play-fill"></i> Mainkan
                            </a>
                            <a href="{{ route('minigames.match-up.edit', $item, false) }}"
                                class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> <span class="mg-btn-label">Edit</span>
                            </a>
                            <form action="{{ route('minigames.match-up.destroy', $item, false) }}" method="POST"
                                class="d-inline" onsubmit="return confirm('Hapus set Match Up ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i> <span class="mg-btn-label">Hapus</span>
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
