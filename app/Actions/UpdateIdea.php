<?php

namespace App\Actions;

use App\Jobs\GenerateIdeaEmbedding;
use App\Models\Idea;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateIdea
{
    public function handle(
        array $attributes,
        Idea $idea,
        ?UploadedFile $image = null
    ): Idea {
        $oldImage = $idea->featured_image;

        $idea = DB::transaction(function () use ($attributes, $idea, $image) {
            $steps = $attributes['steps'] ?? [];

            unset($attributes['steps']);

            if ($image) {
                $attributes['featured_image'] = $image->store('ideas', 'public');
            }

            $idea->update($attributes);

            $this->syncSteps($idea, $steps);

            return $idea;
        });

        // Delete the replaced file only after the database save succeeded.
        if ($image && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        // Only ask the AI again when the words changed (or there is no embedding yet).
        if ($idea->wasChanged(['title', 'description']) || $idea->embedding === null) {
            GenerateIdeaEmbedding::dispatch($idea);
        }

        return $idea;
    }

    /**
     * Make the idea's steps match the form, keeping the steps that stay.
     *  - a step with an id of THIS idea is updated in place (same id, same created date)
     *  - a step without an id (or with an id from another idea) is added as new
     *  - a step missing from the form is deleted
     *
     * @param  array<int, array{id?: int|null, description: string, completed: bool}>  $steps
     */
    private function syncSteps(Idea $idea, array $steps): void
    {
        $existing = $idea->steps()->get()->keyBy('id');

        $keptIds = collect($steps)
            ->pluck('id')
            ->filter(fn ($id) => $existing->has($id))
            ->all();

        $idea->steps()->whereNotIn('id', $keptIds)->delete();

        foreach ($steps as $step) {
            $attributes = Arr::only($step, ['description', 'completed']);
            $current = $existing->get($step['id'] ?? null);

            if ($current) {
                $current->update($attributes);
            } else {
                $idea->steps()->create($attributes);
            }
        }
    }
}
