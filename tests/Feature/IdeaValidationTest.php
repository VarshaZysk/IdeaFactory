<?php

use App\Models\Idea;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

test('an idea needs a title and a status', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())
        ->post('/ideas', [])
        ->assertSessionHasErrors(['title', 'status']);

    expect(Idea::count())->toBe(0);
});

test('an idea status must be one of the known statuses', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())
        ->post('/ideas', ['title' => 'Run a 10k', 'status' => 'archived'])
        ->assertSessionHasErrors('status');

    expect(Idea::count())->toBe(0);
});

test('every step needs a description', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())
        ->post('/ideas', [
            'title' => 'Run a 10k',
            'status' => 'pending',
            'steps' => [['description' => '', 'completed' => false]],
        ])
        ->assertSessionHasErrors('steps.0.description');
});

test('every link must be a valid url', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())
        ->post('/ideas', [
            'title' => 'Run a 10k',
            'status' => 'pending',
            'links' => ['not a url'],
        ])
        ->assertSessionHasErrors('links.0');
});

test('updating an idea follows the same rules as creating one', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id, 'title' => 'Original']);

    $this->actingAs($user)
        ->patch('/ideas/'.$idea->id, ['title' => '', 'status' => 'archived'])
        ->assertSessionHasErrors(['title', 'status']);

    expect($idea->fresh()->title)->toBe('Original');
});

test('another users update is refused before the input is even validated', function () {
    /** @var TestCase $this */
    $owner = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $owner->id, 'title' => 'Original']);

    $this->actingAs(User::factory()->create())
        ->patch('/ideas/'.$idea->id, ['title' => '', 'status' => 'archived'])
        ->assertForbidden();

    expect($idea->fresh()->title)->toBe('Original');
});

test('two ideas can not be created at the same moment by the same user', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    // Another request of this user is still busy creating an idea.
    $busy = Cache::lock('create-idea:'.$user->id, 10);
    expect($busy->get())->toBeTrue();

    $this->actingAs($user)
        ->post('/ideas', ['title' => 'Double click', 'status' => 'pending'])
        ->assertRedirect(route('idea.index'));

    expect(Idea::count())->toBe(0);

    $busy->release();

    $this->actingAs($user)
        ->post('/ideas', ['title' => 'Double click', 'status' => 'pending'])
        ->assertRedirect(route('idea.index'));

    expect(Idea::count())->toBe(1);
});

test('the creation lock of one user does not block another user', function () {
    /** @var TestCase $this */
    $busyUser = User::factory()->create();
    $otherUser = User::factory()->create();

    Cache::lock('create-idea:'.$busyUser->id, 10)->get();

    $this->actingAs($otherUser)
        ->post('/ideas', ['title' => 'Mine', 'status' => 'pending'])
        ->assertRedirect(route('idea.index'));

    expect(Idea::where('user_id', $otherUser->id)->count())->toBe(1);
});
