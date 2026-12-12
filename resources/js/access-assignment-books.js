document.addEventListener('DOMContentLoaded', () => {
    const panel = document.getElementById('assignableBooksPanel');
    const bookSelect = document.getElementById('assignBookSelect');
    const langFilter = document.getElementById('bookLanguageFilter');
    const titleSearch = document.getElementById('bookTitleSearch');
    const resetAccountLangBtn = document.getElementById('resetBookLangToAccount');
    const noFilteredRow = document.getElementById('noFilteredBooksRow');

    if (!panel || !bookSelect) return;

    const rows = Array.from(panel.querySelectorAll('.assignable-book-row'));
    const selectOptions = Array.from(bookSelect.options);

    function syncBookSelection(bookId, scrollToForm = false) {
        const normalizedId = String(bookId || '');

        if (normalizedId && bookSelect.value !== normalizedId) {
            const hasOption = selectOptions.some((opt) => String(opt.value) === normalizedId);
            if (hasOption) {
                bookSelect.value = normalizedId;
            }
        }

        rows.forEach((row) => {
            const isSelected = normalizedId !== '' && String(row.dataset.bookId) === normalizedId;
            row.classList.toggle('table-active', isSelected);

            const radio = row.querySelector('.book-row-radio');
            if (radio) {
                radio.checked = isSelected;
            }
        });

        if (scrollToForm && normalizedId) {
            bookSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function applyBookFilters() {
        const selectedLang = (langFilter?.value || '').trim();
        const query = (titleSearch?.value || '').trim().toLowerCase();

        let visibleCount = 0;

        rows.forEach((row) => {
            const rowLang = (row.dataset.language || '').trim();
            const rowTitle = (row.dataset.title || '').trim();

            const matchLang = selectedLang === '' || rowLang === selectedLang;
            const matchTitle = query === '' || rowTitle.includes(query);
            const shouldShow = matchLang && matchTitle;

            row.style.display = shouldShow ? '' : 'none';
            if (shouldShow) {
                visibleCount++;
            }
        });

        if (noFilteredRow) {
            noFilteredRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    rows.forEach((row) => {
        const bookId = row.dataset.bookId;
        const radio = row.querySelector('.book-row-radio');
        const btn = row.querySelector('.select-book-btn');

        radio?.addEventListener('change', () => {
            if (radio.checked) {
                syncBookSelection(bookId, false);
            }
        });

        btn?.addEventListener('click', () => {
            syncBookSelection(bookId, true);
        });
    });

    bookSelect.addEventListener('change', () => {
        syncBookSelection(bookSelect.value, false);
    });

    langFilter?.addEventListener('change', applyBookFilters);
    titleSearch?.addEventListener('input', applyBookFilters);

    resetAccountLangBtn?.addEventListener('click', () => {
        const accountLang = (panel.dataset.accountLanguage || '').trim();
        if (langFilter && accountLang) {
            langFilter.value = accountLang;
            applyBookFilters();
        }
    });

    // Sinkronisasi awal bila sudah ada book_id lama (old('book_id'))
    if (bookSelect.value) {
        syncBookSelection(bookSelect.value, false);
    }

    applyBookFilters();
});
