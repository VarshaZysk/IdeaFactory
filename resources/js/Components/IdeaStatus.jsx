import { useState } from 'react';

const classes = {
    pending: 'bg-border/60 text-muted-foreground',
    in_progress: 'bg-primary/15 text-glow',
    completed: 'bg-primary text-primary-foreground glow',
};

const bulbPath = (
    <>
        <path d="M9 18h6" />
        <path d="M10 21h4" />
        <path d="M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.2v.5h5v-.5c0-.9.4-1.7 1.1-2.2A6 6 0 0 0 12 3Z" />
    </>
);

/**
 * The bulb tells the status at a glance:
 * Pending = off, In Progress = flickering, Completed = fully lit.
 */
export default function IdeaStatus({ status }) {
    // A random negative delay makes every card flicker at a different moment.
    const [flickerDelay] = useState(() => -Math.floor(Math.random() * 2200));

    return (
        <span className={`inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold ${classes[status.value]}`}>
            {status.value === 'completed' && (
                <span className="bulb-orb" data-test="status-bulb-lit">
                    <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" strokeWidth="2"
                        strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                        {bulbPath}
                    </svg>
                </span>
            )}

            {status.value === 'in_progress' && (
                <svg viewBox="0 0 24 24" className="bulb-flicker h-4.5 w-4.5" fill="currentColor"
                    stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"
                    style={{ animationDelay: `${flickerDelay}ms` }}
                    data-test="status-bulb-flicker">
                    {bulbPath}
                </svg>
            )}

            {status.value === 'pending' && (
                <svg viewBox="0 0 24 24" className="h-4.5 w-4.5 opacity-60" fill="none"
                    stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"
                    data-test="status-bulb-off">
                    {bulbPath}
                </svg>
            )}

            {status.label}
        </span>
    );
}
