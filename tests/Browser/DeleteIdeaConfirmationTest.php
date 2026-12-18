<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('deleting an idea asks in an in-app dialog and keeps the idea on cancel', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->for($user)->create(['title' => 'Start a food blog']);

    $this->actingAs($user);

    $page = visit(route('idea.show', $idea));

    $page->click('@delete-idea-button')
        ->assertSee('Delete this idea?')
        ->assertSeeIn('@confirm-message', 'Start a food blog')
        ->click('@confirm-cancel')
        ->assertDontSee('Delete this idea?')
        ->assertNoJavaScriptErrors();

    expect(Idea::find($idea->id))->not->toBeNull();
});

test('confirming in the dialog deletes the idea and returns to the list', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->for($user)->create(['title' => 'Start a food blog']);

    $this->actingAs($user);

    $page = visit(route('idea.show', $idea));

    $page->click('@delete-idea-button')
        ->click('@confirm-accept')
        ->assertPathIs('/ideas')
        ->assertNoJavaScriptErrors();

    expect(Idea::find($idea->id))->toBeNull();
});
