<?php

use App\Models\Idea;
use App\Models\User;
use App\Services\IdeaSimilarity;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use Tests\TestCase;

/**
 * A tiny pretend "meaning model" for tests, with 3 dimensions:
 * [cooking, fitness, anything else]. Real embeddings have 768 numbers,
 * but the idea is the same: similar meaning = similar numbers.
 */
function meaningOf(string $text): array
{
    $text = strtolower($text);

    return match (true) {
        str_contains($text, 'food') || str_contains($text, 'recipe') || str_contains($text, 'cooking') => [1.0, 0.1, 0.0],
        str_contains($text, 'gym') || str_contains($text, 'fitness') || str_contains($text, 'workout') => [0.0, 1.0, 0.1],
        default => [0.1, 0.0, 1.0],
    };
}

function fakeMeanings(): void
{
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map('meaningOf', $prompt->inputs));
}

function ideaWithMeaning(User $user, string $title): Idea
{
    $idea = Idea::factory()->create([
        'user_id' => $user->id,
        'title' => $title,
        'description' => null,
    ]);

    $idea->forceFill(['embedding' => meaningOf($title)])->saveQuietly();

    return $idea;
}

test('cosine similarity is 1 for the same direction and 0 for unrelated', function () {
    expect(IdeaSimilarity::cosine([1, 0], [2, 0]))->toEqual(1.0)
        ->and(IdeaSimilarity::cosine([1, 0], [0, 1]))->toEqual(0.0)
        ->and(IdeaSimilarity::cosine([0, 0], [1, 1]))->toEqual(0.0);
});

test('creating an idea stores its embedding', function () {
    /** @var TestCase $this */
    fakeMeanings();

    $user = User::factory()->create();

    $this->actingAs($user)->post('/ideas', [
        'title' => 'Start a food blog',
        'description' => 'Share my recipes',
        'status' => 'pending',
    ])->assertRedirect('/ideas');

    $idea = Idea::where('title', 'Start a food blog')->firstOrFail();

    expect($idea->embedding)->toEqual([1.0, 0.1, 0.0]);
});

test('changing the title refreshes the embedding', function () {
    /** @var TestCase $this */
    fakeMeanings();

    $user = User::factory()->create();
    $idea = ideaWithMeaning($user, 'Start a food blog');

    $this->actingAs($user)->patch('/ideas/'.$idea->id, [
        'title' => 'Join a gym',
        'description' => '',
        'status' => 'pending',
    ]);

    expect($idea->fresh()->embedding)->toEqual([0.0, 1.0, 0.1]);
});

test('the idea page lists similar ideas but not unrelated ones', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithMeaning($user, 'Start a food blog');
    ideaWithMeaning($user, 'Recipe video channel');
    ideaWithMeaning($user, 'Train for a gym competition');

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertSee('data-test="similar-ideas"', false)
        ->assertSee('Recipe video channel')
        ->assertDontSee('Train for a gym competition');
});

test('similar ideas never include other users ideas', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $idea = ideaWithMeaning($user, 'Start a food blog');
    ideaWithMeaning(User::factory()->create(), 'Someone elses recipe app');

    $this->actingAs($user)
        ->get('/ideas/'.$idea->id)
        ->assertOk()
        ->assertDontSee('Someone elses recipe app')
        ->assertDontSee('data-test="similar-ideas"', false);
});

test('search finds ideas by meaning, not by matching words', function () {
    /** @var TestCase $this */
    fakeMeanings();

    $user = User::factory()->create();
    ideaWithMeaning($user, 'Start a food blog');
    ideaWithMeaning($user, 'Train for a gym competition');

    // "cooking" is not in either title, but it means the same as the food blog.
    $this->actingAs($user)
        ->get('/ideas?q=something+about+cooking')
        ->assertOk()
        ->assertSee('Start a food blog')
        ->assertDontSee('Train for a gym competition')
        ->assertSee('% match');
});

test('search falls back to word matching when the AI is unavailable', function () {
    /** @var TestCase $this */
    Embeddings::fake(fn () => throw new RuntimeException('Embeddings provider is down'));

    $user = User::factory()->create();
    ideaWithMeaning($user, 'Start a food blog');
    ideaWithMeaning($user, 'Train for a gym competition');

    $this->actingAs($user)
        ->get('/ideas?q=food')
        ->assertOk()
        ->assertSee('Start a food blog')
        ->assertDontSee('Train for a gym competition')
        ->assertSee('plain word matches');
});

test('the ideas:embed command fills in missing embeddings', function () {
    /** @var TestCase $this */
    fakeMeanings();

    $user = User::factory()->create();
    Idea::factory()->count(2)->create(['user_id' => $user->id]);

    $this->artisan('ideas:embed')->assertSuccessful();

    expect(Idea::whereNull('embedding')->count())->toBe(0);
});