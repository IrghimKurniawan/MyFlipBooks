
import * as pdfjsLib from 'pdfjs-dist';
import { PageFlip } from 'page-flip';

import * as bootstrap from 'bootstrap';

import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';

import { createAudioHotspotManager } from './audio-hotspots.js';
import { createVideoHotspotManager } from './video-hotspots.js';
import { createSharedAnnotationManager } from './shared-annotations.js';

window.bootstrap = bootstrap;

pdfjsLib.GlobalWorkerOptions.workerSrc =
    '/vendor/pdfjs/pdf.worker.min.mjs';


document.addEventListener('DOMContentLoaded', async function () {

    const reader = document.getElementById('bookReader');

    if (!reader) return;


    // ============================
    // DOM ELEMENTS
    // ============================

    const bookContainer = document.getElementById('bookContainer');

    const loading = document.getElementById('loadingMessage');

    const progress = document.getElementById('loadingProgress');

    const errorMessage = document.getElementById('errorMessage');

    const stage = document.querySelector('.shared-stage');

    const pageCounter = document.getElementById('pageCounter');

    const firstButton = document.getElementById('firstPage');

    const prevButton = document.getElementById('prevPage');

    const nextButton = document.getElementById('nextPage');

    const lastButton = document.getElementById('lastPage');

    const fullscreenButton = document.getElementById('sharedFullscreen');

    const jumpInput = document.getElementById('jumpPageInput');

    const jumpButton = document.getElementById('jumpPageButton');

    const pdfUrl = reader.dataset.pdfUrl;


    // ============================
    // HOTSPOT MANAGERS
    // ============================

    const audioHotspots = createAudioHotspotManager(reader);

    const videoHotspots = createVideoHotspotManager(
        reader,
        () => audioHotspots.stop()
    );
    const annotationManager =
        createSharedAnnotationManager(reader);


    // ============================
    // ERROR MESSAGE
    // ============================

    function showError(message) {

        loading.hidden = true;

        reader.hidden = true;

        errorMessage.textContent = message;

        errorMessage.classList.remove('d-none');

        console.error(message);
    }


    try {

        // ============================
        // LOAD PDF
        // ============================

        const pdf = await pdfjsLib.getDocument({
            url: pdfUrl,
        }).promise;

        console.log(
            'Shared PDF loaded:',
            pdf.numPages,
            'pages'
        );


        // ============================
        // CALCULATE PAGE SIZE
        // ============================

        const firstPage = await pdf.getPage(1);

        const viewport = firstPage.getViewport({
            scale: 1,
        });

        const availableWidth = Math.max(
            120,
            stage.clientWidth - 24
        );

        const availableHeight = Math.max(
            160,
            stage.clientHeight - 24
        );

        const portrait = availableWidth < 700;

        const maxWidth = portrait
            ? Math.min(500, availableWidth)
            : Math.min(
                550,
                Math.floor(availableWidth / 2)
            );

        const maxHeight = Math.min(
            750,
            availableHeight
        );

        const scale = Math.min(
            maxWidth / viewport.width,
            maxHeight / viewport.height
        );

        const pageWidth = Math.max(
            1,
            Math.floor(viewport.width * scale)
        );

        const pageHeight = Math.max(
            1,
            Math.floor(viewport.height * scale)
        );


        // ============================
        // RENDER ALL PDF PAGES
        // ============================

        const pages = [];

        for (let i = 1; i <= pdf.numPages; i++) {

            progress.textContent =
                `Rendering page ${i} of ${pdf.numPages}`;

            const page = i === 1
                ? firstPage
                : await pdf.getPage(i);

            const originalViewport = page.getViewport({
                scale: 1,
            });

            const renderScale = Math.min(
                pageWidth / originalViewport.width,
                pageHeight / originalViewport.height
            );

            const pageViewport = page.getViewport({
                scale: renderScale,
            });


            // ============================
            // CREATE PAGE CANVAS
            // ============================

            const canvas = document.createElement('canvas');

            canvas.width = pageWidth;

            canvas.height = pageHeight;

            const context = canvas.getContext('2d');

            context.fillStyle = '#ffffff';

            context.fillRect(
                0,
                0,
                pageWidth,
                pageHeight
            );

            const offsetX =
                (pageWidth - pageViewport.width) / 2;

            const offsetY =
                (pageHeight - pageViewport.height) / 2;

            await page.render({

                canvasContext: context,

                viewport: pageViewport,

                transform: [
                    1, 0, 0, 1,
                    offsetX, offsetY,
                ],

            }).promise;


            // ============================
            // CREATE FLIPBOOK PAGE
            // ============================

            const pageElement =
                document.createElement('div');

            pageElement.className = 'flipbook-page';

            pageElement.dataset.pageNumber = i;

            pageElement.appendChild(canvas);


            // AUDIO HOTSPOT

            audioHotspots.mount(pageElement, i);


            // VIDEO HOTSPOT

            videoHotspots.mount(pageElement, i);


            // ANNOTATION LAYER

            annotationManager.mount(
                pageElement,
                i,
                pageWidth,
                pageHeight
            );


            pages.push(pageElement);

            page.cleanup();
        }


        // ============================
        // SHOW READER
        // ============================

        bookContainer.replaceChildren(...pages);

        reader.hidden = false;

        loading.hidden = true;

        bookContainer.style.width =
            `${portrait ? pageWidth : pageWidth * 2}px`;

        bookContainer.style.height =
            `${pageHeight}px`;


        // ============================
        // INIT PAGEFLIP
        // ============================

        const pageFlip = new PageFlip(
            bookContainer,
            {
                width: pageWidth,

                height: pageHeight,

                size: 'stretch',

                minWidth: Math.min(120, pageWidth),

                maxWidth: pageWidth,

                minHeight: Math.min(160, pageHeight),

                maxHeight: pageHeight,

                showCover: true,

                usePortrait: true,

                autoSize: true,

                mobileScrollSupport: false,

                flippingTime: 700,

                maxShadowOpacity: 0.5,
            }
        );

        pageFlip.loadFromHTML(
            bookContainer.querySelectorAll('.flipbook-page')
        );


        // ============================
        // UPDATE PAGE COUNTER
        // ============================

        function updateCounter(pageIndex) {

            const current = pageIndex + 1;

            const total = pageFlip.getPageCount();

            pageCounter.textContent =
                `${current} / ${total}`;

            jumpInput.value = current;

            prevButton.disabled = current <= 1;

            firstButton.disabled = current <= 1;

            nextButton.disabled = current >= total;

            lastButton.disabled = current >= total;
        }

        pageFlip.on('flip', event => {

            updateCounter(event.data);

        });


        // ============================
        // CONNECT HOTSPOTS
        // ============================

        audioHotspots.connectPageFlip(pageFlip);

        videoHotspots.connectPageFlip(pageFlip);

        annotationManager.connectPageFlip(pageFlip);


        // ============================
        // PAGE NAVIGATION
        // ============================

        prevButton.addEventListener('click', () => {

            pageFlip.flipPrev();

        });

        nextButton.addEventListener('click', () => {

            pageFlip.flipNext();

        });

        firstButton.addEventListener('click', () => {

            pageFlip.turnToPage(0);

        });

        lastButton.addEventListener('click', () => {

            pageFlip.turnToPage(
                pageFlip.getPageCount() - 1
            );

        });


        function jumpToPage() {

            const page = Number(jumpInput.value);

            if (
                !Number.isInteger(page) ||
                page < 1 ||
                page > pageFlip.getPageCount()
            ) {

                jumpInput.reportValidity();

                return;
            }

            pageFlip.turnToPage(page - 1);

            updateCounter(
                pageFlip.getCurrentPageIndex()
            );
        }

        jumpInput.max = pageFlip.getPageCount();

        jumpInput.disabled = false;

        jumpButton.disabled = false;

        jumpButton.addEventListener('click', jumpToPage);

        jumpInput.addEventListener('keydown', event => {

            if (event.key === 'Enter') {

                event.preventDefault();

                jumpToPage();
            }
        });


        // ============================
        // FULLSCREEN
        // ============================

        fullscreenButton.addEventListener('click', async () => {

            try {

                if (!document.fullscreenElement) {

                    await document.documentElement
                        .requestFullscreen();

                } else {

                    await document.exitFullscreen();
                }

            } catch (error) {

                console.error('Fullscreen unavailable:', error);

            }
        });


        // ============================
        // RESPONSIVE RESIZE
        // ============================

        if ('ResizeObserver' in window) {

            let resizeFrame = null;

            const observer = new ResizeObserver(() => {

                if (resizeFrame !== null) {

                    cancelAnimationFrame(resizeFrame);
                }

                resizeFrame = requestAnimationFrame(() => {

                    pageFlip.update();

                });
            });

            observer.observe(stage);
        }


        // ============================
        // INITIAL STATE
        // ============================

        updateCounter(
            pageFlip.getCurrentPageIndex()
        );

        console.log(
            'Shared flipbook ready:',
            pageFlip.getPageCount(),
            'pages'
        );

    } catch (error) {

        console.error('Shared flipbook error:', error);

        showError(
            'Gagal membuka flipbook. Pastikan link masih aktif dan buku sudah dibuka dengan password yang benar.'
        );
    }

});
