<?php

namespace App\Actions;

use App\Jobs\GenerateIdeaEmbedding;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CreateIdea
{
    public function handle(
        User $user,
        array $validated,
        ?UploadedFile $image = null
    ): Idea {
        $idea = DB::transaction(function () use ($user, $validated, $image) {
            $steps = $validated['steps'] ?? [];

            unset($validated['steps']);

            if ($image) {
                $validated['featured_image'] = $image->store('ideas', 'public');
            }

            $idea = $user->ideas()->create($validated);

            $idea->steps()->createMany($steps);

            return $idea;
        });

        // Work out the idea's "meaning" after the page has been sent,
        // so the user never waits for the AI.
        GenerateIdeaEmbedding::dispatchAfterResponse($idea);

        return $idea;
    }
}