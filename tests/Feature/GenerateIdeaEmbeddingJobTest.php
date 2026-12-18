<?php

use App\Jobs\GenerateIdeaEmbedding;
use App\Models\Idea;
use App\Models\User;
use App\Services\IdeaSimilarity;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;
use Tests\TestCase;

test('creating an idea queues its embedding instead of running it in the request', function () {
    /** @var TestCase $this */
    Queue::fake([GenerateIdeaEmbedding::class]);

    $user = User::factory()->create();

    $this->actingAs($user)->post('/ideas', [
        'title' => 'Start a food blog',
        'status' => 'pending',
    ])->assertRedirect('/ideas');

    $idea = Idea::where('title', 'Start a food blog')->firstOrFail();

    Queue::assertPushed(GenerateIdeaEmbedding::class, fn (GenerateIdeaEmbedding $job) => $job->idea->is($idea));

    expect($idea->embedding)->toBeNull();
});

test('changing the words of an idea queues a new embedding', function () {
    /** @var TestCase $this */
    Queue::fake([GenerateIdeaEmbedding::class]);

    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id, 'title' => 'Old title']);
    $idea->forceFill(['embedding' => [0.1, 0.2]])->saveQuietly();

    $this->actingAs($user)->patch('/ideas/'.$idea->id, [
        'title' => 'New title',
        'status' => 'pending',
    ])->assertRedirect();

    Queue::assertPushed(GenerateIdeaEmbedding::class, fn (GenerateIdeaEmbedding $job) => $job->idea->is($idea));
});

test('changing only the status does not queue a new embedding', function () {
    /** @var TestCase $this */
    Queue::fake([GenerateIdeaEmbedding::class]);

    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id, 'title' => 'Same title', 'description' => null]);
    $idea->forceFill(['embedding' => [0.1, 0.2]])->saveQuietly();

    $this->actingAs($user)->patch('/ideas/'.$idea->id, [
        'title' => 'Same title',
        'status' => 'completed',
    ])->assertRedirect();

    Queue::assertNothingPushed();
});

test('the embedding job is a queued job', function () {
    expect(new GenerateIdeaEmbedding(Idea::factory()->make()))->toBeInstanceOf(ShouldQueue::class);
});

test('a provider failure makes the job fail so the queue can retry it', function () {
    /** @var TestCase $this */
    Embeddings::fake(fn () => throw new RuntimeException('Embeddings provider is down'));

    $idea = Idea::factory()->create();

    $run = fn () => (new GenerateIdeaEmbedding($idea))->handle(app(IdeaSimilarity::class));

    expect($run)->toThrow(RuntimeException::class, 'Embeddings provider is down');
});
