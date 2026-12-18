<?php

use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

function ideaDueIn(User $user, ?int $days, IdeaStatus $status = IdeaStatus::InProgress): Idea
{
    return Idea::factory()->create([
        'user_id' => $user->id,
        'status' => $status,
        'due_on' => $days === null ? null : today()->addDays($days),
    ]);
}

test('an idea can be created with a due date', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())->post('/ideas', [
        'title' => 'Run a 10k',
        'status' => 'pending',
        'due_on' => '2027-01-31',
    ])->assertRedirect('/ideas');

    expect(Idea::where('title', 'Run a 10k')->firstOrFail()->due_on->format('Y-m-d'))->toBe('2027-01-31');
});

test('the due date is optional', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())->post('/ideas', [
        'title' => 'No rush',
        'status' => 'pending',
        'due_on' => '',
    ])->assertSessionHasNoErrors();

    expect(Idea::where('title', 'No rush')->firstOrFail()->due_on)->toBeNull();
});

test('the due date must be a real date', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())->post('/ideas', [
        'title' => 'Bad date',
        'status' => 'pending',
        'due_on' => 'not-a-date',
    ])->assertSessionHasErrors('due_on');
});

test('editing an idea can change its due date', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = ideaDueIn($user, 5);

    $this->actingAs($user)->patch('/ideas/'.$idea->id, [
        'title' => $idea->title,
        'status' => 'in_progress',
        'due_on' => '2027-03-01',
    ]);

    expect($idea->fresh()->due_on->format('Y-m-d'))->toBe('2027-03-01');
});

test('the badge wording follows the date', function (int $days, string $label) {
    /** @var TestCase $this */
    $this->freezeTime();

    $user = User::factory()->create();
    $idea = ideaDueIn($user, $days);

    $this->actingAs($user)->get('/ideas')->assertOk()->assertSee($label);
    $this->actingAs($user)->get('/ideas/'.$idea->id)->assertOk()->assertSee($label);
})->with([
    'overdue' => [-3, 'Overdue by 3 days'],
    'today' => [0, 'Due today'],
    'tomorrow' => [1, 'Due tomorrow'],
    'this week' => [5, 'Due in 5 days'],
]);

test('a completed idea is never shown as overdue', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $user = User::factory()->create();
    ideaDueIn($user, -10, IdeaStatus::Completed);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ideas.0.due.state', 'done')
            ->where('ideas.0.due.label', fn (string $label) => ! str_contains($label, 'Overdue')));
});

test('ideas without a due date show no badge', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    ideaDueIn($user, null);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('ideas.0.due', null));
});

test('the edit form is filled with the existing due date', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = ideaDueIn($user, null);
    $idea->update(['due_on' => '2027-02-14']);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('idea.due_on', '2027-02-14'));
});
