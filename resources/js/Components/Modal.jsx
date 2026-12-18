import { useEffect, useId } from 'react';
import Logo from './Logo';

/**
 * A dialog that closes with Escape, the × button, or a click on the dark backdrop.
 * Its content is only mounted while open, so every opening starts with a fresh form.
 */
export default function Modal({ open, onClose, title, children, size = 'max-w-2xl' }) {
    const titleId = useId();

    useEffect(() => {
        if (! open) {
            return;
        }

        const onKeyDown = (event) => event.key === 'Escape' && onClose();

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [open, onClose]);

    if (! open) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-50 m-0! flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby={titleId}
            onMouseDown={(event) => event.target === event.currentTarget && onClose()}
        >
            <div className={`relative block max-h-[85vh] w-full ${size} overflow-y-auto rounded-2xl border border-border bg-card p-6 md:p-8`}>
                <button
                    type="button"
                    onClick={onClose}
                    className="absolute right-5 top-5 flex h-8 w-8 items-center justify-center rounded-lg text-xl text-muted-foreground transition hover:bg-card-hover hover:text-foreground"
                    aria-label="Close modal"
                >
                    &times;
                </button>

                <div className="flex items-center gap-3">
                    <Logo size="sm" />
                    <h2 id={titleId} className="font-display text-2xl font-semibold">{title}</h2>
                </div>

                <div className="mt-6">{children}</div>
            </div>
        </div>
    );
}
