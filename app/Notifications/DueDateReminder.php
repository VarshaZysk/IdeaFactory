<?php

namespace App\Notifications;

use App\Models\Idea;
use App\Support\DueLabel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * "Start a food blog is due tomorrow. Next step: Take photos of three dishes."
 *
 * One reminder per user, listing their due ideas with progress and next step.
 * Sent by email AND saved for the bell in the app (the "database" channel).
 */
class DueDateReminder extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Idea>  $dueSoon  due today or tomorrow
     * @param  Collection<int, Idea>  $overdue  past the due date
     */
    public function __construct(
        public Collection $dueSoon,
        public Collection $overdue,
    ) {}

    /**
     * Email + the bell in the app.
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subject())
            ->greeting('Hi '.$notifiable->name.',');

        foreach ($this->items() as $item) {
            $mail->line("**{$item['title']}**: {$item['label']}")
                ->line($item['progress'])
                ->line($item['next']);
        }

        return $mail
            ->action('Open your ideas', route('idea.index'))
            ->line('One small step today keeps the light on.');
    }

    /**
     * What the bell stores and shows.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'summary' => $this->subject(),
            'items' => $this->items()->all(),
        ];
    }

    /**
     * "Start a food blog is due tomorrow", or "2 ideas are due soon", or "1 overdue and 1 due soon".
     */
    public function subject(): string
    {
        $items = $this->items();

        if ($items->count() === 1) {
            $item = $items->first();

            return $item['state'] === 'overdue'
                ? "{$item['title']} is overdue"
                : "{$item['title']} is ".lcfirst($item['label']);
        }

        $overdue = $this->overdue->count();
        $soon = $this->dueSoon->count();

        return match (true) {
            $overdue > 0 && $soon > 0 => "{$overdue} overdue and {$soon} due soon",
            $overdue > 0 => "{$overdue} ideas are overdue",
            default => "{$soon} ideas are due soon",
        };
    }

    /**
     * One entry per idea: overdue first, then due soon.
     *
     * @return Collection<int, array{title: string, label: string, state: string, progress: string, next: string, url: string}>
     */
    public function items(): Collection
    {
        return $this->overdue->concat($this->dueSoon)
            ->map(function (Idea $idea) {
                $due = DueLabel::for($idea->due_on);
                $total = $idea->steps_count ?? $idea->steps()->count();
                $done = $idea->completed_steps_count ?? $idea->steps()->where('completed', true)->count();

                return [
                    'title' => $idea->title,
                    'label' => $due['label'],
                    'state' => $due['state'],
                    'progress' => $total > 0
                        ? "You're {$idea->progress}% there ({$done} of {$total} steps)."
                        : 'No steps yet.',
                    'next' => match (true) {
                        $idea->nextStep !== null => "Next step: {$idea->nextStep->description}",
                        $total > 0 => 'All steps are done. Mark it as completed?',
                        default => 'Add a first step to get started.',
                    },
                    'url' => route('idea.show', $idea, false), // "/ideas/45": works on any host
                ];
            })
            ->values();
    }
}
