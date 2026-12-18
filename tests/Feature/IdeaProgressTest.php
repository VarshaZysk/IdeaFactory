<?php

use App\IdeaStatus;
use App\Models\Idea;
use App\Models\Step;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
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
        ->assertInertia(fn (Assert $page) => $page
            ->where('ideas.0.steps_count', 2)
            ->where('ideas.0.completed_steps_count', 1)
            ->where('ideas.0.progress', 50)
            ->where('ideas.0.next_step', 'Step 2'));
});

test('ideas page says when all steps are done', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    ideaWithSteps([true, true], $user);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ideas.0.steps_count', 2)
            ->where('ideas.0.completed_steps_count', 2)
            ->where('ideas.0.next_step', null));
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
        // The page picks "Up next" from the steps, so they must arrive in order with their state.
        ->assertInertia(fn (Assert $page) => $page
            ->where('idea.steps.0.description', 'Step 1')
            ->where('idea.steps.0.completed', true)
            ->where('idea.steps.1.description', 'Step 2')
            ->where('idea.steps.1.completed', false)
            ->where('idea.steps.2.description', 'Step 3')
            ->where('idea.steps.2.completed', false));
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
        ->assertInertia(fn (Assert $page) => $page
            ->where('ideas.0.status.value', 'completed')
            ->where('ideas.0.next_step', null));
});

test('the bulb stays off when all steps are done but the idea is not completed', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    ideaWithSteps([true, true], $user); // status is still pending

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ideas.0.status.value', 'pending')
            ->where('ideas.0.steps_count', 2)
            ->where('ideas.0.next_step', null));
});

test('the idea page asks to complete the idea when all steps are done', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, true], $user);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('idea.status.value', 'pending')
            ->where('idea.steps.0.completed', true)
            ->where('idea.steps.1.completed', true));
});

test('the idea page does not ask while steps are left', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, false], $user);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('idea.status.value', 'pending')
            ->where('idea.steps.1.completed', false));
});

test('the idea page does not ask when the idea is already completed', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithSteps([true, true], $user);
    $idea->update(['status' => IdeaStatus::Completed]);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('idea.status.value', 'completed'));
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
        ->assertInertia(fn (Assert $page) => $page->where('ideas.0.status.value', 'in_progress'));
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
        ->assertInertia(fn (Assert $page) => $page->where('ideas.0.status.value', 'pending'));
});
