document.addEventListener('DOMContentLoaded', function () {
    const calGrid = document.getElementById('tdCalendarGrid');
    const calMonthLabel = document.getElementById('tdCalMonthLabel');
    const prevMonthBtn = document.getElementById('tdPrevMonth');
    const nextMonthBtn = document.getElementById('tdNextMonth');

    const detailDateLabel = document.getElementById('tdDetailDateLabel');
    const detailSessionBadge = document.getElementById('tdDetailSessionBadge');
    const sessionListContainer = document.getElementById('tdSessionListContainer');

    const scheduleMap = window.TD_SCHEDULES || {};
    const weeklyMap = window.TD_WEEKLY_SCHEDULES || {};

    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    const today = new Date();
    let currentYear = today.getFullYear();
    let currentMonth = today.getMonth();
    let selectedDateStr = formatDateKey(today);

    function formatDateKey(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function getSessionsForDate(dateKey) {
        const parts = dateKey.split('-');
        const dObj = new Date(
            parseInt(parts[0], 10),
            parseInt(parts[1], 10) - 1,
            parseInt(parts[2], 10)
        );
        const dayOfWeek = dObj.getDay();

        // 1. Ambil jadwal dengan tanggal spesifik (jika ada)
        const specificSessions = Array.isArray(scheduleMap[dateKey])
            ? scheduleMap[dateKey]
            : [];

        // 2. Ambil jadwal rutin mingguan (Senin-Minggu) yang masih berlaku (dateKey <= valid_until)
        const recurringRaw = Array.isArray(weeklyMap[dayOfWeek])
            ? weeklyMap[dayOfWeek]
            : [];
        const recurringSessions = recurringRaw.filter(item => {
            if (!item.valid_until) return true;
            return dateKey <= String(item.valid_until).slice(0, 10);
        });

        // 3. Gabungkan dan urutkan berdasarkan jam mulai
        return [...specificSessions, ...recurringSessions].sort((a, b) =>
            String(a.time).localeCompare(String(b.time))
        );
    }

    function renderSessionDetail(dateStr) {
        const parts = dateStr.split('-');
        const dObj = new Date(
            parseInt(parts[0], 10),
            parseInt(parts[1], 10) - 1,
            parseInt(parts[2], 10)
        );
        const dayName = dayNames[dObj.getDay()];
        const shortMonth = monthNames[dObj.getMonth()].slice(0, 3);

        if (detailDateLabel) {
            detailDateLabel.textContent = `${dayName}, ${dObj.getDate()} ${shortMonth} ${dObj.getFullYear()}`;
        }

        const sessions = getSessionsForDate(dateStr);
        if (detailSessionBadge) {
            detailSessionBadge.textContent = `${sessions.length} Sesi`;
        }

        if (!sessionListContainer) return;

        if (sessions.length === 0) {
            sessionListContainer.innerHTML = `
                <div class="text-center py-5 px-3 rounded-4 border border-dashed" style="background-color: #F6F7F9;">
                    <i class="bi bi-calendar-x fs-3 text-muted d-block mb-2"></i>
                    <div class="fw-semibold small text-dark">Tidak ada jadwal mengajar</div>
                    <div class="text-muted" style="font-size: 0.76rem;">Pilih tanggal bertanda titik biru di kalender untuk melihat sesi kelas.</div>
                </div>
            `;
            return;
        }

        sessionListContainer.innerHTML = sessions.map(s => `
            <div class="td-session-item">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.74rem;">
                            <i class="bi bi-clock me-1"></i>${escapeHtml(s.time)}
                        </div>
                        <div class="fw-bold text-dark small mb-1">${escapeHtml(s.class_name)}</div>
                        <div class="text-muted" style="font-size: 0.76rem;">Materi: ${escapeHtml(s.topic)}</div>
                        <div class="mt-2 d-inline-flex align-items-center gap-1 text-dark fw-medium" style="font-size: 0.75rem;">
                            <i class="bi bi-book" style="color: #120D54;"></i>
                            <span>${escapeHtml(s.book_title)}</span>
                        </div>
                    </div>
                    <span class="badge bg-white text-secondary border fw-semibold px-2 py-1" style="font-size: 0.72rem;">
                        <i class="bi bi-people me-1"></i>${escapeHtml(s.student_count)} Murid
                    </span>
                </div>
            </div>
        `).join('');
    }

    function renderCalendar() {
        if (!calGrid) return;

        if (calMonthLabel) {
            calMonthLabel.textContent = `${monthNames[currentMonth]} ${currentYear}`;
        }

        const firstDay = new Date(currentYear, currentMonth, 1).getDay();
        const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

        let html = dayNames.map(d => `<div class="td-cal-day-header">${d}</div>`).join('');

        for (let i = 0; i < firstDay; i++) {
            html += `<div class="td-cal-cell empty"></div>`;
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const dateKey = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const isSelected = dateKey === selectedDateStr;
            const hasSession = getSessionsForDate(dateKey).length > 0;

            html += `
                <button type="button" class="td-cal-cell ${isSelected ? 'active' : ''}" data-date="${dateKey}">
                    <span>${day}</span>
                    ${hasSession ? '<span class="td-cal-dot"></span>' : '<span style="height: 8px;"></span>'}
                </button>
            `;
        }

        calGrid.innerHTML = html;

        calGrid.querySelectorAll('.td-cal-cell:not(.empty)').forEach(btn => {
            btn.addEventListener('click', () => {
                selectedDateStr = btn.dataset.date;
                renderCalendar();
                renderSessionDetail(selectedDateStr);
            });
        });
    }

    prevMonthBtn?.addEventListener('click', () => {
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        renderCalendar();
    });

    nextMonthBtn?.addEventListener('click', () => {
        currentMonth++;
        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }
        renderCalendar();
    });

    renderCalendar();
    renderSessionDetail(selectedDateStr);

    // Live Search List Buku Pembelajaran
    const bookSearchInput = document.getElementById('tdBookSearchInput');
    const bookRows = document.querySelectorAll('.td-book-row');

    bookSearchInput?.addEventListener('input', (e) => {
        const kw = e.target.value.trim().toLowerCase();
        bookRows.forEach(row => {
            const match = !kw || row.dataset.title.includes(kw);
            row.style.display = match ? 'flex' : 'none';
        });
    });
});
