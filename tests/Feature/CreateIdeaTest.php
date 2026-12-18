
<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('user can create an idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user);

    $page = visit('/ideas');

    $page->click('@create-idea-button');

    $page->fill('#title', 'My First Automated Idea');
    $page->fill('description', 'Testing idea creation using Pest Browser.');

    // Add first step
    $page->fill('@new-step', 'Learn Laravel basics');
    $page->click('@submit-new-step-button');

    // Add second step
    $page->fill('@new-step', 'Build a Laravel project');
    $page->click('@submit-new-step-button');

    // Add links
    $page->fill('@new-link', 'https://laravel.com');
    $page->click('@submit-new-link-button');

    $page->fill('@new-link', 'https://laracasts.com');
    $page->click('@submit-new-link-button');

    $page->click('@button-status-completed');
    $page->click('Create idea');

    // Inertia saves in the background (no full page load), so wait for the flash message.
    $page->assertSee('Idea created!');

    $this->assertDatabaseHas('ideas', [
        'title' => 'My First Automated Idea',
        'description' => 'Testing idea creation using Pest Browser.',
        'status' => 'completed',
        'user_id' => $user->id,
        'links' => json_encode([
            'https://laravel.com',
            'https://laracasts.com',
        ]),
    ]);

    $idea = Idea::where('title', 'My First Automated Idea')
        ->where('user_id', $user->id)
        ->firstOrFail();

    expect($idea->steps)->toHaveCount(2);

    // Verify both steps were saved
    $this->assertDatabaseHas('steps', [
        'idea_id' => $idea->id,
        'description' => 'Learn Laravel basics',
    ]);

    $this->assertDatabaseHas('steps', [
        'idea_id' => $idea->id,
        'description' => 'Build a Laravel project',
    ]);

    $page->assertSee('New idea');
});
