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
@extends('layouts.lms')

@section('title', 'Unjumble - Mini Games')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/minigame-themes.css') }}">
<style>
    .btn-uj-primary {
        background-color: #0E345A;
        border-color: #0E345A;
        color: #ffffff !important;
        font-weight: 500;
    }
    .btn-uj-primary:hover {
        background-color: #092440;
        border-color: #092440;
        color: #ffffff !important;
    }
    .uj-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px;
        height: 100%;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .uj-badge-lang {
        background: #eef4fb;
        color: #0E345A;
        font-size: 12px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 6px;
    }
    .uj-badge-level {
        background: #f1f5f9;
        color: #334155;
        font-size: 12px;
        font-weight: 500;
        padding: 3px 9px;
        border-radius: 6px;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('minigames.index', [], false) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Mini Games</a>
            <h4 class="mb-0 fw-bold text-dark">Unjumble</h4>
        </div>
        <p class="text-muted small mt-1 mb-0">Susun potongan kata atau frasa menjadi urutan kalimat yang tepat.</p>
    </div>

    @if (in_array(auth()->user()->role ?? '', ['wrm', 'aa', 'pengajar'], true))
        <a href="{{ route('minigames.unjumble.create', [], false) }}" class="btn btn-sm btn-uj-primary">
            <i class="bi bi-plus-lg me-1"></i> Buat Set Unjumble
        </a>
    @endif
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<form method="GET" action="{{ route('minigames.unjumble.index', [], false) }}" class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm"
                       placeholder="Cari judul set atau deskripsi...">
            </div>
            <div class="col-md-3">
                <select name="language" class="form-select form-select-sm">
                    <option value="">Semua Bahasa</option>
                    @foreach ($availableLanguages as $lang)
                        <option value="{{ $lang }}" {{ request('language') === $lang ? 'selected' : '' }}>
                            {{ $lang }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="level" class="form-select form-select-sm">
                    <option value="">Semua Level</option>
                    @foreach ($levels as $key => $label)
                        <option value="{{ $key }}" {{ request('level') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-uj-primary w-100">Filter</button>
                <a href="{{ route('minigames.unjumble.index', [], false) }}" class="btn btn-sm btn-outline-secondary" title="Reset">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </div>
    </div>
</form>

@if ($sets->isEmpty())
    <div class="text-center py-5 bg-white border rounded-3">
        <i class="bi bi-shuffle fs-2 text-muted d-block mb-2"></i>
        <p class="text-muted mb-3">Belum ada set Unjumble yang dibuat.</p>
        @if (in_array(auth()->user()->role ?? '', ['wrm', 'aa', 'pengajar'], true))
            <a href="{{ route('minigames.unjumble.create', [], false) }}" class="btn btn-sm btn-uj-primary">
                <i class="bi bi-plus-lg me-1"></i> Buat Set Unjumble
            </a>
        @endif
    </div>
@else
    <div class="row g-3">
        @foreach ($sets as $set)
            <div class="col-md-6 col-lg-4">
                <div class="uj-card">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span class="uj-badge-lang">{{ $set->language }}</span>
                        <span class="uj-badge-level">{{ $levels[$set->level] ?? $set->level }}</span>
                    </div>

                    <h6 class="fw-bold text-dark mb-0">{{ $set->title }}</h6>

                    @if ($set->description)
                        <p class="text-muted small mb-0">{{ \Illuminate\Support\Str::limit($set->description, 95) }}</p>
                    @endif

                    <div class="small text-secondary mt-auto pt-2 border-top d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-list-ol me-1"></i> {{ $set->sentences_count }} Kalimat</span>
                        <div class="d-flex align-items-center gap-1">
                            <a href="{{ route('minigames.unjumble.play', $set, false) }}" class="btn btn-uj-primary btn-mg-play">
                                <i class="bi bi-play-fill"></i> Mainkan
                            </a>
                            @if (in_array(auth()->user()->role ?? '', ['wrm', 'aa', 'pengajar'], true))
                                <a href="{{ route('minigames.unjumble.edit', $set, false) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('minigames.unjumble.destroy', $set, false) }}"
                                      onsubmit="return confirm('Hapus set Unjumble ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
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
        {{ $sets->links() }}
    </div>
@endif
@endsection

@push('scripts')
    <script src="{{ asset('js/minigame-theme.js') }}"></script>
@endpush
