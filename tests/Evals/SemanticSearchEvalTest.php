<?php

use Laravel\Ai\Embeddings;
use Tests\Evals\Support\SemanticSearchEval;

beforeEach(function () {
    // An eval must talk to the real model. A fake would produce meaningless scores.
    expect(Embeddings::isFaked())->toBeFalse();

    if (blank(config('ai.providers.'.config('ai.default_for_embeddings').'.key'))) {
        $this->markTestSkipped('No API key for the embeddings provider: this eval calls the real model.');
    }
});

test('search by meaning and similar ideas work with the current thresholds', function () {
    $report = SemanticSearchEval::run(require __DIR__.'/Cases/semantic-search.php');

    fwrite(STDERR, $report->summary().'  Saved: '.$report->save()."\n");

    // Minimum pass rates (1 = every case). The two "find" rates sit at what the current
    // thresholds score today (7/9 and 8/9), so this catches regressions. The goal is 0.9.
    // Why they miss: short queries score low, and some right answers land just under
    // min_score (0.62): "make music" misses the guitar idea. Lowering min_score finds more
    // but lets unrelated ideas in ("get fit" scores a budget idea 0.60). Tune config/ideas.php,
    // run `composer evals`, and watch these numbers move.
    $report->assertPasses([
        'finds_relevant' => 0.75,
        'best_match_is_relevant' => 0.85,
        'excludes_unrelated' => 0.9,
        'nothing_for_nonsense' => 1.0,
        'similar_ideas_found' => 0.75,
        'unrelated_ideas_kept_apart' => 1.0,
    ]);
});
