document.addEventListener('DOMContentLoaded', () => {
    const selectedBookIdsInputs = document.getElementById('selectedBookIdsInputs');
    const selectedBooksCountBadge = document.getElementById('selectedBooksCountBadge');

    const assignmentLangFilter = document.getElementById('assignmentLanguageFilter');
    const catalogRows = Array.from(document.querySelectorAll('.catalog-book-row'));
    const catalogCheckboxes = Array.from(document.querySelectorAll('.catalog-book-checkbox'));
    const selectAllVisibleBooks = document.getElementById('selectAllVisibleBooks');
    const clearSelectedBooksBtn = document.getElementById('clearSelectedBooksBtn');
    const catalogLangFilter = document.getElementById('bookCatalogLanguageFilter');
    const catalogSearchInput = document.getElementById('bookCatalogSearchInput');
    const catalogNoMatchRow = document.getElementById('catalogNoMatchRow');

    const recipientSearch = document.getElementById('recipientSearchInput');
    const recipientGroups = Array.from(document.querySelectorAll('.recipient-group'));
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

    const resolveMatchingOptionValue = (selectEl, rawLang) => {
        if (!selectEl || !rawLang) return '';
        const options = Array.from(selectEl.options).filter((o) => String(o.value || '').trim() !== '');
        const normTarget = normalizeLang(rawLang);

        const exactMatch = options.find((o) => normalizeLang(o.value) === normTarget);
        if (exactMatch) return exactMatch.value;

        const partialMatch = options.find((o) => {
            const normOpt = normalizeLang(o.value);
            return normOpt.includes(normTarget) || normTarget.includes(normOpt);
        });
        return partialMatch ? partialMatch.value : '';
    };

    const syncLanguageDropdowns = (sourceValue, sourceEl) => {
        const matchedAssignmentVal = sourceEl === assignmentLangFilter
            ? sourceValue
            : resolveMatchingOptionValue(assignmentLangFilter, sourceValue);

        const matchedCatalogVal = sourceEl === catalogLangFilter
            ? sourceValue
            : resolveMatchingOptionValue(catalogLangFilter, sourceValue);

        if (assignmentLangFilter && assignmentLangFilter.value !== matchedAssignmentVal) {
            assignmentLangFilter.value = matchedAssignmentVal;
        }
        if (catalogLangFilter && catalogLangFilter.value !== matchedCatalogVal) {
            catalogLangFilter.value = matchedCatalogVal;
        }
    };

    const syncRecipientGroupVisibility = () => {
        recipientGroups.forEach((group) => {
            const itemsInGroup = Array.from(group.querySelectorAll('.recipient-item'));
            const hasVisibleItem = itemsInGroup.some((item) => item.style.display !== 'none');
            group.style.display = hasVisibleItem ? '' : 'none';
        });
    };

    const filterRecipients = () => {
        if (!recipientItems.length) return;
        const kw = (recipientSearch?.value || '').trim().toLowerCase();
        const activeLang = (assignmentLangFilter?.value || catalogLangFilter?.value || '').trim();

        recipientItems.forEach((item) => {
            const matchKw = !kw || (item.dataset.search || '').includes(kw);

            let matchLang = true;
            if (activeLang !== '') {
                const memberLang = (item.dataset.language || '').trim();
                if (memberLang !== '') {
                    matchLang = matchFilterValueToLang(activeLang, memberLang);
                } else {
                    const assignedList = String(item.dataset.assignedLanguages || '')
                        .split('|')
                        .map((s) => s.trim())
                        .filter((s) => s !== '');
                    matchLang = assignedList.some((lang) => matchFilterValueToLang(activeLang, lang));
                }
            }

            item.style.display = matchKw && matchLang ? 'flex' : 'none';
        });

        syncRecipientGroupVisibility();
    };

    const filterBookCatalog = () => {
        if (!catalogRows.length) return;
        const activeLang = (catalogLangFilter?.value || assignmentLangFilter?.value || '').trim();
        const selectedOpt = catalogLangFilter?.options[catalogLangFilter.selectedIndex];
        const selectedFolderId = (selectedOpt?.dataset?.folderId || '').trim();
        const kw = (catalogSearchInput?.value || '').trim().toLowerCase();

        let visibleCount = 0;

        catalogRows.forEach((row) => {
            const rowFolderId = (row.dataset.folderId || '').trim();
            const rowLang = (row.dataset.language || '').trim();
            const rowSearch = (row.dataset.search || '').trim();

            const matchFolder = selectedFolderId !== ''
                ? rowFolderId === selectedFolderId
                : matchFilterValueToLang(activeLang, rowLang);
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

        filterRecipients();
    };

    const applyLanguageSelection = (rawLang, sourceEl = null) => {
        syncLanguageDropdowns(rawLang, sourceEl);
        filterBookCatalog();
    };

    if (catalogCheckboxes.length > 0) {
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

        if (selectedBookIdsInputs) {
            selectedBookIdsInputs.querySelectorAll('input[name="book_ids[]"]').forEach((input) => {
                const idStr = String(input.value || '');
                if (idStr && !selectedBookMap.has(idStr)) {
                    const matchedCb = catalogCheckboxes.find((cb) => String(cb.value) === idStr);
                    selectedBookMap.set(idStr, {
                        id: idStr,
                        title: matchedCb?.dataset.bookTitle || `Buku #${idStr}`,
                        folderId: matchedCb?.dataset.folderId || '',
                        language: matchedCb?.dataset.bookLanguage || '',
                    });
                }
            });
        }

        const syncMultiBookUI = () => {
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

            if (selectedBooksCountBadge) {
                selectedBooksCountBadge.textContent = `${ids.length} buku dipilih`;
            }

            filterBookCatalog();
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
                } else {
                    selectedBookMap.delete(idStr);
                }
                syncMultiBookUI();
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
            applyLanguageSelection('', null);
            syncMultiBookUI();
        });

        assignmentLangFilter?.addEventListener('change', () => {
            applyLanguageSelection(assignmentLangFilter.value, assignmentLangFilter);
        });

        catalogLangFilter?.addEventListener('change', () => {
            applyLanguageSelection(catalogLangFilter.value, catalogLangFilter);
        });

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
                    if (memberLang) {
                        applyLanguageSelection(memberLang, null);
                    }
                } else {
                    const lastChecked = [...checkboxes].reverse().find((item) => item.checked && (item.dataset.language || '').trim() !== '');
                    if (lastChecked) {
                        applyLanguageSelection(lastChecked.dataset.language, null);
                    }
                }
            });
        });

        renderSelectedPills();
        const initialCheckedWithLang = [...checkboxes].reverse().find((item) => item.checked && (item.dataset.language || '').trim() !== '');
        if (initialCheckedWithLang) {
            applyLanguageSelection(initialCheckedWithLang.dataset.language, null);
        }
    }

    recipientSearch?.addEventListener('input', filterRecipients);

    const formatDateInput = (dateObj) => {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    const expiresInput = document.getElementById('expires_at');
    const daysCountEl = document.getElementById('duration-days-count');
    const presetBtns = document.querySelectorAll('.ab2-preset-btn:not(.edit-duration-preset)');

    if (expiresInput) {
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

    const editDurationForm = document.getElementById('editAssignmentDurationForm');
    const editExpiresInput = document.getElementById('edit_expires_at');
    const editMetaText = document.getElementById('editAssignmentMetaText');
    const editDaysCountEl = document.getElementById('edit-duration-days-count');
    const editPresetBtns = document.querySelectorAll('.edit-duration-preset');
    const editTriggers = document.querySelectorAll('.edit-assignment-duration-btn');

    if (editDurationForm && editExpiresInput) {
        const syncEditDurationState = () => {
            if (!editExpiresInput.value) return;
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            const selectedDate = new Date(editExpiresInput.value + 'T00:00:00');
            const diffDays = Math.round((selectedDate - today) / (1000 * 60 * 60 * 24));

            if (editDaysCountEl) {
                editDaysCountEl.textContent = diffDays > 0 ? `${diffDays} hari` : 'tanggal tidak valid';
            }

            editPresetBtns.forEach((btn) => {
                btn.classList.toggle('active', parseInt(btn.dataset.days, 10) === diffDays);
            });
        };

        editTriggers.forEach((btn) => {
            btn.addEventListener('click', () => {
                editDurationForm.action = btn.dataset.updateUrl || '';
                if (editMetaText) {
                    const bookTitle = btn.dataset.bookTitle || '-';
                    const recipientName = btn.dataset.recipientName || '-';
                    editMetaText.textContent = `${bookTitle} — Penerima: ${recipientName}`;
                }
                if (btn.dataset.expiresDate) {
                    editExpiresInput.value = btn.dataset.expiresDate;
                }
                syncEditDurationState();
            });
        });

        editPresetBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const days = parseInt(btn.dataset.days, 10);
                const targetDate = new Date();
                targetDate.setDate(targetDate.getDate() + days);
                editExpiresInput.value = formatDateInput(targetDate);
                syncEditDurationState();
            });
        });

        editExpiresInput.addEventListener('change', syncEditDurationState);
    }

    const assignLangTableFilter = document.getElementById('assignmentLanguageTableFilter');
    const assignSearch = document.getElementById('assignmentSearchInput');
    const assignStatus = document.getElementById('assignmentStatusFilter');
    const assignRows = Array.from(document.querySelectorAll('.assignment-row'));

    if (assignRows.length > 0) {
        const filterAssignments = () => {
            const langVal = (assignLangTableFilter?.value || '').trim();
            const kw = (assignSearch?.value || '').trim().toLowerCase();
            const st = assignStatus?.value || 'all';

            assignRows.forEach((row) => {
                const rowLang = (row.dataset.language || '').trim();
                const matchLang = langVal === '' || matchFilterValueToLang(langVal, rowLang);
                const matchKw = !kw || (row.dataset.search || '').includes(kw);
                const matchSt = st === 'all' || row.dataset.status === st;
                row.style.display = matchLang && matchKw && matchSt ? '' : 'none';
            });
        };

        assignLangTableFilter?.addEventListener('change', filterAssignments);
        assignSearch?.addEventListener('input', filterAssignments);
        assignStatus?.addEventListener('change', filterAssignments);
    }
});
