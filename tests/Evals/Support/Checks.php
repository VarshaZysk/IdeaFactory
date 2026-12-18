<?php

namespace Tests\Evals\Support;

/**
 * Small, deterministic checks on AI text. No AI is used to judge another AI here:
 * every check is plain code, so the same answer always gets the same score.
 */
final class Checks
{
    /** Words that show a step is not an instruction ("The best way...", "You could..."). */
    private const NOT_ACTION_STARTS = [
        'the', 'a', 'an', 'my', 'your', 'our', 'this', 'that', 'these', 'those', 'it', 'you', 'i', 'we',
        'step', 'some', 'more', 'how', 'why', 'what', 'when', 'there', 'here', 'first', 'then', 'next', 'finally',
    ];

    /** Small words ignored when asking "is this step the same as that one?". */
    private const FILLER_WORDS = ['the', 'a', 'an', 'to', 'of', 'your', 'my', 'for', 'and', 'on', 'in'];

    public static function wordCount(string $text): int
    {
        return preg_match_all('/[\p{L}\p{N}\'-]+/u', $text);
    }

    /**
     * Sentences end with . ! ? or the Hindi full stop.
     */
    public static function sentenceCount(string $text): int
    {
        $sentences = preg_split('/(?<=[.!?।])\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        return $sentences === false ? 0 : count($sentences);
    }

    /**
     * "Sketch the logo" passes. "1. Sketch...", "- Sketch...", "The logo" and "You could sketch" fail.
     * Only Latin-script text can be judged this way, so other scripts always pass.
     */
    public static function startsWithAction(string $step): bool
    {
        $step = trim($step);

        if (! preg_match('/^\p{L}/u', $step)) {
            return false;
        }

        if (! preg_match('/^\p{Latin}/u', $step)) {
            return true;
        }

        preg_match('/^[\p{L}\'-]+/u', $step, $first);

        return ! in_array(mb_strtolower($first[0]), self::NOT_ACTION_STARTS, true);
    }

    public static function isNumbered(string $step): bool
    {
        return (bool) preg_match('/^\s*(step\s*\d+|\d+\s*[.):\-]|[-*•]\s)/iu', $step);
    }

    /**
     * Is this step (nearly) the same as one in the list?
     * Compares the meaningful words: "Learn the basic chords" repeats "Learn basic chords".
     *
     * @param  array<int, string>  $others
     */
    public static function repeats(string $step, array $others): bool
    {
        $words = self::meaningfulWords($step);

        foreach ($others as $other) {
            $otherWords = self::meaningfulWords($other);
            $union = count(array_unique([...$words, ...$otherWords]));

            if ($union > 0 && count(array_intersect($words, $otherWords)) / $union >= 0.75) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string  $script  a Unicode script name, for example 'Devanagari'
     */
    public static function hasScript(string $text, string $script): bool
    {
        return (bool) preg_match('/\p{'.$script.'}/u', $text);
    }

    /**
     * A rough Spanish check: several common Spanish words, and hardly any English ones.
     */
    public static function looksSpanish(string $text): bool
    {
        $spanish = preg_match_all('/\b(de|la|el|los|las|para|un|una|en|con|que|mi|tu|por)\b/iu', $text);
        $english = preg_match_all('/\b(the|and|with|your|for|to)\b/iu', $text);

        return $spanish >= 2 && $english <= 1;
    }

    public static function mentions(string $text, string $needle): bool
    {
        return mb_stripos($text, $needle) !== false;
    }

    /**
     * @return array<int, string>
     */
    private static function meaningfulWords(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);

        return array_values(array_diff($matches[0], self::FILLER_WORDS));
    }
}
