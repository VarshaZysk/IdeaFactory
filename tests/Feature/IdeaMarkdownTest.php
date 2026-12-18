<?php

use App\Models\Idea;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

test('can format a description using markdown', function () {
    $idea = Idea::factory()->make([
        'description' => 'This is **bold** text.',
    ]);

    expect($idea->formatted_description)
        ->toContain('<strong>bold</strong>');
});

test('markdown lists and links are rendered', function () {
    $idea = Idea::factory()->make([
        'description' => "- First step\n- Second step\n\n[Laravel](https://laravel.com)",
    ]);

    expect($idea->formatted_description)
        ->toContain('<li>First step</li>')
        ->toContain('<a href="https://laravel.com">Laravel</a>');
});

test('raw html in a description is stripped', function () {
    $idea = Idea::factory()->make([
        'description' => "<script>alert('hacked')</script>\n\nHello",
    ]);

    expect($idea->formatted_description)
        ->not->toContain('<script>')
        ->toContain('Hello');
});

test('javascript links are not allowed', function () {
    $idea = Idea::factory()->make([
        'description' => '[Click me](javascript:alert(1))',
    ]);

    expect($idea->formatted_description)
        ->not->toContain('javascript:');
});

test('an empty description formats to an empty string', function () {
    $idea = Idea::factory()->make([
        'description' => null,
    ]);

    expect(trim($idea->formatted_description))->toBe('');
});

test('the idea page shows the formatted description', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = Idea::factory()->create([
        'user_id' => $user->id,
        'description' => 'This is **bold** text.',
    ]);

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('idea.formatted_description', fn (string $html) => str_contains($html, '<strong>bold</strong>')));
});
