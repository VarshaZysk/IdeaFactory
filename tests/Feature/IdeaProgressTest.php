<?php

use App\IdeaStatus;
use App\Models\Idea;
use App\Models\Step;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Create an idea with steps in this order, true = completed.
 * Example: ideaWithSteps([true, false, false]) makes 1 done step and 2 open steps.
 */
function ideaWithSteps(array $completed, ?User $user = null): Idea
{
    $idea = Idea::factory()->create($user ? ['user_id' => $user->id] : []);

    foreach ($completed as $index => $isDone) {
        Step::factory()->create([
            'idea_id' => $idea->id,
            'description' => 'Step '.($index + 1),
            'completed' => $isDone,
        ]);
    }

    return $idea;
}

/* ---------- Progress and next step ---------- */

test('next step is the first step that is not completed', function () {
    $idea = ideaWithSteps([true, false, false]);

    expect($idea->nextStep)->toBeInstanceOf(Step::class)
        ->and($idea->nextStep->description)->toBe('Step 2');
});

test('next step is null when every step is completed', function () {
    $idea = ideaWithSteps([true, true]);

    expect($idea->nextStep)->toBeNull();
});

test('next step is null when the idea has no steps', function () {
    $idea = Idea::factory()->create();

    expect($idea->nextStep)->toBeNull();
});

test('withProgress loads step counts, percentage and next step', function () {
    $idea = ideaWithSteps([true, true, true, false]);

    $loaded = Idea::query()->withProgress()->findOrFail($idea->id);

    expect($loaded->steps_count)->toBe(4)
        ->and($loaded->completed_steps_count)->toBe(3)
        ->and($loaded->progress)->toBe(75)
        ->and($loaded->relationLoaded('nextStep'))->toBeTrue()
        ->and($loaded->nextStep->description)->toBe('Step 4');
});

test('progress works without withProgress too', function () {
    $idea = ideaWithSteps([true, false]);

    expect(Idea::findOrFail($idea->id)->progress)->toBe(50);
});

test('progress is 0 when the idea has no steps', function () {
    $idea = Idea::factory()->create();

    expect($idea->progress)->toBe(0);
});

test('ideas page shows progress and the next step on each card', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    ideaWithSteps([true, false], $user);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertSee('1/2 steps')
        ->assertSee('50%')
        ->assertSee('Up next')
        ->assertSee('Step 2');
});

test('ideas page says when all steps are done', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    ideaWithSteps([true, true], $user);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertSee('All steps done');
});

test('ideas page runs the same number of queries for 2 ideas or 10 ideas', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $countQueries = function () use ($user): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($user)->get('/ideas')->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    foreach (range(1, 2) as $i) {
        ideaWithSteps([true, false, false], $user);
    }
    $withTwoIdeas = $countQueries();

    foreach (range(1, 8) as $i) {
        ideaWithSteps([true, false, false], $user);
    }
    $withTenIdeas = $countQueries();

    // No N+1: adding ideas must not add queries.
    expect($withTenIdeas)->toBe($withTwoIdeas);
});

test('idea page marks the next step', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, false, false], $user);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
                // Every step has an "Up next" badge in the HTML (Alpine moves it when you tick),
        // but only the first open step's badge starts visible: data-next="yes".
        ->assertSeeInOrder([
            'Step 1', 'data-next="no"',
            'Step 2', 'data-next="yes"',
            'Step 3', 'data-next="no"',
        ], false);
});

/* ---------- Completed = lit bulb, and the "Mark as completed" prompt ---------- */

test('a completed idea shows the lit bulb', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, true], $user);
    $idea->update(['status' => IdeaStatus::Completed]);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertSee('data-test="status-bulb-lit"', false)
        ->assertSee('All steps done. This idea is fully lit.');
});

test('the bulb stays off when all steps are done but the idea is not completed', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    ideaWithSteps([true, true], $user); // status is still pending

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertDontSee('data-test="status-bulb-lit"', false)
        ->assertSee('Ready to mark as completed');
});

test('the idea page asks to complete the idea when all steps are done', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, true], $user);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertSee('data-test="ready-to-complete" data-ready="yes"', false);
});

test('the idea page does not ask while steps are left', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, false], $user);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertSee('data-test="ready-to-complete" data-ready="no"', false);
});

test('the idea page does not ask when the idea is already completed', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, true], $user);
    $idea->update(['status' => IdeaStatus::Completed]);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertDontSee('data-test="ready-to-complete"', false)
        ->assertSee('data-test="status-bulb-lit"', false);
});

test('user can mark their idea as completed', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, true], $user);

    $this->actingAs($user)
        ->patch(route('idea.complete', $idea))
        ->assertRedirect(route('idea.show', $idea));

    expect($idea->fresh()->status)->toBe(IdeaStatus::Completed);
});

test('user cannot complete another users idea', function () {
    /** @var TestCase $this */
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $idea = ideaWithSteps([true, true], $owner);

    $this->actingAs($otherUser)
        ->patch(route('idea.complete', $idea))
        ->assertForbidden();

    expect($idea->fresh()->status)->toBe(IdeaStatus::Pending);
});

/* ---------- Bulb per status: off, flickering, lit ---------- */

test('an in progress idea has a flickering bulb', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    Idea::factory()->create([
        'user_id' => $user->id,
        'status' => IdeaStatus::InProgress,
    ]);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertSee('data-test="status-bulb-flicker"', false)
        ->assertDontSee('data-test="status-bulb-lit"', false);
});

test('a pending idea has its bulb off', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    Idea::factory()->create([
        'user_id' => $user->id,
        'status' => IdeaStatus::Pending,
    ]);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertSee('data-test="status-bulb-off"', false)
        ->assertDontSee('data-test="status-bulb-flicker"', false)
        ->assertDontSee('data-test="status-bulb-lit"', false);
});