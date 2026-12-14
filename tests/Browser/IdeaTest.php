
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

    $page->fill(
        '#description',
        'Testing idea creation using Pest Browser.'
    );

    // Add actionable steps
    $page->fill('@new-step', 'Learn Laravel basics');
    $page->click('@submit-new-step-button');

    $page->fill('@new-step', 'Build a Laravel project');
    $page->click('@submit-new-step-button');

    // Add relevant links
    $page->fill('@new-link', 'https://laravel.com');
    $page->click('@submit-new-link-button');

    $page->fill('@new-link', 'https://laracasts.com');
    $page->click('@submit-new-link-button');

    // Select completed status
    $page->click('@button-status-completed');

    $page->click('Create idea');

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

    $page->assertSee('New idea');
});

test('user can open the edit idea modal', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = Idea::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    $page = visit('/ideas/'.$idea->id);

    $page->click('@edit-idea-button');

    $page->assertSee('Idea title');
});

test('user can update an idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = Idea::factory()->create([
        'user_id' => $user->id,
        'title' => 'Original idea title',
        'description' => 'Original idea description',
    ]);

    $idea->steps()->create([
        'description' => 'Original step',
    ]);

    $this->actingAs($user);

    $page = visit('/ideas/'.$idea->id);

    $page->click('@edit-idea-button');

    // Verify existing idea details are prefilled.
    $page->assertValue('#title', 'Original idea title');
    $page->assertValue('#description', 'Original idea description');
    $page->assertValue('input[name="status"]', 'pending');
    $page->assertValue(
        'input[name="steps[0][description]"]',
        'Original step'
    );

    // Update idea details.
    $page->fill('#title', 'Updated idea title');
    $page->fill('#description', 'Updated idea description');

    // Update the existing step.
    $page->fill(
        'input[name="steps[0][description]"]',
        'Updated step'
    );

    // Add a relevant link.
    $page->fill('@new-link', 'https://laravel.com');
    $page->click('@submit-new-link-button');

    // Change status.
    $page->click('@button-status-completed');

    $page->click('Update idea');

    $page->assertSee('Idea updated!');

    $this->assertDatabaseHas('ideas', [
        'id' => $idea->id,
        'title' => 'Updated idea title',
        'description' => 'Updated idea description',
        'status' => 'completed',
        'links' => json_encode([
            'https://laravel.com',
        ]),
        'user_id' => $user->id,
    ]);

    $this->assertDatabaseHas('steps', [
        'idea_id' => $idea->id,
        'description' => 'Updated step',
        'completed' => false,
    ]);
});
