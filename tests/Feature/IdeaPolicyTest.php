<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('the owner can view, update and delete their idea', function (string $ability) {
    $owner = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $owner->id]);

    expect($owner->can($ability, $idea))->toBeTrue();
})->with(['view', 'update', 'delete']);

test('another user can not view, update or delete the idea', function (string $ability) {
    $idea = Idea::factory()->create();
    $stranger = User::factory()->create();

    expect($stranger->can($ability, $idea))->toBeFalse();
})->with(['view', 'update', 'delete']);

test('guests are sent to the login page from every idea route', function (string $method, string $uri) {
    /** @var TestCase $this */
    $idea = Idea::factory()->create();

    $this->call($method, str_replace('{idea}', (string) $idea->id, $uri))
        ->assertRedirect('/login');
})->with([
    ['GET', '/ideas'],
    ['POST', '/ideas'],
    ['POST', '/ideas/draft'],
    ['GET', '/ideas/{idea}'],
    ['PATCH', '/ideas/{idea}'],
    ['DELETE', '/ideas/{idea}'],
    ['PATCH', '/ideas/{idea}/complete'],
    ['POST', '/ideas/{idea}/steps'],
    ['POST', '/ideas/{idea}/step-suggestions'],
    ['POST', '/logout'],
]);

test('the idea routes keep their names', function (string $name, string $uri) {
    $idea = Idea::factory()->create();

    $parameters = str_contains($uri, '{idea}') ? ['idea' => $idea] : [];

    expect(route($name, $parameters, false))->toBe(str_replace('{idea}', (string) $idea->id, $uri));
})->with([
    ['idea.index', '/ideas'],
    ['idea.store', '/ideas'],
    ['idea.show', '/ideas/{idea}'],
    ['idea.update', '/ideas/{idea}'],
    ['idea.destroy', '/ideas/{idea}'],
    ['idea.complete', '/ideas/{idea}/complete'],
]);
