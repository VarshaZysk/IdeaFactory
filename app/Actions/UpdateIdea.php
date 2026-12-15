<?php

namespace App\Actions;

use App\Jobs\GenerateIdeaEmbedding;
use App\Models\Idea;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UpdateIdea
{
    public function handle(
        array $attributes,
        Idea $idea,
        ?UploadedFile $image = null
    ): Idea {
        $idea = DB::transaction(function () use ($attributes, $idea, $image) {
            $steps = $attributes['steps'] ?? [];

            unset($attributes['steps']);

            if ($image) {
                $attributes['featured_image'] = $image->store('ideas', 'public');
            }

            $idea->update($attributes);

            $idea->steps()->delete();

            $idea->steps()->createMany($steps);

            return $idea;
        });

        // Only ask the AI again when the words changed (or there is no embedding yet).
        if ($idea->wasChanged(['title', 'description']) || $idea->embedding === null) {
            GenerateIdeaEmbedding::dispatchAfterResponse($idea);
        }

        return $idea;
    }
}