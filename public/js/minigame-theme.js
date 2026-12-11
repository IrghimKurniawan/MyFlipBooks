(function () {
    const STORAGE_KEY = 'kukche_minigame_visual_theme';
    const THEMES = [
        { value: 'cozy_classroom', label: 'Cozy Classroom' },
        { value: 'magic_library', label: 'Magic Library' },
        { value: 'wooden_desk', label: 'Wooden Desk' },
        { value: 'high_readability', label: 'High Readability' },
    ];

    function getSavedTheme() {
        try {
            const val = window.localStorage.getItem(STORAGE_KEY);
            return THEMES.some((t) => t.value === val) ? val : 'cozy_classroom';
        } catch (e) {
            return 'cozy_classroom';
        }
    }

    function saveTheme(val) {
        try {
            window.localStorage.setItem(STORAGE_KEY, val);
        } catch (e) {}
    }

    function findWrapper() {
        return (
            document.querySelector('[data-mg-arena]') ||
            document.querySelector('.fc-stage-wrapper') ||
            document.querySelector('.mu-stage-wrapper') ||
            document.querySelector('.uj-stage-wrapper')
        );
    }

    function findArena() {
        return (
            document.querySelector('.fc-stage-arena') ||
            document.querySelector('.mu-stage-arena') ||
            document.querySelector('.uj-stage-arena') ||
            findWrapper()
        );
    }

    function applyTheme(themeValue) {
        document.querySelectorAll('.mg-theme-tag, .mg-theme-backdrop, .mg-theme-spotlight').forEach((el) => el.remove());

        const valid = THEMES.some((t) => t.value === themeValue) ? themeValue : 'cozy_classroom';
        const wrapper = findWrapper();
        const arena = findArena();

        if (wrapper) {
            wrapper.setAttribute('data-mg-theme', valid);
        }
        if (arena) {
            arena.setAttribute('data-mg-theme', valid);
        }

        document.querySelectorAll('.mg-theme-select').forEach((sel) => {
            if (sel.value !== valid) sel.value = valid;
        });
    }

    function bindInteractivePointer() {
        const arena = findArena();
        if (!arena) return;

        arena.addEventListener('mousemove', function (e) {
            const rect = arena.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const mx = ((x / rect.width) * 100).toFixed(1);
            const my = ((y / rect.height) * 100).toFixed(1);
            const px = (((x / rect.width) - 0.5) * -12).toFixed(1);
            const py = (((y / rect.height) - 0.5) * -8).toFixed(1);

            arena.style.setProperty('--mg-mx', `${mx}%`);
            arena.style.setProperty('--mg-my', `${my}%`);
            arena.style.setProperty('--mg-px', `${px}px`);
            arena.style.setProperty('--mg-py', `${py}px`);
        });

        arena.addEventListener('mouseleave', function () {
            arena.style.removeProperty('--mg-mx');
            arena.style.removeProperty('--mg-my');
            arena.style.removeProperty('--mg-px');
            arena.style.removeProperty('--mg-py');
        });
    }

    function mountSwitcher() {
        if (document.querySelector('.mg-theme-switcher')) return;
        const targetToolbar =
            document.querySelector('[data-mg-theme-toolbar]') ||
            document.querySelector('.fc-stage-topbar .d-flex.flex-wrap') ||
            document.querySelector('.fc-stage-topbar') ||
            document.querySelector('.mu-stage-topbar') ||
            document.querySelector('.uj-stage-topbar');
        if (!targetToolbar) return;

        const switcher = document.createElement('div');
        switcher.className = 'mg-theme-switcher';

        const select = document.createElement('select');
        select.className = 'mg-theme-select';
        select.setAttribute('aria-label', 'Pilih Tema Latar Game');

        THEMES.forEach((t) => {
            const opt = document.createElement('option');
            opt.value = t.value;
            opt.textContent = t.label;
            select.appendChild(opt);
        });

        const initial = getSavedTheme();
        select.value = initial;
        select.addEventListener('change', function (e) {
            saveTheme(e.target.value);
            applyTheme(e.target.value);
        });

        switcher.appendChild(select);
        targetToolbar.appendChild(switcher);
        applyTheme(initial);
    }

    document.addEventListener('DOMContentLoaded', function () {
        mountSwitcher();
        bindInteractivePointer();
        applyTheme(getSavedTheme());
    });
})();