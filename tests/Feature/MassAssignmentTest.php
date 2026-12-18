<?php

use App\Models\Idea;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Tests\TestCase;

test('an idea cannot be given to another user through mass assignment', function () {
    /** @var TestCase $this */
    $owner = User::factory()->create();
    $attacker = User::factory()->create();

    $create = fn () => $attacker->ideas()->create([
        'title' => 'Mine',
        'status' => 'pending',
        'user_id' => $owner->id,
    ]);

    expect($create)->toThrow(MassAssignmentException::class);
    expect(Idea::count())->toBe(0);
});

test('a step cannot be moved to another idea through mass assignment', function () {
    /** @var TestCase $this */
    $idea = Idea::factory()->create();
    $otherIdea = Idea::factory()->create();

    $create = fn () => $idea->steps()->create([
        'description' => 'Sketch the logo',
        'idea_id' => $otherIdea->id,
    ]);

    expect($create)->toThrow(MassAssignmentException::class);
});

test('a user cannot be created with a protected column through mass assignment', function () {
    /** @var TestCase $this */
    $create = fn () => User::create([
        'name' => 'Asha',
        'email' => 'asha@example.com',
        'password' => 'password',
        'email_verified_at' => now(),
    ]);

    expect($create)->toThrow(MassAssignmentException::class);
});

test('steps can still be added to an idea with their description and state', function () {
    /** @var TestCase $this */
    $idea = Idea::factory()->create();

    $idea->steps()->createMany([
        ['description' => 'Sketch the logo', 'completed' => false],
        ['description' => 'Pick a name', 'completed' => true],
    ]);

    expect($idea->steps()->pluck('completed', 'description')->all())->toBe([
        'Sketch the logo' => false,
        'Pick a name' => true,
    ]);
});
