<?php

namespace App\Http\Controllers;

use App\Ai\Agents\StepSuggester;
use App\Models\Idea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class StepSuggestionController extends Controller
{
    /**
     * How many AI requests one user may make per hour (keeps us inside the free tier).
     */
    private const MAX_PER_HOUR = 10;

    /**
     * Ask the AI for step ideas. Nothing is saved here: the suggestions are
     * flashed to the session and the user picks which ones to keep.
     */
    public function store(Request $request, Idea $idea): RedirectResponse
    {
        Gate::authorize('workWith', $idea);

        // 1. Rate limit per user.
        $key = 'step-suggestions:'.$request->user()->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return $this->backWithError(
                $idea,
                "You've used all ".self::MAX_PER_HOUR." AI suggestions for this hour. Try again in {$minutes} minute(s)."
            );
        }

        RateLimiter::hit($key, 3600);

        // 2. Ask the AI. If anything goes wrong, show a friendly message instead of crashing.
        try {
            $response = (new StepSuggester)->prompt(StepSuggester::promptFor($idea));
        } catch (Throwable $e) {
            report($e);

            return $this->backWithError($idea, app()->isLocal()
                ? 'AI request failed: '.$e->getMessage()
                : 'The AI is not available right now. Please try again in a minute.');
        }

        // 3. Clean up: trim, drop blanks and duplicates, and skip steps the idea already has.
        $existing = $idea->steps->map(fn ($step) => Str::lower(trim($step->description)));

        $suggestions = collect($response['steps'] ?? [])
            ->map(fn ($step) => Str::limit(trim((string) $step), 255, ''))
            ->filter()
            ->unique(fn (string $step) => Str::lower($step))
            ->reject(fn (string $step) => $existing->contains(Str::lower($step)))
            ->take(7)
            ->values()
            ->all();

        if ($suggestions === []) {
            return $this->backWithError(
                $idea,
                "The AI didn't come up with any new steps. Try again, or add more detail to the description."
            );
        }

        return redirect()
            ->route('idea.show', $idea)
            ->with('step_suggestions', $suggestions);
    }

    private function backWithError(Idea $idea, string $message): RedirectResponse
    {
        return redirect()
            ->route('idea.show', $idea)
            ->with('ai_error', $message);
    }
}