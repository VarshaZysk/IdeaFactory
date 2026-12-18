import { useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';
import FormError from './FormError';
import Modal from './Modal';

const statuses = [
    { value: 'pending', label: 'Pending' },
    { value: 'in_progress', label: 'In Progress' },
    { value: 'completed', label: 'Completed' },
];

const removeButton = 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xl text-muted-foreground transition hover:bg-danger/10 hover:text-danger';

/**
 * The create / edit form. Pass an `idea` to edit it, or nothing to create one.
 * Edit saves with PATCH, but a file upload must travel as POST (PHP does not read
 * a multipart PATCH), so with an image we POST and spoof the method.
 */
function IdeaForm({ idea, onClose }) {
    const isEditing = idea !== undefined;
    const nextKey = useRef(0);
    const newKey = () => `new-${nextKey.current++}`;

    const form = useForm({
        title: idea?.title ?? '',
        status: idea?.status.value ?? 'pending',
        description: idea?.description ?? '',
        due_on: idea?.due_on ?? '',
        image: null,
        // `key` only identifies a row while editing; the server ignores it.
        steps: (idea?.steps ?? []).map((step) => ({ ...step, key: `step-${step.id}` })),
        links: (idea?.links ?? []).map((url) => ({ url, key: newKey() })),
    });

    const [newStep, setNewStep] = useState('');
    const [newLink, setNewLink] = useState('');

    const addStep = () => {
        if (newStep.trim()) {
            form.setData('steps', [...form.data.steps, { description: newStep.trim(), completed: false, key: newKey() }]);
            setNewStep('');
        }
    };

    const addLink = () => {
        if (newLink.trim()) {
            form.setData('links', [...form.data.links, { url: newLink.trim(), key: newKey() }]);
            setNewLink('');
        }
    };

    const updateStep = (key, changes) => form.setData('steps', form.data.steps.map((step) => (step.key === key ? { ...step, ...changes } : step)));
    const updateLink = (key, url) => form.setData('links', form.data.links.map((link) => (link.key === key ? { ...link, url } : link)));

    // `form.processing` only turns true after React redraws, so a very fast second click
    // could still get through. This flag changes at once and blocks it.
    const submitting = useRef(false);

    const submit = (event) => {
        event.preventDefault();

        if (submitting.current) {
            return;
        }

        submitting.current = true;

        const hasImage = form.data.image !== null;

        // Send plain values: steps as {id?, description, completed}, links as strings.
        // Saved steps keep their id so the server updates them instead of recreating them.
        form.transform((data) => ({
            ...data,
            steps: data.steps.map(({ id, description, completed }) => ({
                ...(id ? { id } : {}),
                description,
                completed,
            })),
            links: data.links.map((link) => link.url),
            ...(isEditing && hasImage ? { _method: 'patch' } : {}),
        }));

        const options = {
            preserveScroll: true,
            onSuccess: onClose,
            // Done, or failed (for example a validation error): the user may submit again.
            onFinish: () => { submitting.current = false; },
        };

        if (! isEditing) {
            form.post('/ideas', options);
        } else if (hasImage) {
            form.post(`/ideas/${idea.id}`, { ...options, forceFormData: true });
        } else {
            form.patch(`/ideas/${idea.id}`, options);
        }
    };

    const prefix = isEditing ? 'edit-' : '';

    return (
        <form onSubmit={submit} className="space-y-6">
            {/* Idea title */}
            <div className="space-y-2">
                <label htmlFor="title" className="label">Idea title</label>
                <input type="text" id="title" name="title" className="input" required
                    placeholder="Give your idea a title"
                    value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} />
                <FormError message={form.errors.title} />
            </div>

            {/* Status selection */}
            <div className="space-y-3">
                <span className="label">Status</span>

                <div className="flex flex-wrap gap-3">
                    {statuses.map((status) => (
                        <button type="button" key={status.value}
                            data-test={`button-status-${status.value}`}
                            onClick={() => form.setData('status', status.value)}
                            className={`rounded-full border px-4 py-2 text-sm font-medium transition ${form.data.status === status.value
                                ? 'bg-primary text-primary-foreground border-primary glow'
                                : 'bg-input text-muted-foreground border-border hover:text-foreground hover:border-primary/50'}`}>
                            {status.label}
                        </button>
                    ))}
                </div>

                {/* Not sent (the form data is), but it shows which status is chosen. */}
                <input type="hidden" name="status" value={form.data.status} readOnly />

                <FormError message={form.errors.status} />
            </div>

            {/* Description */}
            <div className="space-y-2">
                <label htmlFor="description" className="label">Description</label>
                <textarea id="description" name="description" rows="4" className="input"
                    placeholder="Describe your idea..."
                    value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                <FormError message={form.errors.description} />
            </div>

            {/* Due date for the whole idea (optional) */}
            <div className="space-y-2">
                <label htmlFor={`${prefix}due_on`} className="label">
                    Due date <span className="font-normal text-muted-foreground">(optional)</span>
                </label>
                <input type="date" id={`${prefix}due_on`} name="due_on" className="input" data-test="idea-due-on"
                    value={form.data.due_on} onChange={(e) => form.setData('due_on', e.target.value)} />
                <p className="text-xs text-muted-foreground">We'll remind you the day before, and once if it slips past.</p>
                <FormError message={form.errors.due_on} />
            </div>

            {/* Featured Image */}
            <div className="space-y-2">
                <label htmlFor={`${prefix}image`} className="label">Featured Image</label>
                <input type="file" id={`${prefix}image`} name="image" accept="image/*" className="input"
                    onChange={(e) => form.setData('image', e.target.files[0] ?? null)} />
                <FormError message={form.errors.image} />
            </div>

            {/* Actionable Steps */}
            <div className="space-y-3">
                <span className="label">Actionable Steps</span>

                {form.data.steps.map((step, index) => (
                    <div className="flex items-center gap-2" key={step.key}>
                        <input type="checkbox" checked={step.completed}
                            onChange={(e) => updateStep(step.key, { completed: e.target.checked })}
                            className="h-5 w-5 shrink-0 cursor-pointer accent-primary"
                            aria-label={`Mark step ${index + 1} as completed`} />

                        <input type="text" className="input" name={`steps[${index}][description]`} value={step.description}
                            onChange={(e) => updateStep(step.key, { description: e.target.value })} />

                        <button type="button" className={removeButton} aria-label="Remove step"
                            onClick={() => form.setData('steps', form.data.steps.filter((other) => other.key !== step.key))}>
                            &times;
                        </button>
                    </div>
                ))}

                <div className="flex gap-2">
                    <input type="text" data-test="new-step" placeholder="What needs to be done?" className="input"
                        value={newStep} onChange={(e) => setNewStep(e.target.value)} />

                    <button type="button" data-test="submit-new-step-button" onClick={addStep}
                        className="btn btn-outlined h-11 shrink-0 text-lg">
                        +
                    </button>
                </div>
            </div>

            {/* Relevant Links */}
            <div className="space-y-3">
                <span className="label">Relevant Links</span>

                <div className="space-y-3">
                    {form.data.links.map((link, index) => (
                        <div className="flex items-center gap-2" key={link.key}>
                            <input type="url" className="input" name={`links[${index}]`} value={link.url}
                                onChange={(e) => updateLink(link.key, e.target.value)} />

                            <button type="button" className={removeButton} aria-label="Remove link"
                                onClick={() => form.setData('links', form.data.links.filter((other) => other.key !== link.key))}>
                                &times;
                            </button>
                        </div>
                    ))}
                </div>

                <div className="flex gap-2">
                    <input type="url" data-test="new-link" placeholder="Enter a URL (e.g. https://laravel.com)" className="input"
                        value={newLink} onChange={(e) => setNewLink(e.target.value)} />

                    <button type="button" data-test="submit-new-link-button" onClick={addLink}
                        className="btn btn-outlined h-11 shrink-0 text-lg">
                        +
                    </button>
                </div>
            </div>

            {/* Form buttons */}
            <div className="flex items-center justify-end gap-3 border-t border-border pt-5">
                <button type="button" onClick={onClose} className="btn btn-ghost">Cancel</button>

                <button type="submit" className="btn" disabled={form.processing}>
                    {form.processing ? 'Saving…' : (isEditing ? 'Update idea' : 'Create idea')}
                </button>
            </div>
        </form>
    );
}

export default function IdeaFormModal({ idea, open, onClose }) {
    return (
        <Modal open={open} onClose={onClose} title={idea ? 'Edit idea' : 'New idea'}>
            <IdeaForm idea={idea} onClose={onClose} />
        </Modal>
    );
}
