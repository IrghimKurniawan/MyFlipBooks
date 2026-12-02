
export function createVideoHotspotManager(
    reader,
    stopAudio = () => { }
) {

    let hotspots = [];

    try {
        hotspots = JSON.parse(
            reader.dataset.videoHotspots || '[]'
        );

        if (!Array.isArray(hotspots)) hotspots = [];

    } catch (error) {
        console.error('Video hotspot data error:', error);
    }

    const modalElement = document.getElementById('videoPlayerModal');
    const playerContent = document.getElementById('videoPlayerContent');
    const playerTitle = document.getElementById('videoPlayerTitle');

    const placementMode = document.getElementById('videoPlacementMode');
    const audioPlacement = document.getElementById('audioPlacementMode');
    const status = document.getElementById('videoHotspotStatus');

    const sizeInput = document.getElementById('videoHotspotSize');
    const sizeValue = document.getElementById('videoSizeValue');

    let modalInstance = null;
    let pageFlip = null;
    let pendingPage = null;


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
    // HOTSPOT SIZE
    // ============================

    function syncSize() {

        if (sizeInput && sizeValue) {

            sizeValue.textContent =
                `${sizeInput.value} px`;
        }
    }

    sizeInput?.addEventListener('input', syncSize);

    syncSize();


    // ============================
    // CLEAR VIDEO PLAYER
    // ============================

    function clearPlayer() {

        const video = playerContent?.querySelector('video');

        if (video) {

            video.pause();

            video.removeAttribute('src');

            video.load();
        }

        playerContent?.replaceChildren();
    }


    function stop() {

        clearPlayer();

        modalInstance?.hide();
    }


    // ============================
    // OPEN LOCAL VIDEO
    // ============================

    function openVideo(item) {

        if (
            !modalElement ||
            !playerContent ||
            !playerTitle ||
            !window.bootstrap?.Modal
        ) {

            setStatus(
                'Video modal atau Bootstrap belum tersedia.',
                true
            );

            console.error(
                'Video modal atau Bootstrap belum tersedia.'
            );

            return;
        }

        stopAudio();

        clearPlayer();

        playerTitle.textContent = item.title;

        const video = document.createElement('video');

        video.controls = true;

        video.playsInline = true;

        video.preload = 'metadata';

        video.className = 'book-video-player';

        video.setAttribute(
            'controlsList',
            'nodownload'
        );

        video.addEventListener('error', () => {

            if (
                video.parentElement !== playerContent ||
                !video.getAttribute('src')
            ) return;

            console.error('Video error:', video.error);

            setStatus(
                'Video gagal dimuat. Cek file atau codec MP4.',
                true
            );

            const message = document.createElement('p');

            message.className = 'text-white small p-3';

            message.textContent =
                'Video gagal dimuat. Periksa file atau codec MP4.';

            playerContent.replaceChildren(message);
        });

        video.src = item.url;

        playerContent.appendChild(video);

        modalInstance = window.bootstrap.Modal
            .getOrCreateInstance(modalElement);

        modalInstance.show();
    }


    // Stop video ketika modal ditutup

    modalElement?.addEventListener(
        'hide.bs.modal',
        clearPlayer
    );

    modalElement?.addEventListener(
        'shown.bs.modal',
        () => {

            if (!playerContent?.hasChildNodes()) {

                modalInstance?.hide();
            }
        }
    );


    // ============================
    // RENDER VIDEO HOTSPOTS
    // ============================

    function mount(pageElement, pageNumber) {

        const pageVideos = hotspots.filter(
            item => Number(item.page) === Number(pageNumber)
        );

        pageVideos.forEach(item => {

            const button = document.createElement('button');

            button.type = 'button';

            button.className = 'video-hotspot';

            button.title = item.title;

            button.draggable = false;

            button.dataset.videoId = item.id;

            button.setAttribute(
                'aria-label',
                'Play video ' + item.title
            );

            button.innerHTML =
                '<i class="bi bi-camera-video-fill"></i>';

            item.x = Number(item.x ?? 50);

            item.y = Number(item.y ?? 50);

            button.style.setProperty(
                '--video-size',
                `${Number(item.size) || 42}px`
            );


            function updatePosition() {

                button.style.left = `${item.x}%`;

                button.style.top = `${item.y}%`;
            }

            updatePosition();

            pageElement.appendChild(button);


            // ============================
            // PREVENT PAGEFLIP CONFLICT
            // ============================

            [
                'mousedown',
                'mousemove',
                'mouseup',
                'touchstart',
                'touchmove',
                'touchend',
                'touchcancel',
                'dblclick',
                'dragstart'

            ].forEach(name => {

                button.addEventListener(name, event => {

                    event.stopPropagation();

                    if (name === 'dragstart') {

                        event.preventDefault();
                    }
                });
            });


            // ============================
            // OPEN VIDEO ON CLICK
            // ============================

            button.addEventListener('click', event => {

                event.preventDefault();

                event.stopPropagation();

                if (
                    placementMode?.checked ||
                    audioPlacement?.checked
                ) return;

                openVideo(item);
            });


            // ============================
            // DRAG VARIABLES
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
                    drag ||
                    event.button !== 0
                ) return;

                event.preventDefault();

                const rect =
                    button.getBoundingClientRect();

                drag = {

                    pointerId: event.pointerId,

                    oldX: item.x,

                    oldY: item.y,

                    offsetX:
                        event.clientX -
                        (rect.left + rect.width / 2),

                    offsetY:
                        event.clientY -
                        (rect.top + rect.height / 2),
                };

                button.setPointerCapture(event.pointerId);

                button.classList.add('video-dragging');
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

                item.x = Math.min(95, Math.max(5, x));

                item.y = Math.min(95, Math.max(5, y));

                updatePosition();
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

                button.classList.remove('video-dragging');

                if (button.hasPointerCapture(event.pointerId)) {

                    button.releasePointerCapture(
                        event.pointerId
                    );
                }

                if (
                    item.x === previous.oldX &&
                    item.y === previous.oldY
                ) return;

                saving = true;

                setStatus('Menyimpan posisi video...');

                try {

                    const response = await fetch(
                        item.positionUrl,
                        {
                            method: 'PATCH',

                            headers: {

                                'Content-Type': 'application/json',

                                'Accept': 'application/json',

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

                    item.x = Number(result.position_x);

                    item.y = Number(result.position_y);

                    updatePosition();

                    setStatus(
                        'Posisi video berhasil disimpan.'
                    );

                } catch (error) {

                    item.x = previous.oldX;

                    item.y = previous.oldY;

                    updatePosition();

                    console.error(
                        'Video position error:',
                        error
                    );

                    setStatus(
                        'Gagal menyimpan posisi video.',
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

                if (
                    !drag ||
                    drag.pointerId !== event.pointerId
                ) return;

                item.x = drag.oldX;

                item.y = drag.oldY;

                drag = null;

                updatePosition();

                button.classList.remove(
                    'video-dragging'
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
    // GO TO PAGE
    // ============================

    function goToPage(pageNumber) {

        const page = Number(pageNumber) - 1;

        if (
            !Number.isInteger(page) ||
            page < 0
        ) return;

        // Jika PDF belum selesai dirender,
        // simpan halaman tujuan terlebih dahulu.

        if (!pageFlip) {

            pendingPage = pageNumber;

            setStatus(
                'PDF masih diproses. Halaman akan dibuka setelah siap.'
            );

            return;
        }

        if (page >= pageFlip.getPageCount()) return;

        document.getElementById('readTool')?.click();

        pageFlip.turnToPage(page);

        setStatus(`Halaman ${page + 1} dibuka.`);
    }


    // ============================
    // NAVIGATION EVENTS
    // ============================

    const pageSelect = document.getElementById(
        'videoPageNumber'
    );

    pageSelect?.addEventListener('change', () => {

        goToPage(pageSelect.value);
    });


    document.querySelectorAll('.video-go-page')
        .forEach(button => {

            button.addEventListener('click', () => {

                goToPage(button.dataset.page);
            });
        });


    // ============================
    // PAGEFLIP INTEGRATION
    // ============================

    function connectPageFlip(instance) {

        pageFlip = instance;

        pageFlip.on('flip', stop);

        console.log(
            'Video hotspots connected:',
            hotspots.length
        );

        if (pendingPage !== null) {

            const page = pendingPage;

            pendingPage = null;

            goToPage(page);
        }
    }


    // ============================
    // EDIT HOTSPOT MODE
    // ============================

    function updatePlacementMode() {

        const editing = Boolean(
            placementMode?.checked
        );

        reader.classList.toggle(
            'video-edit-mode',
            editing
        );

        if (editing) {

            // Matikan mode edit audio

            if (audioPlacement?.checked) {

                audioPlacement.checked = false;

                audioPlacement.dispatchEvent(
                    new Event('change')
                );
            }

            // Pindah otomatis ke Read Tool

            document.getElementById('readTool')?.click();

            stopAudio();

            stop();

            setStatus(
                'Drag ikon video untuk mengatur posisi.'
            );

        } else {

            setStatus(
                'Preview mode. Klik ikon untuk membuka video.'
            );
        }
    }

    placementMode?.addEventListener(
        'change',
        updatePlacementMode
    );


    // Matikan edit video ketika edit audio diaktifkan

    audioPlacement?.addEventListener('change', () => {

        if (
            audioPlacement.checked &&
            placementMode?.checked
        ) {

            placementMode.checked = false;

            updatePlacementMode();
        }
    });


    reader.classList.toggle(
        'video-edit-mode',
        Boolean(placementMode?.checked)
    );


    // ============================
    // EXPORT FUNCTIONS
    // ============================

    return {
        mount,
        stop,
        connectPageFlip,
    };
}
