<?php

namespace App\Actions;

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
        return DB::transaction(function () use ($attributes, $idea, $image) {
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
    }
}
