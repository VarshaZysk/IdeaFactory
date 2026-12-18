<?php

use App\Models\Idea;
use App\Models\Step;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

test('the ideas page is an Inertia page with the shared nav data', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['name' => 'Asha']);
    Idea::factory()->create(['user_id' => $user->id, 'title' => 'Mine']);
    Idea::factory()->create(['title' => 'Someone elses']);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ideas/Index')
            ->where('auth.user.name', 'Asha')
            ->where('reminders.unread_count', 0)
            ->has('ideas', 1)
            ->where('ideas.0.title', 'Mine'));
});

test('guests are sent to login instead of an Inertia page', function () {
    /** @var TestCase $this */
    $idea = Idea::factory()->create();

    $this->get('/ideas')->assertRedirect('/login');
    $this->get('/ideas/'.$idea->id)->assertRedirect('/login');
});

test('the success message is shared after saving an idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user)
        ->followingRedirects()
        ->post('/ideas', ['title' => 'Run a 10k', 'status' => 'pending'])
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ideas/Index')
            ->where('flash.success', 'Idea created!'));
});

test('validation errors come back as Inertia errors', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())
        ->withHeaders(['X-Inertia' => 'true', 'Referer' => url('/ideas')])
        ->post('/ideas', ['title' => '', 'status' => 'pending'])
        ->assertRedirect('/ideas')
        ->assertSessionHasErrors('title');
});

test('ticking a step from an Inertia request redirects back instead of returning JSON', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $step = Step::factory()->create(['idea_id' => $idea->id, 'completed' => false]);

    $this->actingAs($user)
        ->withHeaders(['X-Inertia' => 'true', 'Referer' => url('/ideas/'.$idea->id)])
        ->patch('/steps/'.$step->id, ['completed' => true])
        ->assertRedirect('/ideas/'.$idea->id);

    expect($step->fresh()->completed)->toBeTrue();
});

test('a missing page shows the Inertia error page with a 404 status', function () {
    /** @var TestCase $this */
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404));
});

test('opening someone elses idea shows the error page with a 403 status', function () {
    /** @var TestCase $this */
    $idea = Idea::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get('/ideas/'.$idea->id)
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 403));
});

test('the profile page is an Inertia page for signed in users only', function () {
    /** @var TestCase $this */
    $this->get('/profile/edit')->assertRedirect('/login');
});
