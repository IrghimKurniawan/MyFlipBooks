
import * as pdfjsLib from 'pdfjs-dist';
import { PageFlip } from 'page-flip';

pdfjsLib.GlobalWorkerOptions.workerSrc =
    '/vendor/pdfjs/pdf.worker.min.mjs';

document.addEventListener('DOMContentLoaded', async function () {

    const reader = document.getElementById('bookReader');
    if (!reader) return;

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

    try {
        const pdf = await pdfjsLib.getDocument(pdfUrl).promise;

        totalPages.textContent = pdf.numPages + ' halaman';

        const firstPage = await pdf.getPage(1);
        const viewport = firstPage.getViewport({ scale: 1 });

        const maxWidth = window.innerWidth < 768 ? 340 : 500;
        const maxHeight = window.innerHeight < 800 ? 500 : 650;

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

            const pageElement = document.createElement('div');
            pageElement.className = 'flipbook-page';

            pageElement.appendChild(canvas);

            pageElements.push(pageElement);

            console.log('Halaman berhasil dirender:', i);
        }

        loadingMessage.style.display = 'none';
        bookContainer.style.display = 'block';

        loadingMessage.style.display = 'none';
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
            size: 'fixed',
            minWidth: 250,
            maxWidth: 550,
            minHeight: 350,
            maxHeight: 750,
            showCover: true,
            mobileScrollSupport: false,
            flippingTime: 700,
            usePortrait: true,
            autoSize: true,
            maxShadowOpacity: 0.5
        });

        pageFlip.loadFromHTML(
            bookContainer.querySelectorAll('.flipbook-page')
        );

        console.log('Jumlah halaman Flipbook:', pageFlip.getPageCount());

        function updateCounter(page = 0) {
            pageCounter.textContent =
                `${page + 1} / ${pageFlip.getPageCount()}`;
        }

        pageFlip.on('flip', event => updateCounter(event.data));

        updateCounter();

        prevButton.disabled = false;
        nextButton.disabled = false;

        prevButton.onclick = () => pageFlip.flipPrev();
        nextButton.onclick = () => pageFlip.flipNext();

        document.getElementById('fullscreenBtn').onclick = () => {
            const wrapper = document.querySelector('.reader-wrapper');

            if (!document.fullscreenElement) {
                wrapper.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        };

    } catch (error) {
        console.error('Flipbook error:', error);
        showError('Gagal membuka PDF. Periksa file dan koneksi ke server.');
    }
});
