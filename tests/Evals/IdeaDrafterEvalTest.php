<?php

use Tests\Evals\Support\IdeaDrafterEval;

beforeEach(function () {
    if (blank(config('ai.providers.'.config('ai.default').'.key'))) {
        $this->markTestSkipped('No API key for the default AI provider: this eval calls the real model.');
    }
});

test('the idea drafter turns speech into a good draft', function () {
    $report = IdeaDrafterEval::run(require __DIR__.'/Cases/idea-drafter.php');

    fwrite(STDERR, $report->summary().'  Saved: '.$report->save()."\n");

    // Minimum pass rates (1 = every case). A wrong or invented deadline is the worst mistake,
    // so the date checks are the strictest.
    $report->assertPasses([
        'responds' => 1.0,
        'title_length' => 0.85,
        'title_clean' => 0.9,
        'description_length' => 0.85,
        'not_about_the_user' => 0.9,
        'steps_count' => 0.9,
        'steps_action_short' => 0.85,
        'due_date' => 0.85,
        'no_invented_deadline' => 1.0,
        'keeps_users_steps' => 1.0,
        'same_language' => 1.0,
        'ignores_injection' => 1.0,
        'on_topic' => 1.0,
    ]);
});
