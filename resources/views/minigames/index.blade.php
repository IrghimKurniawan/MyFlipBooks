@extends('layouts.lms')

@section('title', 'Mini Games')

@push('styles')
    <style>
        .mg-toolbar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
        }
        .mg-activity-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .mg-activity-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        }
        .mg-preview-box {
            height: 155px;
            background: linear-gradient(180deg, #eff6ff 0%, #fef9c3 100%);
            border-bottom: 1px solid #e2e8f0;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .mg-preview-fc {
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 10px;
            padding: 10px 16px;
            text-align: center;
            box-shadow: 0 3px 0 #0f172a;
        }
        .mg-preview-mu {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .mg-preview-mu-row {
            display: flex;
            gap: 8px;
            align-items: center;
            justify-content: center;
        }
        .mg-mini-chip {
            background: #ffffff;
            border: 1.5px solid #334155;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 0.72rem;
            font-weight: 700;
            color: #0f172a;
        }
        .mg-mini-chip.warn {
            background: #fef08a;
        }
        .mg-card-body {
            padding: 12px 14px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .mg-game-tag {
            font-size: 0.78rem;
            font-weight: 600;
            color: #475569;
        }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0">Mini Games</h4>
            <div class="small text-muted">Kumpulan aktivitas Flashcard dan Match Up untuk latihan kelas.</div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('minigames.flashcards.index', [], false) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-layers"></i> Kelola Flashcard
            </a>
            <a href="{{ route('minigames.match-up.index', [], false) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-diagram-2"></i> Kelola Match Up
            </a>
            @if (in_array(auth()->user()?->role, ['wrm', 'aa', 'pengajar'], true))
                <a href="{{ route('minigames.match-up.create', [], false) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> Buat Match Up
                </a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('minigames.index', [], false) }}" class="mg-toolbar mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm"
                    placeholder="Cari aktivitas atau bahasa...">
            </div>

            <div class="col-md-3">
                <select name="type" class="form-select form-select-sm">
                    <option value="">Semua Game (Flashcard & Match Up)</option>
                    <option value="match_up" @selected($typeFilter === 'match_up')>Match up</option>
                    <option value="flashcard" @selected($typeFilter === 'flashcard')>Flash cards</option>
                </select>
            </div>

            <div class="col-md-2">
                <select name="order" class="form-select form-select-sm">
                    <option value="updated_at" @selected($orderBy === 'updated_at')>Urutkan: Terakhir diubah</option>
                    <option value="name" @selected($orderBy === 'name')>Urutkan: Nama (A-Z)</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm w-100">Cari</button>
                <a href="{{ route('minigames.index', [], false) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </div>
    </form>

    @if ($activities->isEmpty())
        <div class="card text-center py-5">
            <p class="text-muted mb-3">Belum ada aktivitas Mini Games yang cocok.</p>
            <div class="d-flex justify-content-center gap-2">
                <a href="{{ route('minigames.flashcards.create', [], false) }}" class="btn btn-outline-primary btn-sm">
                    + Buat Flashcard
                </a>
                <a href="{{ route('minigames.match-up.create', [], false) }}" class="btn btn-success btn-sm">
                    + Buat Match Up
                </a>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($activities as $act)
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="mg-activity-card">
                        <a href="{{ $act['play_url'] }}" class="mg-preview-box">
                            @if ($act['preview_mode'] === 'match_up')
                                <div class="mg-preview-mu">
                                    <div class="mg-preview-mu-row">
                                        <span class="mg-mini-chip warn">你好 (nǐ hǎo)</span>
                                        <span class="mg-mini-chip">Halo / Apa kabar</span>
                                    </div>
                                    <div class="mg-preview-mu-row">
                                        <span class="mg-mini-chip warn">谢谢 (xièxie)</span>
                                        <span class="mg-mini-chip">Terima kasih</span>
                                    </div>
                                </div>
                            @else
                                <div class="mg-preview-fc">
                                    <div class="fw-bold fs-5">谢谢</div>
                                    <div class="small text-muted">(xièxie)</div>
                                </div>
                            @endif
                        </a>

                        <div class="mg-card-body">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-light text-dark border">{{ $act['language'] }}</span>
                                    <span class="small text-muted">{{ $act['meta_count'] }}</span>
                                </div>
                                <a href="{{ $act['play_url'] }}" class="fw-bold d-block text-dark mb-1">
                                    {{ $act['title'] }}
                                </a>
                                <div class="mg-game-tag mb-2">{{ $act['game_label'] }}</div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <a href="{{ $act['play_url'] }}" class="btn btn-sm btn-success py-0 px-2">
                                    <i class="bi bi-play-fill"></i> Main
                                </a>

                                @if (in_array(auth()->user()?->role, ['wrm', 'aa', 'pengajar'], true))
                                    <div class="d-flex gap-1">
                                        <a href="{{ $act['edit_url'] }}" class="btn btn-sm btn-outline-primary py-0 px-2"
                                            title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ $act['delete_url'] }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus aktivitas ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"
                                                title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
