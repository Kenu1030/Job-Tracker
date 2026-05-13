(function () {
    const storageKey = 'job-tracker-theme';
    let theme = 'light';

    try {
        const storedTheme = localStorage.getItem(storageKey);
        if (storedTheme === 'dark' || storedTheme === 'light') {
            theme = storedTheme;
        } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            theme = 'dark';
        }
    } catch (error) {
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            theme = 'dark';
        }
    }

    document.documentElement.setAttribute('data-theme', theme);
    if (document.body) {
        document.body.setAttribute('data-theme', theme);
    }
})();
