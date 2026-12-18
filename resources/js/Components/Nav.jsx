import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import Logo from './Logo';
import ThemeToggle from './ThemeToggle';

/** The bell: due-date reminders. Opening one marks it read, then goes to the idea. */
function Bell({ reminders }) {
    const [open, setOpen] = useState(false);
    const box = useRef(null);

    useEffect(() => {
        const close = (event) => {
            if (event.type === 'keydown' ? event.key === 'Escape' : ! box.current?.contains(event.target)) {
                setOpen(false);
            }
        };

        window.addEventListener('click', close);
        window.addEventListener('keydown', close);

        return () => {
            window.removeEventListener('click', close);
            window.removeEventListener('keydown', close);
        };
    }, []);

    const unread = reminders.unread_count;

    return (
        <div className="relative" ref={box}>
            <button
                type="button"
                onClick={() => setOpen(! open)}
                className="relative flex h-9 w-9 items-center justify-center rounded-xl text-muted-foreground transition hover:bg-card-hover hover:text-foreground"
                aria-label={`Reminders${unread ? `, ${unread} unread` : ''}`}
                aria-expanded={open}
                data-test="notification-bell"
            >
                <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2 -3v-3a7 7 0 0 1 4 -6" />
                    <path d="M9 17v1a3 3 0 0 0 6 0v-1" />
                </svg>

                {unread > 0 && (
                    <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-primary-foreground"
                        data-test="notification-count">
                        {unread > 9 ? '9+' : unread}
                    </span>
                )}
            </button>

            {open && (
                <div className="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-border bg-card shadow-xl">
                    <div className="flex items-center justify-between border-b border-border px-4 py-3">
                        <span className="text-sm font-semibold">Reminders</span>

                        {unread > 0 && (
                            <button
                                type="button"
                                onClick={() => router.post('/notifications/read-all', {}, { preserveScroll: true })}
                                className="text-xs font-medium text-primary hover:underline"
                            >
                                Mark all as read
                            </button>
                        )}
                    </div>

                    <div className="max-h-96 overflow-y-auto">
                        {reminders.latest.length === 0 && (
                            <p className="px-4 py-6 text-center text-sm text-muted-foreground">
                                No reminders yet. You'll see due dates here.
                            </p>
                        )}

                        {reminders.latest.map((reminder) => (
                            <div key={reminder.id}
                                className={`border-b border-border px-4 py-3 last:border-0 ${reminder.read ? 'opacity-60' : ''}`}>
                                <Link href={reminder.open_url} method="post" as="button"
                                    className="flex w-full items-center gap-2 text-left text-sm font-medium hover:text-primary"
                                    data-test="notification-heading">
                                    {! reminder.read && <span className="h-2 w-2 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>}
                                    {reminder.summary}
                                </Link>

                                <ul className="mt-2 space-y-1">
                                    {reminder.items.map((item) => (
                                        <li key={item.open_url}>
                                            <Link href={item.open_url} method="post" as="button"
                                                className="block w-full rounded-lg px-2 py-1 text-left text-xs transition hover:bg-card-hover">
                                                <span className={item.overdue ? 'text-danger' : 'text-glow'}>{item.label}</span>
                                                <span className="text-foreground"> · {item.title}</span>
                                                <span className="block text-muted-foreground">{item.next}</span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>

                                <p className="mt-1 text-[11px] text-muted-foreground">{reminder.created_at_human}</p>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}

export default function Nav() {
    // Error pages for unknown URLs skip the middleware, so these props can be missing.
    const { auth = null, reminders = null } = usePage().props;

    return (
        <nav className="app-header sticky top-0 z-40 border-b border-border/70 bg-background text-foreground backdrop-blur dark:bg-background/80">
            <div className="mx-auto flex h-18 max-w-6xl items-center justify-between px-6">
                <Link href="/ideas" className="flex items-center gap-3">
                    <Logo />
                    <span className="sr-only font-display text-2xl font-semibold tracking-tight sm:not-sr-only">
                        <span className="text-primary glow-text">i</span>Dea
                    </span>
                </Link>

                <div className="flex items-center gap-2 sm:gap-3">
                    <ThemeToggle />

                    {! auth && (
                        <>
                            <Link href="/login" className="btn btn-ghost btn-sm">Login</Link>
                            <Link href="/register" className="btn btn-sm">Get started</Link>
                        </>
                    )}

                    {auth && reminders && (
                        <>
                            <Link href="/ideas" className="btn btn-ghost btn-sm hidden sm:inline-flex">My ideas</Link>

                            <Bell reminders={reminders} />

                            <Link href="/profile/edit" className="flex items-center gap-2 rounded-xl px-2 py-1 text-sm font-medium transition hover:bg-card-hover">
                                <span className="flex h-8 w-8 items-center justify-center rounded-full bg-primary/15 text-sm font-semibold text-primary">
                                    {auth.user.name.charAt(0).toUpperCase()}
                                </span>
                                <span className="hidden sm:inline">{auth.user.name}</span>
                            </Link>

                            <button type="button" onClick={() => router.post('/logout')} className="btn btn-outlined btn-sm">
                                Logout
                            </button>
                        </>
                    )}
                </div>
            </div>
        </nav>
    );
}
