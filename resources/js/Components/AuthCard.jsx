import Logo from './Logo';

/** Two-column wrapper used by register, login, password reset and profile pages. */
export default function AuthCard({ title, description, heading = 'Great ideas take time to glow.', children }) {
    return (
        <div className="flex min-h-[calc(100vh-12rem)] items-center justify-center">
            <div className="grid w-full max-w-5xl overflow-hidden rounded-3xl border border-border bg-card md:grid-cols-2">
                {/* Left: the motivating panel (hidden on small screens) */}
                <div className="relative hidden flex-col justify-between overflow-hidden border-r border-border p-10 md:flex">
                    <div className="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-lamp/20 blur-3xl"></div>

                    <div className="relative">
                        <Logo size="lg" />

                        <h2 className="mt-8 font-display text-4xl font-semibold leading-tight">{heading}</h2>
                    </div>

                    <ul className="relative mt-10 space-y-4 text-sm">
                        <li className="flex items-center gap-3 text-muted-foreground">
                            <span className="h-2.5 w-2.5 rounded-full bg-border"></span>
                            Capture the spark before it fades.
                        </li>
                        <li className="flex items-center gap-3 text-glow dark:text-glow/80">
                            <span className="h-2.5 w-2.5 rounded-full bg-primary/50"></span>
                            Break it into small, doable steps.
                        </li>
                        <li className="flex items-center gap-3 text-glow">
                            <span className="h-2.5 w-2.5 rounded-full bg-primary glow"></span>
                            Finish it and watch it glow.
                        </li>
                    </ul>
                </div>

                {/* Right: the form itself */}
                <div className="p-8 sm:p-10">
                    <h1 className="font-display text-3xl font-semibold">{title}</h1>

                    <p className="mt-2 mb-8 text-muted-foreground">{description}</p>

                    {children}
                </div>
            </div>
        </div>
    );
}
