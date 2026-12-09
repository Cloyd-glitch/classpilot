window.classPilotTheme = {
    toggle() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('classpilot-theme', isDark ? 'dark' : 'light');
        window.dispatchEvent(
            new CustomEvent('classpilot-theme-changed', { detail: { dark: isDark } }),
        );
    },
    isDark() {
        return document.documentElement.classList.contains('dark');
    },
};
