(() => {
    let theme = null;

    try {
        theme = localStorage.getItem('theme');
    } catch {
        // Gunakan preferensi sistem jika penyimpanan browser tidak tersedia.
    }

    if (theme !== 'light' && theme !== 'dark') {
        theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    document.documentElement.dataset.theme = theme;
    document.documentElement.classList.toggle('dark', theme === 'dark');
})();
