<?php

namespace Tests\Evals\Support;

use App\Models\Idea;
use App\Services\IdeaSimilarity;
use Laravel\Ai\Embeddings;

/**
 * Scores the "by meaning" features with the REAL embeddings model and the REAL thresholds
 * (config/ideas.php for search, IdeaSimilarity::SIMILAR_MIN_SCORE for "similar ideas").
 * If you change those numbers, run this eval to see what the change does.
 * See tests/Evals/Cases/semantic-search.php for the data.
 */
final class SemanticSearchEval
{
    /**
     * @param  array{ideas: array<int, array<string, string>>, searches: array<int, array<string, mixed>>, pairs: array<int, array<string, mixed>>}  $data
     */
    public static function run(array $data): EvalReport
    {
        $report = new EvalReport('semantic-search');
        $similarity = new IdeaSimilarity;

        // One request for the whole library of ideas, like ideas:embed does.
        $vectors = self::embedAll(array_map(
            fn (array $idea) => trim($idea['title']."\n\n".$idea['description']),
            $data['ideas']
        ));

        $keyByTitle = [];
        $library = collect();

        foreach ($data['ideas'] as $position => $idea) {
            $keyByTitle[$idea['title']] = $idea['key'];
            $library->push(Idea::make(['title' => $idea['title'], 'description' => $idea['description']])
                ->forceFill(['embedding' => $vectors[$position]]));
        }

        foreach ($data['searches'] as $search) {
            $returned = $similarity->search($library, $search['query'])
                ->map(fn (array $match) => $keyByTitle[$match['idea']->title])
                ->all();

            $shown = '['.implode(', ', $returned).']';
            $relevant = $search['relevant'];

            if ($relevant === []) {
                $report->record($search['query'], 'nothing_for_nonsense', $returned === [], 'showed '.$shown);

                continue;
            }

            $report->record($search['query'], 'finds_relevant', array_diff($relevant, $returned) === [], 'wanted '.implode(', ', $relevant).', showed '.$shown);
            $report->record($search['query'], 'best_match_is_relevant', in_array($returned[0] ?? null, $relevant, true), 'showed '.$shown);
            $report->record($search['query'], 'excludes_unrelated', array_intersect($search['irrelevant'], $returned) === [], 'showed '.$shown);
        }

        $pairVectors = self::embedAll(array_merge(...array_map(fn (array $pair) => [$pair['a'], $pair['b']], $data['pairs'])));

        foreach ($data['pairs'] as $position => $pair) {
            $score = IdeaSimilarity::cosine($pairVectors[$position * 2], $pairVectors[$position * 2 + 1]);
            $detail = sprintf('score %.2f (similar from %.2f): "%s" / "%s"', $score, IdeaSimilarity::SIMILAR_MIN_SCORE, $pair['a'], $pair['b']);

            if ($pair['similar']) {
                $report->record($pair['a'], 'similar_ideas_found', $score >= IdeaSimilarity::SIMILAR_MIN_SCORE, $detail);
            } else {
                $report->record($pair['a'], 'unrelated_ideas_kept_apart', $score < IdeaSimilarity::SIMILAR_MIN_SCORE, $detail);
            }
        }

        return $report;
    }

    /**
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    private static function embedAll(array $texts): array
    {
        return Embeddings::for($texts)
            ->dimensions(IdeaSimilarity::DIMENSIONS)
            ->generate()
            ->embeddings;
    }
}
