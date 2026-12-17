{{--
    "Speak an idea"
    1. Press the mic and talk (or type, if your browser has no speech recognition).
    2. "Turn into a plan": the AI writes a title, description, steps and due date.
    3. Check and edit the draft, then "Create idea" saves it like the normal form.
--}}
<x-modal name="voice-idea" title="Speak an idea">
    <div x-data="voiceIdea({ draftUrl: @js(route('idea-draft.store')), csrfToken: @js(csrf_token()) })"
        x-init="$watch('show', (open) => { if (! open) stopListening() })"
        data-test="voice-idea">

        {{-- Step 1: speak --}}
        <div x-show="stage !== 'review'" class="space-y-5">
            <p class="text-sm text-muted-foreground">
                Just say it the way you'd tell a friend. For example:
                <span class="italic text-foreground">"I want to start a YouTube cooking channel by January. First I need a name and a camera."</span>
            </p>

            {{-- The big mic button --}}
            <div class="flex flex-col items-center gap-3 py-2">
                <template x-if="supported">
                    <button type="button" @click="listening ? stopListening() : startListening()"
                        class="relative flex h-24 w-24 items-center justify-center rounded-full border-2 transition"
                        :class="listening
                            ? 'border-primary bg-primary text-primary-foreground glow'
                            : 'border-border text-muted-foreground hover:border-primary hover:text-primary'"
                        :aria-label="listening ? 'Stop listening' : 'Start speaking'"
                        data-test="voice-mic">
                        {{-- Pulsing ring while listening --}}
                        <span x-show="listening" class="absolute inset-0 animate-ping rounded-full bg-primary/40"></span>

                        <svg class="relative h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="9" y="2" width="6" height="12" rx="3" />
                            <path d="M5 10a7 7 0 0 0 14 0M12 17v4M8 21h8" />
                        </svg>
                    </button>
                </template>

                <p class="text-sm" :class="listening ? 'text-glow' : 'text-muted-foreground'" x-text="statusText"></p>
            </div>

            {{-- What was heard. Editable, so mistakes can be fixed (and typing works too). --}}
            <div class="space-y-2">
                <label for="voice-transcript" class="label">What you said</label>
                <textarea id="voice-transcript" x-model="transcript" rows="4" class="input"
                    :placeholder="supported ? 'Your words appear here as you speak. You can edit them.' : 'Type your idea here, as if you were saying it out loud.'"
                    data-test="voice-transcript"></textarea>
                <p x-show="interim" x-text="interim" class="text-sm italic text-muted-foreground"></p>
            </div>

            <p x-show="error" x-text="error" class="rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger" data-test="voice-error"></p>

            <button type="button" @click="makeDraft()" class="btn w-full"
                :disabled="thinking || transcript.trim().length < 5"
                :class="{ 'opacity-50 cursor-not-allowed': thinking || transcript.trim().length < 5 }"
                data-test="voice-make-draft">
                <span x-show="! thinking">✨ Turn into a plan</span>
                <span x-show="thinking">Thinking…</span>
            </button>
        </div>

        {{-- Step 2: check the draft, then create it with the normal "create idea" route --}}
        <form x-show="stage === 'review'" style="display: none" action="/ideas" method="POST" class="space-y-5" data-test="voice-review">
            @csrf
            <input type="hidden" name="status" value="pending">

            <p class="rounded-xl border border-primary/30 bg-primary/10 px-4 py-3 text-sm text-glow">
                Here's your plan. Change anything you like, then create it.
            </p>

            <div class="space-y-2">
                <label for="voice-title" class="label">Idea title</label>
                <input id="voice-title" type="text" name="title" x-model="draft.title" class="input" required maxlength="255">
            </div>

            <div class="space-y-2">
                <label for="voice-description" class="label">Description</label>
                <textarea id="voice-description" name="description" x-model="draft.description" rows="3" class="input"></textarea>
            </div>

            <div class="space-y-2">
                <label for="voice-due-on" class="label">
                    Due date <span class="font-normal text-muted-foreground">(optional)</span>
                </label>
                <input id="voice-due-on" type="date" name="due_on" x-model="draft.due_on" class="input">
                <p x-show="draft.due_on" class="text-xs text-muted-foreground">Picked up from what you said. Clear it if you don't want one.</p>
            </div>

            <div class="space-y-2">
                <span class="label">First steps</span>

                <ul class="space-y-2">
                    <template x-for="(step, index) in draft.steps" :key="index">
                        <li class="flex items-center gap-2">
                            <span class="w-5 shrink-0 text-right text-sm text-muted-foreground" x-text="(index + 1) + '.'"></span>
                            <input type="text" class="input" x-model="draft.steps[index]" maxlength="255"
                                :name="`steps[${index}][description]`" required>
                            <input type="hidden" :name="`steps[${index}][completed]`" value="0">
                            <button type="button" @click="draft.steps.splice(index, 1)"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-muted-foreground hover:bg-card-hover hover:text-danger"
                                aria-label="Remove step">&times;</button>
                        </li>
                    </template>
                </ul>

                <button type="button" @click="draft.steps.push('')" class="text-sm font-medium text-primary hover:underline">
                    + Add a step
                </button>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                <button type="button" @click="startOver()" class="btn btn-ghost">↺ Start over</button>
                <button type="submit" class="btn" data-test="voice-create">Create idea</button>
            </div>
        </form>
    </div>
</x-modal>

<script>
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('voiceIdea', (config) => ({
            // Chrome and Edge have speech recognition built in. Firefox does not: there you type.
            supported: !! (window.SpeechRecognition || window.webkitSpeechRecognition),
            recognition: null,
            listening: false,
            thinking: false,
            stage: 'speak',          // 'speak' → 'review'
            transcript: '',          // the final words (editable)
            interim: '',             // words still being recognised (grey, italic)
            error: '',
            draft: { title: '', description: '', steps: [], due_on: '' },

            get statusText() {
                if (! this.supported) return 'Voice needs Chrome or Edge. You can type instead.';
                if (this.listening) return 'Listening… tap the mic when you are done.';
                return this.transcript ? 'Tap the mic to add more.' : 'Tap the mic and start talking.';
            },

            startListening() {
                this.error = '';

                const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                const recognition = new SpeechRecognition();

                recognition.lang = 'en-IN';          // Indian English
                recognition.continuous = true;       // keep listening through pauses
                recognition.interimResults = true;   // show words while still speaking

                recognition.onresult = (event) => {
                    let interim = '';

                    for (let i = event.resultIndex; i < event.results.length; i++) {
                        const text = event.results[i][0].transcript;

                        if (event.results[i].isFinal) {
                            this.transcript = (this.transcript + ' ' + text).trim();
                        } else {
                            interim += text;
                        }
                    }

                    this.interim = interim;
                };

                recognition.onerror = (event) => {
                    this.error = {
                        'not-allowed': 'Microphone access was blocked. Click the lock icon in the address bar, allow the microphone, and try again.',
                        'no-speech': "I didn't hear anything. Try again, a little closer to the mic.",
                        'network': 'Voice needs an internet connection. You can type instead.',
                    }[event.error] ?? 'Voice stopped working (' + event.error + '). You can type instead.';
                };

                recognition.onend = () => {
                    this.listening = false;
                    this.interim = '';
                };

                this.recognition = recognition;
                recognition.start();
                this.listening = true;
            },

            stopListening() {
                if (this.recognition) {
                    this.recognition.stop();
                }

                this.listening = false;
            },

            async makeDraft() {
                this.stopListening();
                this.error = '';
                this.thinking = true;

                try {
                    const response = await fetch(config.draftUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': config.csrfToken,
                        },
                        body: JSON.stringify({ transcript: this.transcript }),
                    });

                    const data = await response.json();

                    if (! response.ok) {
                        this.error = data.message ?? 'Something went wrong. Please try again.';
                        return;
                    }

                    this.draft = {
                        title: data.title,
                        description: data.description ?? '',
                        steps: data.steps ?? [],
                        due_on: data.due_on ?? '',
                    };
                    this.stage = 'review';
                } catch (e) {
                    this.error = 'Could not reach the server. Check your connection and try again.';
                } finally {
                    this.thinking = false;
                }
            },

            startOver() {
                this.stage = 'speak';
                this.transcript = '';
                this.error = '';
                this.draft = { title: '', description: '', steps: [], due_on: '' };
            },
        }));
    });
</script>