<?php

namespace App\Http\Controllers;

use App\Ai\Agents\StepSuggester;
use App\Models\Idea;
use App\Support\AiGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Throwable;

class StepSuggestionController extends Controller
{
    /**
     * Ask the AI for step ideas. Nothing is saved here: the suggestions are
     * flashed to the session and the user picks which ones to keep.
     */
    public function store(Request $request, Idea $idea, AiGuard $guard): RedirectResponse
    {
        Gate::authorize('update', $idea);

        // 1. Rate limit per user.
        $minutesToWait = $guard->attempt('step-suggestions', $request->user()->id);

        if ($minutesToWait !== null) {
            return $this->backWithError(
                $idea,
                "You've used all ".AiGuard::MAX_PER_HOUR." AI suggestions for this hour. Try again in {$minutesToWait} minute(s)."
            );
        }

        // 2. Ask the AI. If anything goes wrong, show a friendly message instead of crashing.
        try {
            $response = (new StepSuggester)->prompt(StepSuggester::promptFor($idea));
        } catch (Throwable $e) {
            return $this->backWithError($idea, $guard->failureMessage($e));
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
