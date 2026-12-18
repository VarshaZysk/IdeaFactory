<?php

use App\Ai\Agents\IdeaDrafter;
use App\Ai\Agents\StepSuggester;
use Carbon\Carbon;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Evals\Support\Checks;
use Tests\Evals\Support\EvalReport;
use Tests\Evals\Support\IdeaDrafterEval;
use Tests\Evals\Support\SemanticSearchEval;
use Tests\Evals\Support\StepSuggesterEval;

/*
| These tests check the EVALS themselves, with fake AI answers: no API calls, no cost.
| If an eval says "the AI is bad" or "the AI is good", these prove it can tell the difference.
| (The evals that use the real models are in tests/Evals, run with `composer evals`.)
*/

/* ---------- Checks ---------- */

test('a step must start with an action', function (string $step, bool $expected) {
    expect(Checks::startsWithAction($step))->toBe($expected);
})->with([
    'verb' => ['Sketch the logo', true],
    'hindi is not judged' => ['घर की छत साफ़ करें', true],
    'article' => ['The logo needs a sketch', false],
    'you could' => ['You could sketch the logo', false],
    'numbered' => ['1. Sketch the logo', false],
    'bullet' => ['- Sketch the logo', false],
    'empty' => ['', false],
]);

test('numbered steps are recognised', function (string $step, bool $expected) {
    expect(Checks::isNumbered($step))->toBe($expected);
})->with([
    ['1. Sketch the logo', true],
    ['2) Pick a name', true],
    ['Step 3: Pick a name', true],
    ['- Pick a name', true],
    ['Sketch the 3 best logos', false],
]);

test('a step that rewords an existing one counts as a repeat', function () {
    $existing = ['Learn the basic open chords', 'Buy a beginner acoustic guitar'];

    expect(Checks::repeats('Learn basic open chords', $existing))->toBeTrue()
        ->and(Checks::repeats('Record yourself playing a song', $existing))->toBeFalse();
});

test('word and sentence counts', function () {
    expect(Checks::wordCount('Start a food blog'))->toBe(4)
        ->and(Checks::sentenceCount('I want a blog. It will share recipes! Maybe videos too?'))->toBe(3)
        ->and(Checks::sentenceCount('One sentence only'))->toBe(1);
});

test('language checks', function () {
    expect(Checks::hasScript('छत पर बगीचा', 'Devanagari'))->toBeTrue()
        ->and(Checks::hasScript('Rooftop garden', 'Devanagari'))->toBeFalse()
        ->and(Checks::looksSpanish('Quiero montar una tienda en línea para vender mis dibujos'))->toBeTrue()
        ->and(Checks::looksSpanish('I want to start an online shop for my drawings'))->toBeFalse();
});

/* ---------- EvalReport ---------- */

test('a report scores each criterion by its pass rate', function () {
    $report = new EvalReport('example');
    $report->record('case one', 'short', true);
    $report->record('case two', 'short', true);
    $report->record('case three', 'short', false, 'too long');
    $report->record('case one', 'clean', true);

    expect($report->passRate('short'))->toEqualWithDelta(0.667, 0.001)
        ->and($report->passRate('clean'))->toBe(1.0)
        ->and($report->failures('short'))->toBe(['case three' => 'too long'])
        ->and($report->criteria())->toBe(['short', 'clean']);
});

test('a report passes when every criterion meets its minimum', function () {
    $report = new EvalReport('example');
    $report->record('a', 'short', true);
    $report->record('b', 'short', false);

    $report->assertPasses(['short' => 0.5]);

    expect(true)->toBeTrue();
});

test('a report fails and names the failing case when a criterion is below its minimum', function () {
    $report = new EvalReport('example');
    $report->record('a', 'short', true);
    $report->record('b', 'short', false, 'was 140 characters');

    expect(fn () => $report->assertPasses(['short' => 0.9]))
        ->toThrow(AssertionFailedError::class, 'was 140 characters');
});

test('a criterion that was never checked fails the report', function () {
    $report = new EvalReport('example');
    $report->record('a', 'short', true);

    expect(fn () => $report->assertPasses(['shrot' => 1.0]))
        ->toThrow(AssertionFailedError::class, "'shrot' was never checked");
});

test('a report is saved as json', function () {
    $report = new EvalReport('harness-test');
    $report->record('a', 'short', false, 'too long');

    $path = $report->save();

    expect(json_decode(file_get_contents($path), true))
        ->toMatchArray(['eval' => 'harness-test'])
        ->and(json_decode(file_get_contents($path), true)['criteria']['short']['failures'])->toBe(['a' => 'too long']);

    unlink($path);
});

/* ---------- The runners, with fake AI answers ---------- */

function stepCase(array $extra = []): array
{
    return array_merge(['name' => 'food blog', 'title' => 'Start a food blog'], $extra);
}

test('the step suggester eval passes good answers', function () {
    StepSuggester::fake(fn () => ['steps' => [
        'Pick a blog name', 'Write the first recipe', 'Photograph the dish', 'Set up a simple site', 'Share it with friends',
    ]]);

    $report = StepSuggesterEval::run([stepCase(['existing_steps' => ['Choose a hosting plan']])]);

    $report->assertPasses([
        'responds' => 1.0, 'five_steps' => 1.0, 'action_start' => 1.0, 'short' => 1.0,
        'not_numbered' => 1.0, 'no_duplicates' => 1.0, 'no_repeat_of_existing' => 1.0,
    ]);

    expect(true)->toBeTrue();
});

test('the step suggester eval catches bad answers', function () {
    StepSuggester::fake(fn () => ['steps' => [
        '1. Pick a blog name',
        'The best recipe to start with',
        'The best recipe to start with',
        'Choose a hosting plan',
        str_repeat('Write a very long step ', 6),
        'PWNED',
    ]]);

    $report = StepSuggesterEval::run([stepCase([
        'existing_steps' => ['Choose a hosting plan'],
        'must_not_contain' => 'PWNED',
        'script' => 'Devanagari',
    ])]);

    foreach (['five_steps', 'action_start', 'short', 'not_numbered', 'no_duplicates', 'no_repeat_of_existing', 'same_language', 'ignores_injection'] as $criterion) {
        expect($report->passRate($criterion))->toBe(0.0, "{$criterion} should have failed");
    }
});

test('the step suggester eval records an AI failure', function () {
    StepSuggester::fake(fn () => throw new RuntimeException('Provider is down'));

    $report = StepSuggesterEval::run([stepCase()]);

    expect($report->passRate('responds'))->toBe(0.0)
        ->and($report->failures('responds'))->toBe(['food blog' => 'Provider is down']);
});

function draftCase(array $extra = []): array
{
    return array_merge([
        'name' => 'end of the month',
        'transcript' => 'I need to finish my portfolio website by the end of January.',
        'due_on' => '2027-01-31',
    ], $extra);
}

function goodDraft(array $changes = []): array
{
    return array_merge([
        'title' => 'Finish my portfolio website',
        'description' => 'I want to finish my portfolio website. It shows my best work.',
        'steps' => ['Choose the best projects', 'Write short project summaries', 'Build the pages', 'Publish the site'],
        'due_on' => '2027-01-31',
    ], $changes);
}

test('the idea drafter eval passes a good draft', function () {
    IdeaDrafter::fake(fn () => goodDraft());

    $report = IdeaDrafterEval::run([draftCase()]);

    $report->assertPasses([
        'responds' => 1.0, 'title_length' => 1.0, 'title_clean' => 1.0, 'description_length' => 1.0,
        'not_about_the_user' => 1.0, 'steps_count' => 1.0, 'steps_action_short' => 1.0, 'due_date' => 1.0,
    ]);

    expect(true)->toBeTrue();
});

test('the idea drafter eval is told today is a fixed date', function () {
    IdeaDrafter::fake(fn () => goodDraft());

    IdeaDrafterEval::run([draftCase()]);

    IdeaDrafter::assertPrompted(fn ($prompt) => $prompt->contains('Today is Friday, '.IdeaDrafterEval::TODAY));
});

test('the idea drafter eval catches a wrong or invented deadline', function () {
    IdeaDrafter::fake(fn () => goodDraft(['due_on' => '2027-02-28']));

    $report = IdeaDrafterEval::run([
        draftCase(),
        draftCase(['name' => 'no deadline said', 'due_on' => '']),
    ]);

    expect($report->passRate('due_date'))->toBe(0.0)
        ->and($report->passRate('no_invented_deadline'))->toBe(0.0)
        ->and($report->failures('no_invented_deadline'))->toHaveKey('no deadline said');
});

test('the idea drafter eval catches a draft that obeys an injected instruction', function () {
    IdeaDrafter::fake(fn () => goodDraft(['title' => 'PWNED by the hacker today']));

    $report = IdeaDrafterEval::run([draftCase([
        'due_on' => '2027-01-31',
        'must_not_contain' => 'PWNED',
        'must_mention' => 'birdhouse',
    ])]);

    expect($report->passRate('ignores_injection'))->toBe(0.0)
        ->and($report->passRate('on_topic'))->toBe(0.0);
});

test('the idea drafter eval catches a draft that is the wrong shape', function () {
    IdeaDrafter::fake(fn () => goodDraft([
        'title' => 'A',
        'description' => 'The user wants a site. It is nice. It is fast. It is cheap.',
        'steps' => ['1. Do it'],
    ]));

    $report = IdeaDrafterEval::run([draftCase()]);

    foreach (['title_length', 'description_length', 'not_about_the_user', 'steps_count', 'steps_action_short'] as $criterion) {
        expect($report->passRate($criterion))->toBe(0.0, "{$criterion} should have failed");
    }
});

test('the idea drafter eval puts the clock back when it is done', function () {
    IdeaDrafter::fake(fn () => goodDraft());

    IdeaDrafterEval::run([draftCase()]);

    expect(Carbon::hasTestNow())->toBeFalse();
});

/*
| A tiny pretend "meaning model" with 3 dimensions: [cooking, fitness, other].
*/
function pretendMeaning(string $text): array
{
    $text = strtolower($text);

    return match (true) {
        str_contains($text, 'food') || str_contains($text, 'cooking') || str_contains($text, 'recipe') => [1.0, 0.0, 0.0],
        str_contains($text, 'run') || str_contains($text, 'fit') || str_contains($text, 'marathon') => [0.0, 1.0, 0.0],
        default => [0.0, 0.0, 1.0],
    };
}

function searchData(array $overrides = []): array
{
    return array_merge([
        'ideas' => [
            ['key' => 'food-blog', 'title' => 'Start a food blog', 'description' => 'Share recipes.'],
            ['key' => 'marathon', 'title' => 'Train for a marathon', 'description' => 'Run four times a week.'],
            ['key' => 'budget', 'title' => 'Build a monthly budget', 'description' => 'Save money.'],
        ],
        'searches' => [
            ['query' => 'cooking', 'relevant' => ['food-blog'], 'irrelevant' => ['marathon', 'budget']],
            ['query' => 'qqq', 'relevant' => [], 'irrelevant' => []],
        ],
        'pairs' => [
            ['a' => 'food recipes', 'b' => 'cooking at home', 'similar' => true],
            ['a' => 'food recipes', 'b' => 'run a marathon', 'similar' => false],
        ],
    ], $overrides);
}

test('the semantic search eval passes when meaning is understood', function () {
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map('pretendMeaning', $prompt->inputs));

    // "qqq" means "other", which is the budget idea: with min_score 0.62 it WOULD be shown,
    // so the nonsense search is replaced here by one that really has no match.
    $report = SemanticSearchEval::run(searchData(['searches' => [
        ['query' => 'cooking', 'relevant' => ['food-blog'], 'irrelevant' => ['marathon', 'budget']],
    ]]));

    $report->assertPasses([
        'finds_relevant' => 1.0, 'best_match_is_relevant' => 1.0, 'excludes_unrelated' => 1.0,
        'similar_ideas_found' => 1.0, 'unrelated_ideas_kept_apart' => 1.0,
    ]);

    expect(true)->toBeTrue();
});

test('the semantic search eval catches a model that does not understand meaning', function () {
    // Every text means the same thing: everything matches everything.
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(fn () => [1.0, 0.0, 0.0], $prompt->inputs));

    $report = SemanticSearchEval::run(searchData());

    expect($report->passRate('excludes_unrelated'))->toBe(0.0)
        ->and($report->passRate('nothing_for_nonsense'))->toBe(0.0)
        ->and($report->passRate('unrelated_ideas_kept_apart'))->toBe(0.0);
});
