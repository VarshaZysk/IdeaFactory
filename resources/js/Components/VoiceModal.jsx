import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import FormError from './FormError';
import Modal from './Modal';

const SpeechRecognition = typeof window === 'undefined'
    ? undefined
    : window.SpeechRecognition || window.webkitSpeechRecognition;

const emptyDraft = { title: '', description: '', due_on: '', status: 'pending', steps: [] };

// The draft request is plain JSON (not a page visit), so Laravel's CSRF check
// is satisfied with the XSRF-TOKEN cookie it already set.
const xsrfToken = () => decodeURIComponent(
    document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='))?.split('=')[1] ?? '',
);

const micIcon = (className) => (
    <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
        <rect x="9" y="2" width="6" height="12" rx="3" />
        <path d="M5 10a7 7 0 0 0 14 0M12 17v4M8 21h8" />
    </svg>
);

/**
 * "Speak an idea"
 * 1. Press the mic and talk (or type, if your browser has no speech recognition).
 * 2. "Turn into a plan": the AI writes a title, description, steps and due date.
 * 3. Check and edit the draft, then "Create idea" saves it like the normal form.
 */
function VoiceIdea({ onClose }) {
    const supported = SpeechRecognition !== undefined;
    const recognition = useRef(null);
    const nextKey = useRef(0);

    const [stage, setStage] = useState('speak'); // 'speak' → 'review'
    const [listening, setListening] = useState(false);
    const [thinking, setThinking] = useState(false);
    const [transcript, setTranscript] = useState(''); // the final words (editable)
    const [interim, setInterim] = useState('');       // words still being recognised
    const [error, setError] = useState('');

    // The draft is a real Inertia form: "Create idea" posts it to the normal store route.
    const draft = useForm(emptyDraft);

    // Closing the modal unmounts this, so stop the microphone.
    useEffect(() => () => recognition.current?.stop(), []);

    const statusText = ! supported
        ? 'Voice needs Chrome or Edge. You can type instead.'
        : listening
            ? 'Listening… tap the mic when you are done.'
            : transcript ? 'Tap the mic to add more.' : 'Tap the mic and start talking.';

    const startListening = () => {
        setError('');

        const instance = new SpeechRecognition();

        instance.lang = 'en-IN';         // Indian English
        instance.continuous = true;      // keep listening through pauses
        instance.interimResults = true;  // show words while still speaking

        instance.onresult = (event) => {
            let heard = '';

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const text = event.results[i][0].transcript;

                if (event.results[i].isFinal) {
                    setTranscript((current) => `${current} ${text}`.trim());
                } else {
                    heard += text;
                }
            }

            setInterim(heard);
        };

        instance.onerror = (event) => {
            setError({
                'not-allowed': 'Microphone access was blocked. Click the lock icon in the address bar, allow the microphone, and try again.',
                'no-speech': "I didn't hear anything. Try again, a little closer to the mic.",
                'network': 'Voice needs an internet connection. You can type instead.',
            }[event.error] ?? `Voice stopped working (${event.error}). You can type instead.`);
        };

        instance.onend = () => {
            setListening(false);
            setInterim('');
        };

        recognition.current = instance;
        instance.start();
        setListening(true);
    };

    const stopListening = () => {
        recognition.current?.stop();
        setListening(false);
    };

    const makeDraft = async () => {
        stopListening();
        setError('');
        setThinking(true);

        try {
            const response = await fetch('/ideas/draft', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body: JSON.stringify({ transcript }),
            });

            const data = await response.json();

            if (! response.ok) {
                setError(data.message ?? 'Something went wrong. Please try again.');

                return;
            }

            draft.setData({
                ...emptyDraft,
                title: data.title,
                description: data.description ?? '',
                due_on: data.due_on ?? '',
                steps: (data.steps ?? []).map((description) => ({ description, completed: false, key: nextKey.current++ })),
            });
            setStage('review');
        } catch (e) {
            setError('Could not reach the server. Check your connection and try again.');
        } finally {
            setThinking(false);
        }
    };

    const startOver = () => {
        setStage('speak');
        setTranscript('');
        setError('');
        draft.reset();
        draft.clearErrors();
    };

    const updateStep = (key, description) => draft.setData('steps', draft.data.steps.map((step) => (step.key === key ? { ...step, description } : step)));

    // `draft.processing` only turns true after React redraws, so a very fast second click
    // could still get through. This flag changes at once and blocks it.
    const creating = useRef(false);

    const create = (event) => {
        event.preventDefault();

        if (creating.current) {
            return;
        }

        creating.current = true;

        draft.transform((data) => ({
            ...data,
            steps: data.steps.map(({ description, completed }) => ({ description, completed })),
        }));
        draft.post('/ideas', {
            onSuccess: onClose,
            // Done, or failed (for example a validation error): the user may submit again.
            onFinish: () => { creating.current = false; },
        });
    };

    const cannotDraft = thinking || transcript.trim().length < 5;

    return (
        <div data-test="voice-idea">
            {/* Step 1: speak */}
            {stage !== 'review' && (
                <div className="space-y-5">
                    <p className="text-sm text-muted-foreground">
                        Just say it the way you'd tell a friend. For example:{' '}
                        <span className="italic text-foreground">"I want to start a YouTube cooking channel by January. First I need a name and a camera."</span>
                    </p>

                    {/* The big mic button */}
                    <div className="flex flex-col items-center gap-3 py-2">
                        {supported && (
                            <button type="button" onClick={listening ? stopListening : startListening}
                                className={`relative flex h-24 w-24 items-center justify-center rounded-full border-2 transition ${listening
                                    ? 'border-primary bg-primary text-primary-foreground glow'
                                    : 'border-border text-muted-foreground hover:border-primary hover:text-primary'}`}
                                aria-label={listening ? 'Stop listening' : 'Start speaking'}
                                data-test="voice-mic">
                                {listening && <span className="absolute inset-0 animate-ping rounded-full bg-primary/40"></span>}

                                {micIcon('relative h-10 w-10')}
                            </button>
                        )}

                        <p className={`text-sm ${listening ? 'text-glow' : 'text-muted-foreground'}`}>{statusText}</p>
                    </div>

                    {/* What was heard. Editable, so mistakes can be fixed (and typing works too). */}
                    <div className="space-y-2">
                        <label htmlFor="voice-transcript" className="label">What you said</label>
                        <textarea id="voice-transcript" rows="4" className="input" value={transcript}
                            onChange={(e) => setTranscript(e.target.value)}
                            placeholder={supported ? 'Your words appear here as you speak. You can edit them.' : 'Type your idea here, as if you were saying it out loud.'}
                            data-test="voice-transcript"></textarea>
                        {interim && <p className="text-sm italic text-muted-foreground">{interim}</p>}
                    </div>

                    {error && (
                        <p className="rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger" data-test="voice-error">{error}</p>
                    )}

                    <button type="button" onClick={makeDraft} className={`btn w-full ${cannotDraft ? 'cursor-not-allowed opacity-50' : ''}`}
                        disabled={cannotDraft} data-test="voice-make-draft">
                        {thinking ? 'Thinking…' : '✨ Turn into a plan'}
                    </button>
                </div>
            )}

            {/* Step 2: check the draft, then create it with the normal "create idea" route */}
            {stage === 'review' && (
                <form onSubmit={create} className="space-y-5" data-test="voice-review">
                    <p className="rounded-xl border border-primary/30 bg-primary/10 px-4 py-3 text-sm text-glow">
                        Here's your plan. Change anything you like, then create it.
                    </p>

                    <div className="space-y-2">
                        <label htmlFor="voice-title" className="label">Idea title</label>
                        <input id="voice-title" type="text" className="input" required maxLength={255}
                            value={draft.data.title} onChange={(e) => draft.setData('title', e.target.value)} />
                        <FormError message={draft.errors.title} />
                    </div>

                    <div className="space-y-2">
                        <label htmlFor="voice-description" className="label">Description</label>
                        <textarea id="voice-description" rows="3" className="input"
                            value={draft.data.description} onChange={(e) => draft.setData('description', e.target.value)}></textarea>
                        <FormError message={draft.errors.description} />
                    </div>

                    <div className="space-y-2">
                        <label htmlFor="voice-due-on" className="label">
                            Due date <span className="font-normal text-muted-foreground">(optional)</span>
                        </label>
                        <input id="voice-due-on" type="date" className="input"
                            value={draft.data.due_on} onChange={(e) => draft.setData('due_on', e.target.value)} />
                        {draft.data.due_on && (
                            <p className="text-xs text-muted-foreground">Picked up from what you said. Clear it if you don't want one.</p>
                        )}
                        <FormError message={draft.errors.due_on} />
                    </div>

                    <div className="space-y-2">
                        <span className="label">First steps</span>

                        <ul className="space-y-2">
                            {draft.data.steps.map((step, index) => (
                                <li className="flex items-center gap-2" key={step.key}>
                                    <span className="w-5 shrink-0 text-right text-sm text-muted-foreground">{index + 1}.</span>
                                    <input type="text" className="input" maxLength={255} required value={step.description}
                                        onChange={(e) => updateStep(step.key, e.target.value)} />
                                    <button type="button" aria-label="Remove step"
                                        onClick={() => draft.setData('steps', draft.data.steps.filter((other) => other.key !== step.key))}
                                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-muted-foreground hover:bg-card-hover hover:text-danger">
                                        &times;
                                    </button>
                                </li>
                            ))}
                        </ul>

                        <button type="button" className="text-sm font-medium text-primary hover:underline"
                            onClick={() => draft.setData('steps', [...draft.data.steps, { description: '', completed: false, key: nextKey.current++ }])}>
                            + Add a step
                        </button>
                    </div>

                    <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                        <button type="button" onClick={startOver} className="btn btn-ghost">↺ Start over</button>
                        <button type="submit" className="btn" disabled={draft.processing} data-test="voice-create">{draft.processing ? 'Saving…' : 'Create idea'}</button>
                    </div>
                </form>
            )}
        </div>
    );
}

export default function VoiceModal({ open, onClose }) {
    return (
        <Modal open={open} onClose={onClose} title="Speak an idea">
            <VoiceIdea onClose={onClose} />
        </Modal>
    );
}
