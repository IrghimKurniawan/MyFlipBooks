
export function createAudioHotspotManager(reader) {

    const hotspots = JSON.parse(
        reader.dataset.audioHotspots || '[]'
    );

    const player = document.getElementById('bookAudioPlayer');
    const playerBar = document.getElementById('audioPlayerBar');
    const playerTitle = document.getElementById('audioPlayingTitle');
    const closePlayer = document.getElementById('closeAudioPlayer');

    const placementMode = document.getElementById(
        'audioPlacementMode'
    );

    const status = document.getElementById(
        'audioHotspotStatus'
    );

    const buttons = new Map();

    let currentAudio = null;


    // ============================
    // STATUS MESSAGE
    // ============================

    function setStatus(message, error = false) {

        if (!status) return;

        status.textContent = message;

        status.className = error
            ? 'small mt-2 text-danger'
            : 'small mt-2 text-success';
    }


    // ============================
    // UPDATE PLAY / PAUSE ICON
    // ============================

    function updateIcons() {

        buttons.forEach((button, id) => {

            const isPlaying =
                currentAudio?.id === id &&
                !player.paused &&
                !player.ended;

            button.innerHTML = isPlaying
                ? '<i class="bi bi-pause-fill"></i>'
                : '<i class="bi bi-play-fill"></i>';

            button.classList.toggle(
                'audio-is-playing',
                isPlaying
            );

            button.setAttribute(
                'aria-pressed',
                String(isPlaying)
            );
        });
    }


    // ============================
    // STOP AUDIO
    // ============================

    function stop() {

        if (!player) return;

        player.pause();

        if (player.readyState > 0) {

            player.currentTime = 0;
        }

        currentAudio = null;

        playerBar.hidden = true;

        updateIcons();
    }


    // ============================
    // PLAY / PAUSE AUDIO
    // ============================

    async function toggleAudio(item) {

        if (!player) return;

        // Pause audio yang sedang diputar

        if (
            currentAudio?.id === item.id &&
            !player.paused
        ) {

            player.pause();

            return;
        }

        // Ganti audio jika berbeda

        if (currentAudio?.id !== item.id) {

            player.pause();

            currentAudio = item;

            player.src = item.url;

            player.loop = item.loop;

            playerTitle.textContent = item.title;
        }

        playerBar.hidden = false;

        try {

            await player.play();

        } catch (error) {

            if (
                currentAudio?.id === item.id &&
                error.name !== 'AbortError'
            ) {

                console.error('Audio error:', error);

                playerTitle.textContent =
                    'Gagal memutar: ' + item.title;

                setStatus(
                    'Audio gagal diputar.',
                    true
                );
            }
        }

        updateIcons();
    }


    // ============================
    // CREATE HOTSPOTS PER PAGE
    // ============================

    function mount(pageElement, pageNumber) {

        if (!player) return;

        const pageAudios = hotspots.filter(
            item => Number(item.page) === pageNumber
        );

        pageAudios.forEach(item => {

            const button = document.createElement('button');

            button.type = 'button';

            button.className = 'audio-hotspot';

            button.title = item.title;

            button.setAttribute(
                'aria-label',
                'Play or pause ' + item.title
            );

            button.setAttribute(
                'aria-pressed',
                'false'
            );

            button.innerHTML =
                '<i class="bi bi-play-fill"></i>';

            button.style.left = `${item.x}%`;

            button.style.top = `${item.y}%`;

            button.draggable = false;

            buttons.set(item.id, button);

            pageElement.appendChild(button);


            // ============================
            // PREVENT PAGE FLIP CONFLICT
            // ============================

            [
                'mousedown',
                'mousemove',
                'mouseup',
                'touchstart',
                'touchmove',
                'touchend',
                'touchcancel',
                'dblclick'

            ].forEach(eventName => {

                button.addEventListener(
                    eventName,
                    event => event.stopPropagation()
                );
            });


            // ============================
            // PLAY AUDIO ON CLICK
            // ============================

            button.addEventListener('click', event => {

                event.preventDefault();

                event.stopPropagation();

                // Jangan play ketika edit posisi

                if (placementMode?.checked) return;

                toggleAudio(item);
            });


            // ============================
            // DRAG HOTSPOT VARIABLES
            // ============================

            let drag = null;

            let saving = false;


            // ============================
            // POINTER DOWN
            // ============================

            button.addEventListener('pointerdown', event => {

                event.stopPropagation();

                if (
                    !placementMode?.checked ||
                    saving ||
                    event.button !== 0
                ) return;

                event.preventDefault();

                const buttonRect =
                    button.getBoundingClientRect();

                drag = {

                    pointerId: event.pointerId,

                    oldX: item.x,

                    oldY: item.y,

                    offsetX:
                        event.clientX -
                        (buttonRect.left + buttonRect.width / 2),

                    offsetY:
                        event.clientY -
                        (buttonRect.top + buttonRect.height / 2),
                };

                button.setPointerCapture(
                    event.pointerId
                );

                button.classList.add(
                    'audio-dragging'
                );
            });


            // ============================
            // POINTER MOVE
            // ============================

            button.addEventListener('pointermove', event => {

                if (
                    !drag ||
                    drag.pointerId !== event.pointerId
                ) return;

                event.preventDefault();

                event.stopPropagation();

                const rect =
                    pageElement.getBoundingClientRect();

                if (!rect.width || !rect.height) return;

                // Konversi koordinat menjadi persentase

                const x = (
                    (
                        event.clientX -
                        rect.left -
                        drag.offsetX
                    ) / rect.width
                ) * 100;

                const y = (
                    (
                        event.clientY -
                        rect.top -
                        drag.offsetY
                    ) / rect.height
                ) * 100;

                // Batasi posisi agar tetap di halaman

                item.x = Math.min(
                    95,
                    Math.max(5, x)
                );

                item.y = Math.min(
                    95,
                    Math.max(5, y)
                );

                // Update posisi hotspot

                button.style.left = `${item.x}%`;

                button.style.top = `${item.y}%`;
            });


            // ============================
            // POINTER UP
            // SAVE POSITION TO DATABASE
            // ============================

            button.addEventListener('pointerup', async event => {

                event.stopPropagation();

                if (
                    !drag ||
                    drag.pointerId !== event.pointerId
                ) return;

                const previous = drag;

                drag = null;

                button.classList.remove(
                    'audio-dragging'
                );

                if (
                    button.hasPointerCapture(event.pointerId)
                ) {

                    button.releasePointerCapture(
                        event.pointerId
                    );
                }

                // Tidak perlu simpan jika tidak bergerak

                if (
                    item.x === previous.oldX &&
                    item.y === previous.oldY
                ) return;

                saving = true;

                setStatus(
                    'Menyimpan posisi audio...'
                );

                try {

                    const response = await fetch(
                        item.positionUrl,
                        {
                            method: 'PATCH',

                            headers: {

                                'Content-Type':
                                    'application/json',

                                'Accept':
                                    'application/json',

                                'X-CSRF-TOKEN':
                                    reader.dataset.csrfToken,
                            },

                            body: JSON.stringify({

                                position_x:
                                    Number(item.x.toFixed(2)),

                                position_y:
                                    Number(item.y.toFixed(2)),
                            }),
                        }
                    );

                    if (!response.ok) {

                        throw new Error(
                            `HTTP ${response.status}`
                        );
                    }

                    const result = await response.json();

                    item.x = Number(
                        result.position_x
                    );

                    item.y = Number(
                        result.position_y
                    );

                    button.style.left =
                        `${item.x}%`;

                    button.style.top =
                        `${item.y}%`;

                    setStatus(
                        'Posisi audio berhasil disimpan.'
                    );

                } catch (error) {

                    // Kembalikan posisi jika gagal simpan

                    item.x = previous.oldX;

                    item.y = previous.oldY;

                    button.style.left =
                        `${item.x}%`;

                    button.style.top =
                        `${item.y}%`;

                    console.error(
                        'Audio position error:',
                        error
                    );

                    setStatus(
                        'Gagal menyimpan posisi audio.',
                        true
                    );

                } finally {

                    saving = false;
                }
            });


            // ============================
            // CANCEL DRAG
            // ============================

            function cancelDrag(event) {

                event.stopPropagation();

                if (!drag) return;

                item.x = drag.oldX;

                item.y = drag.oldY;

                drag = null;

                button.style.left =
                    `${item.x}%`;

                button.style.top =
                    `${item.y}%`;

                button.classList.remove(
                    'audio-dragging'
                );
            }

            button.addEventListener(
                'pointercancel',
                cancelDrag
            );

            button.addEventListener(
                'lostpointercapture',
                cancelDrag
            );

        });
    }


    // ============================
    // PAGEFLIP INTEGRATION
    // ============================

    function connectPageFlip(pageFlip) {

        // Stop audio ketika pindah halaman

        pageFlip.on('flip', () => stop());

        const pageSelect = document.getElementById(
            'audioPageNumber'
        );

        pageSelect?.addEventListener('change', () => {

            const page =
                Number(pageSelect.value) - 1;

            if (
                page >= 0 &&
                page < pageFlip.getPageCount()
            ) {

                pageFlip.turnToPage(page);
            }
        });


        // Navigasi ke halaman audio

        document.querySelectorAll('.audio-go-page')
            .forEach(button => {

                button.addEventListener('click', () => {

                    const page =
                        Number(button.dataset.page) - 1;

                    if (
                        page >= 0 &&
                        page < pageFlip.getPageCount()
                    ) {

                        pageFlip.turnToPage(page);
                    }
                });
            });
    }


    // ============================
    // PLAYER EVENTS
    // ============================

    player?.addEventListener(
        'play',
        updateIcons
    );

    player?.addEventListener(
        'pause',
        updateIcons
    );

    player?.addEventListener(
        'ended',
        updateIcons
    );

    closePlayer?.addEventListener(
        'click',
        stop
    );


    // ============================
    // EDIT HOTSPOT MODE
    // ============================

    placementMode?.addEventListener('change', () => {

        const isEditing = placementMode.checked;

        reader.classList.toggle(
            'audio-edit-mode',
            isEditing
        );

        if (isEditing) {

            // Otomatis pindah ke Read Tool
            // agar tidak bentrok dengan anotasi

            document.getElementById(
                'readTool'
            )?.click();

            stop();

            setStatus(
                'Drag ikon audio untuk mengatur posisi.'
            );

        } else {

            setStatus(
                'Preview mode. Klik ikon untuk memutar audio.'
            );
        }
    });


    // ============================
    // EXPORT FUNCTIONS
    // ============================

    return {
        mount,
        stop,
        connectPageFlip,
    };
}
