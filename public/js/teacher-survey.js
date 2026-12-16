document.addEventListener('DOMContentLoaded', function () {
    const picker = document.getElementById('starRatingPicker');
    if (picker) {
        const input = document.getElementById('ratingValueInput');
        const label = document.getElementById('ratingLabelText');
        const buttons = Array.from(picker.querySelectorAll('[data-rating]'));

        const labels = {
            1: '1 Bintang - Sangat Kurang',
            2: '2 Bintang - Kurang',
            3: '3 Bintang - Cukup',
            4: '4 Bintang - Baik',
            5: '5 Bintang - Sangat Baik'
        };

        function paintStars(value) {
            const current = parseInt(value || 0, 10);
            buttons.forEach(function (btn) {
                const val = parseInt(btn.getAttribute('data-rating'), 10);
                const icon = btn.querySelector('i');
                if (!icon) return;
                icon.className = val <= current ? 'bi bi-star-fill text-warning' : 'bi bi-star text-muted';
            });
            if (label) {
                label.textContent = labels[current] || 'Pilih 1 sampai 5 bintang';
            }
        }

        paintStars(input ? input.value : 5);

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const val = parseInt(btn.getAttribute('data-rating'), 10);
                if (input) input.value = val;
                paintStars(val);
            });
        });
    }

    const sessionSelect = document.getElementById('sessionDropdown');
    if (sessionSelect) {
        const topicInput = document.getElementById('meetingTitleInput');
        const dateInput = document.getElementById('meetingDateInput');
        const timeInput = document.getElementById('sessionTimeInput');
        const scheduleInput = document.getElementById('scheduleIdInput');
        const submitBtn = document.getElementById('submitSurveyBtn');
        const alreadyNotice = document.getElementById('alreadySubmittedNotice');

        const detailSession = document.getElementById('detailSessionText');
        const detailTopic = document.getElementById('detailTopicText');
        const detailDate = document.getElementById('detailDateText');
        const detailTime = document.getElementById('detailTimeText');
        const detailStatus = document.getElementById('detailStatusText');

        function syncSession() {
            const opt = sessionSelect.options[sessionSelect.selectedIndex];
            if (!opt) return;

            const num = opt.getAttribute('data-meeting') || '1';
            const topic = opt.getAttribute('data-topic') || ('Pertemuan ' + num);
            const date = opt.getAttribute('data-date') || '';
            const time = opt.getAttribute('data-time') || 'Fleksibel / Mandiri';
            const schedId = opt.getAttribute('data-schedule') || '';
            const submitted = opt.getAttribute('data-submitted') === '1';

            if (topicInput) topicInput.value = topic;
            if (dateInput && date) dateInput.value = date;
            if (timeInput) timeInput.value = time;
            if (scheduleInput) scheduleInput.value = schedId;

            if (detailSession) detailSession.textContent = 'Pertemuan ' + num;
            if (detailTopic) detailTopic.textContent = topic;
            if (detailDate) detailDate.textContent = date || '-';
            if (detailTime) detailTime.textContent = time;

            if (submitted) {
                if (detailStatus) {
                    detailStatus.className = 'badge bg-success-subtle text-success';
                    detailStatus.textContent = 'Sudah Diisi (1x Selesai)';
                }
                if (alreadyNotice) alreadyNotice.classList.remove('d-none');
                if (submitBtn) submitBtn.disabled = true;
            } else {
                if (detailStatus) {
                    detailStatus.className = 'badge bg-primary-subtle text-primary';
                    detailStatus.textContent = 'Siap Diisi (Maks. 1x)';
                }
                if (alreadyNotice) alreadyNotice.classList.add('d-none');
                if (submitBtn) submitBtn.disabled = false;
            }
        }

        sessionSelect.addEventListener('change', syncSession);
        syncSession();
    }
});