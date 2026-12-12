@extends('layouts.lms')

@section('title', 'Main Match Up - ' . $set->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/minigame-themes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/match-up-game.css') }}">
@endpush

@section('content')
    <div class="mu-play-wrapper {{ $set->audience_level === 'kids' ? 'mu-theme-kids' : 'mu-theme-standard' }}">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <span class="badge bg-primary">{{ $set->language }}</span>
                    <span class="badge bg-info text-dark">{{ $topicTypes[$set->topic_type] ?? $set->topic_type }}</span>
                    @if ($set->audience_level === 'kids')
                        <span class="badge bg-warning text-dark">Mode Kids</span>
                    @endif
                </div>
                <h4 class="fw-bold mb-0">{{ $set->title }}</h4>
                @if ($set->description)
                    <div class="small text-muted">{{ $set->description }}</div>
                @endif
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="mu-hud-pill">
                    <i class="bi bi-check2-circle text-success"></i>
                    <span>Cocok: <strong id="muMatchedCount">0</strong> / <strong id="muTotalCount">{{ $pairsPayload->count() }}</strong></span>
                </div>
                <div class="mu-hud-pill">
                    <i class="bi bi-star-fill text-warning"></i>
                    <span>Skor: <strong id="muScoreValue">0</strong></span>
                </div>
                <div class="mu-hud-pill">
                    <i class="bi bi-stopwatch text-primary"></i>
                    <span id="muTimerValue">00:00</span>
                </div>
                <button type="button" id="muRestartBtn" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-clockwise"></i> Ulangi
                </button>
                <a href="{{ route('minigames.match-up.index', [], false) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Daftar Set
                </a>
            </div>
        </div>

        <div class="alert alert-light border py-2 px-3 small mb-3" id="muStatusBanner">
            Klik kartu di <strong>Kolom Kiri</strong>, lalu klik pasangan yang cocok di <strong>Kolom Kanan</strong>.
        </div>

        <div class="row g-3" id="muBoard">
            <div class="col-md-6">
                <div class="mu-col-header mu-col-left">Kolom Kiri</div>
                <div id="muLeftColumn" class="d-flex flex-column gap-2"></div>
            </div>

            <div class="col-md-6">
                <div class="mu-col-header mu-col-right">Kolom Kanan</div>
                <div id="muRightColumn" class="d-flex flex-column gap-2"></div>
            </div>
        </div>

        <div class="card text-center mt-4 d-none" id="muFinishCard">
            <h5 class="fw-bold text-success mb-2">Semua Pasangan Berhasil Dicocokkan!</h5>
            <p class="text-muted mb-3">
                Skor Akhir: <strong id="muFinalScore">0</strong> &bull; Waktu: <strong id="muFinalTime">00:00</strong> &bull; Percobaan Salah: <strong id="muMistakesValue">0</strong>
            </p>
            <div class="d-flex justify-content-center gap-2">
                <button type="button" id="muPlayAgainBtn" class="btn btn-success">
                    <i class="bi bi-play-fill"></i> Main Lagi
                </button>
                <a href="{{ route('minigames.match-up.index', [], false) }}" class="btn btn-outline-secondary">
                    Kembali ke Daftar Set
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/minigame-theme.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const rawPairs = @json($pairsPayload);
            const leftCol = document.getElementById('muLeftColumn');
            const rightCol = document.getElementById('muRightColumn');
            const matchedEl = document.getElementById('muMatchedCount');
            const totalEl = document.getElementById('muTotalCount');
            const scoreEl = document.getElementById('muScoreValue');
            const timerEl = document.getElementById('muTimerValue');
            const statusBanner = document.getElementById('muStatusBanner');
            const finishCard = document.getElementById('muFinishCard');
            const finalScoreEl = document.getElementById('muFinalScore');
            const finalTimeEl = document.getElementById('muFinalTime');
            const mistakesEl = document.getElementById('muMistakesValue');

            const cardAccents = ['mu-accent-1', 'mu-accent-2', 'mu-accent-3', 'mu-accent-4', 'mu-accent-5'];

            let selectedLeft = null;
            let selectedRight = null;
            let matchedKeys = new Set();
            let score = 0;
            let mistakes = 0;
            let seconds = 0;
            let timerInterval = null;
            let lockBoard = false;

            function shuffleArray(items) {
                const arr = items.slice();
                for (let i = arr.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    [arr[i], arr[j]] = [arr[j], arr[i]];
                }
                return arr;
            }

            function formatTime(sec) {
                const m = String(Math.floor(sec / 60)).padStart(2, '0');
                const s = String(sec % 60).padStart(2, '0');
                return `${m}:${s}`;
            }

            function startTimer() {
                clearInterval(timerInterval);
                seconds = 0;
                timerEl.textContent = '00:00';
                timerInterval = setInterval(() => {
                    seconds += 1;
                    timerEl.textContent = formatTime(seconds);
                }, 1000);
            }

            function renderCard(item, side, index) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `mu-tile ${cardAccents[index % cardAccents.length]}`;
                btn.dataset.pairKey = item.pair_key;
                btn.dataset.side = side;

                const textMain = side === 'left' ? item.left_text : item.right_text;
                const textSub = side === 'left' ? item.left_subtext : item.right_subtext;
                const imgUrl = side === 'left' ? item.left_image_url : item.right_image_url;

                let inner = '<div class="mu-tile-body">';
                if (imgUrl) {
                    inner += `<img src="${imgUrl}" alt="" class="mu-tile-img">`;
                }
                inner += '<div class="mu-tile-texts">';
                inner += `<div class="mu-tile-main">${escapeHtml(textMain || '')}</div>`;
                if (textSub) {
                    inner += `<div class="mu-tile-sub">${escapeHtml(textSub)}</div>`;
                }
                inner += '</div></div>';

                btn.innerHTML = inner;
                btn.addEventListener('click', () => handleTileClick(btn));
                return btn;
            }

            function escapeHtml(str) {
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function clearSelection() {
                document.querySelectorAll('.mu-tile.is-selected').forEach((el) => {
                    el.classList.remove('is-selected');
                });
                selectedLeft = null;
                selectedRight = null;
            }

            function handleTileClick(tile) {
                if (lockBoard || tile.classList.contains('is-matched')) return;

                const side = tile.dataset.side;
                if (side === 'left') {
                    if (selectedLeft === tile) {
                        tile.classList.remove('is-selected');
                        selectedLeft = null;
                        return;
                    }
                    document.querySelectorAll('#muLeftColumn .mu-tile.is-selected').forEach((el) => el.classList.remove('is-selected'));
                    tile.classList.add('is-selected');
                    selectedLeft = tile;
                } else {
                    if (selectedRight === tile) {
                        tile.classList.remove('is-selected');
                        selectedRight = null;
                        return;
                    }
                    document.querySelectorAll('#muRightColumn .mu-tile.is-selected').forEach((el) => el.classList.remove('is-selected'));
                    tile.classList.add('is-selected');
                    selectedRight = tile;
                }

                if (selectedLeft && selectedRight) {
                    evaluateMatch();
                }
            }

            function evaluateMatch() {
                lockBoard = true;
                const leftKey = selectedLeft.dataset.pairKey;
                const rightKey = selectedRight.dataset.pairKey;

                if (leftKey === rightKey) {
                    selectedLeft.classList.remove('is-selected');
                    selectedRight.classList.remove('is-selected');
                    selectedLeft.classList.add('is-matched');
                    selectedRight.classList.add('is-matched');

                    matchedKeys.add(leftKey);
                    score += 100;
                    scoreEl.textContent = String(score);
                    matchedEl.textContent = String(matchedKeys.size);
                    statusBanner.className = 'alert alert-success py-2 px-3 small mb-3';
                    statusBanner.textContent = 'Pasangan cocok! (+100 poin)';

                    clearSelection();
                    lockBoard = false;

                    if (matchedKeys.size === rawPairs.length) {
                        clearInterval(timerInterval);
                        finalScoreEl.textContent = String(score);
                        finalTimeEl.textContent = formatTime(seconds);
                        mistakesEl.textContent = String(mistakes);
                        finishCard.classList.remove('d-none');
                    }
                } else {
                    mistakes += 1;
                    score = Math.max(0, score - 20);
                    scoreEl.textContent = String(score);
                    selectedLeft.classList.add('is-wrong');
                    selectedRight.classList.add('is-wrong');
                    statusBanner.className = 'alert alert-danger py-2 px-3 small mb-3';
                    statusBanner.textContent = 'Belum cocok, coba pasangan lain!';

                    const lTile = selectedLeft;
                    const rTile = selectedRight;
                    setTimeout(() => {
                        lTile.classList.remove('is-wrong', 'is-selected');
                        rTile.classList.remove('is-wrong', 'is-selected');
                        clearSelection();
                        lockBoard = false;
                    }, 550);
                }
            }

            function initGame() {
                matchedKeys = new Set();
                score = 0;
                mistakes = 0;
                selectedLeft = null;
                selectedRight = null;
                lockBoard = false;

                totalEl.textContent = String(rawPairs.length);
                matchedEl.textContent = '0';
                scoreEl.textContent = '0';
                finishCard.classList.add('d-none');
                statusBanner.className = 'alert alert-light border py-2 px-3 small mb-3';
                statusBanner.innerHTML = 'Klik kartu di <strong>Kolom Kiri</strong>, lalu klik pasangan yang cocok di <strong>Kolom Kanan</strong>.';

                leftCol.innerHTML = '';
                rightCol.innerHTML = '';

                const shuffledLeft = shuffleArray(rawPairs);
                const shuffledRight = shuffleArray(rawPairs);

                shuffledLeft.forEach((item, idx) => {
                    leftCol.appendChild(renderCard(item, 'left', idx));
                });

                shuffledRight.forEach((item, idx) => {
                    rightCol.appendChild(renderCard(item, 'right', idx));
                });

                startTimer();
            }

            document.getElementById('muRestartBtn')?.addEventListener('click', initGame);
            document.getElementById('muPlayAgainBtn')?.addEventListener('click', initGame);

            initGame();
        });
    </script>
@endpush
