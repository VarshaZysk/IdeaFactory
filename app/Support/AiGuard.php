<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * The two things every AI feature needs, in one place:
 *  1. a per-user hourly limit (keeps us inside the free tier)
 *  2. a friendly message when the AI fails (and the real error is reported)
 *
 * Usage:
 *   $wait = $guard->attempt('idea-drafts', $user->id);   // null = go ahead
 *   try { ...ask the AI... } catch (Throwable $e) { $guard->failureMessage($e); }
 */
class AiGuard
{
    /** How many AI requests one user may make per feature, per hour. */
    public const MAX_PER_HOUR = 10;

    /**
     * Count one use of a feature, unless the user is out of uses.
     *
     * @return int|null null when allowed, otherwise the minutes until they can try again
     */
    public function attempt(string $feature, int $userId, int $maxPerHour = self::MAX_PER_HOUR): ?int
    {
        $key = $feature.':'.$userId;

        if (RateLimiter::tooManyAttempts($key, $maxPerHour)) {
            return (int) ceil(RateLimiter::availableIn($key) / 60);
        }

        RateLimiter::hit($key, 3600);

        return null;
    }

    /**
     * Report the error, and return the message to show the user.
     * While developing, the real error is shown to make fixing it easier.
     */
    public function failureMessage(Throwable $e): string
    {
        report($e);

        return app()->isLocal()
            ? 'AI request failed: '.$e->getMessage()
            : 'The AI is not available right now. Please try again in a minute.';
    }
}
