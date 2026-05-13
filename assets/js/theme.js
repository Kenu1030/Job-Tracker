(function () {
    const storageKey = 'job-tracker-theme';
    const root = document.documentElement;
    const body = document.body;

    function getStoredTheme() {
        try {
            return localStorage.getItem(storageKey);
        } catch (error) {
            return null;
        }
    }

    function setStoredTheme(theme) {
        try {
            localStorage.setItem(storageKey, theme);
        } catch (error) {
            // Ignore storage failures and keep the current session working.
        }
    }

    function applyTheme(theme) {
        const normalizedTheme = theme === 'dark' ? 'dark' : 'light';
        root.setAttribute('data-theme', normalizedTheme);
        body.setAttribute('data-theme', normalizedTheme);
        root.setAttribute('data-bs-theme', normalizedTheme);
        body.setAttribute('data-bs-theme', normalizedTheme);
        body.classList.toggle('theme-dark', normalizedTheme === 'dark');
        body.classList.toggle('theme-light', normalizedTheme === 'light');

        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const icon = button.querySelector('[data-theme-icon]');
            const label = button.querySelector('[data-theme-label]');
            const isDark = normalizedTheme === 'dark';

            button.setAttribute('aria-pressed', String(isDark));
            button.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';

            if (icon) {
                icon.textContent = isDark ? '☀' : '☾';
                icon.classList.toggle('is-dark', isDark);
            }

            if (label) {
                label.textContent = isDark ? 'Light' : 'Dark';
            }
        });
    }

    function getInitialTheme() {
        const storedTheme = getStoredTheme();
        if (storedTheme === 'dark' || storedTheme === 'light') {
            return storedTheme;
        }

        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function toggleTheme() {
        const currentTheme = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
        setStoredTheme(nextTheme);
        applyTheme(nextTheme);
    }

    applyTheme(getInitialTheme());

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-theme-toggle]');
        if (!toggle) {
            return;
        }

        event.preventDefault();
        toggleTheme();
    });
})();
