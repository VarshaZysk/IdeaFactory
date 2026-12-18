<?php

namespace App\Http\Resources;

use App\IdeaStatus;
use App\Models\Idea;
use App\Support\DueLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * An idea as the React pages need it.
 * The cards (index) use the progress counts; the idea page also loads the steps.
 *
 * @mixin Idea
 */
class IdeaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isCompleted = $this->status === IdeaStatus::Completed;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'excerpt' => $this->description
                ? Str::limit(strip_tags($this->formatted_description), 160)
                : null,
            // Already Markdown-rendered with raw HTML and unsafe links stripped (see Idea).
            'formatted_description' => $this->description ? $this->formatted_description : null,
            'featured_image_url' => $this->featured_image
                ? asset('storage/'.$this->featured_image)
                : null,
            'links' => $this->links ?? [],
            'due_on' => $this->due_on?->format('Y-m-d'),
            'due' => $this->due_on ? $this->dueBadge($isCompleted) : null,
            'created_at' => $this->created_at->format('M d, Y'),
            'updated_at_human' => $this->updated_at->diffForHumans(),
            'progress' => $this->progress,
            'steps_count' => $this->whenCounted('steps'),
            'completed_steps_count' => $this->whenCounted('completed_steps'),
            'next_step' => $this->whenLoaded('nextStep', fn () => $this->nextStep?->description),
            'steps' => $this->whenLoaded('steps', fn () => $this->steps
                ->map(fn ($step) => [
                    'id' => $step->id,
                    'description' => $step->description,
                    'completed' => (bool) $step->completed,
                ])
                ->values()
                ->all()),
        ];
    }

    /**
     * The due badge words come from one place (DueLabel), shared with the reminders.
     * Completed ideas never show as overdue.
     *
     * @return array{state: string, label: string}
     */
    private function dueBadge(bool $isCompleted): array
    {
        if ($isCompleted) {
            return ['state' => 'done', 'label' => DueLabel::plain($this->due_on)];
        }

        $due = DueLabel::for($this->due_on);

        return ['state' => $due['state'], 'label' => $due['label']];
    }
}
