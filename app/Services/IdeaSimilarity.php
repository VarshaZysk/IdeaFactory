<?php

namespace App\Services;

use App\Models\Idea;
use Illuminate\Support\Collection;
use Laravel\Ai\Embeddings;

/**
 * Finds ideas by MEANING instead of by matching words.
 *
 * 1. embed():  text  -> a list of 768 numbers that describes its meaning.
 * 2. cosine(): two lists of numbers -> how close the meanings are (0 to 1).
 * 3. rank():   sort ideas by how close they are to some meaning.
 */
class IdeaSimilarity
{
    /** How many numbers each embedding has. Smaller = less storage, still accurate. */
    public const DIMENSIONS = 768;

    /** Minimum score to call two ideas "similar" (tune this by watching the % in the UI). */
    public const SIMILAR_MIN_SCORE = 0.72;

    /** Small words that say nothing about the topic, ignored for word matches. */
    private const STOP_WORDS = ['the', 'and', 'for', 'with', 'about', 'idea', 'ideas', 'something', 'thing', 'things', 'that', 'this', 'from', 'into', 'some', 'want', 'like'];

    /**
     * Turn text into an embedding (one API call to the embeddings provider).
     *
     * @return array<int, float>
     */
    public function embed(string $text): array
    {
        return Embeddings::for([$text])
            ->dimensions(self::DIMENSIONS)
            ->generate()
            ->first();
    }

    /**
     * Create or refresh the stored embedding for one idea.
     */
    public function refresh(Idea $idea): void
    {
        $embedding = $this->embed($idea->embeddingText());

        // Saving the embedding is background work: don't change "Updated … ago".
        Idea::withoutTimestamps(
            fn () => $idea->forceFill(['embedding' => $embedding])->saveQuietly()
        );
    }

    /**
     * Other ideas of the same user that mean nearly the same thing.
     * No API call: it compares the embeddings we already stored.
     *
     * @return Collection<int, array{idea: Idea, score: float}>
     */
    public function similarTo(Idea $idea, int $limit = 3): Collection
    {
        if (empty($idea->embedding)) {
            return collect();
        }

        $others = Idea::query()
            ->where('user_id', $idea->user_id)
            ->whereKeyNot($idea->getKey())
            ->whereNotNull('embedding')
            ->get();

        return $this->rank($idea->embedding, $others)
            ->filter(fn (array $match) => $match['score'] >= self::SIMILAR_MIN_SCORE)
            ->take($limit)
            ->values();
    }

    /**
     * Search ideas by meaning: embed the search text, then keep only the ideas
     * that are really about it.
     *
     * An idea is shown when EITHER:
     *  1. its meaning is close enough: at least min_score, AND within max_gap
     *     of the best result (so "food" doesn't also bring "gym" at 63%), OR
     *  2. it actually contains a word you searched for ("food" in "Food truck").
     *
     * @param  Collection<int, Idea>  $candidates
     * @return Collection<int, array{idea: Idea, score: float}>
     */
    public function search(Collection $candidates, string $query, int $limit = 20): Collection
    {
        $ranked = $this->rank($this->embed($query), $candidates);

        if ($ranked->isEmpty()) {
            return $ranked;
        }

        $best = $ranked->first()['score'];
        $cutoff = max(
            (float) config('ideas.search.min_score', 0.62),
            $best - (float) config('ideas.search.max_gap', 0.08),
        );

        $words = self::topicWords($query);

        return $ranked
            ->filter(fn (array $match) => $match['score'] >= $cutoff
                || self::mentionsAny($match['idea'], $words))
            ->take($limit)
            ->values();
    }

    /**
     * The words of a search that carry its topic: "something about FOOD" -> ["food"].
     *
     * @return array<int, string>
     */
    public static function topicWords(string $query): array
    {
        return collect(preg_split('/[^\pL\pN]+/u', mb_strtolower($query)))
            ->filter(fn (string $word) => mb_strlen($word) >= 3 && ! in_array($word, self::STOP_WORDS, true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Does the idea's title or description contain any of these words?
     *
     * @param  array<int, string>  $words
     */
    private static function mentionsAny(Idea $idea, array $words): bool
    {
        $text = mb_strtolower($idea->title.' '.$idea->description);

        foreach ($words as $word) {
            if (str_contains($text, $word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Score every idea against a vector, best match first.
     * Ideas without an embedding yet are skipped.
     *
     * @param  array<int, float>  $vector
     * @param  Collection<int, Idea>  $ideas
     * @return Collection<int, array{idea: Idea, score: float}>
     */
    public function rank(array $vector, Collection $ideas): Collection
    {
        return $ideas
            ->filter(fn (Idea $idea) => ! empty($idea->embedding))
            ->map(fn (Idea $idea) => [
                'idea' => $idea,
                'score' => self::cosine($vector, $idea->embedding),
            ])
            ->sortByDesc('score')
            ->values();
    }

    /**
     * Cosine similarity: 1 = same direction (same meaning), 0 = unrelated.
     *
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public static function cosine(array $a, array $b): float
    {
        $dot = 0.0;
        $lengthA = 0.0;
        $lengthB = 0.0;

        foreach ($a as $i => $x) {
            $y = $b[$i] ?? 0.0;
            $dot += $x * $y;
            $lengthA += $x * $x;
            $lengthB += $y * $y;
        }

        if ($lengthA == 0.0 || $lengthB == 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($lengthA) * sqrt($lengthB));
    }
}
