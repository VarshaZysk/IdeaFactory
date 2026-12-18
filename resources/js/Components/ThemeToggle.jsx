import { useEffect, useState } from 'react';

/**
 * Light / dark switch. The colours live in app.css; the saved choice is read
 * by the script in app.blade.php before the page is drawn (no flash).
 * The knob moves with CSS (dark:), so it is right even before React starts.
 */
export default function ThemeToggle() {
    const [theme, setTheme] = useState(() => document.documentElement.dataset.theme);

    const show = (next) => {
        setTheme(next);
        document.documentElement.dataset.theme = next;
    };

    const toggle = () => {
        const next = theme === 'dark' ? 'light' : 'dark';

        show(next);

        try {
            localStorage.setItem('theme', next);
        } catch (e) {
            // still works for this page
        }
    };

    // Keep up with changes made in another tab, or before pressing Back.
    useEffect(() => {
        const onStorage = (event) => event.key === 'theme' && show(window.savedTheme());
        const onPageShow = (event) => event.persisted && show(window.savedTheme());

        window.addEventListener('storage', onStorage);
        window.addEventListener('pageshow', onPageShow);

        return () => {
            window.removeEventListener('storage', onStorage);
            window.removeEventListener('pageshow', onPageShow);
        };
    }, []);

    return (
        <button
            type="button"
            role="switch"
            aria-label="Dark mode"
            title="Switch between light and dark mode"
            aria-checked={theme === 'dark'}
            onClick={toggle}
            className="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full border border-muted-foreground/70 bg-input transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-glow"
            data-test="theme-toggle"
        >
            <span className="flex h-5 w-5 translate-x-0.5 items-center justify-center rounded-full bg-primary text-primary-foreground transition-transform dark:translate-x-5.5">
                <svg className="h-3.5 w-3.5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
                </svg>

                <svg className="hidden h-3.5 w-3.5 dark:block" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" />
                </svg>
            </span>
        </button>
    );
}
