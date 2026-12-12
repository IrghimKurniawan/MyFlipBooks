document.addEventListener('DOMContentLoaded', () => {
    initDeckFormRepeater();
    initFlashcardPlayer();
});

function initDeckFormRepeater() {
    const container = document.getElementById('fcCardsContainer');
    const addBtn = document.getElementById('fcAddCardBtn');
    const template = document.getElementById('fcCardTemplate');

    if (!container || !addBtn || !template) return;

    let cardIndex = container.querySelectorAll('.fc-repeater-item').length;

    const refreshNumbers = () => {
        container.querySelectorAll('.fc-repeater-item').forEach((item, idx) => {
            const badge = item.querySelector('.fc-card-number');
            if (badge) badge.textContent = `Kartu #${idx + 1}`;
        });
    };

    addBtn.addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(cardIndex));
        cardIndex += 1;

        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        const newItem = wrapper.firstElementChild;
        container.appendChild(newItem);
        refreshNumbers();

        const firstInput = newItem.querySelector('input');
        if (firstInput) firstInput.focus();
    });

    container.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('.fc-remove-card');
        if (!removeBtn) return;

        const items = container.querySelectorAll('.fc-repeater-item');
        if (items.length <= 1) {
            alert('Minimal harus ada 1 kartu dalam deck.');
            return;
        }

        removeBtn.closest('.fc-repeater-item')?.remove();
        refreshNumbers();
    });
}

function initFlashcardPlayer() {
    const stage = document.getElementById('fcStageWrapper');
    const rawCards = window.flashcardDeckCards;

    if (!stage || !Array.isArray(rawCards) || rawCards.length === 0) return;

    let cards = [...rawCards];
    let currentIndex = 0;
    let isFlipped = false;
    const masteredIds = new Set();

    const scene = document.getElementById('fcCardScene');
    const frontMain = document.getElementById('fcFrontMain');
    const frontSub = document.getElementById('fcFrontSub');
    const backTitle = document.getElementById('fcBackTitle');
    const backDetail = document.getElementById('fcBackDetail');
    const backExample = document.getElementById('fcBackExample');

    const counterEl = document.getElementById('fcCounter');
    const scoreEl = document.getElementById('fcMasteredCount');
    const prevBtn = document.getElementById('fcPrevBtn');
    const nextBtn = document.getElementById('fcNextBtn');
    const flipBtn = document.getElementById('fcFlipBtn');
    const shuffleBtn = document.getElementById('fcShuffleBtn');
    const resetBtn = document.getElementById('fcResetBtn');
    const toggleSubBtn = document.getElementById('fcToggleSubBtn');
    const masteredBtn = document.getElementById('fcMasteredBtn');
    const fullscreenBtn = document.getElementById('fcFullscreenBtn');

    function setFlipped(flipped) {
        isFlipped = flipped;
        scene.classList.toggle('is-flipped', isFlipped);
    }

    function renderCard() {
        const card = cards[currentIndex];
        setFlipped(false);

        frontMain.textContent = card.front_main || '';
        

        if (card.front_sub) {
            frontSub.textContent = card.front_sub;
            frontSub.classList.remove('d-none');
        } else {
            frontSub.textContent = '';
            frontSub.classList.add('d-none');
        }

        backTitle.textContent = card.back_title || '';

        if (card.back_detail) {
            backDetail.textContent = card.back_detail;
            backDetail.classList.remove('d-none');
        } else {
            backDetail.textContent = '';
            backDetail.classList.add('d-none');
        }

        if (card.back_example) {
            backExample.textContent = card.back_example;
            backExample.classList.remove('d-none');
        } else {
            backExample.textContent = '';
            backExample.classList.add('d-none');
        }

        counterEl.textContent = `${currentIndex + 1} of ${cards.length}`;
        scoreEl.textContent = String(masteredIds.size);

        prevBtn.disabled = currentIndex === 0;
        nextBtn.disabled = currentIndex === cards.length - 1;

        const isMastered = masteredIds.has(card.id);
        masteredBtn.classList.toggle('btn-success', isMastered);
        masteredBtn.classList.toggle('btn-outline-success', !isMastered);
        masteredBtn.innerHTML = isMastered
            ? '<i class="bi bi-check-circle-fill me-1"></i> Sudah Paham'
            : '<i class="bi bi-check-circle me-1"></i> Tandai Paham';
    }

    scene.addEventListener('click', () => setFlipped(!isFlipped));
    flipBtn.addEventListener('click', () => setFlipped(!isFlipped));

    prevBtn.addEventListener('click', () => {
        if (currentIndex > 0) {
            currentIndex -= 1;
            renderCard();
        }
    });

    nextBtn.addEventListener('click', () => {
        if (currentIndex < cards.length - 1) {
            currentIndex += 1;
            renderCard();
        }
    });

    masteredBtn.addEventListener('click', () => {
        const card = cards[currentIndex];
        if (masteredIds.has(card.id)) {
            masteredIds.delete(card.id);
        } else {
            masteredIds.add(card.id);
        }
        renderCard();
    });

    shuffleBtn.addEventListener('click', () => {
        for (let i = cards.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [cards[i], cards[j]] = [cards[j], cards[i]];
        }
        currentIndex = 0;
        renderCard();
    });

    resetBtn.addEventListener('click', () => {
        cards = [...rawCards];
        masteredIds.clear();
        currentIndex = 0;
        renderCard();
    });

    toggleSubBtn.addEventListener('click', () => {
        const hidden = scene.classList.toggle('hide-sub');
        toggleSubBtn.innerHTML = hidden
            ? '<i class="bi bi-eye me-1"></i> Tampilkan Pelafalan'
            : '<i class="bi bi-eye-slash me-1"></i> Sembunyikan Pelafalan';
    });

    fullscreenBtn.addEventListener('click', async () => {
        if (!document.fullscreenElement) {
            await stage.requestFullscreen().catch(() => {});
        } else {
            await document.exitFullscreen().catch(() => {});
        }
    });

    document.addEventListener('keydown', (event) => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            return;
        }

        if (event.code === 'Space') {
            event.preventDefault();
            setFlipped(!isFlipped);
        } else if (event.key === 'ArrowRight' && currentIndex < cards.length - 1) {
            currentIndex += 1;
            renderCard();
        } else if (event.key === 'ArrowLeft' && currentIndex > 0) {
            currentIndex -= 1;
            renderCard();
        }
    });

    renderCard();
}
