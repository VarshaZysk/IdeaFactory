import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DueDate from '../../Components/DueDate';
import IdeaFormModal from '../../Components/IdeaFormModal';
import IdeaStatus from '../../Components/IdeaStatus';
import Logo from '../../Components/Logo';
import VoiceModal from '../../Components/VoiceModal';

const filters = [
    { value: null, label: 'All', key: 'all' },
    { value: 'pending', label: 'Pending', key: 'pending' },
    { value: 'in_progress', label: 'In Progress', key: 'in_progress' },
    { value: 'completed', label: 'Completed', key: 'completed' },
];

// TODO(human): make this message your own. Rewrite the thresholds and wording below
// (for example, a special line when there is exactly one idea, or mention how many are left to light).
function heroMessage(total, percent) {
    if (total === 0) return 'No bulbs yet. Capture your first spark below.';
    if (percent === 0) return 'Every bulb is waiting. Flick the switch on one today.';
    if (percent < 50) return 'The filament is warming up. Keep going.';
    if (percent < 100) return 'Almost fully lit. Finish strong.';

    return 'Every bulb is glowing. Time for a new spark?';
}

const indexUrl = (status) => (status ? `/ideas?status=${status}` : '/ideas');

/** Next-step line on a card (counts come from withProgress(), no step rows loaded). */
function CardProgress({ idea }) {
    if (idea.steps_count === 0) {
        return (
            <p className="mt-4 text-sm text-muted-foreground" data-test="idea-next-step">
                No steps yet. Add one to start making progress.
            </p>
        );
    }

    return (
        <div className="mt-4" data-test="idea-progress">
            <div className="mb-1.5 flex justify-between text-xs text-muted-foreground">
                <span>{idea.completed_steps_count}/{idea.steps_count} steps</span>
                <span className={`font-semibold ${idea.progress === 100 ? 'text-glow' : 'text-foreground'}`}>{idea.progress}%</span>
            </div>

            <div className="h-1.5 overflow-hidden rounded-full bg-track"
                role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow={idea.progress}
                aria-label={`${idea.title} progress`}>
                <div className={`h-full rounded-full bg-primary ${idea.progress === 100 ? 'glow' : ''}`}
                    style={{ width: `${idea.progress}%` }}></div>
            </div>

            {idea.next_step ? (
                <p className="mt-3 flex items-start gap-2 text-sm" data-test="idea-next-step">
                    <span className="shrink-0 rounded-full bg-primary/15 px-2 py-0.5 text-xs font-semibold text-glow">Up next</span>
                    <span className="line-clamp-1 text-foreground">{idea.next_step}</span>
                </p>
            ) : idea.status.value === 'completed' ? (
                <p className="mt-3 text-sm font-medium text-glow" data-test="idea-next-step">
                    All steps done. This idea is fully lit.
                </p>
            ) : (
                <p className="mt-3 flex items-start gap-2 text-sm" data-test="idea-next-step">
                    <span className="shrink-0 rounded-full border border-primary/60 px-2 py-0.5 text-xs font-semibold text-glow">Ready</span>
                    <span className="text-foreground">All steps done. Ready to mark as completed.</span>
                </p>
            )}
        </div>
    );
}

function IdeaCard({ idea, score }) {
    return (
        <Link href={`/ideas/${idea.id}`}
            className="group flex flex-col rounded-2xl border border-border bg-card p-5 transition duration-200 hover:-translate-y-1 hover:border-primary/50 hover:bg-card-hover">
            {idea.featured_image_url && (
                <div className="-mx-5 -mt-5 mb-5 overflow-hidden rounded-t-2xl">
                    <img src={idea.featured_image_url} alt={idea.title}
                        className="aspect-[8/5] w-full object-cover transition duration-300 group-hover:scale-105" />
                </div>
            )}

            <div className="mb-3 flex items-center justify-between gap-2">
                <IdeaStatus status={idea.status} />

                {score !== undefined && (
                    <span className="rounded-full border border-primary/50 px-2 py-0.5 text-xs font-semibold text-glow" data-test="match-score">
                        {/* Found by meaning: show the %. Found only because it contains the word: say so. */}
                        {score >= 50 ? `${score}% match` : 'word match'}
                    </span>
                )}
            </div>

            <h3 className="text-lg font-semibold transition group-hover:text-primary">{idea.title}</h3>

            <p className="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-muted-foreground">
                {idea.excerpt ?? 'No description added yet.'}
            </p>

            <CardProgress idea={idea} />

            <div className="mt-5 flex items-center justify-between border-t border-border pt-4">
                <span className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    {idea.created_at}
                    <DueDate due={idea.due} />
                </span>

                <span className="text-sm font-medium text-primary transition group-hover:translate-x-1">
                    View idea →
                </span>
            </div>
        </Link>
    );
}

export default function Index({ ideas, statusCounts, status, search, scores, searchFallback, pagination }) {
    const { auth } = usePage().props;
    const [modal, setModal] = useState(null); // 'create' | 'voice' | null
    const [query, setQuery] = useState(search);

    const closeModal = () => setModal(null);

    const total = statusCounts.all;
    const done = statusCounts.completed ?? 0;
    const percent = total > 0 ? Math.round((done / total) * 100) : 0;

    const searchIdeas = (event) => {
        event.preventDefault();

        router.get('/ideas', { ...(status ? { status } : {}), ...(query.trim() ? { q: query } : {}) });
    };

    // Emptying the box (backspace, or the little ×) goes straight back to all ideas.
    const changeQuery = (event) => {
        setQuery(event.target.value);

        if (search !== '' && event.target.value.trim() === '') {
            router.get(indexUrl(status));
        }
    };

    return (
        <>
            <Head title="My Ideas · iDea" />

            <div className="space-y-10">
                {/* Hero: motivation + overall progress */}
                <section className="relative overflow-hidden rounded-3xl border border-border bg-card p-8 md:p-10">
                    <div className="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full bg-lamp/20 blur-3xl"></div>

                    <div className="relative flex flex-col gap-8 md:flex-row md:items-center md:justify-between">
                        <div className="max-w-xl">
                            <p className="text-sm font-medium uppercase tracking-widest text-primary">Hello, {auth.user.name}</p>

                            <h1 className="mt-3 font-display text-4xl font-semibold leading-tight md:text-5xl">
                                Great ideas take time to <span className="text-primary glow-text">glow</span>.
                            </h1>

                            <p className="mt-4 text-muted-foreground">{heroMessage(total, percent)}</p>
                        </div>

                        {/* Progress card */}
                        <div className="w-full rounded-2xl border border-border bg-background/60 p-6 md:w-72">
                            <div className="flex items-end justify-between">
                                <span className="text-sm text-muted-foreground">Ideas lit</span>
                                <span className="font-display text-3xl font-semibold text-glow">{percent}%</span>
                            </div>

                            <div className="mt-3 h-2.5 overflow-hidden rounded-full bg-track">
                                <div className="h-full rounded-full bg-primary glow transition-all" style={{ width: `${percent}%` }}></div>
                            </div>

                            <p className="mt-3 text-sm text-muted-foreground">
                                <span className="font-semibold text-foreground">{done}</span> of {total} ideas completed
                            </p>
                        </div>
                    </div>
                </section>

                <section>
                    {/* Heading */}
                    <div className="mb-5 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 className="font-display text-3xl font-semibold">Your ideas</h2>
                            <p className="mt-1 text-sm text-muted-foreground">Everything you're dreaming up and building.</p>
                        </div>

                        {/* Status filters */}
                        <div className="flex flex-wrap gap-2">
                            {filters.map((filter) => {
                                const active = (status ?? null) === filter.value;

                                return (
                                    <Link key={filter.key} href={indexUrl(filter.value)}
                                        className={`rounded-full border px-4 py-1.5 text-sm transition ${active
                                            ? 'border-primary bg-primary font-semibold text-primary-foreground'
                                            : 'border-border text-muted-foreground hover:border-primary/50 hover:text-foreground'}`}>
                                        {filter.label}{' '}
                                        <span className={active ? 'opacity-70' : 'text-muted-foreground dark:text-muted-foreground/70'}>
                                            {statusCounts[filter.key] ?? 0}
                                        </span>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>

                    {/* Search by meaning */}
                    <form onSubmit={searchIdeas} className="mb-6" role="search" data-test="idea-search">
                        <label htmlFor="q" className="sr-only">Search your ideas by meaning</label>

                        <div className="flex gap-2">
                            <input type="search" id="q" name="q" value={query} onChange={changeQuery}
                                placeholder={'Search by meaning, e.g. "something about cooking"'}
                                className="input" data-test="search-input"
                                data-searching={search !== '' ? 'true' : 'false'} />

                            <button type="submit" className="btn shrink-0">Search</button>
                        </div>

                        <p className="mt-2 text-xs text-muted-foreground">
                            Finds ideas with the same meaning, even when they use different words.
                        </p>
                    </form>

                    {search !== '' && (
                        <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-card px-4 py-3 text-sm"
                            data-test="search-summary">
                            <span>
                                {searchFallback
                                    ? 'Meaning search is unavailable right now, so these are plain word matches for '
                                    : `${ideas.length} ${ideas.length === 1 ? 'idea' : 'ideas'} matching the meaning of `}
                                <span className="font-semibold text-glow">"{search}"</span>
                            </span>

                            <Link href={indexUrl(status)} className="text-muted-foreground transition hover:text-foreground">
                                Clear search
                            </Link>
                        </div>
                    )}

                    {/* Create idea: type it, or speak it */}
                    <div className="mb-6 grid gap-4 md:grid-cols-3">
                        <button type="button" data-test="create-idea-button" onClick={() => setModal('create')}
                            className="group flex w-full items-center gap-5 rounded-2xl border border-dashed border-border bg-card/50 p-6 text-left transition hover:border-primary/60 hover:bg-card md:col-span-2">
                            <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-border text-2xl text-muted-foreground transition group-hover:border-primary group-hover:text-primary">
                                +
                            </span>
                            <span>
                                <span className="block text-lg font-semibold">New idea</span>
                                <span className="block text-sm text-muted-foreground">What's the spark? Catch it before it fades.</span>
                            </span>
                        </button>

                        <button type="button" data-test="speak-idea-button" onClick={() => setModal('voice')}
                            className="group flex w-full items-center gap-5 rounded-2xl border border-dashed border-primary/40 bg-primary/5 p-6 text-left transition hover:border-primary hover:bg-primary/10">
                            <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-primary/50 text-primary transition group-hover:bg-primary group-hover:text-primary-foreground">
                                <svg className="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                                    <rect x="9" y="2" width="6" height="12" rx="3" />
                                    <path d="M5 10a7 7 0 0 0 14 0M12 17v4M8 21h8" />
                                </svg>
                            </span>
                            <span>
                                <span className="block text-lg font-semibold">Speak an idea</span>
                                <span className="block text-sm text-muted-foreground">Talk. AI turns it into a plan.</span>
                            </span>
                        </button>
                    </div>

                    {/* Idea cards */}
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {ideas.map((idea) => <IdeaCard key={idea.id} idea={idea} score={scores[idea.id]} />)}

                        {ideas.length === 0 && search !== '' && (
                            <div className="col-span-full rounded-2xl border border-dashed border-border px-6 py-16 text-center">
                                <h3 className="font-display text-2xl font-semibold">Nothing close to that</h3>

                                <p className="mt-2 text-sm text-muted-foreground">
                                    No idea matches the meaning of "{search}". Try describing it differently.
                                </p>
                            </div>
                        )}

                        {ideas.length === 0 && search === '' && (
                            <div className="col-span-full rounded-2xl border border-dashed border-border px-6 py-16 text-center">
                                <Logo size="lg" className="mx-auto opacity-60" />

                                <h3 className="mt-6 font-display text-2xl font-semibold">The room is dark</h3>

                                <p className="mt-2 text-sm text-muted-foreground">Add your first idea and switch on the light.</p>
                            </div>
                        )}
                    </div>

                    {/* Page links: only for the plain list, and only when there is more than one page */}
                    {pagination && pagination.last_page > 1 && (
                        <nav aria-label="Pages" className="mt-8 flex items-center justify-between text-sm">
                            {pagination.prev_url ? (
                                <Link href={pagination.prev_url} data-test="previous-page"
                                      className="text-muted-foreground transition hover:text-foreground">
                                    ← Previous
                                </Link>
                            ) : <span />}

                            <span className="text-muted-foreground">
                                Page {pagination.current_page} of {pagination.last_page}
                            </span>

                            {pagination.next_url ? (
                                <Link href={pagination.next_url} data-test="next-page"
                                      className="text-muted-foreground transition hover:text-foreground">
                                    Next →
                                </Link>
                            ) : <span />}
                        </nav>
                    )}
                </section>

                <IdeaFormModal open={modal === 'create'} onClose={closeModal} />

                <VoiceModal open={modal === 'voice'} onClose={closeModal} />
            </div>
        </>
    );
}
