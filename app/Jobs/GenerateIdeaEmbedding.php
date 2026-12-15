<?php

namespace App\Jobs;

use App\Models\Idea;
use App\Services\IdeaSimilarity;
use Illuminate\Foundation\Bus\Dispatchable;
use Throwable;

/**
 * Stores the "meaning" (embedding) of an idea.
 * Dispatched after the response is sent, so saving an idea never waits for the AI.
 */
class GenerateIdeaEmbedding
{
    use Dispatchable;

    public function __construct(public Idea $idea) {}

    /**
     * Laravel's service container hands us IdeaSimilarity automatically.
     */
    public function handle(IdeaSimilarity $similarity): void
    {
        try {
            $similarity->refresh($this->idea);
        } catch (Throwable $e) {
            // The idea is already saved; a missing embedding only means it
            // won't show up in "similar" or meaning search until `php artisan ideas:embed`.
            report($e);
        }
    }
}