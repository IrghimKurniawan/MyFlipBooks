document.addEventListener('DOMContentLoaded', () => {
    const bookSelect = document.getElementById('book_id');
    const bookCard = document.getElementById('selectedBookCard');
    const bookTitleEl = document.getElementById('selectedBookTitle');
    const bookDescEl = document.getElementById('selectedBookDesc');
    const selectedBookIdsInputs = document.getElementById('selectedBookIdsInputs');
    const selectedBooksPills = document.getElementById('selectedBooksPills');
    const selectedBooksCountBadge = document.getElementById('selectedBooksCountBadge');

    const catalogRows = Array.from(document.querySelectorAll('.catalog-book-row'));
    const catalogCheckboxes = Array.from(document.querySelectorAll('.catalog-book-checkbox'));
    const selectAllVisibleBooks = document.getElementById('selectAllVisibleBooks');
    const clearSelectedBooksBtn = document.getElementById('clearSelectedBooksBtn');
    const catalogLangFilter = document.getElementById('bookCatalogLanguageFilter');
    const catalogSearchInput = document.getElementById('bookCatalogSearchInput');
    const catalogNoMatchRow = document.getElementById('catalogNoMatchRow');

    const recipientSearch = document.getElementById('recipientSearchInput');
    const recipientItems = Array.from(document.querySelectorAll('.recipient-item'));
    const checkboxes = Array.from(document.querySelectorAll('.recipient-checkbox'));
    const pillsContainer = document.getElementById('selectedPillsContainer');

    const langAliasMap = {
        id: 'indonesia/bipa',
        indonesia: 'indonesia/bipa',
        bipa: 'indonesia/bipa',
        'indonesia/bipa': 'indonesia/bipa',
        en: 'inggris',
        english: 'inggris',
        inggris: 'inggris',
        ko: 'korea',
        korean: 'korea',
        korea: 'korea',
        ja: 'jepang',
        jp: 'jepang',
        japanese: 'jepang',
        jepang: 'jepang',
        de: 'jerman',
        german: 'jerman',
        jerman: 'jerman',
        zh: 'mandarin',
        cn: 'mandarin',
        chinese: 'mandarin',
        mandarin: 'mandarin',
        ar: 'arab',
        arabic: 'arab',
        arab: 'arab',
        fr: 'prancis',
        french: 'prancis',
        prancis: 'prancis',
        es: 'spanyol',
        spanish: 'spanyol',
        spanyol: 'spanyol',
        it: 'italia',
        italian: 'italia',
        italia: 'italia',
        nl: 'belanda',
        dutch: 'belanda',
        belanda: 'belanda',
        ru: 'rusia',
        russian: 'rusia',
        rusia: 'rusia',
    };

    const normalizeLang = (raw) => {
        const clean = String(raw || '').trim().toLowerCase();
        if (!clean) return '';
        return langAliasMap[clean] || clean;
    };

    const matchFilterValueToLang = (filterValue, targetLang) => {
        const normFilter = normalizeLang(filterValue);
        const normTarget = normalizeLang(targetLang);
        if (!normFilter) return true;
        if (!normTarget) return false;
        return normFilter === normTarget
            || normTarget.includes(normFilter)
            || normFilter.includes(normTarget);
    };

    const resolveMatchingFilterOptionValue = (memberLang) => {
        if (!catalogLangFilter || !memberLang) return '';
        const options = Array.from(catalogLangFilter.options).filter((o) => String(o.value || '').trim() !== '');
        const normMember = normalizeLang(memberLang);

        const exactMatch = options.find((o) => normalizeLang(o.value) === normMember);
        if (exactMatch) return exactMatch.value;

        const partialMatch = options.find((o) => {
            const normOpt = normalizeLang(o.value);
            return normOpt.includes(normMember) || normMember.includes(normOpt);
        });
        return partialMatch ? partialMatch.value : '';
    };

    const filterBookCatalog = () => {
        if (!catalogRows.length) return;
        const selectedOpt = catalogLangFilter?.options[catalogLangFilter.selectedIndex];
        const selectedFolderId = (selectedOpt?.dataset?.folderId || '').trim();
        const selectedLang = (catalogLangFilter?.value || '').trim();
        const kw = (catalogSearchInput?.value || '').trim().toLowerCase();

        let visibleCount = 0;

        catalogRows.forEach((row) => {
            const rowFolderId = (row.dataset.folderId || '').trim();
            const rowLang = (row.dataset.language || '').trim();
            const rowSearch = (row.dataset.search || '').trim();

            const matchFolder = selectedFolderId !== ''
                ? rowFolderId === selectedFolderId
                : matchFilterValueToLang(selectedLang, rowLang);
            const matchKw = kw === '' || rowSearch.includes(kw);
            const show = matchFolder && matchKw;

            row.style.display = show ? '' : 'none';
            if (show) {
                visibleCount++;
            }
        });

        if (catalogNoMatchRow) {
            catalogNoMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }

        if (selectAllVisibleBooks && catalogCheckboxes.length > 0) {
            const visibleCbs = catalogCheckboxes.filter((cb) => {
                const row = cb.closest('.catalog-book-row');
                return row && row.style.display !== 'none';
            });

            if (visibleCbs.length === 0) {
                selectAllVisibleBooks.checked = false;
                selectAllVisibleBooks.indeterminate = false;
            } else {
                const checkedVisibleCount = visibleCbs.filter((cb) => cb.checked).length;
                selectAllVisibleBooks.checked = checkedVisibleCount === visibleCbs.length;
                selectAllVisibleBooks.indeterminate =
                    checkedVisibleCount > 0 && checkedVisibleCount < visibleCbs.length;
            }
        }
    };

    const applyRecipientLanguageToBookFilter = (memberLang) => {
        if (!catalogLangFilter) return;
        const matchedValue = resolveMatchingFilterOptionValue(memberLang);
        if (matchedValue) {
            catalogLangFilter.value = matchedValue;
            filterBookCatalog();
        }
    };

    if (bookSelect && catalogCheckboxes.length > 0) {
        const selectedBookMap = new Map();

        catalogCheckboxes.forEach((cb) => {
            if (cb.checked) {
                selectedBookMap.set(String(cb.value), {
                    id: String(cb.value),
                    title: cb.dataset.bookTitle || '',
                    folderId: cb.dataset.folderId || '',
                    language: cb.dataset.bookLanguage || '',
                });
            }
        });

        if (bookSelect.value) {
            const opt = bookSelect.options[bookSelect.selectedIndex];
            const idStr = String(bookSelect.value);
            if (opt && idStr && !selectedBookMap.has(idStr)) {
                selectedBookMap.set(idStr, {
                    id: idStr,
                    title: opt.dataset.title || opt.textContent.trim(),
                    folderId: opt.dataset.folderId || '',
                    language: opt.dataset.language || '',
                });
            }
        }

        const filterRecipientsBySelectedLanguages = () => {
            const kw = (recipientSearch?.value || '').trim().toLowerCase();
            const activeLangs = Array.from(selectedBookMap.values())
                .map((item) => (item.language || '').trim())
                .filter((lang) => lang !== '');

            recipientItems.forEach((item) => {
                const matchKw = !kw || (item.dataset.search || '').includes(kw);
                const memberLang = (item.dataset.language || '').trim();
                const matchLang = activeLangs.length === 0
                    || !memberLang
                    || activeLangs.some((bookLang) => matchFilterValueToLang(bookLang, memberLang));
                item.style.display = matchKw && matchLang ? 'flex' : 'none';
            });
        };

        const syncMultiBookUI = (focusId = '') => {
            const ids = Array.from(selectedBookMap.keys());

            catalogCheckboxes.forEach((cb) => {
                const idStr = String(cb.value);
                const isChecked = selectedBookMap.has(idStr);
                cb.checked = isChecked;
                const row = cb.closest('.catalog-book-row');
                row?.classList.toggle('table-active', isChecked);
            });

            if (selectedBookIdsInputs) {
                selectedBookIdsInputs.innerHTML = ids
                    .map((id) => `<input type="hidden" name="book_ids[]" value="${id}">`)
                    .join('');
            }

            const primaryId = focusId && selectedBookMap.has(String(focusId))
                ? String(focusId)
                : (ids[ids.length - 1] || '');

            if (bookSelect.value !== primaryId) {
                bookSelect.value = primaryId;
            }

            if (selectedBooksCountBadge) {
                selectedBooksCountBadge.textContent = `${ids.length} buku dipilih`;
            }

            if (selectedBooksPills) {
                selectedBooksPills.innerHTML = Array.from(selectedBookMap.values())
                    .map((item) => {
                        const langSuffix = item.language ? ` • ${item.language}` : '';
                        return `
                            <span class="ab2-pill">
                                <span>${item.title}${langSuffix}</span>
                                <button type="button" data-remove-book-id="${item.id}" title="Hapus pilihan">&times;</button>
                            </span>
                        `;
                    })
                    .join('');

                selectedBooksPills.querySelectorAll('button[data-remove-book-id]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const removeId = String(btn.dataset.removeBookId);
                        selectedBookMap.delete(removeId);
                        syncMultiBookUI();
                    });
                });
            }

            const opt = primaryId
                ? Array.from(bookSelect.options).find((o) => String(o.value) === primaryId)
                : null;

            if (opt && opt.value) {
                if (bookTitleEl) bookTitleEl.textContent = opt.dataset.title || opt.textContent.trim();
                if (bookDescEl) {
                    const extraCount = ids.length > 1 ? ` (+${ids.length - 1} buku lain dipilih)` : '';
                    bookDescEl.textContent = (opt.dataset.desc || '') + extraCount;
                }
                bookCard?.classList.remove('d-none');
            } else {
                bookCard?.classList.add('d-none');
            }

            filterBookCatalog();
            filterRecipientsBySelectedLanguages();
        };

        catalogCheckboxes.forEach((cb) => {
            cb.addEventListener('change', () => {
                const idStr = String(cb.value);
                if (cb.checked) {
                    selectedBookMap.set(idStr, {
                        id: idStr,
                        title: cb.dataset.bookTitle || '',
                        folderId: cb.dataset.folderId || '',
                        language: cb.dataset.bookLanguage || '',
                    });
                    syncMultiBookUI(idStr);
                } else {
                    selectedBookMap.delete(idStr);
                    syncMultiBookUI();
                }
            });
        });

        selectAllVisibleBooks?.addEventListener('change', () => {
            const shouldCheck = selectAllVisibleBooks.checked;
            catalogCheckboxes.forEach((cb) => {
                const row = cb.closest('.catalog-book-row');
                if (!row || row.style.display === 'none') return;
                const idStr = String(cb.value);
                if (shouldCheck) {
                    selectedBookMap.set(idStr, {
                        id: idStr,
                        title: cb.dataset.bookTitle || '',
                        folderId: cb.dataset.folderId || '',
                        language: cb.dataset.bookLanguage || '',
                    });
                } else {
                    selectedBookMap.delete(idStr);
                }
            });
            syncMultiBookUI();
        });

        clearSelectedBooksBtn?.addEventListener('click', () => {
            selectedBookMap.clear();
            if (catalogLangFilter) {
                catalogLangFilter.value = '';
            }
            syncMultiBookUI();
        });

        bookSelect.addEventListener('change', () => {
            const val = String(bookSelect.value || '');
            if (val) {
                const opt = bookSelect.options[bookSelect.selectedIndex];
                selectedBookMap.set(val, {
                    id: val,
                    title: opt?.dataset.title || opt?.textContent.trim() || '',
                    folderId: opt?.dataset.folderId || '',
                    language: opt?.dataset.language || '',
                });
                syncMultiBookUI(val);
            } else {
                syncMultiBookUI();
            }
        });

        catalogLangFilter?.addEventListener('change', filterBookCatalog);
        catalogSearchInput?.addEventListener('input', filterBookCatalog);

        filterBookCatalog();
        syncMultiBookUI();
    }

    if (checkboxes.length > 0 && pillsContainer) {
        const renderSelectedPills = () => {
            const checked = checkboxes.filter((cb) => cb.checked);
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

        checkboxes.forEach((cb) => {
            cb.addEventListener('change', () => {
                renderSelectedPills();
                if (cb.checked) {
                    const memberLang = (cb.dataset.language || '').trim();
                    applyRecipientLanguageToBookFilter(memberLang);
                } else {
                    const lastChecked = [...checkboxes].reverse().find((item) => item.checked && (item.dataset.language || '').trim() !== '');
                    if (lastChecked) {
                        applyRecipientLanguageToBookFilter(lastChecked.dataset.language);
                    } else if (catalogLangFilter) {
                        catalogLangFilter.value = '';
                        filterBookCatalog();
                    }
                }
            });
        });

        renderSelectedPills();
        const initialCheckedWithLang = [...checkboxes].reverse().find((item) => item.checked && (item.dataset.language || '').trim() !== '');
        if (initialCheckedWithLang) {
            applyRecipientLanguageToBookFilter(initialCheckedWithLang.dataset.language);
        }
    }

    recipientSearch?.addEventListener('input', () => {
        const kw = recipientSearch.value.trim().toLowerCase();
        recipientItems.forEach((item) => {
            const match = !kw || (item.dataset.search || '').includes(kw);
            item.style.display = match ? 'flex' : 'none';
        });
    });

    const expiresInput = document.getElementById('expires_at');
    const daysCountEl = document.getElementById('duration-days-count');
    const presetBtns = document.querySelectorAll('.ab2-preset-btn');

    if (expiresInput) {
        const formatDateInput = (dateObj) => {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        };

        const syncDurationState = () => {
            if (!expiresInput.value) return;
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

        expiresInput.addEventListener('change', syncDurationState);
        syncDurationState();
    }

    const assignSearch = document.getElementById('assignmentSearchInput');
    const assignStatus = document.getElementById('assignmentStatusFilter');
    const assignRows = document.querySelectorAll('.assignment-row');

    if (assignRows.length > 0) {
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
    }

    const panel = document.getElementById('assignableBooksPanel');
    const panelSelect = document.getElementById('assignBookSelect');
    const panelLangFilter = document.getElementById('bookLanguageFilter');
    const panelTitleSearch = document.getElementById('bookTitleSearch');
    const resetAccountLangBtn = document.getElementById('resetBookLangToAccount');
    const noFilteredRow = document.getElementById('noFilteredBooksRow');

    if (panel && panelSelect) {
        const rows = Array.from(panel.querySelectorAll('.assignable-book-row'));
        const selectOptions = Array.from(panelSelect.options);

        const syncPanelSelection = (bookId, scrollToForm = false) => {
            const normalizedId = String(bookId || '');

            if (normalizedId && panelSelect.value !== normalizedId) {
                const hasOption = selectOptions.some((opt) => String(opt.value) === normalizedId);
                if (hasOption) {
                    panelSelect.value = normalizedId;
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
                panelSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        };

        const applyPanelFilters = () => {
            const selectedLang = (panelLangFilter?.value || '').trim();
            const query = (panelTitleSearch?.value || '').trim().toLowerCase();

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
        };

        rows.forEach((row) => {
            const bookId = row.dataset.bookId;
            const radio = row.querySelector('.book-row-radio');
            const btn = row.querySelector('.select-book-btn');

            radio?.addEventListener('change', () => {
                if (radio.checked) {
                    syncPanelSelection(bookId, false);
                }
            });

            btn?.addEventListener('click', () => {
                syncPanelSelection(bookId, true);
            });
        });

        panelSelect.addEventListener('change', () => {
            syncPanelSelection(panelSelect.value, false);
        });

        panelLangFilter?.addEventListener('change', applyPanelFilters);
        panelTitleSearch?.addEventListener('input', applyPanelFilters);

        resetAccountLangBtn?.addEventListener('click', () => {
            const accountLang = (panel.dataset.accountLanguage || '').trim();
            if (panelLangFilter && accountLang) {
                panelLangFilter.value = accountLang;
                applyPanelFilters();
            }
        });

        if (panelSelect.value) {
            syncPanelSelection(panelSelect.value, false);
        }

        applyPanelFilters();
    }
});
