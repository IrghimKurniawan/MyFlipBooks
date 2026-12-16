import Pusher from 'pusher-js';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('guestSupportChat');

    if (!root) return;

    const el = id => document.getElementById(id);

    const admin = root.dataset.admin === '1';
    const base = root.dataset.base;
    const panel = el('gcPanel');
    const toggle = el('gcToggle');
    const form = el('gcForm');
    const input = el('gcInput');
    const send = el('gcSend');
    const select = el('gcConversation');

    let owner = '';
    let started = false;
    let sending = false;
    let refreshing = false;
    let refreshAgain = false;
    let ready = false;
    let realtime = false;
    let lastKey = '';

    let pusher = null;
    let subscribedChannel = '';

    async function request(url, method = 'GET', body = null) {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            cache: 'no-store',

            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': root.dataset.csrf
            },

            ...(body ? {
                body: JSON.stringify(body)
            } : {})
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(
                response.status + ' - ' +
                (data.message || 'Request gagal.')
            );
        }

        return data;
    }

    function showError(message = '') {
        el('gcError').textContent = message;
        el('gcError').hidden = !message;
    }

    function updateForm() {
        send.disabled = !ready || sending || (admin && !owner);

        if (select) select.disabled = sending;
        document.querySelectorAll('.gc-contact')
            .forEach(button => {
                button.disabled = sending;
            });
    }

    function setConnection(connected) {
        realtime = connected;

        el('gcConnection').textContent = connected
            ? 'Real-time terhubung'
            : 'Mode polling';
    }

    // Render pesan dengan aman
    function render(data) {
        const container = el('gcMessages');

        const key = owner + ':' +
            data.map(item => item.id).join(',');

        if (key === lastKey) return;

        lastKey = key;

        container.replaceChildren();

        if (!data.length) {
            const empty = document.createElement('p');

            empty.className = 'text-center text-muted small';
            empty.textContent = admin
                ? 'Belum ada pesan.'
                : 'Halo! Silakan sampaikan kebutuhan kamu.';

            container.appendChild(empty);
            return;
        }

        data.forEach(message => {
            const mine = message.sender_type ===
                (admin ? 'admin' : 'guest');

            const row = document.createElement('div');

            row.className = mine
                ? 'gc-message mine'
                : 'gc-message';

            const meta = document.createElement('div');

            meta.className = 'gc-meta';

            meta.textContent =
                message.sender_name + ' · ' + message.time;

            const bubble = document.createElement('div');

            bubble.className = 'gc-bubble';

            bubble.textContent = message.message;

            row.append(meta, bubble);

            container.appendChild(row);
        });

        container.scrollTop = container.scrollHeight;
    }

    // Pusher WebSocket
    function connect(channelName) {
        if (!root.dataset.key || !root.dataset.cluster) {
            setConnection(false);
            return;
        }

        if (subscribedChannel === channelName) return;

        if (!pusher) {
            pusher = new Pusher(root.dataset.key, {
                cluster: root.dataset.cluster,
                forceTLS: true,

                channelAuthorization: {
                    endpoint: admin
                        ? `${base}/admin/auth`
                        : `${base}/auth`,

                    transport: 'ajax',

                    headers: {
                        'X-CSRF-TOKEN': root.dataset.csrf,
                        'Accept': 'application/json'
                    }
                }
            });

            pusher.connection.bind('state_change', state => {
                if (state.current !== 'connected') {
                    setConnection(false);
                }
            });
        }

        if (subscribedChannel) {
            pusher.unsubscribe(subscribedChannel);
        }

        subscribedChannel = channelName;

        const channel = pusher.subscribe(channelName);

        channel.bind('pusher:subscription_succeeded', () => {
            setConnection(true);
            refresh();
        });

        channel.bind('pusher:subscription_error', () => {
            setConnection(false);
        });

        channel.bind('message-created', () => {
            refresh();
        });
    }
    let cachedInbox = [];
    let lastInboxKey = '';

    function getInitials(name = '') {
        return name
            .trim()
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map(word => word.charAt(0))
            .join('')
            .toUpperCase() || '?';
    }

    function renderAdminInbox(inbox) {

        const list = el('gcContactList');

        if (!admin || !list) return;

        cachedInbox = inbox;

        const keyword = (
            el('gcSearch')?.value || ''
        ).trim().toLowerCase();

        const selected = inbox.find(
            account => String(account.id) === String(owner)
        );

        // Update header percakapan

        el('gcHeaderName').textContent =
            selected?.name || 'Pilih percakapan';

        el('gcHeaderEmail').textContent =
            selected?.email || 'Chat Aktivasi Akun';

        el('gcHeaderAvatar').textContent =
            selected ? getInitials(selected.name) : '?';

        const filtered = inbox.filter(account => {
            return `${account.name} ${account.email}`
                .toLowerCase()
                .includes(keyword);
        });

        // Hindari render ulang jika daftar tidak berubah

        const key = JSON.stringify([
            filtered,
            owner,
            keyword
        ]);

        if (key === lastInboxKey) return;

        lastInboxKey = key;

        list.replaceChildren();

        if (!filtered.length) {

            const empty = document.createElement('p');

            empty.className =
                'text-muted small text-center mt-3';

            empty.textContent = keyword
                ? 'Pengguna tidak ditemukan.'
                : 'Belum ada percakapan.';

            list.appendChild(empty);

            return;
        }

        filtered.forEach(account => {

            const button = document.createElement('button');

            button.type = 'button';

            button.className = 'gc-contact';

            button.disabled = sending;

            if (String(account.id) === String(owner)) {
                button.classList.add('active');
            }

            const avatar = document.createElement('div');

            avatar.className = 'gc-avatar';

            avatar.textContent = getInitials(account.name);

            const info = document.createElement('div');

            info.className = 'gc-contact-info';

            const name = document.createElement('span');

            name.className = 'gc-contact-name';

            name.textContent = account.name;

            const email = document.createElement('span');

            email.className = 'gc-contact-email';

            email.textContent = account.email;

            info.append(name, email);

            button.append(avatar, info);

            button.addEventListener('click', () => {

                if (sending) return;

                select.value = account.id;

                select.dispatchEvent(
                    new Event('change')
                );

                renderAdminInbox(cachedInbox);

            });

            list.appendChild(button);

        });
    }

    el('gcSearch')?.addEventListener('input', () => {

        renderAdminInbox(cachedInbox);

    });
    // Ambil percakapan dan pesan
    async function refresh() {
        if (panel.hidden) return;

        if (refreshing) {
            refreshAgain = true;
            return;
        }

        refreshing = true;

        try {
            if (admin) {
                const inbox = await request(`${base}/admin/inbox`);

                select.replaceChildren(
                    new Option('Pilih percakapan', '')
                );

                inbox.forEach(account => {
                    select.add(new Option(
                        `${account.name} (${account.email})`,
                        account.id
                    ));
                });

                if (!inbox.some(item => item.id === owner)) {
                    owner = inbox[0]?.id || '';
                }

                select.value = owner;

                renderAdminInbox(inbox);

                if (owner) {
                    const currentOwner = owner;

                    const data = await request(
                        `${base}/admin/${currentOwner}/messages`
                    );

                    if (currentOwner === owner) render(data);
                } else {
                    render([]);
                }
            } else {
                const data = await request(base);

                owner = data.conversation || '';
                started = Boolean(owner);

                el('gcIdentity').hidden = started;

                el('gcName').disabled = started;
                el('gcEmail').disabled = started;

                render(data.messages);

                if (started) {
                    connect(`private-guest-support.${owner}`);
                }
            }

            ready = true;
            updateForm();

        } catch (error) {
            showError(error.message);
        } finally {
            refreshing = false;

            if (refreshAgain) {
                refreshAgain = false;
                refresh();
            }
        }
    }

    // Popup
    function setOpen(open) {
        panel.hidden = !open;

        toggle?.setAttribute('aria-expanded', String(open));

        if (toggle) {
            toggle.querySelector('i').className = open
                ? 'bi bi-x-lg'
                : 'bi bi-chat-dots-fill';
        }

        if (open) refresh();
    }

    toggle?.addEventListener('click', () => {
        setOpen(panel.hidden);
    });

    el('gcClose')?.addEventListener('click', () => {
        setOpen(false);
    });

    select?.addEventListener('change', () => {
        owner = select.value;
        lastKey = '';

        el('gcMessages').replaceChildren();

        updateForm();
        refresh();
    });
    // ENTER UNTUK KIRIM PESAN
    input.addEventListener('keydown', (event) => {

        if (
            event.key === 'Enter' &&
            !event.shiftKey &&
            !event.isComposing
        ) {
            event.preventDefault();

            if (sending || send.disabled || !input.value.trim()) {
                return;
            }

            form.requestSubmit();
        }

    });
    // Kirim pesan
    form.addEventListener('submit', async event => {
        event.preventDefault();

        const message = input.value.trim();

        if (!message || sending || !ready) return;
        if (admin && !owner) return;

        sending = true;

        showError();
        updateForm();

        try {
            if (admin) {
                await request(
                    `${base}/admin/${owner}/messages`,
                    'POST',
                    { message }
                );
            } else if (!started) {
                await request(`${base}/start`, 'POST', {
                    name: el('gcName').value.trim(),
                    email: el('gcEmail').value.trim(),
                    message
                });
            } else {
                await request(`${base}/message`, 'POST', {
                    message
                });
            }

            input.value = '';

            await refresh();

        } catch (error) {
            showError(error.message);
        } finally {
            sending = false;
            updateForm();
        }
    });

    // Cadangan jika WebSocket terputus
    setInterval(() => {
        if (!panel.hidden && !document.hidden && !realtime) {
            refresh();
        }
    }, 3000);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });

    window.addEventListener('online', refresh);

    setConnection(false);

    if (admin) {
        connect('private-guest-support.admin');
        refresh();
    }
});