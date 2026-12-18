<?php

use App\Models\Idea;
use App\Models\User;
use App\Services\IdeaSimilarity;
use Inertia\Testing\AssertableInertia as Assert;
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
        ->assertInertia(fn (Assert $page) => $page
            ->has('similarIdeas', 1)
            ->where('similarIdeas.0.title', 'Recipe video channel'));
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
        ->assertInertia(fn (Assert $page) => $page
            ->has('ideas', 1)
            ->where('ideas.0.title', 'Start a food blog')
            ->where('searchFallback', false)
            ->has('scores', 1));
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
        ->assertInertia(fn (Assert $page) => $page
            ->has('ideas', 1)
            ->where('ideas.0.title', 'Start a food blog')
            ->where('searchFallback', true));
});

test('the ideas:embed command fills in missing embeddings', function () {
    /** @var TestCase $this */
    fakeMeanings();

    $user = User::factory()->create();
    Idea::factory()->count(2)->create(['user_id' => $user->id]);

    $this->artisan('ideas:embed')->assertSuccessful();

    expect(Idea::whereNull('embedding')->count())->toBe(0);
});

/* ---------- Only really related ideas ---------- */

/**
 * An idea with a hand-picked embedding, so the test controls its score exactly.
 */
function ideaWithVector(User $user, string $title, array $vector): Idea
{
    $idea = Idea::factory()->create(['user_id' => $user->id, 'title' => $title, 'description' => null]);
    $idea->forceFill(['embedding' => $vector])->saveQuietly();

    return $idea;
}

test('a loosely related idea is hidden when a much better match exists', function () {
    /** @var TestCase $this */
    // The search "cooking" points straight along the first number.
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(fn () => [1.0, 0.0, 0.0], $prompt->inputs));

    $user = User::factory()->create();
    ideaWithVector($user, 'Home kitchen vlog', [1.0, 0.0, 0.0]);       // score 1.00
    ideaWithVector($user, 'Morning run club', [0.7, 0.71, 0.0]);        // score ~0.70: above 0.62, but far below the best

    $this->actingAs($user)
        ->get('/ideas?q=cooking')
        ->assertOk()
        ->assertSee('Home kitchen vlog')
        ->assertDontSee('Morning run club');
});

test('ideas that contain the searched word are always shown', function () {
    /** @var TestCase $this */
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(fn () => [1.0, 0.0, 0.0], $prompt->inputs));

    $user = User::factory()->create();
    ideaWithVector($user, 'Start a recipe blog', [1.0, 0.0, 0.0]);
    ideaWithVector($user, 'Food truck business plan', [0.0, 0.0, 1.0]);  // meaning score 0, but says "food"
    ideaWithVector($user, 'Learn the guitar', [0.0, 1.0, 0.0]);

    $this->actingAs($user)
        ->get('/ideas?q=food')
        ->assertOk()
        ->assertSee('Start a recipe blog')
        ->assertSee('Food truck business plan')
        ->assertDontSee('Learn the guitar');
});

test('nothing unrelated shows up when no idea is close', function () {
    /** @var TestCase $this */
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(fn () => [1.0, 0.0, 0.0], $prompt->inputs));

    $user = User::factory()->create();
    ideaWithVector($user, 'Learn the guitar', [0.0, 1.0, 0.0]);

    $this->actingAs($user)
        ->get('/ideas?q=food')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('ideas', 0)
            ->where('search', 'food'));
});

test('the search cut-offs can be tuned from config', function () {
    /** @var TestCase $this */
    config(['ideas.search.min_score' => 0.5, 'ideas.search.max_gap' => 0.5]);
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(fn () => [1.0, 0.0, 0.0], $prompt->inputs));

    $user = User::factory()->create();
    ideaWithVector($user, 'Home kitchen vlog', [1.0, 0.0, 0.0]);
    ideaWithVector($user, 'Morning run club', [0.7, 0.71, 0.0]);

    $this->actingAs($user)
        ->get('/ideas?q=cooking')
        ->assertSee('Home kitchen vlog')
        ->assertSee('Morning run club');
});

test('only topic words are used for word matches', function () {
    expect(IdeaSimilarity::topicWords('Something about FOOD, and a gym!'))->toBe(['food', 'gym']);
});

test('an idea found only by its word says word match', function () {
    /** @var TestCase $this */
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(fn () => [1.0, 0.0, 0.0], $prompt->inputs));

    $user = User::factory()->create();
    $idea = ideaWithVector($user, 'Food truck business plan', [0.0, 0.0, 1.0]);

    // A score under 50 is shown as "word match" instead of a percentage.
    $this->actingAs($user)
        ->get('/ideas?q=food')
        ->assertInertia(fn (Assert $page) => $page
            ->where('ideas.0.title', 'Food truck business plan')
            ->where('scores.'.$idea->id, fn (int $score) => $score < 50));
});

test('emptying the search box goes back to all ideas', function () {
    /** @var TestCase $this */
    fakeMeanings();
    $user = User::factory()->create();
    ideaWithMeaning($user, 'Start a food blog');

    // While searching, the box knows where "all ideas" is (and keeps the status filter).
    $this->actingAs($user)
        ->get('/ideas?q=food&status=pending')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('search', 'food')
            ->where('status', 'pending'));

    // Without a search there is nothing to clear.
    $this->actingAs($user)
        ->get('/ideas')
        ->assertInertia(fn (Assert $page) => $page
            ->where('search', '')
            ->where('status', null));
});

test('submitting an empty search shows all ideas', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    ideaWithMeaning($user, 'Start a food blog');
    ideaWithMeaning($user, 'Train for a gym competition');

    $this->actingAs($user)
        ->get('/ideas?q=')
        ->assertOk()
        ->assertSee('Start a food blog')
        ->assertSee('Train for a gym competition')
        ->assertDontSee('data-test="search-summary"', false);
});

test('searching beyond the hourly limit skips the AI and uses word matching', function () {
    /** @var TestCase $this */
    $aiCalls = 0;

    Embeddings::fake(function (EmbeddingsPrompt $prompt) use (&$aiCalls) {
        $aiCalls++;

        return array_map('meaningOf', $prompt->inputs);
    });

    $user = User::factory()->create();
    ideaWithMeaning($user, 'Start a food blog');
    ideaWithMeaning($user, 'Train for a gym competition');

    foreach (range(1, 30) as $attempt) {
        $this->actingAs($user)->get('/ideas?q=food')->assertOk();
    }

    expect($aiCalls)->toBe(30);

    $this->actingAs($user)
        ->get('/ideas?q=food')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('ideas', 1)
            ->where('ideas.0.title', 'Start a food blog')
            ->where('searchFallback', true));

    expect($aiCalls)->toBe(30);
});

test('one users search limit does not affect another user', function () {
    /** @var TestCase $this */
    fakeMeanings();

    $busyUser = User::factory()->create();
    $otherUser = User::factory()->create();
    ideaWithMeaning($otherUser, 'Start a food blog');

    foreach (range(1, 31) as $attempt) {
        $this->actingAs($busyUser)->get('/ideas?q=food')->assertOk();
    }

    $this->actingAs($otherUser)
        ->get('/ideas?q=cooking')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('searchFallback', false)
            ->has('ideas', 1));
});
