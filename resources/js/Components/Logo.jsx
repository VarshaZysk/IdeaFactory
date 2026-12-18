const boxes = {
    lg: 'h-16 w-16 rounded-2xl',
    sm: 'h-7 w-7 rounded-lg',
    md: 'h-10 w-10 rounded-xl',
};

/** A vintage lightbulb with a zig-zag filament. */
export default function Logo({ size = 'md', className = '' }) {
    return (
        <span className={`inline-flex shrink-0 items-center justify-center bg-primary/15 text-primary glow ${boxes[size]} ${className}`}>
            <svg viewBox="0 0 24 24" className="h-2/3 w-2/3" fill="none" stroke="currentColor"
                strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                <path d="M9 18h6" />
                <path d="M10 21h4" />
                <path d="M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.2v.5h5v-.5c0-.9.4-1.7 1.1-2.2A6 6 0 0 0 12 3Z" />
                <path d="M9.8 12.2 10.9 10l1.1 2.2 1.1-2.2 1.1 2.2" strokeWidth="1.5" />
            </svg>
        </span>
    );
}
