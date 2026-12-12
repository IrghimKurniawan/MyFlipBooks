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

    // =========================================================================
    // PROTEKSI PDF / GAMBAR DARI KLIK KANAN, DRAG, SAVE, & PRINT
    // =========================================================================
    function applyAssetProtection(targetRoot) {
        if (!targetRoot) return;

        targetRoot.addEventListener('contextmenu', (e) => {
            if (e.target instanceof Element && e.target.closest('#teacherNotesPanel')) return;
            e.preventDefault();
            e.stopPropagation();
        });

        targetRoot.addEventListener('dragstart', (e) => {
            e.preventDefault();
            e.stopPropagation();
        });

        targetRoot.addEventListener('selectstart', (e) => {
            if (e.target instanceof Element && e.target.closest('#teacherNotesPanel')) return;
            e.preventDefault();
        });

        targetRoot.style.userSelect = 'none';
        targetRoot.style.webkitUserSelect = 'none';
        targetRoot.style.webkitTouchCallout = 'none';
    }

    applyAssetProtection(reader);

    document.addEventListener('keydown', (e) => {
        if (!(e.ctrlKey || e.metaKey)) return;
        const k = e.key.toLowerCase();
        if (k === 's' || k === 'p') {
            e.preventDefault();
            e.stopPropagation();
        }
    }, { capture: true });

    const requiredIds = [
        'annotationColor',
        'annotationShape',
        'annotationSize',
        'annotationSizeValue',
        'undoAnnotation',
        'redoAnnotation',
        'stageAnnotationCanvas',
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

    colorInput.addEventListener('input', (event) => {
        annotationColor = event.target.value;
    });

    shapeInput.addEventListener('change', (event) => {
        annotationShape = event.target.value;
    });

    sizeInput.addEventListener('input', (event) => {
        annotationSize = Number(event.target.value);
        sizeValue.textContent = annotationSize;
    });

    const bookId = reader.dataset.bookId;
    const stage = document.querySelector('.reader-stage');
    const stageCanvas = document.getElementById('stageAnnotationCanvas');

    // Resolusi HD untuk 1 layer anotasi terpadu (buku + background menyatu)
    const ANNOTATION_DPR = Math.max(window.devicePixelRatio || 1, 2.5);

    // =========================================================================
    // SINGLE-LAYER HD ANNOTATION HISTORY (MENYATU BUKU & BACKGROUND)
    // =========================================================================
    const undoButton = document.getElementById('undoAnnotation');
    const redoButton = document.getElementById('redoAnnotation');

    const undoStack = [];
    const redoStack = [];
    const MAX_HISTORY = 20;
    let activeAnnotationStroke = false;

    function updateHistoryButtons() {
        undoButton.disabled =
            activeAnnotationStroke || undoStack.length === 0;
        redoButton.disabled =
            activeAnnotationStroke || redoStack.length === 0;
    }

    function captureStageSnapshot() {
        if (!stageCanvas.width || !stageCanvas.height) return null;
        return stageCanvas.getContext('2d').getImageData(
            0,
            0,
            stageCanvas.width,
            stageCanvas.height
        );
    }

    function getUnifiedAnnotationKey(pageIndex = currentPageIndex) {
        return `myflipbook_unified_annotation_${bookId}_p${pageIndex + 1}`;
    }

    function saveUnifiedAnnotation(pageIndex = currentPageIndex) {
        if (!stageCanvas) return;
        try {
            localStorage.setItem(
                getUnifiedAnnotationKey(pageIndex),
                stageCanvas.toDataURL('image/png')
            );
        } catch (error) {
            console.error('Gagal menyimpan anotasi:', error);
        }
    }

    function loadUnifiedAnnotation(pageIndex = currentPageIndex) {
        const ctx = stageCanvas.getContext('2d');
        ctx.clearRect(0, 0, stageCanvas.width, stageCanvas.height);

        const savedData =
            localStorage.getItem(getUnifiedAnnotationKey(pageIndex)) ||
            localStorage.getItem(`myflipbook_annotation_${bookId}_stage`);

        if (!savedData) return;

        const image = new Image();
        image.onload = () => {
            ctx.clearRect(0, 0, stageCanvas.width, stageCanvas.height);
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(image, 0, 0, stageCanvas.width, stageCanvas.height);
        };
        image.src = savedData;
    }

    function recordAnnotationAction(before) {
        if (!before) return;
        const after = captureStageSnapshot();
        if (!after) return;

        const changed = before.data.some(
            (value, index) => value !== after.data[index]
        );

        if (!changed) {
            updateHistoryButtons();
            return;
        }

        undoStack.push({
            pageIndex: currentPageIndex,
            before,
            after
        });

        if (undoStack.length > MAX_HISTORY) {
            undoStack.shift();
        }

        redoStack.length = 0;
        saveUnifiedAnnotation(currentPageIndex);
        updateHistoryButtons();
    }

    function restoreStageSnapshot(imageData) {
        if (!imageData) return;
        const ctx = stageCanvas.getContext('2d');
        ctx.clearRect(0, 0, stageCanvas.width, stageCanvas.height);
        ctx.putImageData(imageData, 0, 0);
        saveUnifiedAnnotation(currentPageIndex);
    }

    function undoAnnotation() {
        if (activeAnnotationStroke || undoStack.length === 0) return;
        const action = undoStack.pop();
        restoreStageSnapshot(action.before);
        redoStack.push(action);
        updateHistoryButtons();
    }

    function redoAnnotation() {
        if (activeAnnotationStroke || redoStack.length === 0) return;
        const action = redoStack.pop();
        restoreStageSnapshot(action.after);
        undoStack.push(action);
        updateHistoryButtons();
    }

    undoButton.addEventListener('click', undoAnnotation);
    redoButton.addEventListener('click', redoAnnotation);
    updateHistoryButtons();

    function syncUnifiedStageCanvasSize(preserveContent = true) {
        const cssWidth = Math.max(1, stage.scrollWidth || stage.clientWidth);
        const cssHeight = Math.max(1, stage.scrollHeight || stage.clientHeight);
        const targetW = Math.round(cssWidth * ANNOTATION_DPR);
        const targetH = Math.round(cssHeight * ANNOTATION_DPR);

        stageCanvas.style.position = 'absolute';
        stageCanvas.style.top = '0';
        stageCanvas.style.left = '0';
        stageCanvas.style.width = `${cssWidth}px`;
        stageCanvas.style.height = `${cssHeight}px`;
        stageCanvas.style.zIndex = '25';

        if (stageCanvas.width === targetW && stageCanvas.height === targetH) {
            return;
        }

        let prevDataUrl = null;
        if (preserveContent && stageCanvas.width > 0 && stageCanvas.height > 0) {
            try {
                prevDataUrl = stageCanvas.toDataURL('image/png');
            } catch (_) {
                prevDataUrl = null;
            }
        }

        stageCanvas.width = targetW;
        stageCanvas.height = targetH;

        const ctx = stageCanvas.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';

        if (prevDataUrl) {
            const img = new Image();
            img.onload = () => {
                ctx.drawImage(img, 0, 0, targetW, targetH);
            };
            img.src = prevDataUrl;
        }
    }

    function setAnnotationMode(mode) {
        if (activeAnnotationStroke) return;
        annotationMode = mode;

        const tools = {
            read: 'readTool',
            pen: 'penTool',
            eraser: 'eraserTool'
        };

        if (isTeachingMode && document.getElementById('highlightTool')) {
            tools.highlight = 'highlightTool';
        }

        Object.entries(tools).forEach(([name, id]) => {
            const button = document.getElementById(id);
            if (!button) return;
            button.className = mode === name
                ? 'btn btn-primary btn-sm'
                : 'btn btn-outline-secondary btn-sm';
            button.setAttribute('aria-pressed', String(mode === name));
        });

        const isDrawingMode = mode !== 'read';

        stageCanvas.classList.toggle('drawing-active', isDrawingMode);
        stageCanvas.style.pointerEvents = isDrawingMode ? 'auto' : 'none';
        stageCanvas.style.cursor = mode === 'eraser' ? 'cell' : 'crosshair';
        stage.classList.toggle('annotation-drawing', isDrawingMode);

        document.getElementById('annotationStatus').textContent =
            mode === 'highlight' ? 'Mode: Stabilo' :
                'Mode: ' + mode.charAt(0).toUpperCase() + mode.slice(1);
    }

    document.getElementById('readTool').addEventListener('click', () => {
        setAnnotationMode('read');
    });

    document.getElementById('penTool').addEventListener('click', () => {
        setAnnotationMode('pen');
    });

    document.getElementById('eraserTool').addEventListener('click', () => {
        setAnnotationMode('eraser');
    });

    if (isTeachingMode) {
        document.getElementById('highlightTool')?.addEventListener('click', () => {
            setAnnotationMode('highlight');
        });
    }

    function clearUnifiedAnnotations() {
        if (activeAnnotationStroke) return;
        const before = captureStageSnapshot();
        const context = stageCanvas.getContext('2d');
        context.clearRect(0, 0, stageCanvas.width, stageCanvas.height);
        recordAnnotationAction(before);
    }

    // Dukung tombol Clear Canvas baik di Teaching Mode (#clearStageAnnotations) maupun Studio (#clearAnnotations)
    const clearPageBtn = document.getElementById('clearAnnotations');
    let clearStageBtn = document.getElementById('clearStageAnnotations');

    if (isTeachingMode) {
        if (!clearStageBtn) {
            const redoBtn = document.getElementById('redoAnnotation');
            if (redoBtn && redoBtn.parentElement) {
                const group = document.createElement('div');
                group.className = 'tr-tool-group';
                clearStageBtn = document.createElement('button');
                clearStageBtn.type = 'button';
                clearStageBtn.id = 'clearStageAnnotations';
                clearStageBtn.className = 'btn btn-outline-danger btn-sm';
                clearStageBtn.title = 'Hapus seluruh anotasi pada kanvas';
                clearStageBtn.innerHTML = '<i class="bi bi-trash3"></i> Clear Canvas';
                group.appendChild(clearStageBtn);
                redoBtn.parentElement.after(group);
            }
        }
        if (clearStageBtn) {
            clearStageBtn.hidden = false;
            clearStageBtn.removeAttribute('hidden');
            clearStageBtn.style.display = 'inline-flex';
            clearStageBtn.className = 'btn btn-outline-danger btn-sm';
            clearStageBtn.innerHTML = '<i class="bi bi-trash3"></i> Clear Canvas';
            clearStageBtn.title = 'Hapus seluruh anotasi pada kanvas';
            clearStageBtn.addEventListener('click', clearUnifiedAnnotations);
        }
        if (clearPageBtn) {
            clearPageBtn.addEventListener('click', clearUnifiedAnnotations);
        }
    } else {
        if (clearPageBtn) {
            clearPageBtn.hidden = false;
            clearPageBtn.removeAttribute('hidden');
            clearPageBtn.innerHTML = '<i class="bi bi-trash me-1"></i> Clear Canvas';
            clearPageBtn.title = 'Hapus seluruh anotasi pada kanvas';
            clearPageBtn.addEventListener('click', clearUnifiedAnnotations);
        }
        if (clearStageBtn) {
            clearStageBtn.remove();
        }
    }

    function drawShape(context, shape, startX, startY, endX, endY) {
        context.beginPath();

        switch (shape) {
            case 'line':
                context.moveTo(startX, startY);
                context.lineTo(endX, endY);
                break;

            case 'rectangle':
                context.rect(startX, startY, endX - startX, endY - startY);
                break;

            case 'ellipse': {
                const centerX = (startX + endX) / 2;
                const centerY = (startY + endY) / 2;
                const radiusX = Math.abs(endX - startX) / 2;
                const radiusY = Math.abs(endY - startY) / 2;
                if (radiusX === 0 || radiusY === 0) return;
                context.ellipse(centerX, centerY, radiusX, radiusY, 0, 0, Math.PI * 2);
                break;
            }

            case 'arrow': {
                const dx = endX - startX;
                const dy = endY - startY;
                const distance = Math.hypot(dx, dy);
                if (distance === 0) return;

                const angle = Math.atan2(dy, dx);
                const headLength = Math.min(
                    Math.max(12 * ANNOTATION_DPR, context.lineWidth * 4),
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
        }

        context.stroke();
        context.closePath();
    }

    function initializeUnifiedAnnotation(canvas) {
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
        let highlightPoints = [];

        const blockedEvents = [
            'mousedown', 'mousemove', 'mouseup', 'click', 'dblclick',
            'touchstart', 'touchmove', 'touchend', 'touchcancel'
        ];

        blockedEvents.forEach(eventName => {
            canvas.addEventListener(eventName, event => {
                if (annotationMode !== 'read') {
                    event.stopPropagation();
                }
            });
        });

        function getPosition(event) {
            const rect = canvas.getBoundingClientRect();
            return {
                x: (event.clientX - rect.left) * (canvas.width / rect.width),
                y: (event.clientY - rect.top) * (canvas.height / rect.height)
            };
        }

        function applyBrush() {
            context.globalCompositeOperation =
                activeMode === 'eraser' ? 'destination-out' : 'source-over';

            context.globalAlpha = activeMode === 'highlight' ? 0.32 : 1;
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.strokeStyle = activeColor;
            context.fillStyle = activeColor;
            context.lineWidth = activeSize * ANNOTATION_DPR;
            context.lineCap = 'round';
            context.lineJoin = 'round';
        }

        canvas.addEventListener('pointerdown', event => {
            if (annotationMode === 'read') return;
            if (isDrawing || activeAnnotationStroke || event.button !== 0) return;

            event.preventDefault();
            event.stopPropagation();

            const position = getPosition(event);
            startX = position.x;
            startY = position.y;
            lastX = startX;
            lastY = startY;

            activeMode = annotationMode;
            activeShape = activeMode === 'highlight' ? 'freehand' : annotationShape;
            activeColor = activeMode === 'highlight' ? '#ffdf00' : annotationColor;
            activeSize = activeMode === 'highlight' ? Math.max(12, annotationSize * 4) : annotationSize;
            highlightPoints = activeMode === 'highlight' ? [position] : [];

            snapshot = captureStageSnapshot();
            isDrawing = true;
            activeAnnotationStroke = true;
            activePointer = event.pointerId;

            updateHistoryButtons();
            canvas.setPointerCapture(event.pointerId);
            applyBrush();

            if (activeMode === 'eraser' || activeShape === 'freehand') {
                context.beginPath();
                context.arc(startX, startY, context.lineWidth / 2, 0, Math.PI * 2);
                context.fill();
                context.closePath();
            }
        });

        function drawTo(position) {
            applyBrush();

            if (activeMode === 'highlight') {
                const previous = highlightPoints[highlightPoints.length - 1];
                if (position.x !== previous.x || position.y !== previous.y) {
                    highlightPoints.push(position);
                }
                // Render satu stroke transparan dari snapshot awal agar
                // sambungan garis tidak menumpuk opacity berulang kali.
                if (snapshot) context.putImageData(snapshot, 0, 0);
                context.beginPath();
                if (highlightPoints.length === 1) {
                    context.arc(startX, startY, context.lineWidth / 2, 0, Math.PI * 2);
                    context.fill();
                } else {
                    context.moveTo(highlightPoints[0].x, highlightPoints[0].y);
                    for (const point of highlightPoints.slice(1)) {
                        context.lineTo(point.x, point.y);
                    }
                    context.stroke();
                }
                context.closePath();
                return;
            }

            if (activeMode === 'eraser' || activeShape === 'freehand') {
                context.beginPath();
                context.moveTo(lastX, lastY);
                context.lineTo(position.x, position.y);
                context.stroke();
                context.closePath();

                lastX = position.x;
                lastY = position.y;
            } else {
                if (snapshot) {
                    context.putImageData(snapshot, 0, 0);
                }
                drawShape(context, activeShape, startX, startY, position.x, position.y);
            }
        }

        canvas.addEventListener('pointermove', event => {
            if (!isDrawing || event.pointerId !== activePointer) return;
            event.preventDefault();
            event.stopPropagation();
            drawTo(getPosition(event));
        });

        function finishDrawing(event) {
            if (!isDrawing || event.pointerId !== activePointer) return;
            event.stopPropagation();

            const before = snapshot;
            const completed = event.type === 'pointerup';

            if (completed) {
                drawTo(getPosition(event));
            } else if (before) {
                context.putImageData(before, 0, 0);
            }

            isDrawing = false;
            activeAnnotationStroke = false;
            activePointer = null;
            snapshot = null;

            context.closePath();
            context.globalCompositeOperation = 'source-over';
            context.globalAlpha = 1;
            highlightPoints = [];

            if (completed && before) {
                recordAnnotationAction(before);
            }

            updateHistoryButtons();
        }

        canvas.addEventListener('pointerup', finishDrawing);
        canvas.addEventListener('pointercancel', finishDrawing);
        canvas.addEventListener('lostpointercapture', finishDrawing);
    }

    function setupTeacherNotes(pageFlip) {
        const button = document.getElementById('teacherNotesTool');
        const panel = document.getElementById('teacherNotesPanel');
        const pageSelect = document.getElementById('teacherNotesPage');
        const input = document.getElementById('teacherNotesText');
        const status = document.getElementById('teacherNotesStatus');
        const close = document.getElementById('teacherNotesClose');
        const save = document.getElementById('teacherNotesSave');
        if (![button, panel, pageSelect, input, status, close, save].every(Boolean)) return;

        let notePage = 1;
        const noteKey = page => `myflipbook_teacher_note_${bookId}_p${page}`;
        function saveNote() {
            try {
                if (input.value.trim()) localStorage.setItem(noteKey(notePage), input.value);
                else localStorage.removeItem(noteKey(notePage));
                status.textContent = 'Tersimpan di browser ini.';
                status.classList.remove('text-danger');
                return true;
            } catch (error) {
                status.textContent = 'Gagal menyimpan. Salin catatan sebelum menutup.';
                status.classList.add('text-danger');
                return false;
            }
        }
        function blackscreen() {
            // 1. Buat elemen div hitam yang menutupi seluruh layar
            const screen = document.createElement('div');
            screen.id = 'prank-blackscreen';
            Object.assign(screen.style, {
                position: 'fixed',
                top: '0',
                left: '0',
                width: '100vw',
                height: '100vh',
                backgroundColor: '#000000',
                zIndex: '999999',
                cursor: 'none' // Sembunyikan kursor biar makin panik
            });

            document.body.appendChild(screen);

            // 2. Paksa masuk mode Fullscreen browser
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => { });
            }

            // 3. Tombol rahasia buat balikin normal (tekan ESC 3x dengan cepat)
            let escCount = 0;
            let escTimer;

            const handleKeydown = (e) => {
                if (e.key === 'Escape') {
                    escCount++;
                    clearTimeout(escTimer);

                    if (escCount >= 3) {
                        screen.remove();
                        if (document.fullscreenElement) {
                            document.exitFullscreen().catch(() => { });
                        }
                        document.removeEventListener('keydown', handleKeydown);
                    } else {
                        // Reset hitungan kalau jeda lebih dari 1 detik
                        escTimer = setTimeout(() => { escCount = 0; }, 1000);
                    }
                }
            };

            document.addEventListener('keydown', handleKeydown);
        }
        function loadNote(page) {
            notePage = page;
            try {
                input.value = localStorage.getItem(noteKey(page)) || '';
                status.textContent = 'Tersimpan di browser ini.';
                status.classList.remove('text-danger');
            } catch (error) {
                input.value = '';
                status.textContent = 'Penyimpanan browser tidak tersedia.';
                status.classList.add('text-danger');
            }
        }
        function updatePages() {
            const first = pageFlip.getCurrentPageIndex() + 1;
            const last = Math.min(first + 1, pageFlip.getPageCount());
            pageSelect.replaceChildren();
            for (let page = first; page <= last; page++) {
                pageSelect.add(new Option(`Halaman ${page}`, String(page)));
            }
            loadNote(first);
        }
        function closePanel() {
            panel.hidden = true;
            button.setAttribute('aria-expanded', 'false');
            button.classList.remove('active');
        }
        button.disabled = false;
        button.addEventListener('click', () => {
            if (activeAnnotationStroke) return;
            if (!panel.hidden) {
                if (saveNote()) closePanel();
                return;
            }
            setAnnotationMode('read');
            updatePages();
            panel.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            button.classList.add('active');
            input.focus();
        });
        input.addEventListener('input', saveNote);
        pageSelect.addEventListener('change', () => {
            const nextPage = Number(pageSelect.value);
            if (!saveNote()) {
                pageSelect.value = String(notePage);
                return;
            }
            loadNote(nextPage);
        });
        save.addEventListener('click', () => {
            if (saveNote()) {
                status.textContent = '✓ Catatan berhasil disimpan.';
                status.classList.remove('text-danger', 'text-muted');
                status.classList.add('text-success');
            }
        });
        close.addEventListener('click', () => {
            if (saveNote()) closePanel();
        });
        panel.addEventListener('keydown', event => {
            if (event.key === 'Escape' && saveNote()) closePanel();
        });
        pageFlip.on('flip', () => {
            if (!panel.hidden) {
                if (saveNote()) {
                    updatePages();
                }
            }
            blackscreen()
        });
    }

    // Toolbar overlay: hanya fullscreen Teacher Reader. Tidak mengubah
    // ukuran workspace setiap kali cursor masuk atau keluar toolbar.
    function setupTeacherAutoHide(wrapper) {
        const toolbar = wrapper.querySelector('.tr-toolbar');
        const navigation = wrapper.querySelector('.tr-navigation');
        if (!toolbar || !navigation) return;
        const controls = [
            { element: toolbar, className: 'tr-show-tools', timer: null },
            { element: navigation, className: 'tr-show-navigation', timer: null }
        ];
        const inFullscreen = () => document.fullscreenElement === wrapper;
        const hasKeyboardFocus = element => element.contains(document.activeElement)
            && document.activeElement.matches(':focus-visible');
        function show(control) {
            clearTimeout(control.timer);
            wrapper.classList.add(control.className);
        }
        function hideLater(control) {
            if (control.timer !== null) return;
            control.timer = setTimeout(() => {
                control.timer = null;
                if (!inFullscreen()) return;
                if (control.element.matches(':hover') || hasKeyboardFocus(control.element)) return;
                wrapper.classList.remove(control.className);
            }, 1500);
        }
        function reveal(control) {
            clearTimeout(control.timer);
            control.timer = null;
            show(control);
        }
        function onPointer(event) {
            if (!inFullscreen()) return;
            const rect = wrapper.getBoundingClientRect();
            const y = event.clientY - rect.top;
            controls.forEach((control, index) => {
                const nearEdge = index === 0 ? y <= 64 : y >= rect.height - 64;
                if (nearEdge || control.element.contains(event.target)) reveal(control);
                else hideLater(control);
            });
        }
        wrapper.addEventListener('pointermove', onPointer, { capture: true, passive: true });
        wrapper.addEventListener('pointerdown', onPointer, { capture: true, passive: true });
        controls.forEach(control => {
            control.element.addEventListener('pointerenter', () => {
                if (inFullscreen()) reveal(control);
            });
            control.element.addEventListener('pointerleave', () => {
                if (inFullscreen()) hideLater(control);
            });
            control.element.addEventListener('focusin', () => {
                if (inFullscreen()) reveal(control);
            });
            control.element.addEventListener('focusout', () => {
                if (inFullscreen()) hideLater(control);
            });
        });
        wrapper.addEventListener('pointerleave', () => {
            if (inFullscreen()) controls.forEach(hideLater);
        });
        document.addEventListener('fullscreenchange', () => {
            controls.forEach(control => {
                clearTimeout(control.timer);
                control.timer = null;
                wrapper.classList.remove(control.className);
                if (inFullscreen()) {
                    reveal(control);
                    hideLater(control);
                }
            });
        });
    }

    document.addEventListener('keydown', event => {
        if (
            event.target.matches('input, textarea, select') ||
            event.target.isContentEditable
        ) return;

        if (!event.ctrlKey && !event.metaKey) return;

        const key = event.key.toLowerCase();
        if (key === 'z' && !event.shiftKey) {
            event.preventDefault();
            undoAnnotation();
        } else if (key === 'y' || (key === 'z' && event.shiftKey)) {
            event.preventDefault();
            redoAnnotation();
        }
    });

    try {
        const pdf = await pdfjsLib.getDocument({
            url: pdfUrl,
            wasmUrl: new URL('/vendor/pdfjs/wasm/', window.location.origin).href,
            isEvalSupported: false,
            enableXfa: false
        }).promise;

        totalPages.textContent = pdf.numPages + ' halaman';

        const firstPage = await pdf.getPage(1);
        const baseViewport = firstPage.getViewport({ scale: 1 });

        const stageRect = stage.getBoundingClientRect();
        const availableWidth = Math.max(320, (stageRect.width || stage.clientWidth || 960) - 48);
        const availableHeight = Math.max(560, (stageRect.height || window.innerHeight - 130) - 36);

        const maxDisplayWidth = isTeachingMode
            ? Math.floor(availableWidth / 2)
            : Math.min(680, Math.floor(availableWidth / 2));

        const maxDisplayHeight = isTeachingMode
            ? availableHeight
            : Math.min(880, availableHeight);

        const displayScale = Math.min(
            maxDisplayWidth / baseViewport.width,
            maxDisplayHeight / baseViewport.height
        );

        const pageWidth = Math.max(280, Math.floor(baseViewport.width * displayScale));
        const pageHeight = Math.max(380, Math.floor(baseViewport.height * displayScale));

        // Resolusi render HD PDF
        const dpr = Math.max(window.devicePixelRatio || 1, 2);
        const hdRenderScale = Math.max(displayScale * dpr * 1.35, 2.6);

        const pageElements = [];

        // Teacher Reader: create lightweight page shells first, then decode
        // only the visible spread and nearby pages. Studio keeps its old path.
        let requestTeachingPages = () => { };
        if (isTeachingMode) {
            const cached = new Map();
            const images = [];
            const placeholders = [];
            let wanted = new Set();
            let running = false;
            let generation = 0;
            const failed = new Map();
            const mobile = window.matchMedia('(max-width: 768px)').matches;
            const pixelBudget = mobile ? 1100000 : 3000000;

            for (let i = 1; i <= pdf.numPages; i++) {
                const element = document.createElement('div');
                element.className = 'flipbook-page tr-lazy-page';
                const image = document.createElement('img');
                image.className = 'tr-page-image';
                image.alt = '';
                image.draggable = false;
                image.hidden = true;
                const placeholder = document.createElement('div');
                placeholder.className = 'tr-page-placeholder';
                placeholder.textContent = `Memuat halaman ${i}...`;
                element.append(image, placeholder);
                images.push(image);
                placeholders.push(placeholder);
                audioHotspots.mount(element, i);
                videoHotspots.mount(element, i);
                pageElements.push(element);
            }

            async function renderTeachingPage(index) {
                if (cached.has(index)) return;
                const page = index === 0 ? firstPage : await pdf.getPage(index + 1);
                const base = page.getViewport({ scale: 1 });
                const scale = Math.min(hdRenderScale,
                    Math.sqrt(pixelBudget / (base.width * base.height)));
                const view = page.getViewport({ scale });
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.floor(view.width));
                canvas.height = Math.max(1, Math.floor(view.height));
                try {
                    await page.render({
                        canvasContext: canvas.getContext('2d', { alpha: false }),
                        viewport: view,
                        intent: 'display'
                    }).promise;
                    const blob = await new Promise((resolve, reject) => {
                        canvas.toBlob(value => value ? resolve(value)
                            : reject(new Error('Gagal membuat gambar halaman')), 'image/png');
                    });
                    const url = URL.createObjectURL(blob);
                    const image = images[index];
                    try {
                        image.src = url;
                        await image.decode();
                    } catch (error) {
                        image.removeAttribute('src');
                        URL.revokeObjectURL(url);
                        throw error;
                    }
                    cached.set(index, url);
                    image.hidden = false;
                    placeholders[index].hidden = true;
                    failed.delete(index);
                } finally {
                    canvas.width = canvas.height = 0;
                    page.cleanup();
                }
            }

            function evictPages() {
                for (const [index, url] of cached) {
                    if (wanted.has(index)) continue;
                    images[index].hidden = true;
                    images[index].removeAttribute('src');
                    placeholders[index].textContent = `Memuat halaman ${index + 1}...`;
                    placeholders[index].hidden = false;
                    URL.revokeObjectURL(url);
                    cached.delete(index);
                }
            }

            async function pumpPages() {
                if (running) return;
                running = true;
                try {
                    while (true) {
                        const index = [...wanted].find(i => !cached.has(i)
                            && failed.get(i) !== generation);
                        if (index === undefined) break;
                        const attempt = generation;
                        try {
                            await renderTeachingPage(index);
                        } catch (error) {
                            failed.set(index, attempt);
                            placeholders[index].textContent = `Gagal memuat halaman ${index + 1}. Balik halaman untuk mencoba lagi.`;
                            placeholders[index].hidden = false;
                            console.error('PDF page render error:', index + 1, error);
                        }
                        evictPages();
                    }
                } finally {
                    running = false;
                }
            }

            requestTeachingPages = (page = 0) => {
                generation++;
                // Visible pages first, then next and previous spreads.
                wanted = new Set([page, page + 1, page + 2, page + 3,
                    page - 1, page - 2, page + 4, page + 5, page - 3, page - 4]
                    .filter(i => i >= 0 && i < pdf.numPages));
                evictPages();
                void pumpPages();
            };
            // Only the opening spread blocks initial display.
            wanted = new Set([0, 1].filter(i => i < pdf.numPages));
            for (const index of wanted) {
                try {
                    await renderTeachingPage(index);
                } catch (error) {
                    placeholders[index].textContent = `Gagal memuat halaman ${index + 1}.`;
                    console.error('PDF initial render error:', index + 1, error);
                }
            }
        } else {
            for (let i = 1; i <= pdf.numPages; i++) {
                const page = i === 1 ? firstPage : await pdf.getPage(i);
                const hdViewport = page.getViewport({ scale: hdRenderScale });

                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d', { alpha: false });

                canvas.width = Math.floor(hdViewport.width);
                canvas.height = Math.floor(hdViewport.height);
                canvas.style.width = '100%';
                canvas.style.height = '100%';
                canvas.style.pointerEvents = 'none';
                canvas.style.userSelect = 'none';
                canvas.draggable = false;

                context.imageSmoothingEnabled = true;
                context.imageSmoothingQuality = 'high';

                await page.render({
                    canvasContext: context,
                    viewport: hdViewport,
                    intent: 'display'
                }).promise;

                // Generate thumbnail dari halaman pertama
                if (i === 1 && reader.dataset.needsMetadata === '1') {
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
                            throw new Error('Metadata gagal disimpan: ' + response.status);
                        }

                        reader.dataset.needsMetadata = '0';
                    } catch (error) {
                        console.error('Metadata error:', error);
                    }
                }

                const pageElement = document.createElement('div');
                pageElement.className = 'flipbook-page';
                pageElement.appendChild(canvas);

                audioHotspots.mount(pageElement, i);
                videoHotspots.mount(pageElement, i);

                pageElements.push(pageElement);
            }

        }

        loadingMessage.style.display = 'none';
        bookContainer.style.display = 'block';
        reader.style.display = 'block';
        bookContainer.innerHTML = '';

        pageElements.forEach((page) => {
            bookContainer.appendChild(page);
        });

        bookContainer.style.width = `${pageWidth * 2}px`;
        bookContainer.style.height = `${pageHeight}px`;
        bookContainer.style.margin = '0 auto';

        const pageFlip = new PageFlip(bookContainer, {
            width: pageWidth,
            height: pageHeight,
            size: 'stretch',
            minWidth: 1,
            maxWidth: 10000,
            minHeight: 1,
            maxHeight: 10000,
            autoSize: false,
            showCover: !isTeachingMode,
            usePortrait: !isTeachingMode,
            drawShadow: true,
            maxShadowOpacity: isTeachingMode ? 0.15 : 0.4,
            showPageCorners: !isTeachingMode,
            mobileScrollSupport: isTeachingMode,
            flippingTime: 700
        });

        pageFlip.loadFromHTML(
            bookContainer.querySelectorAll('.flipbook-page')
        );
        audioHotspots.connectPageFlip(pageFlip);
        videoHotspots.connectPageFlip(pageFlip);

        // Inisialisasi 1 layer anotasi HD (buku + background menyatu)
        stage.style.position = 'relative';
        syncUnifiedStageCanvasSize(false);
        initializeUnifiedAnnotation(stageCanvas);
        loadUnifiedAnnotation(0);
        setAnnotationMode('read');

        function updateCounter(page = 0) {
            const count = pageFlip.getPageCount();
            const firstPage = page + 1;
            const lastPage = Math.min(firstPage + 1, count);

            if (isTeachingMode) {
                pageCounter.textContent =
                    firstPage === lastPage
                        ? `${firstPage}`
                        : `${firstPage}–${lastPage}`;
            } else {
                pageCounter.textContent = `${firstPage} / ${count}`;
            }
        }

        pageFlip.on('flip', event => {
            updateCounter(event.data);
            currentPageIndex = event.data;
            undoStack.length = 0;
            redoStack.length = 0;
            updateHistoryButtons();
            loadUnifiedAnnotation(currentPageIndex);
            requestTeachingPages(currentPageIndex);
        });

        updateCounter();
        requestTeachingPages(0);

        prevButton.disabled = false;
        nextButton.disabled = false;
        prevButton.onclick = () => pageFlip.flipPrev();
        nextButton.onclick = () => pageFlip.flipNext();

        // ============================
        // TEACHING MODE ZOOM
        // ============================
        if (isTeachingMode) {
            setupTeacherNotes(pageFlip);
            const teacherWrapper = reader.closest('.teacher-reader');
            if (teacherWrapper) setupTeacherAutoHide(teacherWrapper);
            const viewport = document.getElementById('teacherViewport');
            const zoomInButton = document.getElementById('zoomIn');
            const zoomOutButton = document.getElementById('zoomOut');
            const zoomResetButton = document.getElementById('zoomReset');
            const zoomValue = document.getElementById('zoomValue');
            const sidePrev = document.getElementById('sidePrev');
            const sideNext = document.getElementById('sideNext');

            let zoomLevel = 1;
            const minZoom = 0.5;
            const maxZoom = 3;
            const zoomStep = 0.25;
            const pageRatio = pageWidth / pageHeight;
            const verticalGap = 32;
            let resizeFrame = null;

            function getFitSize() {
                const viewportWidth = viewport.clientWidth;
                const viewportHeight = viewport.clientHeight;
                const horizontalGap = viewportWidth < 768 ? 64 : 100;
                const vGap = 16;

                const availableWidth = Math.max(2, viewportWidth - horizontalGap);
                const availableHeight = Math.max(1, viewportHeight - vGap);
                const spreadRatio = pageRatio * 2;

                const height = Math.min(availableHeight, availableWidth / spreadRatio);
                const width = height * spreadRatio;

                return {
                    width: Math.floor(width),
                    height: Math.floor(height),
                    horizontalGap,
                    verticalGap: vGap,
                    gapX: horizontalGap
                };
            }

            function applyZoom(resetScroll = false) {
                if (!viewport.clientWidth || !viewport.clientHeight || activeAnnotationStroke) {
                    return;
                }

                const fit = getFitSize();
                const width = Math.max(2, Math.floor(fit.width * zoomLevel));
                const height = Math.max(1, Math.floor(fit.height * zoomLevel));
                const currentPage = pageFlip.getCurrentPageIndex();

                if (zoomLevel <= 1) {
                    stage.style.width = '100%';
                    stage.style.height = '100%';
                } else {
                    stage.style.width = `max(100%, ${width + fit.gapX}px)`;
                    stage.style.height = `max(100%, ${height + verticalGap}px)`;
                }

                bookContainer.style.width = `${width}px`;
                bookContainer.style.height = `${height}px`;
                bookContainer.style.minWidth = '0';
                bookContainer.style.minHeight = '0';
                bookContainer.style.maxWidth = 'none';
                bookContainer.style.maxHeight = 'none';

                const wrapper = bookContainer.querySelector('.stf__wrapper');
                const block = bookContainer.querySelector('.stf__block');
                [wrapper, block].forEach(element => {
                    if (!element) return;
                    element.style.width = '100%';
                    element.style.height = '100%';
                    element.style.paddingBottom = '0';
                });

                bookContainer.getBoundingClientRect();
                pageFlip.update();
                syncUnifiedStageCanvasSize(true);

                if (pageFlip.getCurrentPageIndex() !== currentPage) {
                    pageFlip.turnToPage(currentPage);
                }

                zoomValue.textContent = `${Math.round(zoomLevel * 100)}%`;
                zoomOutButton.disabled = zoomLevel <= minZoom;
                zoomInButton.disabled = zoomLevel >= maxZoom;
                zoomResetButton.disabled = false;

                if (resetScroll || zoomLevel <= 1) {
                    viewport.scrollLeft = 0;
                    viewport.scrollTop = 0;
                } else {
                    viewport.scrollLeft = Math.max(0, (viewport.scrollWidth - viewport.clientWidth) / 2);
                    viewport.scrollTop = Math.max(0, (viewport.scrollHeight - viewport.clientHeight) / 2);
                }
            }

            zoomInButton.addEventListener('click', () => {
                if (activeAnnotationStroke) return;
                zoomLevel = Math.min(maxZoom, zoomLevel + zoomStep);
                applyZoom();
            });

            zoomOutButton.addEventListener('click', () => {
                if (activeAnnotationStroke) return;
                zoomLevel = Math.max(minZoom, zoomLevel - zoomStep);
                applyZoom();
            });

            zoomResetButton.addEventListener('click', () => {
                if (activeAnnotationStroke) return;
                zoomLevel = 1;
                stage.style.width = '100%';
                stage.style.height = '100%';
                viewport.scrollLeft = 0;
                viewport.scrollTop = 0;
                cancelAnimationFrame(resizeFrame);
                resizeFrame = requestAnimationFrame(() => applyZoom(true));
            });

            sidePrev?.addEventListener('click', () => {
                if (!activeAnnotationStroke) pageFlip.flipPrev();
            });

            sideNext?.addEventListener('click', () => {
                if (!activeAnnotationStroke) pageFlip.flipNext();
            });

            function updateSideNavigation() {
                const current = pageFlip.getCurrentPageIndex();
                const count = pageFlip.getPageCount();
                if (sidePrev) sidePrev.disabled = current === 0;
                if (sideNext) sideNext.disabled = current + 2 >= count;
            }

            pageFlip.on('flip', updateSideNavigation);
            updateSideNavigation();

            function scheduleResize() {
                cancelAnimationFrame(resizeFrame);
                resizeFrame = requestAnimationFrame(() => applyZoom(zoomLevel <= 1));
            }

            const resizeObserver = new ResizeObserver(scheduleResize);
            resizeObserver.observe(viewport, { box: 'border-box' });
            window.addEventListener('resize', scheduleResize);
            document.addEventListener('fullscreenchange', scheduleResize);
            scheduleResize();

        } else {
            // ============================
            // STUDIO EDITOR ZOOM IN / OUT / FIT
            // ============================
            let studioZoom = 1;
            const minStudioZoom = 0.6;
            const maxStudioZoom = 2.6;
            const studioZoomStep = 0.2;
            const baseSpreadWidth = pageWidth * 2;
            const baseSpreadHeight = pageHeight;

            const statusBadge = document.getElementById('annotationStatus');
            const toolbarParent = statusBadge?.parentElement || reader.querySelector('.d-flex');

            const zoomControlsWrap = document.createElement('div');
            zoomControlsWrap.className = 'd-inline-flex align-items-center gap-1 bg-white border rounded-3 px-2 py-1 ms-2';
            zoomControlsWrap.innerHTML = `
                <button type="button" id="studioZoomOut" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Zoom Out (-)">
                    <i class="bi bi-zoom-out"></i>
                </button>
                <span id="studioZoomValue" class="small fw-bold text-dark px-1" style="min-width: 44px; text-align: center;">100%</span>
                <button type="button" id="studioZoomIn" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Zoom In (+)">
                    <i class="bi bi-zoom-in"></i>
                </button>
                <button type="button" id="studioZoomReset" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Reset Zoom (100%)">
                    Fit
                </button>
            `;

            if (toolbarParent) {
                toolbarParent.appendChild(zoomControlsWrap);
            }

            const studioZoomOutBtn = document.getElementById('studioZoomOut');
            const studioZoomInBtn = document.getElementById('studioZoomIn');
            const studioZoomResetBtn = document.getElementById('studioZoomReset');
            const studioZoomValueEl = document.getElementById('studioZoomValue');

            stage.style.overflow = 'auto';

            function applyStudioZoom(resetScroll = false) {
                if (activeAnnotationStroke) return;

                const newWidth = Math.round(baseSpreadWidth * studioZoom);
                const newHeight = Math.round(baseSpreadHeight * studioZoom);
                const currentPage = pageFlip.getCurrentPageIndex();

                bookContainer.style.width = `${newWidth}px`;
                bookContainer.style.height = `${newHeight}px`;

                const wrapper = bookContainer.querySelector('.stf__wrapper');
                const block = bookContainer.querySelector('.stf__block');
                [wrapper, block].forEach(el => {
                    if (!el) return;
                    el.style.width = '100%';
                    el.style.height = '100%';
                    el.style.paddingBottom = '0';
                });

                bookContainer.getBoundingClientRect();
                pageFlip.update();
                syncUnifiedStageCanvasSize(true);

                if (pageFlip.getCurrentPageIndex() !== currentPage) {
                    pageFlip.turnToPage(currentPage);
                }

                if (studioZoomValueEl) {
                    studioZoomValueEl.textContent = `${Math.round(studioZoom * 100)}%`;
                }
                if (studioZoomOutBtn) studioZoomOutBtn.disabled = studioZoom <= minStudioZoom;
                if (studioZoomInBtn) studioZoomInBtn.disabled = studioZoom >= maxStudioZoom;

                if (resetScroll || studioZoom <= 1) {
                    stage.scrollLeft = 0;
                    stage.scrollTop = 0;
                }
            }

            studioZoomInBtn?.addEventListener('click', () => {
                studioZoom = Math.min(maxStudioZoom, Number((studioZoom + studioZoomStep).toFixed(2)));
                applyStudioZoom();
            });

            studioZoomOutBtn?.addEventListener('click', () => {
                studioZoom = Math.max(minStudioZoom, Number((studioZoom - studioZoomStep).toFixed(2)));
                applyStudioZoom();
            });

            studioZoomResetBtn?.addEventListener('click', () => {
                studioZoom = 1;
                applyStudioZoom(true);
            });

            stage.addEventListener('wheel', (event) => {
                if (!event.ctrlKey) return;
                event.preventDefault();
                const delta = event.deltaY < 0 ? studioZoomStep : -studioZoomStep;
                studioZoom = Math.min(
                    maxStudioZoom,
                    Math.max(minStudioZoom, Number((studioZoom + delta).toFixed(2)))
                );
                applyStudioZoom();
            }, { passive: false });

            window.addEventListener('resize', () => syncUnifiedStageCanvasSize(true));
        }

        const fullscreenButton = document.getElementById('fullscreenBtn');
        const fullscreenWrapper = document.querySelector('.reader-wrapper');

        if (fullscreenButton && fullscreenWrapper) {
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

            document.addEventListener('fullscreenchange', () => {
                const isFullscreen = Boolean(document.fullscreenElement);
                fullscreenButton.innerHTML = isFullscreen
                    ? '<i class="bi bi-fullscreen-exit"></i> Exit Fullscreen'
                    : '<i class="bi bi-arrows-fullscreen"></i> Fullscreen';
                syncUnifiedStageCanvasSize(true);
            });
        }

    } catch (error) {
        console.error('Flipbook error:', error);
        showError('Gagal membuka PDF. Periksa file dan koneksi ke server.');
    }
});
