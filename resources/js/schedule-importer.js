document.addEventListener('DOMContentLoaded', function () {
    const allTeachers = Array.isArray(window.SCHEDULE_TEACHERS) ? window.SCHEDULE_TEACHERS : [];

    // Filter Daftar Pengajar di Halaman Utama
    const filterLangSelect = document.getElementById('filterTeacherLanguage');
    const searchTeacherInput = document.getElementById('searchTeacherInput');
    const teacherRows = document.querySelectorAll('.td-teacher-row');
    const summaryText = document.getElementById('teacherListSummaryText');

    // Modal 1: Upload / Isi Jadwal
    const uploadModalEl = document.getElementById('uploadTeacherScheduleModal');
    const modalTeacherIdInput = document.getElementById('modalTargetTeacherId');
    const modalTeacherNameLabel = document.getElementById('modalTargetTeacherName');
    const modalLangSelect = document.getElementById('modalLanguageSelect');

    const fileInput = document.getElementById('scheduleExcelInput');
    const dropzone = document.getElementById('scheduleDropzone');
    const previewCard = document.getElementById('schedulePreviewCard');
    const previewBody = document.getElementById('schedulePreviewBody');
    const previewCount = document.getElementById('schedulePreviewCount');
    const saveBtn = document.getElementById('btnSaveImportedSchedule');
    const resetFileBtn = document.getElementById('btnResetSelectedFile');
    const downloadTplBtn = document.getElementById('btnDownloadScheduleTemplate');

    // Modal 2: Lihat Jadwal Pengajar
    const viewModalEl = document.getElementById('viewTeacherScheduleModal');
    const viewModalTeacherName = document.getElementById('viewModalTeacherName');
    const viewModalBody = document.getElementById('viewModalScheduleBody');
    const clearSingleTeacherForm = document.getElementById('clearSingleTeacherForm');

    let rawParsedItems = [];
    let parsedItems = [];

    const dayNameToIndex = {
        'minggu': 0,
        'senin': 1,
        'selasa': 2,
        'rabu': 3,
        'kamis': 4,
        'jumat': 5,
        'sabtu': 6
    };

    const indexToDayName = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const shortMonthsId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const fullMonthsId = ['JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI', 'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatDisplayDate(isoDate) {
        if (!isoDate) return '';
        const parts = String(isoDate).slice(0, 10).split('-');
        if (parts.length !== 3) return isoDate;
        const mIdx = parseInt(parts[1], 10) - 1;
        return `${parseInt(parts[2], 10)} ${shortMonthsId[mIdx] || parts[1]} ${parts[0]}`;
    }

    // Urutkan sesi berdasarkan tanggal (atau urutan hari Senin -> Minggu) lalu jam mulai
    function sortScheduleItemsByDate(items) {
        const mondayOrder = (dow) => (dow === 0 ? 7 : dow);
        return [...items].sort((a, b) => {
            if (a.schedule_date && b.schedule_date && a.schedule_date !== b.schedule_date) {
                return a.schedule_date.localeCompare(b.schedule_date);
            }
            if (a.schedule_date && !b.schedule_date) return -1;
            if (!a.schedule_date && b.schedule_date) return 1;

            const dayDiff = mondayOrder(a.day_of_week) - mondayOrder(b.day_of_week);
            if (dayDiff !== 0) return dayDiff;

            return String(a.start_time || '').localeCompare(String(b.start_time || ''));
        });
    }

    /* =====================================================================
       1. FILTER BAHASA & SEARCH NAMA PADA TABEL PENGAJAR
    ===================================================================== */
    function filterTeacherTable() {
        const langKw = (filterLangSelect?.value || '').trim().toUpperCase();
        const nameKw = (searchTeacherInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        teacherRows.forEach(row => {
            const rowLang = (row.dataset.language || '').toUpperCase();
            const rowName = (row.dataset.teacherName || '').toLowerCase();

            const matchLang = !langKw || rowLang === langKw;
            const matchName = !nameKw || rowName.includes(nameKw);

            if (matchLang && matchName) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (summaryText) {
            summaryText.textContent = `Menampilkan ${visibleCount} Pengajar`;
        }
    }

    filterLangSelect?.addEventListener('change', filterTeacherTable);
    searchTeacherInput?.addEventListener('input', filterTeacherTable);

    /* =====================================================================
       2. BUKA MODAL ISI JADWAL PER PENGAJAR
    ===================================================================== */
    function resetUploadModalState() {
        rawParsedItems = [];
        parsedItems = [];
        if (fileInput) fileInput.value = '';
        if (previewCard) previewCard.classList.add('d-none');
        if (previewBody) previewBody.innerHTML = '';
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = `<i class="bi bi-check2-circle me-1"></i> Simpan ke Kalender Pengajar`;
        }
    }

    document.querySelectorAll('.btn-open-upload-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            const tId = btn.dataset.teacherId || '';
            const tName = btn.dataset.teacherName || '-';
            const tLang = (btn.dataset.teacherLanguage || '').toUpperCase();

            resetUploadModalState();

            if (modalTeacherIdInput) modalTeacherIdInput.value = tId;
            if (modalTeacherNameLabel) modalTeacherNameLabel.textContent = tName;
            if (modalLangSelect) {
                modalLangSelect.value = tLang || (filterLangSelect?.value || '');
            }

            if (uploadModalEl && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(uploadModalEl).show();
            }
        });
    });

    resetFileBtn?.addEventListener('click', resetUploadModalState);

    /* =====================================================================
       3. BUKA MODAL LIHAT JADWAL AKTIF MILIK PENGAJAR
    ===================================================================== */
    document.querySelectorAll('.btn-view-teacher-schedule').forEach(btn => {
        btn.addEventListener('click', () => {
            const tId = String(btn.dataset.teacherId || '');
            const teacherObj = allTeachers.find(t => String(t.id) === tId);
            if (!teacherObj) return;

            if (viewModalTeacherName) viewModalTeacherName.textContent = teacherObj.name;

            if (clearSingleTeacherForm && window.SCHEDULE_CLEAR_TEACHER_URL_TPL) {
                clearSingleTeacherForm.action = window.SCHEDULE_CLEAR_TEACHER_URL_TPL.replace('__TEACHER_ID__', tId);
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const list = sortScheduleItemsByDate(Array.isArray(teacherObj.schedules) ? teacherObj.schedules : []);

            if (viewModalBody) {
                if (list.length === 0) {
                    viewModalBody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted small">Belum ada sesi jadwal.</td></tr>`;
                } else {
                    viewModalBody.innerHTML = list.map(s => {
                        const delUrl = (window.SCHEDULE_DESTROY_URL_TPL || '').replace('__ID__', s.id);
                        const dayLabel = indexToDayName[s.day_of_week] ?? '-';
                        const dateSub = s.schedule_date ? `<div class="text-muted" style="font-size:0.72rem;">${escapeHtml(formatDisplayDate(s.schedule_date))}</div>` : '';
                        return `
                            <tr>
                                <td class="py-2 ps-3 fw-semibold">${dayLabel}${dateSub}</td>
                                <td class="py-2 text-nowrap fw-semibold">${escapeHtml(s.start_time)} - ${escapeHtml(s.end_time)}</td>
                                <td class="py-2"><span class="badge rounded-pill" style="background:#EEF0FA;color:#120D54;">${escapeHtml(s.language || '-')}</span></td>
                                <td class="py-2 text-dark">${escapeHtml(s.class_name)}</td>
                                <td class="py-2 text-muted small">${s.valid_until ? escapeHtml(formatDisplayDate(s.valid_until)) : 'Berjalan'}</td>
                                <td class="py-2 text-end pe-3">
                                    <form action="${escapeHtml(delUrl)}" method="POST" class="d-inline">
                                        <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus sesi">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        `;
                    }).join('');
                }
            }

            if (viewModalEl && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(viewModalEl).show();
            }
        });
    });

    /* =====================================================================
       4. PARSER EXCEL FORMAT JADWAL PENGAJAR (SESI 30 MENIT & URUT TANGGAL)
    ===================================================================== */
    function normalizeTimeRange(rawStr) {
        const clean = String(rawStr ?? '').replace(/\./g, ':').trim();
        const match = clean.match(/(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})/);
        if (!match) return null;
        const pad = (t) => (t.length === 4 ? '0' + t : t);
        return { start: pad(match[1]), end: pad(match[2]) };
    }

    function parseExcelDate(val) {
        if (!val) return null;
        if (typeof val === 'number' && window.XLSX) {
            const d = XLSX.SSF.parse_date_code(val);
            if (d && d.y && d.m && d.d) {
                return `${d.y}-${String(d.m).padStart(2, '0')}-${String(d.d).padStart(2, '0')}`;
            }
        }
        const str = String(val).trim();
        const months = {
            jan: '01', feb: '02', mar: '03', apr: '04', mei: '05', may: '05',
            jun: '06', jul: '07', agu: '08', aug: '08', sep: '09', okt: '10',
            oct: '10', nov: '11', des: '12', dec: '12'
        };
        const m = str.match(/(\d{1,2})\s+([A-Za-z]{3,})\s*'?(\d{2,4})?/);
        if (m) {
            const day = String(m[1]).padStart(2, '0');
            const monKey = m[2].slice(0, 3).toLowerCase();
            const mon = months[monKey] || '12';
            let yr = m[3] ? String(m[3]) : String(new Date().getFullYear());
            if (yr.length === 2) yr = '20' + yr;
            return `${yr}-${mon}-${day}`;
        }
        return null;
    }

    function detectYearFromBanner(bannerText) {
        const m = String(bannerText || '').match(/\b(20\d{2})\b/);
        return m ? parseInt(m[1], 10) : new Date().getFullYear();
    }

    // Mendukung header hari: "Senin (07/12)", "Senin\n07/12", atau "Senin"
    function parseWeeklyDayHeader(rawHeader, defaultYear) {
        const clean = String(rawHeader ?? '').replace(/\s+/g, ' ').trim();
        const m = clean.match(/^(minggu|senin|selasa|rabu|kamis|jumat|sabtu)(?:\s*\(?(\d{1,2})[\/\-](\d{1,2})(?:[\/\-](\d{2,4}))?\)?)?$/i);
        if (!m) return null;

        const dayKey = m[1].toLowerCase();
        const dayIndex = dayNameToIndex[dayKey];
        let scheduleDate = null;

        if (m[2] && m[3]) {
            const dd = String(m[2]).padStart(2, '0');
            const mm = String(m[3]).padStart(2, '0');
            let yyyy = m[4] ? String(m[4]) : String(defaultYear);
            if (yyyy.length === 2) yyyy = '20' + yyyy;
            scheduleDate = `${yyyy}-${mm}-${dd}`;
        }

        return { dayIndex, scheduleDate };
    }

    function parseSheetMatrix(sheet, sheetName) {
        const ref = sheet['!ref'];
        if (!ref) return [];

        const range = XLSX.utils.decode_range(ref);
        const merges = sheet['!merges'] || [];

        const mergeOriginMap = {};
        merges.forEach(m => {
            const originKey = `${m.s.r}:${m.s.c}`;
            for (let r = m.s.r; r <= m.e.r; r++) {
                for (let c = m.s.c; c <= m.e.c; c++) {
                    mergeOriginMap[`${r}:${c}`] = originKey;
                }
            }
        });

        const getCellVal = (r, c) => {
            const origin = mergeOriginMap[`${r}:${c}`] || `${r}:${c}`;
            const [or, oc] = origin.split(':').map(Number);
            const addr = XLSX.utils.encode_cell({ r: or, c: oc });
            const cell = sheet[addr];
            return cell ? (cell.w ?? cell.v ?? '') : '';
        };

        const topBannerText = String(getCellVal(range.s.r, range.s.c));
        const sheetYear = detectYearFromBanner(topBannerText);

        let headerRow = -1;
        let langCol = 2;
        let timeCol = 3;
        const dayCols = {};

        for (let r = range.s.r; r <= Math.min(range.e.r, 15); r++) {
            let foundDays = 0;
            for (let c = range.s.c; c <= range.e.c; c++) {
                const rawTxt = String(getCellVal(r, c)).trim();
                const lowTxt = rawTxt.toLowerCase();
                if (lowTxt === 'bahasa') langCol = c;
                if (lowTxt === 'jam') timeCol = c;

                const parsedDay = parseWeeklyDayHeader(rawTxt, sheetYear);
                if (parsedDay) {
                    dayCols[c] = parsedDay;
                    foundDays++;
                }
            }
            if (foundDays >= 5) {
                headerRow = r;
                break;
            }
        }

        if (headerRow === -1) {
            throw new Error(`Header hari (Senin - Minggu) tidak ditemukan di sheet "${sheetName}".`);
        }

        const colEntries = Object.entries(dayCols);
        const hasDecember = colEntries.some(([, info]) => info.scheduleDate && info.scheduleDate.slice(5, 7) === '12');
        if (hasDecember) {
            colEntries.forEach(([, info]) => {
                if (info.scheduleDate && info.scheduleDate.slice(5, 7) === '01') {
                    info.scheduleDate = `${sheetYear + 1}${info.scheduleDate.slice(4)}`;
                }
            });
        }

        const studentExpiryMap = {};
        let pesertaCol = -1;
        let akhirCol = -1;
        for (let c = range.s.c; c <= range.e.c; c++) {
            const txt = String(getCellVal(headerRow, c)).trim().toLowerCase();
            if (txt === 'peserta') pesertaCol = c;
            if (txt === 'akhir') akhirCol = c;
        }

        if (pesertaCol !== -1 && akhirCol !== -1) {
            for (let r = headerRow + 1; r <= range.e.r; r++) {
                const pName = String(getCellVal(r, pesertaCol)).trim();
                const expRaw = getCellVal(r, akhirCol);
                const parsedDate = parseExcelDate(expRaw);
                if (pName && parsedDate) {
                    const firstWord = pName.split(/\s+/)[0].toLowerCase();
                    studentExpiryMap[firstWord] = parsedDate;
                }
            }
        }

        const results = [];
        const visitedMergedCells = new Set();

        for (let r = headerRow + 1; r <= range.e.r; r++) {
            const timeRaw = String(getCellVal(r, timeCol)).trim();
            const parsedTime = normalizeTimeRange(timeRaw);
            if (!parsedTime) continue;

            const language = String(getCellVal(r, langCol)).replace(/\s+/g, ' ').trim();

            colEntries.forEach(([colIdxStr, dayInfo]) => {
                const c = Number(colIdxStr);
                const originKey = mergeOriginMap[`${r}:${c}`] || `${r}:${c}`;
                if (visitedMergedCells.has(originKey)) return;
                visitedMergedCells.add(originKey);

                const classVal = String(getCellVal(r, c)).replace(/\s+/g, ' ').trim();
                if (!classVal || classVal.toUpperCase() === 'OFF') return;

                // Tetap 30 menit sesuai slot baris mulai (tidak ditambah durasi dari merge ke bawah)
                const firstToken = classVal.split(/[\s,(]+/)[0].toLowerCase();
                const validUntil = studentExpiryMap[firstToken] || null;

                const beforeParen = classVal.split('(')[0];
                const studentCount = beforeParen.includes(',')
                    ? beforeParen.split(',').filter(s => s.trim().length > 0).length
                    : 1;

                results.push({
                    week_label: sheetName,
                    language: (language || 'UMUM').toUpperCase(),
                    day_of_week: dayInfo.dayIndex,
                    schedule_date: dayInfo.scheduleDate,
                    start_time: parsedTime.start,
                    end_time: parsedTime.end,
                    class_name: classVal,
                    student_count: studentCount,
                    valid_until: validUntil
                });
            });
        }

        return sortScheduleItemsByDate(results);
    }

    async function ensurePdfJsLoaded() {
        if (window.pdfjsLib) return window.pdfjsLib;
        await new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
            script.onload = resolve;
            script.onerror = () => reject(new Error('Gagal memuat library PDF.js.'));
            document.head.appendChild(script);
        });
        window.pdfjsLib.GlobalWorkerOptions.workerSrc =
            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        return window.pdfjsLib;
    }

    async function parsePdfFile(arrayBuffer) {
        const pdfjsLib = await ensurePdfJsLoaded();
        const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;
        const allResults = [];

        for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
            const page = await pdf.getPage(pageNum);
            const textContent = await page.getTextContent();

            const items = textContent.items
                .map(it => ({
                    str: String(it.str ?? '').trim(),
                    x: it.transform[4],
                    y: it.transform[5]
                }))
                .filter(it => it.str.length > 0);

            if (items.length === 0) continue;

            const fullText = items.map(i => i.str).join(' ');
            const pageYear = detectYearFromBanner(fullText);

            const dayHeaders = [];
            let timeX = null;

            items.forEach(it => {
                const low = it.str.toLowerCase();
                if (low === 'jam') timeX = it.x;
                const parsedDay = parseWeeklyDayHeader(it.str, pageYear);
                if (parsedDay) {
                    dayHeaders.push({
                        dayIndex: parsedDay.dayIndex,
                        scheduleDate: parsedDay.scheduleDate,
                        x: it.x,
                        y: it.y
                    });
                }
            });

            if (dayHeaders.length < 3) {
                throw new Error(`Halaman ${pageNum} PDF tidak memiliki header kolom hari (Senin - Minggu) yang terbaca.`);
            }

            dayHeaders.sort((a, b) => a.x - b.x);
            const colRanges = dayHeaders.map((dh, idx) => {
                const prevX = idx > 0 ? dayHeaders[idx - 1].x : (timeX ?? dh.x - 60);
                const nextX = idx < dayHeaders.length - 1 ? dayHeaders[idx + 1].x : dh.x + 80;
                return {
                    dayIndex: dh.dayIndex,
                    scheduleDate: dh.scheduleDate,
                    minX: (prevX + dh.x) / 2,
                    maxX: (dh.x + nextX) / 2
                };
            });

            const timeSlots = [];
            items.forEach(it => {
                const tr = normalizeTimeRange(it.str);
                if (tr && (timeX === null || Math.abs(it.x - timeX) < 55)) {
                    timeSlots.push({
                        start: tr.start,
                        end: tr.end,
                        y: it.y
                    });
                }
            });

            timeSlots.sort((a, b) => b.y - a.y);

            const knownLanguages = ['JEPANG', 'KOREA', 'MANDARIN', 'INGGRIS', 'JERMAN', 'PRANCIS', 'SPANYOL', 'ARAB', 'ITALIA', 'BELANDA', 'RUSIA', 'INDONESIA'];
            let detectedLanguage = 'UMUM';
            const langItem = items.find(it => knownLanguages.includes(it.str.toUpperCase()));
            if (langItem) detectedLanguage = langItem.str.toUpperCase();

            const headerMinY = Math.min(...dayHeaders.map(d => d.y));
            const cellItems = items.filter(it => {
                if (it.y >= headerMinY - 4) return false;
                if (it.x < colRanges[0].minX || it.x > colRanges[colRanges.length - 1].maxX) return false;
                const up = it.str.toUpperCase();
                if (['OFF', 'SESI', 'MINGGU', 'REGULER', 'PREMIERE', 'TAG REG/PREM', 'KOL'].includes(up)) return false;
                if (/^\d+$/.test(up)) return false;
                return true;
            });

            const groupedByDayAndY = {};
            cellItems.forEach(it => {
                const col = colRanges.find(c => it.x >= c.minX && it.x <= c.maxX);
                if (!col || timeSlots.length === 0) return;

                let nearestSlot = timeSlots[0];
                let minDiff = Math.abs(it.y - timeSlots[0].y);
                for (let i = 1; i < timeSlots.length; i++) {
                    const diff = Math.abs(it.y - timeSlots[i].y);
                    if (diff < minDiff) {
                        minDiff = diff;
                        nearestSlot = timeSlots[i];
                    }
                }

                if (minDiff > 28) return;

                const key = `${col.dayIndex}_${nearestSlot.start}`;
                if (!groupedByDayAndY[key]) {
                    groupedByDayAndY[key] = {
                        dayIndex: col.dayIndex,
                        scheduleDate: col.scheduleDate,
                        start: nearestSlot.start,
                        end: nearestSlot.end,
                        tokens: []
                    };
                }
                groupedByDayAndY[key].tokens.push(it.str);
            });

            Object.values(groupedByDayAndY).forEach(entry => {
                const classVal = entry.tokens.join(' ').replace(/\s+/g, ' ').trim();
                if (!classVal || classVal.toUpperCase() === 'OFF') return;

                const beforeParen = classVal.split('(')[0];
                const studentCount = beforeParen.includes(',')
                    ? beforeParen.split(',').filter(s => s.trim().length > 0).length
                    : 1;

                allResults.push({
                    week_label: `Minggu ${pageNum}`,
                    language: detectedLanguage,
                    day_of_week: entry.dayIndex,
                    schedule_date: entry.scheduleDate,
                    start_time: entry.start,
                    end_time: entry.end,
                    class_name: classVal,
                    student_count: studentCount,
                    valid_until: null
                });
            });
        }

        return sortScheduleItemsByDate(allResults);
    }

    function syncPreviewWithModalSelection() {
        if (rawParsedItems.length === 0) return;
        const targetTeacherName = modalTeacherNameLabel?.textContent || 'Pengajar';
        const selectedLang = (modalLangSelect?.value || '').trim().toUpperCase();

        const mapped = rawParsedItems.map(item => {
            const finalLang = selectedLang || item.language || 'UMUM';
            return {
                ...item,
                teacher_name: targetTeacherName,
                language: finalLang,
                topic: `Sesi ${finalLang} (${indexToDayName[item.day_of_week]})`,
                book_title: `Modul ${finalLang}`,
            };
        });

        parsedItems = sortScheduleItemsByDate(mapped);
        renderPreview(parsedItems);
    }

    modalLangSelect?.addEventListener('change', syncPreviewWithModalSelection);

    function renderPreview(items) {
        if (!previewCard || !previewBody) return;
        previewCard.classList.remove('d-none');
        if (previewCount) previewCount.textContent = `${items.length} Sesi Terbaca`;

        if (items.length === 0) {
            previewBody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted small">Tidak ada sesi jadwal valid yang ditemukan pada file ini.</td></tr>`;
            if (saveBtn) saveBtn.disabled = true;
            return;
        }

        if (saveBtn) saveBtn.disabled = false;
        previewBody.innerHTML = items.map(item => {
            const dayLabel = indexToDayName[item.day_of_week] ?? '-';
            const dateBadge = item.schedule_date
                ? `<div class="text-muted" style="font-size:0.72rem;">${escapeHtml(formatDisplayDate(item.schedule_date))}</div>`
                : '';
            return `
                <tr>
                    <td class="ps-3 fw-semibold text-dark">${escapeHtml(item.teacher_name)}</td>
                    <td><span class="badge rounded-pill" style="background:#EEF0FA;color:#120D54;">${escapeHtml(item.language)}</span></td>
                    <td class="fw-medium">${dayLabel}${dateBadge}</td>
                    <td class="text-nowrap fw-semibold">${escapeHtml(item.start_time)} - ${escapeHtml(item.end_time)}</td>
                    <td class="fw-bold text-dark">${escapeHtml(item.class_name)}</td>
                    <td class="text-muted small">${item.valid_until ? escapeHtml(formatDisplayDate(item.valid_until)) : 'Berjalan'}</td>
                </tr>
            `;
        }).join('');
    }

    function handleFile(file) {
        if (!file) return;
        const fileName = file.name.toLowerCase();
        const isPdf = file.type === 'application/pdf' || fileName.endsWith('.pdf');

        const reader = new FileReader();
        reader.onload = async function (e) {
            try {
                let allItems = [];
                if (isPdf) {
                    allItems = await parsePdfFile(e.target.result);
                } else {
                    if (!window.XLSX) {
                        throw new Error('Parser Excel belum siap, coba refresh halaman.');
                    }
                    const data = new Uint8Array(e.target.result);
                    const workbook = XLSX.read(data, { type: 'array' });
                    workbook.SheetNames.forEach(name => {
                        const sheet = workbook.Sheets[name];
                        allItems = allItems.concat(parseSheetMatrix(sheet, name));
                    });
                }
                rawParsedItems = sortScheduleItemsByDate(allItems);
                syncPreviewWithModalSelection();
            } catch (err) {
                alert('Gagal membaca file jadwal: ' + err.message);
            }
        };
        reader.readAsArrayBuffer(file);
    }

    dropzone?.addEventListener('click', () => fileInput?.click());
    fileInput?.addEventListener('change', (e) => {
        if (e.target.files?.[0]) handleFile(e.target.files[0]);
    });

    dropzone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('border-primary');
    });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('border-primary'));
    dropzone?.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('border-primary');
        if (e.dataTransfer?.files?.[0]) handleFile(e.dataTransfer.files[0]);
    });

    saveBtn?.addEventListener('click', async function () {
        if (parsedItems.length === 0) return;

        const replaceExisting = document.getElementById('replaceExistingCheck')?.checked ?? true;
        const selectedTeacherId = modalTeacherIdInput?.value || '';
        const selectedLanguage = modalLangSelect?.value || '';
        const importUrl = saveBtn.dataset.importUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;

        saveBtn.disabled = true;
        saveBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...`;

        try {
            const res = await fetch(importUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    replace_existing: replaceExisting,
                    selected_teacher_id: Number(selectedTeacherId),
                    selected_language: selectedLanguage || null,
                    items: parsedItems
                })
            });

            const json = await res.json();
            if (!res.ok) {
                throw new Error(json.message || 'Gagal menyimpan jadwal.');
            }

            window.location.reload();
        } catch (err) {
            alert(err.message);
            saveBtn.disabled = false;
            saveBtn.innerHTML = `<i class="bi bi-check2-circle me-1"></i> Simpan ke Kalender Pengajar`;
        }
    });

    /* =====================================================================
       5. DOWNLOAD TEMPLATE EXCEL SESUAI FORMAT_JADWAL_PENGAJAR.XLSX (PER MINGGU)
    ===================================================================== */
    function getUpcomingWeeks(count = 4) {
        const now = new Date();
        const day = now.getDay(); // 0=Minggu, 1=Senin
        const diffToMonday = day === 0 ? -6 : 1 - day;
        const baseMonday = new Date(now.getFullYear(), now.getMonth(), now.getDate() + diffToMonday);

        const weeks = [];
        for (let w = 0; w < count; w++) {
            const monday = new Date(baseMonday.getFullYear(), baseMonday.getMonth(), baseMonday.getDate() + (w * 7));
            const sunday = new Date(monday.getFullYear(), monday.getMonth(), monday.getDate() + 6);
            weeks.push({
                title: `Minggu ${w + 1}`,
                monday,
                sunday
            });
        }
        return weeks;
    }

    downloadTplBtn?.addEventListener('click', function () {
        if (!window.XLSX) return;

        const selectedLang = (filterLangSelect?.value || 'JEPANG').toUpperCase();
        const shiftHours = ['12.30 - 20.30', '13.00 - 20.30', '13.00 - 20.30', '13.00 - 20.30', '13.00 - 20.30', '09.00 - 17.00', '09.00 - 17.00'];
        const hourCounts = [7, '6,5', '6,5', '6,5', '6,5', '', 7];
        const mondayToSundayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        const slots = [
            '08.00 - 08.30', '08.30 - 09.00', '09.00 - 09.30', '09.30 - 10.00',
            '10.00 - 10.30', '10.30 - 11.00', '11.00 - 11.30', '11.30 - 12.00',
            '12.00 - 12.30', '12.30 - 13.00', '13.00 - 13.30', '13.30 - 14.00',
            '14.00 - 14.30', '14.30 - 15.00', '15.00 - 15.30', '15.30 - 16.00',
            '16.00 - 16.30', '16.30 - 17.00', '17.00 - 17.30', '17.30 - 18.00',
            '18.00 - 18.30', '18.30 - 19.00', '19.00 - 19.30', '19.30 - 20.00',
            '20.00 - 20.30', '20.30 - 21.00', '21.00 - 21.30'
        ];

        // Contoh jadwal per minggu (mengikuti FORMAT_JADWAL_PENGAJAR.xlsx, tiap sesi 30 menit)
        const sampleSessions = {
            '10.00 - 10.30': { 6: 'HAPPY (OFF/AD/PS)' },
            '11.00 - 11.30': { 6: 'HAPPY (OFF/AD/PS)' },
            '13.00 - 13.30': { 6: 'TAG JP JR REG (OFF PS)' },
            '15.00 - 15.30': { 6: 'TAG AD OFF PS' },
            '16.00 - 16.30': {
                0: 'TAG REG JR OFF PS',
                1: 'HIRO (OFF/PR/PS)',
                2: 'TAG REG JR OFF PS',
                3: 'TAG AD OFF PS',
                4: 'HIRO (OFF/PR/PS)',
                6: 'TAG AD OFF PS'
            },
            '17.00 - 17.30': {
                0: 'TAG JR ON PS',
                2: 'TAG JR ON PS'
            },
            '18.30 - 19.00': {
                0: 'ALIF (OFF/AD/PS)',
                1: 'ARYA (OFF/AD/LLM)',
                2: 'ALIF (OFF/AD/PS)',
                4: 'HAPPY, FATIMAH (OFF/AD/PS)'
            },
            '19.30 - 20.00': {
                1: 'ARYA (OFF/AD/LLM)'
            }
        };

        // Legenda kategori di kolom M (persis seperti FORMAT_JADWAL_PENGAJAR.xlsx)
        const legendLabels = {
            '08.30 - 09.00': 'REGULER',
            '11.30 - 12.00': 'PREMIERE',
            '14.30 - 15.00': 'TAG REG/PREM',
            '17.30 - 18.00': 'KOL'
        };

        const wb = XLSX.utils.book_new();
        const weeks = getUpcomingWeeks(4);

        weeks.forEach((wk) => {
            const monthName = fullMonthsId[wk.monday.getMonth()];
            const yearNum = wk.monday.getFullYear();
            const monStr = `${wk.monday.getDate()} ${shortMonthsId[wk.monday.getMonth()]}`;
            const sunStr = `${wk.sunday.getDate()} ${shortMonthsId[wk.sunday.getMonth()]} ${wk.sunday.getFullYear()}`;
            const bannerTitle = `JADWAL PREDIKSI PENGAJAR FULL TIME - ${wk.title.toUpperCase()} (${monStr} - ${sunStr}) - ${monthName} ${yearNum}`;

            // Urutan hari sesuai tanggal (Senin -> Minggu)
            const dayHeaders = mondayToSundayNames.map((dName, idx) => {
                const d = new Date(wk.monday.getFullYear(), wk.monday.getMonth(), wk.monday.getDate() + idx);
                const dd = String(d.getDate()).padStart(2, '0');
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                return `${dName} (${dd}/${mm})`;
            });

            const aoa = [
                [bannerTitle, '', '', '', '', '', '', '', '', '', '', '', ''],
                ['', '', '', '', '', '', '', '', '', '', '', '', ''],
                ['No', 'Nama Pegajar', 'Bahasa', 'Jam', ...shiftHours, '', ''],
                ['', '', '', '', '', '', '', '', '', 'OFF', '', '', ''],
                ['', '', '', '', ...hourCounts, '', ''],
                ['', '', '', '', ...dayHeaders, '', '']
            ];

            slots.forEach((slot, idx) => {
                const dayMap = sampleSessions[slot] || {};
                const row = [
                    idx === 0 ? 1 : '',
                    idx === 0 ? 'Nama Pengajar' : '',
                    idx === 0 ? selectedLang : '',
                    slot,
                    dayMap[0] || '',
                    dayMap[1] || '',
                    dayMap[2] || '',
                    dayMap[3] || '',
                    dayMap[4] || '',
                    '', // Kolom J (Sabtu = OFF)
                    dayMap[6] || '',
                    '', // Kolom L (spacer)
                    legendLabels[slot] || '' // Kolom M (legenda)
                ];
                aoa.push(row);
            });

            const ws = XLSX.utils.aoa_to_sheet(aoa);
            ws['!merges'] = [
                { s: { r: 0, c: 0 }, e: { r: 1, c: 10 } }, // Banner A1:K2
                { s: { r: 2, c: 0 }, e: { r: 5, c: 0 } },  // A3:A6 (No)
                { s: { r: 2, c: 1 }, e: { r: 5, c: 1 } },  // B3:B6 (Nama Pegajar)
                { s: { r: 2, c: 2 }, e: { r: 5, c: 2 } },  // C3:C6 (Bahasa)
                { s: { r: 2, c: 3 }, e: { r: 5, c: 3 } },  // D3:D6 (Jam)
                { s: { r: 3, c: 9 }, e: { r: 4, c: 9 } },  // J4:J5 (OFF header)
                { s: { r: 6, c: 0 }, e: { r: 32, c: 0 } }, // A7:A33
                { s: { r: 6, c: 1 }, e: { r: 32, c: 1 } }, // B7:B33
                { s: { r: 6, c: 2 }, e: { r: 32, c: 2 } }, // C7:C33
                { s: { r: 6, c: 9 }, e: { r: 32, c: 9 } }, // J7:J33 (Sabtu OFF full)
                { s: { r: 7, c: 12 }, e: { r: 10, c: 12 } },  // M8:M11 (REGULER)
                { s: { r: 13, c: 12 }, e: { r: 16, c: 12 } }, // M14:M17 (PREMIERE)
                { s: { r: 19, c: 12 }, e: { r: 22, c: 12 } }, // M20:M23 (TAG REG/PREM)
                { s: { r: 25, c: 12 }, e: { r: 28, c: 12 } }  // M26:M29 (KOL)
            ];

            ws['!cols'] = [
                { wch: 5 }, { wch: 18 }, { wch: 12 }, { wch: 15 },
                { wch: 22 }, { wch: 22 }, { wch: 22 }, { wch: 22 },
                { wch: 24 }, { wch: 10 }, { wch: 22 }, { wch: 4 }, { wch: 16 }
            ];

            XLSX.utils.book_append_sheet(wb, ws, wk.title);
        });

        XLSX.writeFile(wb, `FORMAT_JADWAL_PENGAJAR_${selectedLang}.xlsx`);
    });
});
