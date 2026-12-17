<?php

namespace App\Http\Controllers;

use App\Models\Idea;
use App\Models\Step;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StepController extends Controller
{
    /**
     * Add the steps the user picked from the AI suggestions.
     */
    public function store(Request $request, Idea $idea)
    {
        Gate::authorize('workWith', $idea);

        $validated = $request->validate([
            'steps' => ['required', 'array', 'min:1', 'max:10'],
            'steps.*' => ['required', 'string', 'max:255'],
        ], [
            'steps.required' => 'Pick at least one step to add.',
        ]);

        $idea->steps()->createMany(
            collect($validated['steps'])
                ->map(fn (string $description) => [
                    'description' => $description,
                    'completed' => false,
                ])
                ->all()
        );

        $count = count($validated['steps']);

        return redirect()
            ->route('idea.show', $idea)
            ->with('success', $count === 1 ? '1 step added.' : "{$count} steps added.");
    }

    /**
     * Tick or untick a step.
     * The idea page sends the new state as JSON in the background (no reload);
     * a plain form post without "completed" still just flips it.
     */
    public function update(Request $request, Step $step)
    {
        Gate::authorize('workWith', $step->idea);

        $step->update([
            'completed' => $request->has('completed')
                ? $request->boolean('completed')
                : ! $step->completed,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $step->id,
                'completed' => $step->completed,
            ]);
        }

        return back();
    }
}