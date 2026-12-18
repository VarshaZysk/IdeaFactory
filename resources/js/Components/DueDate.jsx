const tones = {
    overdue: 'border-danger/50 bg-danger/10 text-danger',
    today: 'border-primary/60 bg-primary/15 text-glow',
    tomorrow: 'border-primary/60 bg-primary/15 text-glow',
    soon: 'border-primary/40 text-glow',
};

/** The due badge. The words are built on the server (App\Support\DueLabel). */
export default function DueDate({ due }) {
    if (! due) {
        return null;
    }

    const tone = tones[due.state] ?? 'border-border text-muted-foreground';

    return (
        <span
            className={`inline-flex shrink-0 items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-medium ${tone}`}
            data-test="due-date"
            data-due-state={due.state}
        >
            <svg className="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2" />
                <path d="M16 3v4M8 3v4M3 10h18" />
            </svg>
            {due.label}
        </span>
    );
}
