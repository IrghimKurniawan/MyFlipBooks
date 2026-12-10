import * as pdfjsLib from 'pdfjs-dist';
import { PageFlip } from 'page-flip';

import { createAudioHotspotManager } from './audio-hotspots.js';
import { createVideoHotspotManager } from './video-hotspots.js';

pdfjsLib.GlobalWorkerOptions.workerSrc =
    '/vendor/pdfjs/pdf.worker.min.mjs';

document.addEventListener('DOMContentLoaded', async function () {

    const reader = document.getElementById('bookReader');
    if (!reader) return;
    const isTeachingMode = Boolean(
        document.querySelector('.teaching-body')
    );
    if (reader.dataset.workerUrl) {

        pdfjsLib.GlobalWorkerOptions.workerSrc =
            reader.dataset.workerUrl;

    }
    const audioHotspots = createAudioHotspotManager(reader);
    const videoHotspots = createVideoHotspotManager(
        reader,
        () => audioHotspots.stop()
    );
    const pdfUrl = reader.dataset.pdfUrl;

    const loadingMessage = document.getElementById('loadingMessage');
    const errorMessage = document.getElementById('errorMessage');
    const bookContainer = document.getElementById('bookContainer');
    const prevButton = document.getElementById('prevPage');
    const nextButton = document.getElementById('nextPage');
    const pageCounter = document.getElementById('pageCounter');
    const totalPages = document.getElementById('totalPages');

    if (!pdfUrl || !bookContainer) return;

    function showError(message) {
        loadingMessage.style.display = 'none';
        errorMessage.textContent = message;
        errorMessage.classList.remove('d-none');
    }
    const requiredIds = [
        'annotationColor',
        'annotationShape',
        'annotationSize',
        'annotationSizeValue',
        'undoAnnotation',
        'redoAnnotation',
        'stageAnnotationCanvas',
        'clearAnnotations',
        'clearStageAnnotations',
        'readTool',
        'penTool',
        'eraserTool',
        'annotationStatus'
    ];

    const missingIds = requiredIds.filter(
        id => !document.getElementById(id)
    );

    if (missingIds.length > 0) {
        console.error('Elemen tidak ditemukan:', missingIds);

        showError(
            'Elemen reader belum lengkap: ' + missingIds.join(', ')
        );

        return;
    }

    let annotationMode = 'read';
    let currentPageIndex = 0;
    // Pengaturan anotasi
    const colorInput = document.getElementById('annotationColor');
    const shapeInput = document.getElementById('annotationShape');
    const sizeInput = document.getElementById('annotationSize');
    const sizeValue = document.getElementById('annotationSizeValue');

    let annotationColor = colorInput.value;
    let annotationShape = shapeInput.value;
    let annotationSize = Number(sizeInput.value);

    // Ubah warna
    colorInput.addEventListener('input', (event) => {
        annotationColor = event.target.value;
    });

    // Ubah bentuk
    shapeInput.addEventListener('change', (event) => {
        annotationShape = event.target.value;
    });

    // Ubah ukuran
    sizeInput.addEventListener('input', (event) => {
        annotationSize = Number(event.target.value);

        sizeValue.textContent = annotationSize;
    });

    const annotationCanvases = [];

    const bookId = reader.dataset.bookId;
    const stage = document.querySelector('.reader-stage');

    const stageCanvas = document.getElementById(
        'stageAnnotationCanvas'
    );

    // ============================
    // ANNOTATION HISTORY
    // ============================

    const undoButton = document.getElementById('undoAnnotation');
    const redoButton = document.getElementById('redoAnnotation');

    const undoStack = [];
    const redoStack = [];

    const MAX_HISTORY = 15;

    let activeAnnotationStroke = false;

    // Update kondisi tombol
    function updateHistoryButtons() {
        undoButton.disabled =
            activeAnnotationStroke || undoStack.length === 0;

        redoButton.disabled =
            activeAnnotationStroke || redoStack.length === 0;
    }

    // Ambil kondisi canvas
    function captureCanvas(canvas) {
        return canvas.getContext('2d').getImageData(
            0,
            0,
            canvas.width,
            canvas.height
        );
    }

    // Simpan tindakan ke history
    function recordAnnotationAction(pageIndex, before) {

        const canvas = annotationCanvases[pageIndex];

        if (!canvas || !before) return;

        const after = captureCanvas(canvas);

        // Jangan simpan jika canvas tidak berubah
        const changed = before.data.some(
            (value, index) => value !== after.data[index]
        );

        if (!changed) {
            updateHistoryButtons();
            return;
        }

        undoStack.push({
            pageIndex: pageIndex,
            before: before,
            after: after
        });

        // Batasi penggunaan memory
        if (undoStack.length > MAX_HISTORY) {
            undoStack.shift();
        }

        // Tindakan baru membatalkan redo sebelumnya
        redoStack.length = 0;

        saveAnnotation(pageIndex);

        updateHistoryButtons();
    }

    // Kembalikan kondisi canvas
    function restoreCanvas(pageIndex, imageData) {

        const canvas = annotationCanvases[pageIndex];

        if (!canvas) return;

        const context = canvas.getContext('2d');

        context.clearRect(
            0,
            0,
            canvas.width,
            canvas.height
        );

        context.putImageData(imageData, 0, 0);

        saveAnnotation(pageIndex);
    }

    // UNDO
    function undoAnnotation() {

        if (activeAnnotationStroke) return;
        if (undoStack.length === 0) return;

        const action = undoStack.pop();

        restoreCanvas(
            action.pageIndex,
            action.before
        );

        redoStack.push(action);

        updateHistoryButtons();
    }

    // REDO
    function redoAnnotation() {

        if (activeAnnotationStroke) return;
        if (redoStack.length === 0) return;

        const action = redoStack.pop();

        restoreCanvas(
            action.pageIndex,
            action.after
        );

        undoStack.push(action);

        updateHistoryButtons();
    }

    // Event tombol
    undoButton.addEventListener('click', undoAnnotation);
    redoButton.addEventListener('click', redoAnnotation);

    updateHistoryButtons();



    function setAnnotationMode(mode) {
        annotationMode = mode;

        const tools = {
            read: 'readTool',
            pen: 'penTool',
            eraser: 'eraserTool'
        };

        Object.entries(tools).forEach(([name, id]) => {
            document.getElementById(id).className =
                mode === name
                    ? 'btn btn-primary btn-sm'
                    : 'btn btn-outline-secondary btn-sm';
        });

        const isDrawingMode = mode !== 'read';

        // Canvas halaman PDF
        annotationCanvases.forEach(canvas => {
            canvas.classList.toggle(
                'drawing-active',
                isDrawingMode
            );

            canvas.style.cursor =
                mode === 'eraser' ? 'cell' : 'crosshair';
        });

        // Canvas area luar buku
        stageCanvas.classList.toggle(
            'drawing-active',
            isDrawingMode
        );

        stageCanvas.style.cursor =
            mode === 'eraser' ? 'cell' : 'crosshair';

        stage.classList.toggle(
            'annotation-drawing',
            isDrawingMode
        );

        document.getElementById('annotationStatus').textContent =
            'Mode: ' + mode.charAt(0).toUpperCase() + mode.slice(1);
    }

    document.getElementById('readTool')
        .addEventListener('click', () => {
            setAnnotationMode('read');
        });

    document.getElementById('penTool').addEventListener('click', () => {
        setAnnotationMode('pen');
    });

    document.getElementById('eraserTool').addEventListener('click', () => {
        setAnnotationMode('eraser');
    });


    function clearAnnotationCanvas(pageIndex) {

        if (activeAnnotationStroke) return;

        const canvas = annotationCanvases[pageIndex];

        if (!canvas) return;

        // Simpan sebelum dihapus
        const before = captureCanvas(canvas);

        const context = canvas.getContext('2d');

        context.clearRect(
            0,
            0,
            canvas.width,
            canvas.height
        );

        // Masukkan penghapusan ke history
        recordAnnotationAction(
            pageIndex,
            before
        );
    }

    // Clear Page
    document.getElementById('clearAnnotations')
        .addEventListener('click', () => {

            clearAnnotationCanvas(currentPageIndex);

        });

    // Clear Area
    document.getElementById('clearStageAnnotations')
        .addEventListener('click', () => {

            clearAnnotationCanvas('stage');

        });


    function getAnnotationKey(pageIndex) {

        if (pageIndex === 'stage') {
            return `myflipbook_annotation_${bookId}_stage`;
        }

        return `myflipbook_annotation_${bookId}_${pageIndex + 1}`;
    }


    function saveAnnotation(pageIndex) {

        const canvas = annotationCanvases[pageIndex];

        if (!canvas) return;

        const key = getAnnotationKey(pageIndex);

        try {
            localStorage.setItem(
                key,
                canvas.toDataURL('image/png')
            );
        } catch (error) {
            console.error('Gagal menyimpan anotasi:', error);
        }
    }

    function loadAnnotation(canvas, pageIndex) {

        const key = getAnnotationKey(pageIndex);

        const savedData = localStorage.getItem(key);

        if (!savedData) return;

        const image = new Image();

        image.onload = () => {
            canvas.getContext('2d').drawImage(
                image,
                0,
                0,
                canvas.width,
                canvas.height
            );
        };

        image.src = savedData;
    }


    function drawShape(context, shape, startX, startY, endX, endY) {

        context.beginPath();

        switch (shape) {

            // Garis lurus
            case 'line':

                context.moveTo(startX, startY);
                context.lineTo(endX, endY);

                break;

            // Kotak
            case 'rectangle':

                context.rect(
                    startX,
                    startY,
                    endX - startX,
                    endY - startY
                );

                break;

            // Lingkaran / Oval
            case 'ellipse':

                const centerX = (startX + endX) / 2;
                const centerY = (startY + endY) / 2;

                const radiusX = Math.abs(endX - startX) / 2;
                const radiusY = Math.abs(endY - startY) / 2;

                if (radiusX === 0 || radiusY === 0) return;

                context.ellipse(
                    centerX,
                    centerY,
                    radiusX,
                    radiusY,
                    0,
                    0,
                    Math.PI * 2
                );

                break;

            // Panah
            case 'arrow':

                const dx = endX - startX;
                const dy = endY - startY;

                const distance = Math.hypot(dx, dy);

                if (distance === 0) return;

                const angle = Math.atan2(dy, dx);

                const headLength = Math.min(
                    Math.max(12, context.lineWidth * 4),
                    distance * 0.45
                );

                context.moveTo(startX, startY);
                context.lineTo(endX, endY);

                context.moveTo(endX, endY);

                context.lineTo(
                    endX - headLength * Math.cos(angle - Math.PI / 6),
                    endY - headLength * Math.sin(angle - Math.PI / 6)
                );

                context.moveTo(endX, endY);

                context.lineTo(
                    endX - headLength * Math.cos(angle + Math.PI / 6),
                    endY - headLength * Math.sin(angle + Math.PI / 6)
                );

                break;
        }

        context.stroke();
        context.closePath();
    }


    function initializeAnnotation(canvas, pageIndex) {

        const context = canvas.getContext('2d');

        let isDrawing = false;
        let activePointer = null;

        let startX = 0;
        let startY = 0;

        let lastX = 0;
        let lastY = 0;

        let snapshot = null;

        let activeMode;
        let activeShape;
        let activeColor;
        let activeSize;

        // Mencegah konflik dengan StPageFlip
        const blockedEvents = [
            'mousedown',
            'mousemove',
            'mouseup',
            'click',
            'dblclick',
            'touchstart',
            'touchmove',
            'touchend',
            'touchcancel'
        ];

        blockedEvents.forEach(eventName => {

            canvas.addEventListener(eventName, event => {

                if (annotationMode !== 'read') {
                    event.stopPropagation();
                }

            });

        });

        // Ambil posisi mouse pada canvas
        function getPosition(event) {

            const rect = canvas.getBoundingClientRect();

            return {
                x: (event.clientX - rect.left) *
                    (canvas.width / rect.width),

                y: (event.clientY - rect.top) *
                    (canvas.height / rect.height)
            };
        }

        // Pengaturan tinta
        function applyBrush() {

            context.globalCompositeOperation =
                activeMode === 'eraser'
                    ? 'destination-out'
                    : 'source-over';

            context.strokeStyle = activeColor;
            context.fillStyle = activeColor;
            context.lineWidth = activeSize;

            context.lineCap = 'round';
            context.lineJoin = 'round';
        }

        // MULAI MENGGAMBAR
        canvas.addEventListener('pointerdown', event => {

            if (annotationMode === 'read') return;

            if (
                isDrawing ||
                activeAnnotationStroke ||
                event.button !== 0
            ) return;

            event.preventDefault();
            event.stopPropagation();

            if (pageIndex !== 'stage') {
                currentPageIndex = pageIndex;
            }

            const position = getPosition(event);

            startX = position.x;
            startY = position.y;

            lastX = startX;
            lastY = startY;

            // Simpan pengaturan untuk satu tarikan garis
            activeMode = annotationMode;
            activeShape = annotationShape;
            activeColor = annotationColor;
            activeSize = annotationSize;




            // Simpan kondisi sebelum menggambar
            snapshot = captureCanvas(canvas);

            isDrawing = true;
            activeAnnotationStroke = true;
            activePointer = event.pointerId;

            updateHistoryButtons();

            canvas.setPointerCapture(event.pointerId);

            applyBrush();

            if (
                activeMode === 'eraser' ||
                activeShape === 'freehand'
            ) {
                context.beginPath();

                context.arc(
                    startX,
                    startY,
                    activeSize / 2,
                    0,
                    Math.PI * 2
                );

                context.fill();
                context.closePath();
            }

        });


        // Proses menggambar
        function drawTo(position) {

            applyBrush();

            // Freehand atau Eraser
            if (
                activeMode === 'eraser' ||
                activeShape === 'freehand'
            ) {

                context.beginPath();

                context.moveTo(lastX, lastY);
                context.lineTo(position.x, position.y);

                context.stroke();
                context.closePath();

                lastX = position.x;
                lastY = position.y;

            } else {

                // Kembalikan canvas sebelum preview bentuk
                if (snapshot) {
                    context.putImageData(snapshot, 0, 0);
                }

                drawShape(
                    context,
                    activeShape,
                    startX,
                    startY,
                    position.x,
                    position.y
                );

            }
        }

        // SAAT MOUSE BERGERAK
        canvas.addEventListener('pointermove', event => {

            if (!isDrawing) return;
            if (event.pointerId !== activePointer) return;

            event.preventDefault();
            event.stopPropagation();

            drawTo(getPosition(event));

        });

        // SELESAI MENGGAMBAR

        function finishDrawing(event) {

            if (!isDrawing) return;

            if (event.pointerId !== activePointer) return;

            event.stopPropagation();

            const before = snapshot;

            const completed = event.type === 'pointerup';

            if (completed) {

                // Selesaikan gambar
                drawTo(getPosition(event));

            } else if (before) {

                // Batalkan gambar jika interaksi terputus
                context.putImageData(before, 0, 0);
            }

            isDrawing = false;
            activeAnnotationStroke = false;
            activePointer = null;

            snapshot = null;

            context.closePath();

            context.globalCompositeOperation = 'source-over';

            // Simpan satu tindakan ke history
            if (completed && before) {

                recordAnnotationAction(
                    pageIndex,
                    before
                );

            }

            updateHistoryButtons();
        }


        canvas.addEventListener(
            'pointerup',
            finishDrawing
        );

        canvas.addEventListener(
            'pointercancel',
            finishDrawing
        );

        canvas.addEventListener(
            'lostpointercapture',
            finishDrawing
        );

        // Muat anotasi yang sudah tersimpan
        loadAnnotation(canvas, pageIndex);
    }

    // Keyboard shortcuts
    document.addEventListener('keydown', event => {

        // Jangan ganggu input form
        if (
            event.target.matches('input, textarea, select') ||
            event.target.isContentEditable
        ) return;

        if (!event.ctrlKey && !event.metaKey) return;

        const key = event.key.toLowerCase();

        // Ctrl + Z
        if (key === 'z' && !event.shiftKey) {

            event.preventDefault();

            undoAnnotation();
        }

        // Ctrl + Y atau Ctrl + Shift + Z
        if (
            key === 'y' ||
            (key === 'z' && event.shiftKey)
        ) {

            event.preventDefault();

            redoAnnotation();
        }
    });




    try {
        const pdf = await pdfjsLib.getDocument({

            url: pdfUrl,

            isEvalSupported: false,

            enableXfa: false

        }).promise;

        totalPages.textContent = pdf.numPages + ' halaman';

        const firstPage = await pdf.getPage(1);
        const viewport = firstPage.getViewport({ scale: 1 });

        const availableWidth = stage.clientWidth - 32;

        const maxWidth = Math.max(
            1,
            Math.min(500, Math.floor(availableWidth / 2))
        );

        const maxHeight = window.innerHeight < 800
            ? 500
            : 650;

        const scale = Math.min(
            maxWidth / viewport.width,
            maxHeight / viewport.height
        );

        const pageWidth = Math.floor(viewport.width * scale);
        const pageHeight = Math.floor(viewport.height * scale);
        const pageElements = [];

        for (let i = 1; i <= pdf.numPages; i++) {
            const page = i === 1 ? firstPage : await pdf.getPage(i);
            const viewport = page.getViewport({ scale });

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            canvas.width = Math.floor(viewport.width);
            canvas.height = Math.floor(viewport.height);

            await page.render({
                canvasContext: context,
                viewport: viewport
            }).promise;

            // Generate thumbnail dari halaman pertama
            if (
                i === 1 &&
                reader.dataset.needsMetadata === '1'
            ) {
                try {
                    const response = await fetch(
                        reader.dataset.pagesUrl,
                        {
                            method: 'PATCH',

                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': reader.dataset.csrfToken
                            },

                            body: JSON.stringify({
                                total_pages: pdf.numPages,

                                thumbnail: canvas.toDataURL('image/png')
                            })
                        }
                    );

                    if (!response.ok) {
                        throw new Error(
                            'Metadata gagal disimpan: ' + response.status
                        );
                    }

                    const data = await response.json();

                    console.log('Metadata berhasil disimpan:', data);

                    reader.dataset.needsMetadata = '0';

                } catch (error) {
                    console.error('Metadata error:', error);
                }
            }


            const pageElement = document.createElement('div');
            pageElement.className = 'flipbook-page';

            pageElement.appendChild(canvas);

            // Buat lapisan anotasi
            // ==============================
            // PAGE ANNOTATION
            // KHUSUS STUDIO WRM
            // ==============================

            if (!isTeachingMode) {

                const annotationCanvas =
                    document.createElement('canvas');

                annotationCanvas.className =
                    'annotation-canvas';

                annotationCanvas.width = canvas.width;

                annotationCanvas.height = canvas.height;

                pageElement.appendChild(annotationCanvas);

                const pageIndex = i - 1;

                annotationCanvases[pageIndex] =
                    annotationCanvas;

                initializeAnnotation(
                    annotationCanvas,
                    pageIndex
                );

            }
            audioHotspots.mount(pageElement, i);
            videoHotspots.mount(
                pageElement,
                i
            );

            pageElements.push(pageElement);

            console.log('Halaman berhasil dirender:', i);
        }

        loadingMessage.style.display = 'none';
        bookContainer.style.display = 'block';
        reader.style.display = 'block';
        // Pastikan container bersih
        bookContainer.innerHTML = '';

        // Masukkan kembali seluruh halaman yang sudah dirender
        pageElements.forEach((page) => {
            bookContainer.appendChild(page);
        });

        console.log(
            'Jumlah halaman HTML:',
            bookContainer.querySelectorAll('.flipbook-page').length
        );

        // Atur ukuran container
        bookContainer.style.width = `${pageWidth * 2}px`;
        bookContainer.style.height = `${pageHeight}px`;
        bookContainer.style.margin = '0 auto';

        const pageFlip = new PageFlip(bookContainer, {

            width: pageWidth,
            height: pageHeight,

            size: isTeachingMode ? 'stretch' : 'fixed',

            minWidth: isTeachingMode ? 1 : 250,
            maxWidth: isTeachingMode ? 10000 : 550,

            minHeight: isTeachingMode ? 1 : 350,
            maxHeight: isTeachingMode ? 10000 : 750,

            autoSize: !isTeachingMode,

            showCover: !isTeachingMode,

            usePortrait: !isTeachingMode,

            drawShadow: true,

            maxShadowOpacity: isTeachingMode ? 0.15 : 0.5,

            showPageCorners: !isTeachingMode,

            mobileScrollSupport: isTeachingMode,

            flippingTime: 700

        });


        pageFlip.loadFromHTML(
            bookContainer.querySelectorAll('.flipbook-page')
        );
        audioHotspots.connectPageFlip(pageFlip);
        videoHotspots.connectPageFlip(pageFlip);

        // Atur ukuran canvas area luar buku
        stageCanvas.width = stage.clientWidth;
        stageCanvas.height = stage.clientHeight;

        // Daftarkan canvas area luar
        annotationCanvases['stage'] = stageCanvas;

        // Gunakan kembali fungsi anotasi yang sudah ada
        initializeAnnotation(stageCanvas, 'stage');

        // Mode awal
        setAnnotationMode('read');


        console.log('Jumlah halaman Flipbook:', pageFlip.getPageCount());

        function updateCounter(page = 0) {

            const count = pageFlip.getPageCount();

            const firstPage = page + 1;

            const lastPage = Math.min(
                firstPage + 1,
                count
            );

            if (isTeachingMode) {

                pageCounter.textContent =
                    firstPage === lastPage
                        ? `${firstPage}`
                        : `${firstPage}–${lastPage}`;

            } else {

                pageCounter.textContent =
                    `${firstPage} / ${count}`;

            }

        }

        pageFlip.on('flip', event => updateCounter(event.data));
        pageFlip.on('flip', event => {
            currentPageIndex = event.data;
        });

        updateCounter();

        prevButton.disabled = false;
        nextButton.disabled = false;

        prevButton.onclick = () => pageFlip.flipPrev();
        nextButton.onclick = () => pageFlip.flipNext();

        // ============================
        // TEACHING MODE ZOOM
        // ============================


        // ======================================
        // TEACHING MODE - ZOOM & FIT FIX
        // ======================================

        if (isTeachingMode) {

            const viewport = document.getElementById(
                'teacherViewport'
            );

            const zoomInButton = document.getElementById(
                'zoomIn'
            );

            const zoomOutButton = document.getElementById(
                'zoomOut'
            );

            const zoomResetButton = document.getElementById(
                'zoomReset'
            );

            const zoomValue = document.getElementById(
                'zoomValue'
            );

            const sidePrev = document.getElementById(
                'sidePrev'
            );

            const sideNext = document.getElementById(
                'sideNext'
            );


            let zoomLevel = 1;

            const minZoom = 0.5;
            const maxZoom = 3;
            const zoomStep = 0.25;

            // Rasio asli satu halaman
            const pageRatio = pageWidth / pageHeight;

            // Ruang kosong kiri dan kanan untuk navigasi
            const horizontalGap = 120;

            // Ruang kosong atas dan bawah
            const verticalGap = 32;

            let resizeFrame = null;


            // ==================================
            // CALCULATE FIT SIZE
            // ==================================

            function getFitSize() {

                // Ukuran area reader yang sebenarnya
                const viewportWidth = viewport.clientWidth;
                const viewportHeight = viewport.clientHeight;

                // Margin menyesuaikan ukuran layar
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

                // Rasio dua halaman buku
                const spreadRatio = pageRatio * 2;

                // Gunakan ruang semaksimal mungkin
                // tanpa mengubah rasio asli buku.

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

                    // Kompatibilitas Teacher Reader
                    gapX: horizontalGap
                };

            }


            // ==================================
            // APPLY ZOOM
            // ==================================

            function applyZoom(resetScroll = false) {

                if (
                    !viewport.clientWidth ||
                    !viewport.clientHeight ||
                    activeAnnotationStroke
                ) {
                    return;
                }


                const fit = getFitSize();

                const width = Math.max(
                    2,
                    Math.floor(fit.width * zoomLevel)
                );

                const height = Math.max(
                    1,
                    Math.floor(fit.height * zoomLevel)
                );


                // Simpan halaman aktif

                const currentPage =
                    pageFlip.getCurrentPageIndex();


                // ==================================
                // RESET AREA SIZE
                // ==================================

                if (zoomLevel <= 1) {

                    stage.style.width = '100%';
                    stage.style.height = '100%';

                } else {

                    // Jika zoom lebih dari 100%,
                    // sediakan area scroll yang cukup.

                    stage.style.width =
                        `max(100%, ${width + fit.gapX}px)`;

                    stage.style.height =
                        `max(100%, ${height + verticalGap}px)`;

                }


                // ==================================
                // RESIZE BOOK
                // ==================================

                bookContainer.style.width = `${width}px`;

                bookContainer.style.height = `${height}px`;

                bookContainer.style.minWidth = '0';

                bookContainer.style.minHeight = '0';

                bookContainer.style.maxWidth = 'none';

                bookContainer.style.maxHeight = 'none';


                // Sesuaikan wrapper internal PageFlip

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


                // ==================================
                // UPDATE RENDER
                // ==================================

                // Baca ukuran terbaru sebelum PageFlip update
                // agar perubahan layout sudah diterapkan.

                bookContainer.getBoundingClientRect();

                pageFlip.update();


                // Pertahankan halaman yang sedang dibuka.

                if (
                    pageFlip.getCurrentPageIndex()
                    !== currentPage
                ) {

                    pageFlip.turnToPage(currentPage);

                }


                // ==================================
                // UPDATE BUTTONS
                // ==================================

                zoomValue.textContent =
                    `${Math.round(zoomLevel * 100)}%`;

                zoomOutButton.disabled =
                    zoomLevel <= minZoom;

                zoomInButton.disabled =
                    zoomLevel >= maxZoom;

                zoomResetButton.disabled = false;


                // ==================================
                // SCROLL POSITION
                // ==================================

                if (resetScroll || zoomLevel <= 1) {

                    viewport.scrollLeft = 0;

                    viewport.scrollTop = 0;

                } else {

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

                if (activeAnnotationStroke) return;

                zoomLevel = Math.min(
                    maxZoom,
                    zoomLevel + zoomStep
                );

                applyZoom();

            });


            // ==================================
            // ZOOM OUT
            // ==================================

            zoomOutButton.addEventListener('click', () => {

                if (activeAnnotationStroke) return;

                zoomLevel = Math.max(
                    minZoom,
                    zoomLevel - zoomStep
                );

                applyZoom();

            });


            // ==================================
            // FIT TO SCREEN
            // ==================================

            zoomResetButton.addEventListener('click', () => {

                if (activeAnnotationStroke) return;

                zoomLevel = 1;

                // Reset ukuran stage sebelum menghitung Fit.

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
            // SIDE NAVIGATION
            // ==================================

            sidePrev?.addEventListener('click', () => {

                if (!activeAnnotationStroke) {

                    pageFlip.flipPrev();

                }

            });

            sideNext?.addEventListener('click', () => {

                if (!activeAnnotationStroke) {

                    pageFlip.flipNext();

                }

            });

            function updateSideNavigation() {

                const current =
                    pageFlip.getCurrentPageIndex();

                const count =
                    pageFlip.getPageCount();

                if (sidePrev) {

                    sidePrev.disabled = current === 0;

                }

                if (sideNext) {

                    sideNext.disabled = current + 2 >= count;

                }

            }

            pageFlip.on('flip', updateSideNavigation);

            updateSideNavigation();


            // ==================================
            // RESPONSIVE & FULLSCREEN RESIZE
            // ==================================

            function scheduleResize() {

                cancelAnimationFrame(resizeFrame);

                resizeFrame = requestAnimationFrame(() => {

                    applyZoom(zoomLevel <= 1);

                });

            }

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

            document.addEventListener(
                'fullscreenchange',
                scheduleResize
            );


            // ==================================
            // INITIAL FIT
            // ==================================

            scheduleResize();

        }



        //     // ZOOM IN

        //     zoomInButton.addEventListener('click', () => {

        //         if (activeAnnotationStroke) return;

        //         zoomLevel = Math.min(

        //             maxZoom,

        //             zoomLevel + zoomStep

        //         );

        //         applyZoom();

        //     });


        //     // ZOOM OUT

        //     zoomOutButton.addEventListener('click', () => {

        //         if (activeAnnotationStroke) return;

        //         zoomLevel = Math.max(

        //             minZoom,

        //             zoomLevel - zoomStep

        //         );

        //         applyZoom();

        //     });


        //     // FIT TO SCREEN

        //     zoomResetButton.addEventListener('click', () => {

        //         if (activeAnnotationStroke) return;

        //         zoomLevel = 1;

        //         applyZoom();

        //         viewport.scrollTop = 0;

        //     });


        //     // RESIZE WINDOW / FULLSCREEN

        //     let resizeFrame;

        //     const resizeObserver = new ResizeObserver(() => {

        //         cancelAnimationFrame(resizeFrame);

        //         resizeFrame = requestAnimationFrame(() => {

        //             if (!activeAnnotationStroke) {

        //                 applyZoom();

        //             }

        //         });

        //     });

        //     resizeObserver.observe(viewport);


        //     // ZOOM AWAL

        //     applyZoom();

        // }


        const fullscreenButton = document.getElementById(
            'fullscreenBtn'
        );

        const fullscreenWrapper = document.querySelector(
            '.reader-wrapper'
        );


        // FULLSCREEN TOGGLE

        fullscreenButton.onclick = async () => {

            try {

                if (!document.fullscreenElement) {

                    await fullscreenWrapper.requestFullscreen();

                } else {

                    await document.exitFullscreen();

                }

            } catch (error) {

                console.error('Fullscreen error:', error);

                alert('Fullscreen tidak tersedia pada browser ini.');

            }

        };


        // UPDATE FULLSCREEN BUTTON

        document.addEventListener('fullscreenchange', () => {

            const isFullscreen = Boolean(
                document.fullscreenElement
            );

            fullscreenButton.innerHTML = isFullscreen

                ? '<i class="bi bi-fullscreen-exit"></i> Exit Fullscreen'

                : '<i class="bi bi-arrows-fullscreen"></i> Fullscreen';

        });

    } catch (error) {
        console.error('Flipbook error:', error);
        showError('Gagal membuka PDF. Periksa file dan koneksi ke server.');
    }
});
