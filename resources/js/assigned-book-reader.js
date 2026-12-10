import * as pdfjsLib from 'pdfjs-dist';
import { PageFlip } from 'page-flip';

document.addEventListener('DOMContentLoaded', async () => {

    const reader = document.getElementById('assignedBookReader');

    if (!reader) return;


    // ==================================
    // ASSET PROTECTION (ANTI KLIK KANAN, DRAG, SAVE, & PRINT)
    // ==================================

    function applyStudentAssetProtection(rootEl) {
        if (!rootEl) return;

        rootEl.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            e.stopPropagation();
        }, { capture: true });

        rootEl.addEventListener('dragstart', (e) => {
            e.preventDefault();
            e.stopPropagation();
        }, { capture: true });

        rootEl.addEventListener('selectstart', (e) => {
            e.preventDefault();
        }, { capture: true });

        rootEl.style.userSelect = 'none';
        rootEl.style.webkitUserSelect = 'none';
        rootEl.style.webkitTouchCallout = 'none';
    }

    applyStudentAssetProtection(reader);

    document.addEventListener('keydown', (e) => {
        if (!(e.ctrlKey || e.metaKey)) return;
        const k = e.key.toLowerCase();
        if (k === 's' || k === 'p') {
            e.preventDefault();
            e.stopPropagation();
        }
    }, { capture: true });


    // ==================================
    // ELEMENTS
    // ==================================

    const viewport = document.getElementById('abStage');
    const stage = document.getElementById('abSurface');
    const bookContainer = document.getElementById('abFlipbook');

    const status = document.getElementById('abStatus');
    const counter = document.getElementById('abCounter');
    const totalPages = document.getElementById('abTotalPages');

    const prevButton = document.getElementById('abPrev');
    const nextButton = document.getElementById('abNext');

    const sidePrev = document.getElementById('abSidePrev');
    const sideNext = document.getElementById('abSideNext');

    const zoomInButton = document.getElementById('abZoomIn');
    const fitButton = document.getElementById('abFit');
    const zoomValue = document.getElementById('abZoomValue');

    const fullscreenButton = document.getElementById('abFullscreen');

    const mediaMenu = document.getElementById('abMediaMenu');
    const noMedia = document.getElementById('abNoMedia');

    const mediaItems = reader.querySelectorAll('[data-media-page]');


    // ==================================
    // PDF WORKER
    // ==================================

    pdfjsLib.GlobalWorkerOptions.workerSrc =
        reader.dataset.workerUrl ||
        '/vendor/pdfjs/pdf.worker.min.mjs';


    // ==================================
    // STATE
    // ==================================

    let pdf = null;
    let pageFlip = null;

    let pageRatio = 1;

    let zoomLevel = 1;

    const MAX_ZOOM = 3;
    const ZOOM_STEP = 0.25;

    let resizeFrame = null;

    const pageElements = [];

    const renderedPages = new Map();
    const pendingPages = new Map();
    const failedPages = new Set();

    let wantedPages = new Set();

    let renderingNearby = false;


    // ==================================
    // ERROR HANDLER
    // ==================================

    function showError(message) {

        status.hidden = false;

        status.classList.add('sr-error');

        status.textContent = message;

    }


    // ==================================
    // CALCULATE FIT SIZE
    // ==================================

    function getFitSize() {

        const viewportWidth = viewport.clientWidth;
        const viewportHeight = viewport.clientHeight;

        const horizontalGap = viewportWidth < 768
            ? 64
            : 100;

        const verticalGap = 16;

        const availableWidth = Math.max(
            2,
            viewportWidth - horizontalGap
        );

        const availableHeight = Math.max(
            1,
            viewportHeight - verticalGap
        );

        const spreadRatio = pageRatio * 2;

        const height = Math.min(
            availableHeight,
            availableWidth / spreadRatio
        );

        const width = height * spreadRatio;

        return {
            width: Math.floor(width),
            height: Math.floor(height),
            horizontalGap,
            verticalGap,
            gapX: horizontalGap
        };

    }


    // ==================================
    // APPLY ZOOM & FIT
    // ==================================

    function applyZoom(resetScroll = false) {

        viewport.classList.toggle(
            'is-zoomed',
            zoomLevel > 1
        );

        const viewportWidth = viewport.clientWidth;
        const viewportHeight = viewport.clientHeight;

        if (!viewportWidth || !viewportHeight) return;

        const fit = getFitSize();

        const width = Math.max(
            2,
            Math.floor(fit.width * zoomLevel)
        );

        const height = Math.max(
            1,
            Math.floor(fit.height * zoomLevel)
        );

        const currentPage = pageFlip
            ? pageFlip.getCurrentPageIndex()
            : 0;

        const stageWidth = zoomLevel > 1
            ? Math.max(
                viewportWidth,
                width + fit.horizontalGap
            )
            : viewportWidth;

        const stageHeight = zoomLevel > 1
            ? Math.max(
                viewportHeight,
                height + fit.verticalGap
            )
            : viewportHeight;

        stage.style.width = `${stageWidth}px`;
        stage.style.height = `${stageHeight}px`;

        const sizeChanged =
            bookContainer.style.width !== `${width}px` ||
            bookContainer.style.height !== `${height}px`;

        bookContainer.style.width = `${width}px`;
        bookContainer.style.height = `${height}px`;

        bookContainer.style.minWidth = '0';
        bookContainer.style.minHeight = '0';
        bookContainer.style.maxWidth = 'none';
        bookContainer.style.maxHeight = 'none';

        const wrapper = bookContainer.querySelector(
            '.stf__wrapper'
        );

        const block = bookContainer.querySelector(
            '.stf__block'
        );

        [wrapper, block].forEach(element => {

            if (!element) return;

            element.style.width = '100%';
            element.style.height = '100%';
            element.style.paddingBottom = '0';

        });

        if (pageFlip && sizeChanged) {

            pageFlip.update();

            if (
                pageFlip.getCurrentPageIndex() !== currentPage
            ) {

                pageFlip.turnToPage(currentPage);

            }

        }

        zoomValue.textContent =
            `${Math.round(zoomLevel * 100)}%`;

        zoomInButton.disabled =
            !pageFlip || zoomLevel >= MAX_ZOOM;

        fitButton.disabled = !pageFlip;

        if (resetScroll || zoomLevel === 1) {

            viewport.scrollLeft = 0;
            viewport.scrollTop = 0;

        } else if (sizeChanged) {

            viewport.scrollLeft = Math.max(
                0,
                (viewport.scrollWidth -
                    viewport.clientWidth) / 2
            );

            viewport.scrollTop = Math.max(
                0,
                (viewport.scrollHeight -
                    viewport.clientHeight) / 2
            );

        }

    }


    // ==================================
    // ZOOM IN
    // ==================================

    zoomInButton.addEventListener('click', () => {

        if (!pageFlip) return;

        zoomLevel = Math.min(
            MAX_ZOOM,
            zoomLevel + ZOOM_STEP
        );

        applyZoom();

    });


    // ==================================
    // FIT TO SCREEN
    // ==================================

    fitButton.addEventListener('click', () => {

        if (!pageFlip) return;

        zoomLevel = 1;

        stage.style.width = '100%';
        stage.style.height = '100%';

        viewport.scrollLeft = 0;
        viewport.scrollTop = 0;

        cancelAnimationFrame(resizeFrame);

        resizeFrame = requestAnimationFrame(() => {

            applyZoom(true);

        });

    });


    // ==================================
    // FULLSCREEN
    // ==================================

    if (!reader.requestFullscreen) {

        fullscreenButton.disabled = true;

    }

    fullscreenButton.addEventListener('click', async () => {

        try {

            if (!document.fullscreenElement) {

                await reader.requestFullscreen();

            } else {

                await document.exitFullscreen();

            }

        } catch (error) {

            console.error('Fullscreen error:', error);

            alert('Fullscreen tidak tersedia pada browser ini.');

        }

    });

    document.addEventListener('fullscreenchange', () => {

        const isFullscreen =
            document.fullscreenElement === reader;

        fullscreenButton.innerHTML = isFullscreen

            ? '<i class="bi bi-fullscreen-exit me-1"></i> Exit Fullscreen'

            : '<i class="bi bi-arrows-fullscreen me-1"></i> Fullscreen';

        scheduleResize();

    });


    // ==================================
    // RENDER SINGLE PDF PAGE (HD + PROTECTED)
    // ==================================

    async function renderPage(index) {

        if (index < 0 || index >= pdf.numPages) return;

        if (renderedPages.has(index)) return;

        if (pendingPages.has(index)) {

            return pendingPages.get(index);

        }

        const task = (async () => {

            const page = await pdf.getPage(index + 1);

            const originalViewport = page.getViewport({
                scale: 1
            });

            const scale = 2000 / Math.max(
                originalViewport.width,
                originalViewport.height
            );

            const renderViewport = page.getViewport({
                scale
            });

            const canvas = document.createElement('canvas');

            canvas.width = Math.ceil(renderViewport.width);
            canvas.height = Math.ceil(renderViewport.height);

            canvas.style.pointerEvents = 'none';
            canvas.style.userSelect = 'none';
            canvas.style.webkitUserSelect = 'none';
            canvas.draggable = false;

            const context = canvas.getContext('2d', {
                alpha: false
            });

            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';

            await page.render({
                canvasContext: context,
                viewport: renderViewport
            }).promise;

            const element = pageElements[index];

            const placeholder = element.querySelector(
                '.sr-page-loading'
            );

            if (placeholder) {

                placeholder.hidden = true;

            }

            element.appendChild(canvas);

            renderedPages.set(index, canvas);

            page.cleanup();

        })();

        pendingPages.set(index, task);

        try {

            await task;

        } finally {

            pendingPages.delete(index);

        }

    }


    // ==================================
    // REMOVE UNUSED CANVAS
    // ==================================

    function releaseUnusedPages() {

        for (const [index, canvas] of renderedPages) {

            if (wantedPages.has(index)) continue;

            canvas.remove();

            canvas.width = 0;
            canvas.height = 0;

            renderedPages.delete(index);

            const placeholder = pageElements[index]
                ?.querySelector('.sr-page-loading');

            if (placeholder) {

                placeholder.hidden = false;

            }

        }

    }


    // ==================================
    // LAZY RENDERING (COVER AWARE)
    // ==================================

    async function renderNearbyPages(currentIndex) {

        // Dengan showCover: true, halaman 0 tampil tunggal (0),
        // lalu spread genap (1-2, 3-4, dst.), dan halaman terakhir jika genap.
        const spreadIndices = currentIndex === 0
            ? [0]
            : currentIndex % 2 === 1
                ? [currentIndex, currentIndex + 1]
                : [currentIndex - 1, currentIndex];

        const base = spreadIndices[0];

        const offsets = [
            0, 1, 2,
            3, 4,
            -2, -1,
            5, 6,
            -4, -3
        ];

        wantedPages = new Set(

            offsets
                .map(offset => base + offset)

                .filter(index =>
                    index >= 0 &&
                    index < pdf.numPages
                )

        );

        if (renderingNearby) return;

        renderingNearby = true;

        try {

            while (true) {

                releaseUnusedPages();

                const nextIndex = [...wantedPages].find(

                    index =>
                        !renderedPages.has(index) &&
                        !failedPages.has(index)

                );

                if (nextIndex === undefined) break;

                try {

                    await renderPage(nextIndex);

                } catch (error) {

                    console.error(
                        'Gagal render halaman:',
                        nextIndex + 1,
                        error
                    );

                    failedPages.add(nextIndex);

                    const placeholder =
                        pageElements[nextIndex]
                            ?.querySelector('.sr-page-loading');

                    if (placeholder) {

                        placeholder.textContent =
                            'Halaman gagal dimuat.';

                    }

                }

            }

        } finally {

            renderingNearby = false;

        }

    }


    // ==================================
    // AUDIO & VIDEO
    // ==================================

    function updateMedia(firstPage, lastPage) {

        let visibleMedia = 0;

        mediaItems.forEach(item => {

            const mediaPage = Number(item.dataset.mediaPage);

            const isCurrentPage =

                mediaPage >= firstPage &&
                mediaPage <= lastPage;

            item.hidden = !isCurrentPage;

            if (isCurrentPage) {

                visibleMedia++;

            } else {

                item.querySelectorAll('audio, video')
                    .forEach(media => media.pause());

            }

        });

        if (noMedia) {

            noMedia.hidden = visibleMedia > 0;

        }

    }

    mediaMenu?.addEventListener('toggle', () => {

        if (!mediaMenu.open) {

            mediaMenu.querySelectorAll('audio, video')
                .forEach(media => media.pause());

        }

    });


    // ==================================
    // UPDATE NAVIGATION (COVER AWARE)
    // ==================================

    function getVisiblePageRange(currentIndex, count) {
        if (count <= 0) return { firstPage: 1, lastPage: 1, isLastSpread: true };

        // Halaman 0 adalah cover depan (1 halaman saja)
        if (currentIndex === 0) {
            return {
                firstPage: 1,
                lastPage: 1,
                isLastSpread: count === 1
            };
        }

        // Halaman setelah cover berpasangan mulai indeks ganjil (1-2, 3-4, dst.)
        const spreadStartIndex = currentIndex % 2 === 1
            ? currentIndex
            : currentIndex - 1;

        const firstPage = spreadStartIndex + 1;
        const lastPage = Math.min(firstPage + 1, count);
        const isLastSpread = lastPage >= count;

        return { firstPage, lastPage, isLastSpread };
    }

    function updateNavigation() {

        if (!pageFlip) return;

        const count = pageFlip.getPageCount();

        const currentIndex =
            pageFlip.getCurrentPageIndex();

        const { firstPage, lastPage, isLastSpread } =
            getVisiblePageRange(currentIndex, count);

        counter.textContent =

            firstPage === lastPage

                ? `${firstPage}`

                : `${firstPage}–${lastPage}`;

        totalPages.textContent =
            `${count} halaman`;

        const isFirst = currentIndex === 0;

        prevButton.disabled = isFirst;
        sidePrev.disabled = isFirst;

        nextButton.disabled = isLastSpread;
        sideNext.disabled = isLastSpread;

        updateMedia(firstPage, lastPage);

        renderNearbyPages(currentIndex);

    }


    // ==================================
    // PAGE NAVIGATION
    // ==================================

    function previousPage() {

        if (!pageFlip || prevButton.disabled) return;

        pageFlip.flipPrev();

    }

    function nextPage() {

        if (!pageFlip || nextButton.disabled) return;

        pageFlip.flipNext();

    }

    prevButton.addEventListener('click', previousPage);

    nextButton.addEventListener('click', nextPage);

    sidePrev.addEventListener('click', previousPage);

    sideNext.addEventListener('click', nextPage);


    // ==================================
    // KEYBOARD NAVIGATION
    // ==================================

    document.addEventListener('keydown', event => {

        if (!pageFlip) return;

        if (event.target.closest?.(

            'input, textarea, select, button, a, audio, video, details, [contenteditable]'

        )) return;

        if (event.key === 'ArrowLeft') {

            event.preventDefault();

            previousPage();

        }

        if (event.key === 'ArrowRight') {

            event.preventDefault();

            nextPage();

        }

    });


    // ==================================
    // RESIZE HANDLER
    // ==================================

    let lastViewportWidth = 0;
    let lastViewportHeight = 0;

    function scheduleResize() {

        if (!pageFlip) return;

        cancelAnimationFrame(resizeFrame);

        resizeFrame = requestAnimationFrame(() => {

            const width = viewport.clientWidth;
            const height = viewport.clientHeight;

            if (!width || !height) return;

            if (
                width === lastViewportWidth &&
                height === lastViewportHeight
            ) {
                return;
            }

            lastViewportWidth = width;
            lastViewportHeight = height;

            applyZoom(zoomLevel === 1);

        });

    }


    // ==================================
    // INITIALIZE FLIPBOOK
    // ==================================

    try {

        pdf = await pdfjsLib.getDocument({

            url: reader.dataset.pdfUrl,

            isEvalSupported: false,

            enableXfa: false

        }).promise;

        const firstPage = await pdf.getPage(1);

        const firstViewport = firstPage.getViewport({
            scale: 1
        });

        pageRatio =
            firstViewport.width / firstViewport.height;

        for (let i = 0; i < pdf.numPages; i++) {

            const element = document.createElement('div');

            element.className = 'sr-pdf-page';

            const placeholder = document.createElement('div');

            placeholder.className = 'sr-page-loading';

            placeholder.textContent = 'Memuat halaman...';

            element.appendChild(placeholder);

            bookContainer.appendChild(element);

            pageElements.push(element);

        }

        // Render cover depan (halaman 1) saja di awal
        await renderPage(0);

        bookContainer.hidden = false;

        applyZoom(true);

        const fit = getFitSize();

        const pageWidth = Math.max(
            1,
            Math.floor(fit.width / 2)
        );

        const pageHeight = Math.max(
            1,
            Math.floor(fit.height)
        );

        pageFlip = new PageFlip(bookContainer, {

            width: pageWidth,

            height: pageHeight,

            size: 'stretch',

            minWidth: 1,

            maxWidth: 10000,

            minHeight: 1,

            maxHeight: 10000,

            autoSize: false,

            showCover: true,

            usePortrait: false,

            drawShadow: false,

            maxShadowOpacity: 0,

            showPageCorners: false,

            mobileScrollSupport: false,

            flippingTime: 700

        });

        pageFlip.loadFromHTML(pageElements);

        pageFlip.on('flip', () => {

            updateNavigation();

        });

        status.hidden = true;

        updateNavigation();

        zoomInButton.disabled = false;

        fitButton.disabled = false;

        const resizeObserver = new ResizeObserver(
            scheduleResize
        );

        resizeObserver.observe(viewport, {
            box: 'border-box'
        });

        window.addEventListener(
            'resize',
            scheduleResize
        );

        scheduleResize();

    } catch (error) {

        console.error('Student Reader error:', error);

        bookContainer.hidden = true;

        showError(

            'Gagal membuka buku. Periksa koneksi dan izin akses buku.'

        );

    }

});
