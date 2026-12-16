document.addEventListener('DOMContentLoaded', () => {

    const root = document.getElementById(
        'unifiedSupportChat'
    );

    if (!root) return;

    const panel = document.getElementById(
        'unifiedChatPanel'
    );

    const toggle = document.getElementById('ucToggle');
    const close = document.getElementById('ucClose');

    const guestPane = document.getElementById('ucGuest');
    const accessPane = document.getElementById('ucAccess');

    const oldToggle = document.getElementById('scToggle');

    const oldPanel = document.getElementById(
        'supportChatPanel'
    );

    const tabs = root.querySelectorAll('.uc-tab');

    let activeTab = 'guest';


    // CONTROL EXISTING SUPPORT CHAT

    function setAccessChat(open) {

        if (!oldPanel || !oldToggle) return;

        if (open && oldPanel.hidden) {
            oldToggle.click();
        }

        if (!open && !oldPanel.hidden) {
            oldToggle.click();
        }

    }


    // SWITCH CHAT TAB

    function switchTab(tab) {

        activeTab = tab;

        guestPane.hidden = tab !== 'guest';

        accessPane.hidden = tab !== 'access';

        tabs.forEach(button => {

            const active =
                button.dataset.chatTab === tab;

            button.classList.toggle('active', active);

            button.setAttribute(
                'aria-selected',
                String(active)
            );

        });

        setAccessChat(
            tab === 'access' && !panel.hidden
        );

    }


    // OPEN / CLOSE POPUP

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

            switchTab(activeTab);

        } else {

            setAccessChat(false);

        }

    }


    // TAB EVENTS

    tabs.forEach(button => {

        button.addEventListener('click', () => {

            switchTab(button.dataset.chatTab);

        });

    });


    // TOGGLE EVENTS

    toggle.addEventListener('click', () => {

        setOpen(panel.hidden);

    });

    close.addEventListener('click', () => {

        setOpen(false);

    });


    // CLOSE WITH ESCAPE

    document.addEventListener('keydown', event => {

        if (event.key === 'Escape' && !panel.hidden) {

            setOpen(false);

        }

    });

    switchTab('guest');

});