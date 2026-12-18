<?php

namespace App\Jobs;

use App\Models\Idea;
use App\Services\IdeaSimilarity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Stores the "meaning" (embedding) of an idea.
 * It runs on the queue, so saving an idea never waits for the AI.
 *
 * A failed AI call is tried again (10 seconds, then 60 seconds later). If every try fails,
 * the idea is simply left without an embedding: it shows up in `php artisan queue:failed`,
 * and `php artisan ideas:embed` fills the gap later.
 */
class GenerateIdeaEmbedding implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** If the idea was deleted before the job ran, there is nothing to do. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Idea $idea) {}

    /**
     * Seconds to wait before each retry.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    /**
     * Laravel's service container hands us IdeaSimilarity automatically.
     */
    public function handle(IdeaSimilarity $similarity): void
    {
        $similarity->refresh($this->idea);
    }
}
