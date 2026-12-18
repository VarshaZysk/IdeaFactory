<?php

namespace App\Actions;

use App\Jobs\GenerateIdeaEmbedding;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateIdea
{
    public function handle(
        User $user,
        array $validated,
        ?UploadedFile $image = null
    ): Idea {
        $idea = DB::transaction(function () use ($user, $validated, $image) {
            // New steps never come with an id, even if the form sent one.
            $steps = array_map(
                fn (array $step) => Arr::only($step, ['description', 'completed']),
                $validated['steps'] ?? []
            );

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
        GenerateIdeaEmbedding::dispatch($idea);

        return $idea;
    }
}
