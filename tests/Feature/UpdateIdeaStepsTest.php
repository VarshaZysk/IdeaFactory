<?php

use App\Jobs\GenerateIdeaEmbedding;
use App\Models\Idea;
use App\Models\Step;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

beforeEach(function () {
    Bus::fake([GenerateIdeaEmbedding::class]);
});

function updateIdeaWithSteps(TestCase $test, User $user, Idea $idea, array $steps)
{
    return $test->actingAs($user)->patch('/ideas/'.$idea->id, [
        'title' => $idea->title,
        'status' => 'pending',
        'steps' => $steps,
    ]);
}

test('steps that stay keep their id when the idea is saved', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $step = Step::factory()->create(['idea_id' => $idea->id, 'description' => 'Sketch', 'completed' => false]);

    updateIdeaWithSteps($this, $user, $idea, [
        ['id' => $step->id, 'description' => 'Sketch the logo', 'completed' => true],
    ])->assertRedirect();

    expect($idea->steps()->count())->toBe(1);

    $saved = $idea->steps()->firstOrFail();

    expect($saved->id)->toBe($step->id)
        ->and($saved->description)->toBe('Sketch the logo')
        ->and($saved->completed)->toBeTrue();
});

test('steps left out of the form are deleted', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $keep = Step::factory()->create(['idea_id' => $idea->id]);
    $drop = Step::factory()->create(['idea_id' => $idea->id]);

    updateIdeaWithSteps($this, $user, $idea, [
        ['id' => $keep->id, 'description' => $keep->description, 'completed' => $keep->completed],
    ]);

    expect($idea->steps()->pluck('id')->all())->toBe([$keep->id]);
    $this->assertModelMissing($drop);
});

test('new steps are added after the existing ones', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $existing = Step::factory()->create(['idea_id' => $idea->id, 'description' => 'First']);

    updateIdeaWithSteps($this, $user, $idea, [
        ['id' => $existing->id, 'description' => 'First', 'completed' => false],
        ['description' => 'Second', 'completed' => false],
    ]);

    expect($idea->steps()->pluck('description')->all())->toBe(['First', 'Second'])
        ->and($idea->steps()->first()->id)->toBe($existing->id);
});

test('a step id from another idea is never touched', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $otherStep = Step::factory()->create(['description' => 'Not yours', 'completed' => false]);

    updateIdeaWithSteps($this, $user, $idea, [
        ['id' => $otherStep->id, 'description' => 'Hijacked', 'completed' => true],
    ])->assertRedirect();

    expect($otherStep->fresh()->description)->toBe('Not yours')
        ->and($otherStep->fresh()->idea_id)->not->toBe($idea->id)
        ->and($idea->steps()->pluck('description')->all())->toBe(['Hijacked']);
});

test('creating an idea ignores any step ids that are sent', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user)->post('/ideas', [
        'title' => 'Run a 10k',
        'status' => 'pending',
        'steps' => [['id' => 999, 'description' => 'Buy shoes', 'completed' => false]],
    ])->assertRedirect('/ideas');

    $idea = Idea::where('title', 'Run a 10k')->firstOrFail();

    expect($idea->steps()->pluck('description')->all())->toBe(['Buy shoes'])
        ->and($idea->steps()->first()->id)->not->toBe(999);
});
