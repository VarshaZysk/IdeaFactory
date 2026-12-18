<?php

namespace Tests\Evals\Support;

use Laravel\Ai\Exceptions\RateLimitedException;

/**
 * A provider that says "slow down" is not a bad answer, so evals wait and try again
 * instead of scoring it as a failure.
 */
final class Retry
{
    /**
     * @template T
     *
     * @param  callable(): T  $call
     * @return T
     */
    public static function onRateLimit(callable $call, int $attempts = 4, int $secondsBetween = 20): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $call();
            } catch (RateLimitedException $e) {
                if ($attempt >= $attempts) {
                    throw $e;
                }

                sleep($secondsBetween);
            }
        }
    }
}
