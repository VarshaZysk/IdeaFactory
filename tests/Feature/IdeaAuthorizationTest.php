<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('user cannot view another users idea', function () {
    /** @var TestCase $this */

    $owner = User::factory()->create();
    $anotherUser = User::factory()->create();

    $idea = Idea::factory()->create([
        'user_id' => $owner->id,
    ]);

    $this->actingAs($anotherUser)
        ->get('/ideas/'.$idea->id)
        ->assertForbidden();
});

test('user cannot delete another users idea', function () {
    /** @var TestCase $this */

    $owner = User::factory()->create();
    $anotherUser = User::factory()->create();

    $idea = Idea::factory()->create([
        'user_id' => $owner->id,
    ]);

    $this->actingAs($anotherUser)
        ->delete('/ideas/'.$idea->id)
        ->assertForbidden();

    $this->assertDatabaseHas('ideas', [
        'id' => $idea->id,
    ]);
});

test('user cannot toggle a step on another users idea', function () {
    /** @var TestCase $this */

    $owner = User::factory()->create();
    $anotherUser = User::factory()->create();

    $idea = Idea::factory()->create([
        'user_id' => $owner->id,
    ]);

    $step = $idea->steps()->create([
        'description' => 'Private step',
        'completed' => false,
    ]);

    $this->actingAs($anotherUser)
        ->patch('/steps/'.$step->id)
        ->assertForbidden();

    expect($step->fresh()->completed)->toBeFalsy();
});