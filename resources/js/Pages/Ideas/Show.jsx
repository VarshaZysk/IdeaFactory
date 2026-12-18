import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DueDate from '../../Components/DueDate';
import ConfirmModal from '../../Components/ConfirmModal';
import IdeaFormModal from '../../Components/IdeaFormModal';
import IdeaStatus from '../../Components/IdeaStatus';

function stepsMessage(total, done, isCompleted) {
    const left = total - done;

    if (done === 0) return 'Flick the switch: start with step one.';
    if (left === 0) return isCompleted ? 'Fully lit. Every step is done.' : 'Every step is done.';
    if (left === 1) return 'One step left. Finish strong.';

    return `${left} steps left until this idea glows.`;
}

/** Ticking a box saves in the background: the page updates at once, and rolls back if saving fails. */
function ActionableSteps({ idea }) {
    const [error, setError] = useState('');

    const steps = idea.steps;
    const isCompleted = idea.status.value === 'completed';
    const done = steps.filter((step) => step.completed).length;
    const percent = Math.round((done / steps.length) * 100);

    // Same rule as Idea::nextStep(): the first step that is not done.
    const nextId = steps.find((step) => ! step.completed)?.id ?? null;
    const ready = done === steps.length && ! isCompleted;

    const toggle = (step) => {
        setError('');

        router
            .optimistic((props) => ({
                idea: {
                    ...props.idea,
                    steps: props.idea.steps.map((other) => (other.id === step.id ? { ...other, completed: ! step.completed } : other)),
                },
            }))
            .patch(`/steps/${step.id}`, { completed: ! step.completed }, {
                preserveScroll: true,
                only: ['idea'],
                onError: () => setError('Could not save that change. Check your connection and try again.'),
                onHttpException: () => setError('Could not save that change. Check your connection and try again.'),
                onNetworkError: () => setError('Could not save that change. Check your connection and try again.'),
            });
    };

    return (
        <section className="mt-10 rounded-3xl border border-border bg-card p-6 md:p-8">
            <div className="flex flex-wrap items-end justify-between gap-2">
                <h2 className="font-display text-2xl font-semibold">Actionable steps</h2>
                <span className="font-display text-2xl font-semibold text-glow">{percent}%</span>
            </div>

            <div className="mt-4 h-2.5 overflow-hidden rounded-full bg-track">
                <div className="h-full rounded-full bg-primary glow transition-all duration-300" style={{ width: `${percent}%` }}></div>
            </div>

            <p className="mt-3 text-sm text-muted-foreground">{stepsMessage(steps.length, done, isCompleted)}</p>

            {/* Shown if saving a tick fails (the tick is undone) */}
            {error && (
                <p className="mt-3 rounded-xl border border-danger/40 bg-danger/10 px-4 py-2 text-sm text-danger" data-test="step-error">{error}</p>
            )}

            {/* Nudge: all steps done, but the idea is not marked completed yet. */}
            {! isCompleted && ready && (
                <div className="mt-5 flex flex-col gap-3 rounded-2xl border border-primary/40 bg-primary/10 p-4 sm:flex-row sm:items-center sm:justify-between"
                    data-test="ready-to-complete" data-ready="yes">
                    <p className="text-sm">
                        <span className="font-semibold text-glow">All steps done.</span>{' '}
                        Mark this idea as completed?
                    </p>

                    <button type="button" className="btn btn-sm" data-test="complete-idea-button"
                        onClick={() => router.patch(`/ideas/${idea.id}/complete`)}>
                        Mark as completed
                    </button>
                </div>
            )}

            <ul className="mt-6 space-y-2">
                {steps.map((step) => (
                    <li key={step.id}>
                        <label className="flex cursor-pointer items-center gap-3 rounded-xl border border-transparent px-3 py-2.5 transition hover:border-border hover:bg-background/50">
                            <input type="checkbox" checked={step.completed} onChange={() => toggle(step)}
                                className="h-5 w-5 cursor-pointer rounded accent-primary"
                                aria-label={`Toggle step: ${step.description}`}
                                data-test="step-checkbox" />

                            <span className={step.completed ? 'text-muted-foreground line-through' : 'text-foreground'}>
                                {step.description}
                            </span>

                            {nextId === step.id && (
                                <span className="ml-auto shrink-0 rounded-full bg-primary/15 px-2 py-0.5 text-xs font-semibold text-glow"
                                    data-test="next-step-badge" data-next="yes">
                                    Up next
                                </span>
                            )}
                        </label>
                    </li>
                ))}
            </ul>
        </section>
    );
}

/** AI step ideas: suggestions are only saved when the user picks them. */
function AiSteps({ idea }) {
    const { flash, errors } = usePage().props;
    const suggestions = flash.step_suggestions;

    const [loading, setLoading] = useState(false);
    const [picked, setPicked] = useState(null); // null = all of them

    const chosen = picked ?? suggestions ?? [];

    const suggest = (event) => {
        event.preventDefault();

        router.post(`/ideas/${idea.id}/step-suggestions`, {}, {
            preserveScroll: true,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });
    };

    const toggle = (suggestion) => setPicked(
        chosen.includes(suggestion) ? chosen.filter((other) => other !== suggestion) : [...chosen, suggestion],
    );

    const addSelected = (event) => {
        event.preventDefault();

        router.post(`/ideas/${idea.id}/steps`, { steps: chosen }, { preserveScroll: true });
    };

    return (
        <section className="mt-8 rounded-3xl border border-dashed border-primary/40 bg-card/50 p-6 md:p-8" data-test="ai-steps">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 className="font-display text-2xl font-semibold">Need ideas for next steps?</h2>
                    <p className="mt-1 text-sm text-muted-foreground">Let AI suggest a few. Nothing is saved until you choose.</p>
                </div>

                <form onSubmit={suggest}>
                    <button type="submit" className="btn btn-outlined disabled:cursor-wait disabled:opacity-60"
                        disabled={loading} data-test="suggest-steps-button">
                        {loading ? 'Thinking…' : 'Suggest steps with AI'}
                    </button>
                </form>
            </div>

            {flash.ai_error && (
                <p className="mt-4 rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger" data-test="ai-error">
                    {flash.ai_error}
                </p>
            )}

            {suggestions && (
                <form onSubmit={addSelected} className="mt-6" data-test="step-suggestions">
                    <p className="mb-3 text-sm text-muted-foreground">Untick any you don't want, then add the rest.</p>

                    <ul className="space-y-2">
                        {suggestions.map((suggestion) => (
                            <li key={suggestion}>
                                <label className="flex cursor-pointer items-center gap-3 rounded-xl border border-border bg-background/50 px-3 py-2.5 transition hover:border-primary/50">
                                    <input type="checkbox" checked={chosen.includes(suggestion)} onChange={() => toggle(suggestion)}
                                        className="h-5 w-5 cursor-pointer rounded accent-primary" />
                                    <span>{suggestion}</span>
                                </label>
                            </li>
                        ))}
                    </ul>

                    <div className="mt-4 flex flex-wrap items-center justify-end gap-3">
                        <Link href={`/ideas/${idea.id}`} className="btn btn-ghost btn-sm">Discard</Link>

                        <button type="submit" className="btn btn-sm disabled:cursor-not-allowed disabled:opacity-50"
                            disabled={chosen.length === 0} data-test="add-suggested-steps-button">
                            Add selected steps
                        </button>
                    </div>
                </form>
            )}

            {errors.steps && <p className="mt-3 text-sm text-danger">{errors.steps}</p>}
        </section>
    );
}

export default function Show({ idea, similarIdeas }) {
    const [editing, setEditing] = useState(false);
    const [confirmingDelete, setConfirmingDelete] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const deleteIdea = () => {
        setDeleting(true);

        router.delete(`/ideas/${idea.id}`, { onFinish: () => setDeleting(false) });
    };

    return (
        <>
            <Head title={`${idea.title} · iDea`} />

            <div className="mx-auto max-w-3xl">
                {/* Top bar */}
                <div className="mb-8 flex items-center justify-between">
                    <Link href="/ideas" className="flex items-center gap-2 text-sm text-muted-foreground transition hover:text-foreground">
                        <svg className="h-4 w-4" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                            <path d="m12 19-7-7 7-7" />
                            <path d="M19 12H5" />
                        </svg>
                        Back to Ideas
                    </Link>

                    <div className="flex items-center gap-2">
                        <button type="button" data-test="edit-idea-button" onClick={() => setEditing(true)} className="btn btn-outlined btn-sm">
                            Edit
                        </button>

                        <button type="button" data-test="delete-idea-button" className="btn btn-danger btn-sm" onClick={() => setConfirmingDelete(true)}>
                            Delete
                        </button>
                    </div>
                </div>

                {/* Featured image */}
                {idea.featured_image_url && (
                    <div className="mb-8 overflow-hidden rounded-3xl border border-border">
                        <img src={idea.featured_image_url} alt={idea.title} className="max-h-80 w-full object-cover" />
                    </div>
                )}

                {/* Title + meta */}
                <div className="flex flex-wrap items-center gap-3">
                    <IdeaStatus status={idea.status} />

                    <DueDate due={idea.due} />

                    <span className="text-sm text-muted-foreground">Updated {idea.updated_at_human}</span>
                </div>

                <h1 className="mt-4 font-display text-4xl font-semibold leading-tight md:text-5xl">{idea.title}</h1>

                {/* Rendered Markdown. Safe to output unescaped because the
                    Idea model strips raw HTML and unsafe links first. */}
                {idea.formatted_description && (
                    <div className="prose prose-filament prose-lg mt-5 max-w-none"
                        dangerouslySetInnerHTML={{ __html: idea.formatted_description }} />
                )}

                {/* Actionable steps: ticking a box saves in the background (no page reload) */}
                {idea.steps.length > 0 && <ActionableSteps idea={idea} />}

                <AiSteps idea={idea} />

                {/* Similar ideas: found by meaning, using the stored embeddings */}
                {similarIdeas.length > 0 && (
                    <section className="mt-8" data-test="similar-ideas">
                        <h2 className="font-display text-2xl font-semibold">Similar ideas</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            These mean nearly the same thing. Maybe merge them, or build on one?
                        </p>

                        <div className="mt-4 space-y-2">
                            {similarIdeas.map((match) => (
                                <Link key={match.id} href={`/ideas/${match.id}`}
                                    className="flex items-center justify-between gap-3 rounded-xl border border-border bg-card px-4 py-3 transition hover:border-primary/50">
                                    <span className="flex min-w-0 items-center gap-3">
                                        <IdeaStatus status={match.status} />
                                        <span className="truncate font-medium">{match.title}</span>
                                    </span>

                                    <span className="shrink-0 text-sm font-semibold text-glow">{match.score}% match</span>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}

                {/* Relevant links */}
                {idea.links.length > 0 && (
                    <section className="mt-8">
                        <h2 className="font-display text-2xl font-semibold">Relevant links</h2>

                        <div className="mt-4 space-y-2">
                            {idea.links.map((link) => (
                                <a key={link} href={link} target="_blank" rel="noopener"
                                    className="flex items-center justify-between gap-3 rounded-xl border border-border bg-card px-4 py-3 text-sm transition hover:border-primary/50 hover:text-primary">
                                    <span className="truncate">{link}</span>
                                    <svg className="h-4 w-4 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                        <path d="M15 3h6v6" />
                                        <path d="M10 14 21 3" />
                                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                                    </svg>
                                </a>
                            ))}
                        </div>
                    </section>
                )}
            </div>

            <IdeaFormModal idea={idea} open={editing} onClose={() => setEditing(false)} />

            <ConfirmModal
                open={confirmingDelete}
                onClose={() => setConfirmingDelete(false)}
                onConfirm={deleteIdea}
                busy={deleting}
                title="Delete this idea?"
                message={`"${idea.title}" and all of its steps will be deleted. This cannot be undone.`}
                confirmLabel="Delete idea"
                busyLabel="Deleting…"
            />
        </>
    );
}
