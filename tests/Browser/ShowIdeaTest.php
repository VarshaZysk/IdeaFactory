<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('user can view their own idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = Idea::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    $page = visit('/ideas/'.$idea->id);

    $page->assertSee($idea->title);
});

test('guest cannot view an idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = Idea::factory()->create([
        'user_id' => $user->id,
    ]);

    $page = visit('/ideas/'.$idea->id);

    $page->assertPathIs('/login');
});

test('user cannot view an idea they did not create', function () {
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

test('ticking the last step offers to complete the idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id, 'status' => 'pending']);
    $step = $idea->steps()->create(['description' => 'Only step', 'completed' => false]);

    $this->actingAs($user);

    $page = visit('/ideas/'.$idea->id);

    $page->click('@step-checkbox')
        ->assertSee('Mark this idea as completed?')
        ->assertNoJavaScriptErrors();

    expect($step->fresh()->completed)->toBeTrue();
});
