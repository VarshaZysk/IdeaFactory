<?php

use App\Ai\Agents\StepSuggester;
use App\Models\Idea;
use App\Models\Step;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Prompts\AgentPrompt;
use Tests\TestCase;

/**
 * Create an idea for the AI tests, optionally with some existing open steps.
 */
function ideaForAi(User $user, array $existingSteps = []): Idea
{
    $idea = Idea::factory()->create([
        'user_id' => $user->id,
        'title' => 'Launch a recipe blog',
    ]);

    foreach ($existingSteps as $description) {
        Step::factory()->create([
            'idea_id' => $idea->id,
            'description' => $description,
            'completed' => false,
        ]);
    }

    return $idea;
}

test('the AI suggests steps for an idea', function () {
    /** @var TestCase $this */
    StepSuggester::fake([
        ['steps' => ['Pick a blog name', 'Write the first recipe']],
    ]);

    $user = User::factory()->create();
    $idea = ideaForAi($user);

    $this->actingAs($user)
        ->post(route('step-suggestions.store', $idea))
        ->assertRedirect(route('idea.show', $idea))
        ->assertSessionHas('step_suggestions', ['Pick a blog name', 'Write the first recipe']);

    StepSuggester::assertPrompted(fn (AgentPrompt $prompt) => $prompt->contains('Launch a recipe blog'));
});

test('suggestions are shown on the idea page and nothing is saved yet', function () {
    /** @var TestCase $this */
    StepSuggester::fake([
        ['steps' => ['Pick a blog name', 'Write the first recipe']],
    ]);

    $user = User::factory()->create();
    $idea = ideaForAi($user);

    $this->actingAs($user)
        ->followingRedirects()
        ->post(route('step-suggestions.store', $idea))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ideas/Show')
            ->where('flash.step_suggestions', ['Pick a blog name', 'Write the first recipe']));

    expect($idea->steps()->count())->toBe(0);
});

test('the prompt includes the existing steps', function () {
    /** @var TestCase $this */
    StepSuggester::fake([
        ['steps' => ['Write the first recipe']],
    ]);

    $user = User::factory()->create();
    $idea = ideaForAi($user, ['Pick a blog name']);

    $this->actingAs($user)->post(route('step-suggestions.store', $idea));

    StepSuggester::assertPrompted(fn (AgentPrompt $prompt) => $prompt->contains('Pick a blog name'));
});

test('steps the idea already has are not suggested again', function () {
    /** @var TestCase $this */
    StepSuggester::fake([
        ['steps' => ['Write the first recipe', ' pick a blog name ', 'Share it with friends']],
    ]);

    $user = User::factory()->create();
    $idea = ideaForAi($user, ['Pick a blog name']);

    $this->actingAs($user)
        ->post(route('step-suggestions.store', $idea))
        ->assertSessionHas('step_suggestions', ['Write the first recipe', 'Share it with friends']);
});

test('a friendly error is shown when the AI fails', function () {
    /** @var TestCase $this */
    StepSuggester::fake(fn () => throw new RuntimeException('Provider is down'));

    $user = User::factory()->create();
    $idea = ideaForAi($user);

    $this->actingAs($user)
        ->post(route('step-suggestions.store', $idea))
        ->assertRedirect(route('idea.show', $idea))
        ->assertSessionHas('ai_error')
        ->assertSessionMissing('step_suggestions');
});

test('users are limited to 10 AI suggestions per hour', function () {
    /** @var TestCase $this */
    StepSuggester::fake(fn () => ['steps' => ['Something new']]);

    $user = User::factory()->create();
    $idea = ideaForAi($user);

    foreach (range(1, 10) as $i) {
        $this->actingAs($user)->post(route('step-suggestions.store', $idea));
    }

    $this->actingAs($user)
        ->post(route('step-suggestions.store', $idea))
        ->assertSessionHas('ai_error', fn (string $message) => str_contains($message, 'used all'));

    StepSuggester::assertPromptedTimes(10);
});

test('user cannot get suggestions for another users idea', function () {
    /** @var TestCase $this */
    StepSuggester::fake();

    $idea = ideaForAi(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->post(route('step-suggestions.store', $idea))
        ->assertForbidden();

    StepSuggester::assertNeverPrompted();
});

test('user can add the steps they picked', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = ideaForAi($user);

    $this->actingAs($user)
        ->post(route('step.store', $idea), [
            'steps' => ['Pick a blog name', 'Write the first recipe'],
        ])
        ->assertRedirect(route('idea.show', $idea))
        ->assertSessionHas('success', '2 steps added.');

    expect($idea->steps()->pluck('description')->all())
        ->toBe(['Pick a blog name', 'Write the first recipe'])
        ->and($idea->steps()->where('completed', true)->count())->toBe(0);
});

test('adding steps needs at least one step', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = ideaForAi($user);

    $this->actingAs($user)
        ->post(route('step.store', $idea), ['steps' => []])
        ->assertSessionHasErrors('steps');

    expect($idea->steps()->count())->toBe(0);
});

test('user cannot add steps to another users idea', function () {
    /** @var TestCase $this */
    $idea = ideaForAi(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->post(route('step.store', $idea), ['steps' => ['Sneaky step']])
        ->assertForbidden();

    expect($idea->steps()->count())->toBe(0);
});
