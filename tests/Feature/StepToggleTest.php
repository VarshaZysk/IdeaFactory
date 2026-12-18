<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('a step can be ticked in the background and the reply is JSON', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $step = $idea->steps()->create(['description' => 'Write the plan', 'completed' => false]);

    $this->actingAs($user)
        ->patchJson(route('step.update', $step), ['completed' => true])
        ->assertOk()
        ->assertJson(['id' => $step->id, 'completed' => true]);

    expect($step->fresh()->completed)->toBeTrue();
});

test('a step can be unticked in the background', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $step = $idea->steps()->create(['description' => 'Write the plan', 'completed' => true]);

    $this->actingAs($user)
        ->patchJson(route('step.update', $step), ['completed' => false])
        ->assertOk()
        ->assertJson(['completed' => false]);

    expect($step->fresh()->completed)->toBeFalse();
});

test('sending the same state twice keeps it, instead of flipping it back', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $step = $idea->steps()->create(['description' => 'Write the plan', 'completed' => false]);

    $this->actingAs($user)->patchJson(route('step.update', $step), ['completed' => true]);
    $this->actingAs($user)->patchJson(route('step.update', $step), ['completed' => true]);

    expect($step->fresh()->completed)->toBeTrue();
});

test('a normal form post without a value still flips the step', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $step = $idea->steps()->create(['description' => 'Write the plan', 'completed' => false]);

    $this->actingAs($user)
        ->from(route('idea.show', $idea))
        ->patch(route('step.update', $step))
        ->assertRedirect(route('idea.show', $idea));

    expect($step->fresh()->completed)->toBeTrue();
});

test('another user cannot tick a step in the background', function () {
    /** @var TestCase $this */
    $idea = Idea::factory()->create();
    $step = $idea->steps()->create(['description' => 'Private step', 'completed' => false]);

    $this->actingAs(User::factory()->create())
        ->patchJson(route('step.update', $step), ['completed' => true])
        ->assertForbidden();

    expect($step->fresh()->completed)->toBeFalse();
});
