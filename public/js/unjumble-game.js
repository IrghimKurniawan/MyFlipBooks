document.addEventListener('DOMContentLoaded', function () {
    const app = document.getElementById('unjumbleApp');
    if (!app) return;

    const rounds = JSON.parse(app.dataset.rounds || '[]');
    if (!Array.isArray(rounds) || rounds.length === 0) return;

    const roundLabel = document.getElementById('ujRoundLabel');
    const correctCountEl = document.getElementById('ujCorrectCount');
    const scoreValueEl = document.getElementById('ujScoreValue');
    const timerValueEl = document.getElementById('ujTimerValue');
    const clueBox = document.getElementById('ujClueBox');
    const answerZone = document.getElementById('ujAnswerZone');
    const bankZone = document.getElementById('ujBankZone');
    const feedbackEl = document.getElementById('ujFeedback');
    const checkBtn = document.getElementById('ujCheckBtn');
    const nextBtn = document.getElementById('ujNextBtn');
    const resetRoundBtn = document.getElementById('ujResetRoundBtn');
    const activeStage = document.getElementById('ujActiveStage');
    const summaryStage = document.getElementById('ujSummaryStage');
    const playAgainBtn = document.getElementById('ujPlayAgainBtn');

    let currentIdx = 0;
    let correctSentences = 0;
    let score = 0;
    let elapsedSeconds = 0;
    let roundSolved = false;
    let draggedTile = null;

    const timerInterval = setInterval(function () {
        elapsedSeconds += 1;
        const mins = String(Math.floor(elapsedSeconds / 60)).padStart(2, '0');
        const secs = String(elapsedSeconds % 60).padStart(2, '0');
        timerValueEl.textContent = `${mins}:${secs}`;
    }, 1000);

    function shuffledIndices(len) {
        const arr = Array.from({ length: len }, (_, i) => i);
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [arr[i], arr[j]] = [arr[j], arr[i]];
        }
        if (len > 1 && arr.every((val, idx) => val === idx)) {
            [arr[0], arr[1]] = [arr[1], arr[0]];
        }
        return arr;
    }

    function createTile(word, correctIndex, idSuffix) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'uj-tile';
        btn.dataset.correctIndex = String(correctIndex);
        btn.dataset.tileId = `${currentIdx}-${idSuffix}`;
        btn.textContent = word;
        btn.draggable = true;

        btn.addEventListener('dragstart', function (e) {
            if (btn.classList.contains('is-correct')) {
                e.preventDefault();
                return;
            }
            draggedTile = btn;
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', btn.dataset.tileId);
            }
        });

        btn.addEventListener('dragend', function () {
            draggedTile = null;
        });

        btn.addEventListener('click', function () {
            if (btn.classList.contains('is-correct') || roundSolved) return;
            btn.classList.remove('is-wrong-bounce');
            if (btn.parentElement === bankZone) {
                answerZone.appendChild(btn);
            } else {
                bankZone.appendChild(btn);
            }
            feedbackEl.textContent = '';
        });

        return btn;
    }

    function bindDropZone(zone) {
        zone.addEventListener('dragover', function (e) {
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
        });

        zone.addEventListener('drop', function (e) {
            e.preventDefault();
            if (!draggedTile || draggedTile.classList.contains('is-correct') || roundSolved) return;
            draggedTile.classList.remove('is-wrong-bounce');
            zone.appendChild(draggedTile);
            feedbackEl.textContent = '';
        });
    }

    bindDropZone(answerZone);
    bindDropZone(bankZone);

    function loadRound(idx) {
        currentIdx = idx;
        roundSolved = false;
        answerZone.innerHTML = '';
        bankZone.innerHTML = '';
        feedbackEl.textContent = '';
        feedbackEl.className = 'mt-3 small fw-semibold';
        nextBtn.classList.add('d-none');
        checkBtn.disabled = false;

        const round = rounds[currentIdx];
        roundLabel.textContent = `${currentIdx + 1} / ${rounds.length}`;
        clueBox.textContent = round.clue_text || 'Susun potongan kata berikut sesuai urutan tata bahasa.';

        const order = shuffledIndices(round.tiles.length);
        order.forEach(function (correctIdx, pos) {
            bankZone.appendChild(createTile(round.tiles[correctIdx], correctIdx, pos));
        });
    }

    function checkSequence() {
        if (roundSolved) return;

        const round = rounds[currentIdx];
        const placedTiles = Array.from(answerZone.querySelectorAll('.uj-tile'));

        if (placedTiles.length !== round.tiles.length) {
            feedbackEl.textContent = 'Pindahkan semua potongan kata ke area susunan terlebih dahulu.';
            feedbackEl.className = 'mt-3 small fw-semibold text-warning-emphasis';
            return;
        }

        let allMatch = true;
        placedTiles.forEach(function (tile, slotIdx) {
            const expectedIdx = Number(tile.dataset.correctIndex);
            tile.classList.remove('is-wrong-bounce');
            if (expectedIdx === slotIdx) {
                tile.classList.add('is-correct');
                tile.draggable = false;
            } else {
                allMatch = false;
                tile.classList.add('is-wrong-bounce');
                setTimeout(function () {
                    tile.classList.remove('is-wrong-bounce');
                    bankZone.appendChild(tile);
                }, 280);
            }
        });

        if (allMatch) {
            roundSolved = true;
            correctSentences += 1;
            const speedBonus = Math.max(10, 60 - Math.min(45, Math.floor(elapsedSeconds / 3)));
            score += 100 + speedBonus;
            correctCountEl.textContent = String(correctSentences);
            scoreValueEl.textContent = String(score);
            feedbackEl.textContent = `Benar! "${round.sentence_text}"`;
            feedbackEl.className = 'mt-3 small fw-semibold text-success';
            checkBtn.disabled = true;
            nextBtn.classList.remove('d-none');
        } else {
            feedbackEl.textContent = 'Ada posisi kata yang belum tepat. Kata yang salah dikembalikan ke bank kata.';
            feedbackEl.className = 'mt-3 small fw-semibold text-danger';
        }
    }

    checkBtn?.addEventListener('click', checkSequence);

    resetRoundBtn?.addEventListener('click', function () {
        if (summaryStage && !summaryStage.classList.contains('d-none')) return;
        loadRound(currentIdx);
    });

    nextBtn?.addEventListener('click', function () {
        if (currentIdx + 1 < rounds.length) {
            loadRound(currentIdx + 1);
        } else {
            clearInterval(timerInterval);
            activeStage.classList.add('d-none');
            summaryStage.classList.remove('d-none');
            document.getElementById('ujFinalCorrect').textContent = String(correctSentences);
            document.getElementById('ujFinalTotal').textContent = String(rounds.length);
            document.getElementById('ujFinalTime').textContent = timerValueEl.textContent;
            document.getElementById('ujFinalScore').textContent = String(score);
        }
    });

    playAgainBtn?.addEventListener('click', function () {
        window.location.reload();
    });

    loadRound(0);
});