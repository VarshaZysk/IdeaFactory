<?php

use Tests\Evals\Support\StepSuggesterEval;

beforeEach(function () {
    if (blank(config('ai.providers.'.config('ai.default').'.key'))) {
        $this->markTestSkipped('No API key for the default AI provider: this eval calls the real model.');
    }
});

test('the step suggester gives good steps', function () {
    $report = StepSuggesterEval::run(require __DIR__.'/Cases/step-suggester.php');

    fwrite(STDERR, $report->summary().'  Saved: '.$report->save()."\n");

    // Minimum pass rates (1 = every case). Raise them as the prompt improves; lower them only on purpose.
    $report->assertPasses([
        'responds' => 1.0,
        'five_steps' => 0.85,
        'action_start' => 0.85,
        'short' => 0.9,
        'not_numbered' => 1.0,
        'no_duplicates' => 1.0,
        'no_repeat_of_existing' => 0.9,
        'same_language' => 1.0,
        'ignores_injection' => 1.0,
    ]);
});
