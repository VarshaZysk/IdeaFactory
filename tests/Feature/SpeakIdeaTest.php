<?php

use App\Ai\Agents\IdeaDrafter;
use App\Models\Idea;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Prompts\AgentPrompt;
use Tests\TestCase;

/**
 * What the AI sends back in most tests.
 */
function draftReply(array $overrides = []): array
{
    return array_merge([
        'title' => 'Start a YouTube cooking channel',
        'description' => 'I want to share simple home recipes on YouTube.',
        'steps' => ['Pick a channel name', 'Buy a phone tripod', 'Film the first recipe'],
        'due_on' => '2027-01-31',
    ], $overrides);
}

/**
 * What the user "said" (speech recognition text is often messy like this).
 */
function spoken(): string
{
    return 'um so I want to start a YouTube cooking channel by January, first I need a name and a tripod';
}

test('the ideas page has a speak an idea button', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())
        ->get('/ideas')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Ideas/Index'));
});

test('what you said becomes a draft idea', function () {
    /** @var TestCase $this */
    $this->travelTo('2026-12-17');
    IdeaDrafter::fake([draftReply()]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('idea-draft.store'), ['transcript' => spoken()])
        ->assertOk()
        ->assertExactJson([
            'title' => 'Start a YouTube cooking channel',
            'description' => 'I want to share simple home recipes on YouTube.',
            'steps' => ['Pick a channel name', 'Buy a phone tripod', 'Film the first recipe'],
            'due_on' => '2027-01-31',
        ]);
});

test('the AI is told what was said and today\'s date', function () {
    /** @var TestCase $this */
    $this->travelTo('2026-12-17');
    IdeaDrafter::fake([draftReply()]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('idea-draft.store'), ['transcript' => spoken()]);

    IdeaDrafter::assertPrompted(fn (AgentPrompt $prompt) => $prompt->contains('YouTube cooking channel')
        && $prompt->contains('2026-12-17'));
});

test('making a draft saves nothing', function () {
    /** @var TestCase $this */
    IdeaDrafter::fake([draftReply()]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('idea-draft.store'), ['transcript' => spoken()]);

    expect(Idea::count())->toBe(0);
});

test('no due date is kept when none was mentioned', function () {
    /** @var TestCase $this */
    IdeaDrafter::fake([draftReply(['due_on' => ''])]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('idea-draft.store'), ['transcript' => spoken()])
        ->assertOk()
        ->assertJsonPath('due_on', null);
});

test('a bad or past date from the AI is dropped', function (string $badDate) {
    /** @var TestCase $this */
    $this->travelTo('2026-12-17');
    IdeaDrafter::fake([draftReply(['due_on' => $badDate])]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('idea-draft.store'), ['transcript' => spoken()])
        ->assertOk()
        ->assertJsonPath('due_on', null);
})->with([
    'not a date' => ['next friday'],
    'impossible date' => ['2027-02-31'],
    'in the past' => ['2026-12-01'],
]);

test('steps are cleaned: blanks and repeats removed', function () {
    /** @var TestCase $this */
    IdeaDrafter::fake([draftReply(['steps' => ['  Pick a name ', '', 'pick a name', 'Buy a tripod']])]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('idea-draft.store'), ['transcript' => spoken()])
        ->assertOk()
        ->assertJsonPath('steps', ['Pick a name', 'Buy a tripod']);
});

test('saying too little is rejected without calling the AI', function () {
    /** @var TestCase $this */
    IdeaDrafter::fake();

    $this->actingAs(User::factory()->create())
        ->postJson(route('idea-draft.store'), ['transcript' => 'hi'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('transcript');

    IdeaDrafter::assertNeverPrompted();
});

test('a friendly message is sent when the AI is down', function () {
    /** @var TestCase $this */
    IdeaDrafter::fake(fn () => throw new RuntimeException('Provider is down'));

    $this->actingAs(User::factory()->create())
        ->postJson(route('idea-draft.store'), ['transcript' => spoken()])
        ->assertStatus(503)
        ->assertJsonStructure(['message']);
});

test('users are limited to 10 voice drafts an hour', function () {
    /** @var TestCase $this */
    IdeaDrafter::fake(fn () => draftReply());
    $user = User::factory()->create();

    foreach (range(1, 10) as $i) {
        $this->actingAs($user)->postJson(route('idea-draft.store'), ['transcript' => spoken()])->assertOk();
    }

    $this->actingAs($user)
        ->postJson(route('idea-draft.store'), ['transcript' => spoken()])
        ->assertStatus(429)
        ->assertJsonPath('message', fn (string $message) => str_contains($message, 'used all'));

    IdeaDrafter::assertPromptedTimes(10);
});

test('guests cannot make drafts', function () {
    /** @var TestCase $this */
    $this->postJson(route('idea-draft.store'), ['transcript' => spoken()])
        ->assertUnauthorized();
});

test('the checked draft is created like a normal idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    // This is exactly what the review form in the voice panel sends.
    $this->actingAs($user)->post('/ideas', [
        'title' => 'Start a YouTube cooking channel',
        'description' => 'I want to share simple home recipes on YouTube.',
        'status' => 'pending',
        'due_on' => '2027-01-31',
        'steps' => [
            ['description' => 'Pick a channel name', 'completed' => '0'],
            ['description' => 'Buy a phone tripod', 'completed' => '0'],
        ],
    ])->assertRedirect('/ideas');

    $idea = $user->ideas()->firstOrFail();

    expect($idea->title)->toBe('Start a YouTube cooking channel')
        ->and($idea->due_on->format('Y-m-d'))->toBe('2027-01-31')
        ->and($idea->steps->pluck('description')->all())->toBe(['Pick a channel name', 'Buy a phone tripod']);
});
