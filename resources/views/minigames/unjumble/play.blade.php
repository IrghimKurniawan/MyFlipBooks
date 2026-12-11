@extends('layouts.lms')

@section('title', 'Main Unjumble - ' . $set->title)

@push('styles')
<style>
    .uj-play-shell {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px;
    }
    .uj-hud {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 14px;
        border-bottom: 1px solid #f1f5f9;
        margin-bottom: 18px;
    }
    .uj-hud-pill {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 5px 12px;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
    }
    .uj-zone-label {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
        margin-bottom: 8px;
    }
    .uj-answer-zone {
        min-height: 76px;
        background: #f8fafc;
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        padding: 12px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        margin-bottom: 18px;
    }
    .uj-bank-zone {
        min-height: 76px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }
    .uj-tile {
        background: #ffffff;
        border: 2px solid #0E345A;
        color: #0f172a;
        border-radius: 10px;
        padding: 8px 14px;
        font-size: 15px;
        font-weight: 700;
        cursor: grab;
        user-select: none;
        box-shadow: 0 3px 0 #0E345A;
        transition: transform .14s ease, background-color .15s ease, border-color .15s ease;
    }
    .uj-tile:active {
        cursor: grabbing;
    }
    .uj-tile.is-correct {
        background: #dcfce7;
        border-color: #16a34a;
        color: #14532d;
        box-shadow: 0 3px 0 #16a34a;
        cursor: default;
    }
    .uj-tile.is-wrong-bounce {
        background: #fee2e2;
        border-color: #dc2626;
        color: #7f1d1d;
        box-shadow: 0 3px 0 #dc2626;
        animation: ujBounceBack .32s ease;
    }
    .btn-uj-navy {
        background-color: #0E345A;
        border-color: #0E345A;
        color: #ffffff !important;
        font-weight: 500;
    }
    .btn-uj-navy:hover {
        background-color: #092440;
        border-color: #092440;
        color: #ffffff !important;
    }
    @keyframes ujBounceBack {
        0% { transform: translateX(0); }
        25% { transform: translateX(-6px); }
        50% { transform: translateX(6px); }
        75% { transform: translateX(-4px); }
        100% { transform: translateX(0); }
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h4 class="mb-0 fw-bold text-dark">{{ $set->title }}</h4>
        <span class="badge bg-light text-dark border mt-1">{{ $set->language }}</span>
    </div>
    <a href="{{ route('minigames.unjumble.index', [], false) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Unjumble
    </a>
</div>

@if ($roundsPayload->isEmpty())
    <div class="alert alert-warning">
        Set Unjumble ini belum memiliki kalimat dengan minimal 2 potongan kata.
    </div>
@else
    <div id="unjumbleApp"
         class="uj-play-shell"
         data-rounds='@json($roundsPayload)'>
        <div class="uj-hud">
            <div class="d-flex flex-wrap gap-2">
                <span class="uj-hud-pill">Kalimat: <span id="ujRoundLabel">1 / {{ $roundsPayload->count() }}</span></span>
                <span class="uj-hud-pill">Benar: <span id="ujCorrectCount">0</span></span>
                <span class="uj-hud-pill">Skor: <span id="ujScoreValue">0</span></span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="uj-hud-pill"><i class="bi bi-clock me-1"></i><span id="ujTimerValue">00:00</span></span>
                <button type="button" id="ujResetRoundBtn" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Acak Ulang
                </button>
            </div>
        </div>

        <div id="ujActiveStage">
            <div class="mb-3">
                <div class="uj-zone-label">Petunjuk / Clue</div>
                <div id="ujClueBox" class="p-2 px-3 rounded-3 bg-light border text-dark fw-medium">-</div>
            </div>

            <div class="uj-zone-label">Susunan Kalimat (Kiri ke Kanan)</div>
            <div id="ujAnswerZone" class="uj-answer-zone" aria-label="Area susun kalimat"></div>

            <div class="uj-zone-label">Potongan Kata (Seret atau Klik ke Area Susunan)</div>
            <div id="ujBankZone" class="uj-bank-zone" aria-label="Bank potongan kata"></div>

            <div id="ujFeedback" class="mt-3 small fw-semibold" style="min-height: 22px;"></div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                <button type="button" id="ujCheckBtn" class="btn btn-sm btn-uj-navy">
                    <i class="bi bi-check2-circle me-1"></i> Cek Urutan
                </button>
                <button type="button" id="ujNextBtn" class="btn btn-sm btn-success text-white d-none">
                    Kalimat Berikutnya <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>

        <div id="ujSummaryStage" class="text-center py-4 d-none">
            <h5 class="fw-bold text-dark mb-2">Latihan Unjumble Selesai</h5>
            <p class="text-muted mb-3">
                Kalimat benar: <strong id="ujFinalCorrect">0</strong> / <strong id="ujFinalTotal">0</strong>
                &bull; Waktu: <strong id="ujFinalTime">00:00</strong>
                &bull; Total Skor: <strong id="ujFinalScore">0</strong>
            </p>
            <div class="d-flex justify-content-center gap-2">
                <button type="button" id="ujPlayAgainBtn" class="btn btn-sm btn-uj-navy">
                    Main Lagi
                </button>
                <a href="{{ route('minigames.unjumble.index', [], false) }}" class="btn btn-sm btn-outline-secondary">
                    Kembali ke Unjumble
                </a>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/unjumble-game.js') }}"></script>
@endpush