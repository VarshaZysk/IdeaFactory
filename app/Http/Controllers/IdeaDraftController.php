<?php

namespace App\Http\Controllers;

use App\Ai\Agents\IdeaDrafter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Speak an idea": the browser sends what the user said (as text),
 * the AI turns it into a draft, and we send the draft back as JSON.
 * Nothing is saved: the user checks the draft, then creates the idea as usual.
 */
class IdeaDraftController extends Controller
{
    /**
     * How many voice drafts one user may make per hour (keeps us inside the free tier).
     */
    private const MAX_PER_HOUR = 10;

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transcript' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        // 1. Rate limit per user.
        $key = 'idea-drafts:'.$request->user()->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return response()->json([
                'message' => "You've used all ".self::MAX_PER_HOUR." voice drafts for this hour. Try again in {$minutes} minute(s).",
            ], 429);
        }

        RateLimiter::hit($key, 3600);

        // 2. Ask the AI. If anything goes wrong, send a friendly message instead of crashing.
        try {
            $response = (new IdeaDrafter)->prompt(IdeaDrafter::promptFor($validated['transcript']));
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => app()->isLocal()
                    ? 'AI request failed: '.$e->getMessage()
                    : 'The AI is not available right now. Please try again in a minute.',
            ], 503);
        }

        // 3. Clean up what the AI sent, so the form always gets safe, valid values.
        $title = Str::limit(trim((string) ($response['title'] ?? '')), 255, '');

        if ($title === '') {
            return response()->json([
                'message' => "The AI couldn't make an idea from that. Try saying a bit more.",
            ], 422);
        }

        $steps = collect($response['steps'] ?? [])
            ->map(fn ($step) => Str::limit(trim((string) $step), 255, ''))
            ->filter()
            ->unique(fn (string $step) => Str::lower($step))
            ->take(6)
            ->values()
            ->all();

        return response()->json([
            'title' => $title,
            'description' => trim((string) ($response['description'] ?? '')),
            'steps' => $steps,
            'due_on' => $this->cleanDate($response['due_on'] ?? null),
        ]);
    }

    /**
     * Keep the AI's date only if it is a real YYYY-MM-DD date that is not in the past.
     */
    private function cleanDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }

        // createFromFormat accepts "2027-02-31" and rolls it over; reject that.
        if ($date === null || $date->format('Y-m-d') !== $value || $date->lt(today())) {
            return null;
        }

        return $value;
    }
}