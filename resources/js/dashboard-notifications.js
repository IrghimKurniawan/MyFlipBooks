document.addEventListener('DOMContentLoaded', () => {
    const card = document.getElementById('dashboardNotifCard');
    const toggleBtn = document.getElementById('dashboardNotifToggleBtn');
    const triggerWrap = document.getElementById('dashboardNotifTriggerWrap');

    if (toggleBtn && card) {
        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    // Jika ada tombol notif khusus di layout/topbar, pindahkan ke area tombol jika tersedia
    const headerSlot = document.querySelector('[data-notification-trigger-slot]');
    if (headerSlot && toggleBtn) {
        headerSlot.appendChild(toggleBtn);
        triggerWrap?.remove();
    }

    if (!card) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const readAllForm = card.querySelector('.notif-read-all-form');

    function updateUnreadBadge() {
        const remaining = card.querySelectorAll('.notif-read-one-form').length;
        const badge = document.getElementById('notifUnreadBadge');
        const topbarBadge = document.getElementById('notifTopbarBadge');

        if (remaining <= 0) {
            badge?.remove();
            topbarBadge?.remove();
            readAllForm?.remove();
        } else {
            if (badge) badge.textContent = `${remaining} baru`;
            if (topbarBadge) topbarBadge.textContent = `${remaining}`;
        }
    }

    card.querySelectorAll('.notif-read-one-form').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                if (res.ok) {
                    const row = form.closest('[data-notif-id]');
                    if (row) {
                        row.classList.remove('bg-light', 'border-primary-subtle');
                        row.classList.add('bg-white');
                        row.querySelector('.badge.bg-primary')?.remove();
                    }
                    form.remove();
                    updateUnreadBadge();
                } else {
                    form.submit();
                }
            } catch (_) {
                form.submit();
            }
        });
    });

    if (readAllForm) {
        readAllForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await fetch(readAllForm.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                if (res.ok) {
                    card.querySelectorAll('[data-notif-id]').forEach((row) => {
                        row.classList.remove('bg-light', 'border-primary-subtle');
                        row.classList.add('bg-white');
                        row.querySelector('.badge.bg-primary')?.remove();
                        row.querySelector('.notif-read-one-form')?.remove();
                    });
                    readAllForm.remove();
                    document.getElementById('notifUnreadBadge')?.remove();
                    document.getElementById('notifTopbarBadge')?.remove();
                } else {
                    readAllForm.submit();
                }
            } catch (_) {
                readAllForm.submit();
            }
        });
    }
});
