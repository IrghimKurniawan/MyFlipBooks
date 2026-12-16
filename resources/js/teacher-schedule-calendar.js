document.addEventListener('DOMContentLoaded', () => {
    const miniCal = document.getElementById('gcalMiniCalendar');
    if (miniCal) {
        const year = Number(miniCal.dataset.year);
        const month = Number(miniCal.dataset.month); // 0-11
        const todayStr = miniCal.dataset.today || '';

        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        for (let i = 0; i < firstDay; i++) {
            const blank = document.createElement('span');
            blank.className = 'gcal-mini-day';
            miniCal.appendChild(blank);
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const mStr = String(month + 1).padStart(2, '0');
            const dStr = String(d).padStart(2, '0');
            const fullDate = `${year}-${mStr}-${dStr}`;
            const link = document.createElement('a');
            link.href = `?week=${fullDate}`;
            link.textContent = String(d);
            link.className = 'gcal-mini-day';
            if (fullDate === todayStr) {
                link.classList.add('is-today');
            }
            miniCal.appendChild(link);
        }
    }

    const modalEl = document.getElementById('createScheduleModal');
    const modalDateInput = document.getElementById('modalScheduleDate');
    const quickDateInput = document.getElementById('quickScheduleDate');

    document.querySelectorAll('.gcal-day-col[data-date]').forEach((col) => {
        col.addEventListener('click', () => {
            const clickedDate = col.getAttribute('data-date');
            if (!clickedDate) return;

            if (modalDateInput) modalDateInput.value = clickedDate;
            if (quickDateInput) quickDateInput.value = clickedDate;

            if (modalEl && window.bootstrap) {
                const inst = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                inst.show();
            }
        });
    });
});
