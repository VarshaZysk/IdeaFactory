<?php

use App\Models\Idea;
use App\Models\Step;
use App\Models\User;

test('an idea belongs to a user', function () {
    $idea = Idea::factory()->create();

    expect($idea->user)->toBeInstanceOf(User::class);
});

test('a user has many ideas', function () {
    $user = User::factory()->create();

    Idea::factory()->count(2)->create([
        'user_id' => $user->id,
    ]);

    expect($user->ideas)->toHaveCount(2);
});

test('an idea has many steps', function () {
    $idea = Idea::factory()->create();

    Step::factory()->count(2)->create([
        'idea_id' => $idea->id,
    ]);

    expect($idea->steps)->toHaveCount(2);
});

test('a step belongs to an idea', function () {
    $step = Step::factory()->create();

    expect($step->idea)->toBeInstanceOf(Idea::class);
});
