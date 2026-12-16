
document.addEventListener('DOMContentLoaded', () => {

    const root = document.getElementById('supportChat');

    if (!root) return;

    const panel = document.getElementById('supportChatPanel');
    const toggle = document.getElementById('scToggle');
    const close = document.getElementById('scClose');

    const messages = document.getElementById('scMessages');
    const conversation = document.getElementById('scConversation');

    const form = document.getElementById('scForm');
    const input = document.getElementById('scInput');
    const send = document.getElementById('scSend');

    const badge = document.getElementById('scBadge');
    const connection = document.getElementById('scConnection');
    const errorBox = document.getElementById('scError');

    const isAdmin = root.dataset.admin === '1';

    const base = root.dataset.base;

    let selectedOwner = isAdmin
        ? ''
        : root.dataset.userId;

    let lastKey = '';

    let realtime = false;

    let sending = false;
    let refreshing = false;
    let refreshAgain = false;


    // ============================
    // HTTP REQUEST
    // ============================

    async function request(url, options = {}) {

        const response = await fetch(url, {

            credentials: 'same-origin',

            cache: 'no-store',

            ...options,

            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': root.dataset.csrf,

                ...(options.headers || {})
            }

        });

        if (!response.ok) {

            const data = await response.json()
                .catch(() => ({}));

            if (response.status === 401) {
                throw new Error('401 - Pengguna belum login.');
            }

            if (response.status === 403) {
                throw new Error(
                    '403 - ' + (data.message || 'Hak akses ditolak.')
                );
            }

            if (response.status === 419) {
                throw new Error('419 - CSRF Token atau sesi kedaluwarsa.');
            }   

            throw new Error(
                data.message || 'Terjadi kesalahan koneksi.'
            );

        }

        return response.json();

    }


    function showError(message = '') {

        errorBox.textContent = message;
        errorBox.hidden = !message;

    }


    function updateForm() {

        input.disabled = !selectedOwner || sending;

        send.disabled = !selectedOwner || sending;

        if (conversation) {
            conversation.disabled = sending;
        }

    }


    // ============================
    // OPEN & CLOSE CHAT
    // ============================

    function setOpen(open) {

        panel.hidden = !open;

        toggle.setAttribute(
            'aria-expanded',
            String(open)
        );

        toggle.querySelector('i').className = open

            ? 'bi bi-x-lg'

            : 'bi bi-chat-dots-fill';

        if (open) {

            badge.hidden = true;

            refresh();

        }

    }

    toggle.addEventListener('click', () => {

        setOpen(panel.hidden);

    });

    close.addEventListener('click', () => {

        setOpen(false);

    });


    // ============================
    // LOAD ADMIN INBOX
    // ============================

    async function loadInbox() {

        if (!isAdmin) return;

        const data = await request(base);

        const previous = selectedOwner;

        conversation.replaceChildren();

        const placeholder = new Option(
            'Pilih percakapan',
            ''
        );

        conversation.add(placeholder);

        data.forEach(account => {

            const option = new Option(

                `${account.name} (${account.role})`,

                String(account.id)

            );

            conversation.add(option);

        });

        if (data.some(account =>
            String(account.id) === previous
        )) {

            selectedOwner = previous;

        } else {

            selectedOwner = data.length

                ? String(data[0].id)

                : '';

        }

        conversation.value = selectedOwner;

        updateForm();

    }


    // ============================
    // EMPTY MESSAGE
    // ============================

    function renderEmpty(text) {

        const empty = document.createElement('div');

        empty.className = 'sc-empty';

        const icon = document.createElement('i');

        icon.className = 'bi bi-chat-dots';

        const paragraph = document.createElement('p');

        paragraph.textContent = text;

        empty.append(icon, paragraph);

        messages.replaceChildren(empty);

    }


    // ============================
    // RENDER CHAT
    // ============================

    function renderMessages(data, owner) {

        const key = [
            owner,
            data.length,
            data.at(-1)?.id || 0
        ].join(':');

        if (lastKey === key) return;

        const shouldScroll =

            !lastKey ||

            !lastKey.startsWith(owner + ':') ||

            messages.scrollHeight
            - messages.scrollTop
            - messages.clientHeight < 100;

        lastKey = key;

        messages.replaceChildren();

        if (!data.length) {

            renderEmpty(
                isAdmin
                    ? 'Belum ada pesan.'
                    : 'Halo! Silakan sampaikan kebutuhan kamu.'
            );

            return;

        }

        data.forEach(message => {

            const item = document.createElement('div');

            item.className = message.mine

                ? 'sc-message mine'

                : 'sc-message';

            if (!message.mine) {

                const sender = document.createElement('span');

                sender.className = 'sc-sender';

                sender.textContent = message.sender_name;

                item.appendChild(sender);

            }

            const bubble = document.createElement('div');

            bubble.className = 'sc-bubble';

            bubble.textContent = message.message;

            const time = document.createElement('span');

            time.className = 'sc-time';

            time.textContent = message.time;

            item.append(bubble, time);

            messages.appendChild(item);

        });

        if (shouldScroll) {

            messages.scrollTop = messages.scrollHeight;

        }

    }


    // ============================
    // REFRESH CHAT
    // ============================

    async function refresh() {

        if (panel.hidden) return;

        if (refreshing) {

            refreshAgain = true;
            return;

        }

        refreshing = true;

        try {

            await loadInbox();

            const owner = selectedOwner;

            if (!owner) {

                lastKey = '';

                renderEmpty('Belum ada percakapan.');

                return;

            }

            const data = await request(
                `${base}/${owner}`
            );

            // Jangan tampilkan hasil request lama
            // apabila admin sudah pindah percakapan.

            if (owner !== selectedOwner) return;

            renderMessages(data, owner);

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

    conversation?.addEventListener('change', () => {

        selectedOwner = conversation.value;

        lastKey = '';

        showError();

        renderEmpty('Memuat percakapan...');

        updateForm();

        refresh();

    });


    // ============================
    // SEND MESSAGE
    // ============================

    form.addEventListener('submit', async (event) => {

        event.preventDefault();

        const text = input.value.trim();

        if (!text || !selectedOwner || sending) {
            return;
        }

        const owner = selectedOwner;

        sending = true;

        showError();

        updateForm();

        try {

            await request(`${base}/${owner}`, {

                method: 'POST',

                body: JSON.stringify({
                    message: text
                })

            });

            input.value = '';

            lastKey = '';

            await refresh();

            messages.scrollTop = messages.scrollHeight;

        } catch (error) {

            showError(error.message);

        } finally {

            sending = false;

            updateForm();

            if (!panel.hidden) {
                input.focus();
            }

        }

    });


    // ============================
    // CONNECTION STATUS
    // ============================

    function setConnection(connected) {

        realtime = connected;

        connection.textContent = connected

            ? 'Real-time terhubung'

            : 'Mode polling';

        connection.classList.toggle(
            'text-success',
            connected
        );

        connection.classList.toggle(
            'text-warning',
            !connected
        );

    }


    // ============================
    // NEW MESSAGE EVENT
    // ============================

    function handleIncomingMessage(data = {}) {

        if (
            data.sender_id != null &&
            String(data.sender_id) === String(root.dataset.userId)
        ) {
            return;
        }

        if (panel.hidden) {

            badge.textContent = '!';

            badge.hidden = false;

        } else {

            refresh();

        }

    }


    // ============================
    // PUSHER REALTIME
    // ============================

    let pusher = null;

    async function initializeRealtime() {

        const key = root.dataset.pusherKey
            || import.meta.env.VITE_PUSHER_APP_KEY;

        const cluster = root.dataset.pusherCluster
            || import.meta.env.VITE_PUSHER_APP_CLUSTER;

        const channelName = root.dataset.channel;

        if (!key || !cluster || !channelName) {

            setConnection(false);

            return;

        }

        try {

            const { default: Pusher } =
                await import('pusher-js');

            pusher = new Pusher(key, {

                cluster: cluster,

                forceTLS: true,

                channelAuthorization: {

                    endpoint: root.dataset.authUrl
                        || '/broadcasting/auth',

                    transport: 'ajax',

                    headers: {
                        'X-CSRF-TOKEN': root.dataset.csrf,
                        'Accept': 'application/json'
                    }

                }

            });


            // PRIVATE CHANNEL

            const privateChannel = channelName.startsWith('private-')

                ? channelName

                : `private-${channelName}`;

            const channel = pusher.subscribe(
                privateChannel
            );


            // SUBSCRIPTION SUCCESS

            channel.bind(
                'pusher:subscription_succeeded',
                () => {

                    setConnection(true);

                    refresh();

                }
            );


            // SUBSCRIPTION ERROR

            channel.bind(
                'pusher:subscription_error',
                () => {

                    setConnection(false);

                }
            );


            // RECEIVE MESSAGE

            channel.bind_global((eventName, data) => {

                if (
                    eventName.startsWith('pusher:') ||
                    eventName.startsWith('pusher_internal:')
                ) {
                    return;
                }

                handleIncomingMessage(data || {});

            });


            // CONNECTION CHANGE

            pusher.connection.bind(
                'state_change',
                (states) => {

                    if (states.current !== 'connected') {

                        setConnection(false);

                    }

                }
            );


            // CONNECTION ERROR

            pusher.connection.bind('error', () => {

                setConnection(false);

            });

        } catch (error) {

            console.warn(
                'Support chat realtime:',
                error
            );

            setConnection(false);

        }

    }


    // ============================
    // FALLBACK POLLING
    // ============================

    const pollingInterval = setInterval(() => {

        if (document.hidden || panel.hidden) {

            return;

        }

        // Jika WebSocket terputus,
        // ambil pesan setiap 2 detik.

        if (!realtime) {

            refresh();

        }

    }, 2000);


    // ============================
    // SYNC WHEN TAB ACTIVE
    // ============================

    document.addEventListener(
        'visibilitychange',
        () => {

            if (!document.hidden) {

                refresh();

            }

        }
    );


    // ============================
    // INTERNET RECONNECTED
    // ============================

    window.addEventListener('online', () => {

        refresh();

    });

    window.addEventListener('offline', () => {

        setConnection(false);

    });


    // ============================
    // ESCAPE CLOSE
    // ============================

    document.addEventListener('keydown', (event) => {

        if (
            event.key === 'Escape' &&
            !panel.hidden
        ) {

            setOpen(false);

        }

    });


    // ============================
    // CLEANUP
    // ============================

    window.addEventListener('pagehide', (event) => {

        if (event.persisted) return;

        clearInterval(pollingInterval);

        if (pusher) {

            pusher.disconnect();

        }

    });


    // ============================
    // INITIALIZATION
    // ============================

    setConnection(false);

    updateForm();

    initializeRealtime();

});