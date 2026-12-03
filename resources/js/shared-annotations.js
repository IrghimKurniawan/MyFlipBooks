
export function createSharedAnnotationManager(reader) {

    const SVG_NS = 'http://www.w3.org/2000/svg';


    // ============================
    // DOM ELEMENTS
    // ============================
    const stage = document.querySelector('.shared-stage');

    const readButton =
        document.getElementById('sharedReadTool');

    const penButton =
        document.getElementById('sharedPenTool');

    const colorInput =
        document.getElementById('sharedAnnotationColor');

    const sizeInput =
        document.getElementById('sharedAnnotationSize');

    const sizeValue =
        document.getElementById('sharedAnnotationSizeValue');

    const undoButton =
        document.getElementById('sharedUndoAnnotation');

    const redoButton =
        document.getElementById('sharedRedoAnnotation');

    const clearButton =
        document.getElementById('sharedClearAnnotations');

    const status =
        document.getElementById('sharedAnnotationStatus');


    // ============================
    // ANNOTATION STATE
    // ============================

    let mode = 'read';

    let pageFlip = null;

    let activeStroke = null;

    const layers = new Map();

    const undoStack = [];

    const redoStack = [];

    const MAX_HISTORY = 100;


    // ============================
    // UPDATE HISTORY BUTTONS
    // ============================

    function updateHistoryButtons() {

        undoButton.disabled = undoStack.length === 0;

        redoButton.disabled = redoStack.length === 0;

        const hasAnnotations = Array.from(
            layers.values()
        ).some(layer => layer.childElementCount > 0);

        clearButton.disabled = !hasAnnotations;
    }


    function pushHistory(action) {

        undoStack.push(action);

        if (undoStack.length > MAX_HISTORY) {

            undoStack.shift();
        }

        // Coretan baru membatalkan riwayat redo

        redoStack.length = 0;

        updateHistoryButtons();
    }


    // ============================
    // CANCEL ACTIVE STROKE
    // ============================

    function cancelStroke() {

        if (!activeStroke) return;

        const stroke = activeStroke;

        activeStroke = null;

        stroke.path.remove();

        if (
            stroke.layer.hasPointerCapture(
                stroke.pointerId
            )
        ) {

            stroke.layer.releasePointerCapture(
                stroke.pointerId
            );
        }

        updateHistoryButtons();
    }


    // ============================
    // READ & PEN MODE
    // ============================

    function setMode(nextMode) {

        cancelStroke();

        mode = nextMode;

        const isPen = mode === 'pen';

        // Aktifkan anotasi pada buku
        reader.classList.toggle(
            'shared-pen-mode',
            isPen
        );

        // Aktifkan anotasi di luar buku
        stage?.classList.toggle(
            'shared-stage-pen',
            isPen
        );

        readButton.className = isPen
            ? 'btn btn-outline-secondary btn-sm'
            : 'btn btn-primary btn-sm';

        penButton.className = isPen
            ? 'btn btn-primary btn-sm'
            : 'btn btn-outline-secondary btn-sm';

        readButton.setAttribute(
            'aria-pressed',
            String(!isPen)
        );

        penButton.setAttribute(
            'aria-pressed',
            String(isPen)
        );

        status.classList.toggle(
            'annotation-pen-active',
            isPen
        );

        status.querySelector('span').textContent =
            isPen ? 'Pen Mode' : 'Read Mode';
    }


    // ============================
    // GET POINTER POSITION
    // ============================

    function getPosition(layer, event) {

        const matrix = layer.getScreenCTM();

        if (!matrix) return null;

        const point = layer.createSVGPoint();

        point.x = event.clientX;

        point.y = event.clientY;

        const position = point.matrixTransform(
            matrix.inverse()
        );

        const bounds = layer.viewBox.baseVal;

        return {
            x: Math.max(
                0,
                Math.min(bounds.width, position.x)
            ),

            y: Math.max(
                0,
                Math.min(bounds.height, position.y)
            ),
        };
    }


    // ============================
    // MOUNT ANNOTATION LAYER
    // ============================

    function mount(
        pageElement,
        pageNumber,
        pageWidth,
        pageHeight,
        isStage = false
    ) {

        const layer = document.createElementNS(
            SVG_NS,
            'svg'
        );

        layer.setAttribute(
            'class',
            isStage
                ? 'shared-annotation-layer shared-stage-annotation'
                : 'shared-annotation-layer'
        );

        layer.setAttribute(
            'viewBox',
            `0 0 ${pageWidth} ${pageHeight}`
        );

        layer.setAttribute(
            'preserveAspectRatio',
            'none'
        );

        pageElement.appendChild(layer);

        layers.set(pageNumber, layer);


        // ============================
        // PREVENT PAGEFLIP CONFLICT
        // ============================

        const blockedEvents = [

            'mousedown',
            'mousemove',
            'mouseup',
            'click',
            'dblclick',
            'touchstart',
            'touchmove',
            'touchend',
            'touchcancel',

        ];

        blockedEvents.forEach(eventName => {

            layer.addEventListener(eventName, event => {

                if (mode === 'pen') {

                    event.stopPropagation();
                }
            });
        });


        // ============================
        // START DRAWING
        // ============================

        layer.addEventListener('pointerdown', event => {

            if (mode !== 'pen') return;

            if (activeStroke || event.button !== 0) return;

            event.preventDefault();

            event.stopPropagation();

            const point = getPosition(layer, event);

            if (!point) return;

            const path = document.createElementNS(
                SVG_NS,
                'path'
            );

            const penColor = colorInput.value;

            const penSize = Number(sizeInput.value);

            // Garis pendek agar klik biasa menghasilkan titik

            const pathData =
                `M ${point.x} ${point.y} ` +
                `L ${point.x + 0.01} ${point.y}`;

            path.setAttribute('d', pathData);

            path.setAttribute('fill', 'none');

            path.setAttribute('stroke', penColor);

            path.setAttribute(
                'stroke-width',
                penSize
            );

            path.setAttribute(
                'stroke-linecap',
                'round'
            );

            path.setAttribute(
                'stroke-linejoin',
                'round'
            );

            layer.appendChild(path);

            activeStroke = {
                layer,
                path,
                pageNumber,
                pointerId: event.pointerId,
                pathData,
            };

            layer.setPointerCapture(
                event.pointerId
            );
        });


        // ============================
        // DRAWING MOVEMENT
        // ============================

        layer.addEventListener('pointermove', event => {

            if (!activeStroke) return;

            if (activeStroke.layer !== layer) return;

            if (
                activeStroke.pointerId !== event.pointerId
            ) return;

            event.preventDefault();

            event.stopPropagation();

            const point = getPosition(layer, event);

            if (!point) return;

            activeStroke.pathData +=
                ` L ${point.x.toFixed(2)} ${point.y.toFixed(2)}`;

            activeStroke.path.setAttribute(
                'd',
                activeStroke.pathData
            );
        });


        // ============================
        // FINISH DRAWING
        // ============================

        layer.addEventListener('pointerup', event => {

            if (!activeStroke) return;

            if (activeStroke.layer !== layer) return;

            if (
                activeStroke.pointerId !== event.pointerId
            ) return;

            event.preventDefault();

            event.stopPropagation();

            const stroke = activeStroke;

            activeStroke = null;

            if (
                layer.hasPointerCapture(event.pointerId)
            ) {

                layer.releasePointerCapture(
                    event.pointerId
                );
            }

            pushHistory({

                type: 'stroke',

                pageNumber: stroke.pageNumber,

                undo: () => {

                    stroke.path.remove();
                },

                redo: () => {

                    stroke.layer.appendChild(
                        stroke.path
                    );
                },

            });
        });


        // ============================
        // POINTER CANCEL
        // ============================

        function handleCancel(event) {

            if (
                activeStroke &&
                activeStroke.layer === layer &&
                activeStroke.pointerId === event.pointerId
            ) {

                cancelStroke();
            }
        }

        layer.addEventListener(
            'pointercancel',
            handleCancel
        );

        layer.addEventListener(
            'lostpointercapture',
            handleCancel
        );
    }
    // ============================
    // ANNOTATION OUTSIDE BOOK
    // ============================

    function mountStage() {

        if (!stage) return;

        if (layers.has('stage')) return;

        const width = stage.clientWidth;

        const height = stage.clientHeight;

        if (!width || !height) return;

        mount(
            stage,
            'stage',
            width,
            height,
            true
        );
    }

    // ============================
    // NAVIGATE TO ANNOTATED PAGE
    // ============================

    function goToPage(pageNumber) {

        if (
            !pageFlip ||
            !Number.isInteger(pageNumber)
        ) return;

        const pageIndex = pageNumber - 1;

        if (
            pageIndex >= 0 &&
            pageIndex < pageFlip.getPageCount() &&
            pageIndex !== pageFlip.getCurrentPageIndex()
        ) {

            pageFlip.turnToPage(pageIndex);
        }
    }


    // ============================
    // UNDO ANNOTATION
    // ============================

    function undo() {

        cancelStroke();

        const action = undoStack.pop();

        if (!action) return;

        action.undo();

        redoStack.push(action);

        goToPage(action.pageNumber);

        updateHistoryButtons();
    }


    // ============================
    // REDO ANNOTATION
    // ============================

    function redo() {

        cancelStroke();

        const action = redoStack.pop();

        if (!action) return;

        action.redo();

        undoStack.push(action);

        goToPage(action.pageNumber);

        updateHistoryButtons();
    }


    // ============================
    // CLEAR ALL ANNOTATIONS
    // ============================

    function clearAnnotations() {

        cancelStroke();

        const entries = [];

        layers.forEach(layer => {

            Array.from(layer.children).forEach(path => {

                entries.push({
                    layer,
                    path,
                });
            });
        });

        if (!entries.length) return;

        const confirmed = window.confirm(
            'Hapus semua anotasi pada buku ini?'
        );

        if (!confirmed) return;

        entries.forEach(({ path }) => {

            path.remove();
        });

        // Clear juga bisa dibatalkan menggunakan Undo

        pushHistory({

            type: 'clear',

            undo: () => {

                entries.forEach(({ layer, path }) => {

                    layer.appendChild(path);
                });
            },

            redo: () => {

                entries.forEach(({ path }) => {

                    path.remove();
                });
            },

        });
    }


    // ============================
    // TOOLBAR EVENTS
    // ============================

    readButton.addEventListener('click', () => {

        setMode('read');
    });

    penButton.addEventListener('click', () => {

        setMode('pen');
    });

    sizeInput.addEventListener('input', () => {

        sizeValue.textContent = sizeInput.value;
    });

    undoButton.addEventListener('click', undo);

    redoButton.addEventListener('click', redo);

    clearButton.addEventListener(
        'click',
        clearAnnotations
    );


    // ============================
    // KEYBOARD SHORTCUTS
    // ============================

    document.addEventListener('keydown', event => {

        const target = event.target;

        if (
            ['INPUT', 'TEXTAREA', 'SELECT'].includes(
                target.tagName
            ) ||
            target.isContentEditable
        ) return;

        if (!event.ctrlKey && !event.metaKey) return;

        const key = event.key.toLowerCase();

        // CTRL + Z

        if (key === 'z' && !event.shiftKey) {

            event.preventDefault();

            undo();
        }

        // CTRL + Y / CTRL + SHIFT + Z

        if (
            key === 'y' ||
            (key === 'z' && event.shiftKey)
        ) {

            event.preventDefault();

            redo();
        }
    });


    // ============================
    // PAGEFLIP INTEGRATION
    // ============================

    function connectPageFlip(instance) {

        pageFlip = instance;

        // Inisialisasi anotasi di luar buku
        mountStage();

        penButton.disabled = false;

        pageFlip.on('flip', () => {

            cancelStroke();
        });
    }


    // ============================
    // INITIAL STATE
    // ============================

    setMode('read');

    updateHistoryButtons();


    return {
        mount,
        connectPageFlip,
        setMode,
        undo,
        redo,
    };
}
