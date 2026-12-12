document.addEventListener('DOMContentLoaded', () => {
    // 1. Kartu Pratinjau Buku Terpilih & Sinkronisasi Tabel List Buku
    const bookSelect = document.getElementById('book_id');
    const bookCard = document.getElementById('selectedBookCard');
    const bookTitleEl = document.getElementById('selectedBookTitle');
    const bookDescEl = document.getElementById('selectedBookDesc');

    const catalogRows = Array.from(document.querySelectorAll('.catalog-book-row'));
    const catalogLangFilter = document.getElementById('bookCatalogLanguageFilter');
    const catalogSearchInput = document.getElementById('bookCatalogSearchInput');
    const catalogNoMatchRow = document.getElementById('catalogNoMatchRow');

    const syncCatalogSelection = (bookId) => {
        const normalizedId = String(bookId || '');
        catalogRows.forEach((row) => {
            const isMatch = normalizedId !== '' && String(row.dataset.bookId) === normalizedId;
            row.classList.toggle('table-active', isMatch);
            const radio = row.querySelector('.catalog-book-radio');
            if (radio) {
                radio.checked = isMatch;
            }
        });
    };

    const updateBookPreview = () => {
        const opt = bookSelect?.options[bookSelect.selectedIndex];
        if (opt && opt.value) {
            if (bookTitleEl) bookTitleEl.textContent = opt.dataset.title || opt.textContent.trim();
            if (bookDescEl) bookDescEl.textContent = opt.dataset.desc || '';
            bookCard?.classList.remove('d-none');
            syncCatalogSelection(opt.value);
        } else {
            bookCard?.classList.add('d-none');
            syncCatalogSelection('');
        }
    };

    const selectBookFromCatalog = (bookId, shouldScroll = false) => {
        if (!bookSelect) return;
        bookSelect.value = String(bookId || '');
        updateBookPreview();
        if (shouldScroll) {
            bookSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    };

    catalogRows.forEach((row) => {
        const bookId = row.dataset.bookId;
        const radio = row.querySelector('.catalog-book-radio');
        const btn = row.querySelector('.catalog-select-btn');

        radio?.addEventListener('change', () => {
            if (radio.checked) {
                selectBookFromCatalog(bookId, false);
            }
        });

        btn?.addEventListener('click', () => {
            selectBookFromCatalog(bookId, true);
        });
    });

    const filterBookCatalog = () => {
        const selectedLang = (catalogLangFilter?.value || '').trim();
        const kw = (catalogSearchInput?.value || '').trim().toLowerCase();

        let visibleCount = 0;

        catalogRows.forEach((row) => {
            const rowLang = (row.dataset.language || '').trim();
            const rowSearch = (row.dataset.search || '').trim();

            const matchLang = selectedLang === '' || rowLang === selectedLang;
            const matchKw = kw === '' || rowSearch.includes(kw);
            const show = matchLang && matchKw;

            row.style.display = show ? '' : 'none';
            if (show) {
                visibleCount++;
            }
        });

        if (catalogNoMatchRow) {
            catalogNoMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    };

    catalogLangFilter?.addEventListener('change', filterBookCatalog);
    catalogSearchInput?.addEventListener('input', filterBookCatalog);

    bookSelect?.addEventListener('change', updateBookPreview);
    updateBookPreview();
    filterBookCatalog();

    // 2. Pencarian Penerima & Render Pill Tags Terpilih
    const recipientSearch = document.getElementById('recipientSearchInput');
    const recipientItems = document.querySelectorAll('.recipient-item');
    const checkboxes = document.querySelectorAll('.recipient-checkbox');
    const pillsContainer = document.getElementById('selectedPillsContainer');

    const renderSelectedPills = () => {
        if (!pillsContainer) return;
        const checked = Array.from(checkboxes).filter((cb) => cb.checked);
        pillsContainer.innerHTML = checked.map((cb) => `
            <span class="ab2-pill">
                <span>${cb.dataset.name} (${cb.dataset.role})</span>
                <button type="button" data-target-id="${cb.id}" title="Hapus">&times;</button>
            </span>
        `).join('');

        pillsContainer.querySelectorAll('button').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.dataset.targetId);
                if (target) {
                    target.checked = false;
                    renderSelectedPills();
                }
            });
        });
    };

    checkboxes.forEach((cb) => cb.addEventListener('change', renderSelectedPills));
    renderSelectedPills();

    recipientSearch?.addEventListener('input', (e) => {
        const kw = e.target.value.trim().toLowerCase();
        recipientItems.forEach((item) => {
            const match = !kw || (item.dataset.search || '').includes(kw);
            item.style.display = match ? 'flex' : 'none';
        });
    });

    // 3. Preset Hari & Kalender Durasi Akses Buku
    const expiresInput = document.getElementById('expires_at');
    const daysCountEl = document.getElementById('duration-days-count');
    const presetBtns = document.querySelectorAll('.ab2-preset-btn');

    const formatDateInput = (dateObj) => {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    const syncDurationState = () => {
        if (!expiresInput || !expiresInput.value) return;
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        const selectedDate = new Date(expiresInput.value + 'T00:00:00');
        const diffDays = Math.round((selectedDate - today) / (1000 * 60 * 60 * 24));

        if (daysCountEl) {
            daysCountEl.textContent = diffDays > 0 ? `${diffDays} hari` : 'tanggal tidak valid';
        }

        presetBtns.forEach((btn) => {
            btn.classList.toggle('active', parseInt(btn.dataset.days, 10) === diffDays);
        });
    };

    presetBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const days = parseInt(btn.dataset.days, 10);
            const targetDate = new Date();
            targetDate.setDate(targetDate.getDate() + days);
            expiresInput.value = formatDateInput(targetDate);
            syncDurationState();
        });
    });

    expiresInput?.addEventListener('change', syncDurationState);
    syncDurationState();

    // 4. Filter & Live Search Tabel Daftar Assignment
    const assignSearch = document.getElementById('assignmentSearchInput');
    const assignStatus = document.getElementById('assignmentStatusFilter');
    const assignRows = document.querySelectorAll('.assignment-row');

    const filterAssignments = () => {
        const kw = (assignSearch?.value || '').trim().toLowerCase();
        const st = assignStatus?.value || 'all';

        assignRows.forEach((row) => {
            const matchKw = !kw || (row.dataset.search || '').includes(kw);
            const matchSt = st === 'all' || row.dataset.status === st;
            row.style.display = matchKw && matchSt ? '' : 'none';
        });
    };

    assignSearch?.addEventListener('input', filterAssignments);
    assignStatus?.addEventListener('change', filterAssignments);
});
