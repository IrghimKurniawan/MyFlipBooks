import * as pdfjsLib from 'pdfjs-dist';
import { PageFlip } from 'page-flip';

async function initReader() {
    const root = document.getElementById('assignedBookReader');
    if (!root) return;
    const stage = document.getElementById('abStage');
    const container = document.getElementById('abFlipbook');
    const status = document.getElementById('abStatus');
    const counter = document.getElementById('abCounter');
    const prev = document.getElementById('abPrev');
    const next = document.getElementById('abNext');
    const media = [...root.querySelectorAll('[data-media-page]')];
    pdfjsLib.GlobalWorkerOptions.workerSrc = root.dataset.workerUrl;
    try {
        const pdf = await pdfjsLib.getDocument({url: root.dataset.pdfUrl, isEvalSupported: false, enableXfa: false}).promise;
        const first = await pdf.getPage(1);
        const base = first.getViewport({scale: 1});
        const available = Math.max(160, stage.clientWidth - 24);
        const width = Math.max(1, Math.floor(Math.min(base.width * 1.5, available < 580 ? available : available / 2, 500, 670 * base.width / base.height)));
        const height = Math.max(1, Math.round(width * base.height / base.width));
        const pages = Array.from({length: pdf.numPages}, (_, i) => {
            const el = document.createElement('div');
            el.className = 'ab-flip-page';
            el.textContent = `Halaman ${i + 1}`;
            container.appendChild(el);
            return el;
        });
        const pending = new Map();
        let desired = new Set();
        async function render(index) {
            if (!pages[index] || pages[index].querySelector('canvas')) return;
            if (pending.has(index)) return pending.get(index);
            const task = (async () => {
                const page = await pdf.getPage(index + 1);
                const size = page.getViewport({scale: 1});
                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                const viewport = page.getViewport({scale: Math.min(width / size.width, height / size.height) * dpr});
                const canvas = document.createElement('canvas');
                canvas.width = Math.ceil(viewport.width);
                canvas.height = Math.ceil(viewport.height);
                canvas.setAttribute('aria-label', `Halaman ${index + 1}`);
                try {
                    await page.render({canvasContext: canvas.getContext('2d'), viewport}).promise;
                    if (desired.has(index)) pages[index].replaceChildren(canvas);
                } finally { page.cleanup(); }
            })().catch(error => {
                console.error(error);
                pages[index].textContent = `Gagal memuat halaman ${index + 1}`;
            }).finally(() => pending.delete(index));
            pending.set(index, task);
            return task;
        }
        function windowPages(index) {
            desired = new Set();
            for (let i = Math.max(0, index - 2); i <= Math.min(pdf.numPages - 1, index + 3); i++) desired.add(i);
            pages.forEach((el, i) => { if (!desired.has(i) && el.querySelector('canvas')) el.textContent = `Halaman ${i + 1}`; });
            return Promise.all([...desired].map(render));
        }
        await windowPages(0);
        const flip = new PageFlip(container, {width, height, size: 'stretch', minWidth: Math.min(width, 160), maxWidth: width, minHeight: Math.min(height, 160), maxHeight: height, showCover: true, usePortrait: true, autoSize: true, mobileScrollSupport: false, maxShadowOpacity: .35});
        function refresh() {
            const index = flip.getCurrentPageIndex();
            const landscape = flip.getOrientation() === 'landscape';
            // Cover is a single page; following landscape spreads contain two pages.
            const spreadStart = landscape && index > 0 ? index - ((index - 1) % 2) : index;
            const end = Math.min(pdf.numPages - 1, landscape && spreadStart > 0 ? spreadStart + 1 : spreadStart);
            counter.textContent = `${spreadStart + 1}${end > spreadStart ? '–' + (end + 1) : ''} / ${pdf.numPages}`;
            prev.disabled = spreadStart === 0;
            next.disabled = end === pdf.numPages - 1;
            windowPages(spreadStart);
            let visible = 0;
            media.forEach(el => {
                const page = Number(el.dataset.mediaPage) - 1;
                const show = page >= spreadStart && page <= end;
                if (!show) el.querySelector('audio,video')?.pause();
                el.hidden = !show;
                if (show) visible++;
            });
            const empty = document.getElementById('abNoMedia');
            if (empty) empty.hidden = visible !== 0;
        }
        flip.loadFromHTML(pages);
        flip.on('flip', refresh);
        flip.on('changeOrientation', refresh);
        prev.addEventListener('click', () => flip.flipPrev());
        next.addEventListener('click', () => flip.flipNext());
        status.hidden = true;
        refresh();
    } catch (error) {
        console.error(error);
        status.textContent = 'Buku gagal dimuat. Pastikan akses masih aktif, file PDF dan PDF.js worker tersedia.';
        status.classList.add('text-danger');
        counter.textContent = 'Gagal memuat';
    }
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initReader, {once:true});
else initReader();
