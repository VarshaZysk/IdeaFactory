<?php

namespace App\Support;

use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use App\Notifications\DueDateReminder;
use Illuminate\Support\Collection;

/**
 * Finds unfinished ideas that are due today/tomorrow or overdue, and sends each
 * user ONE reminder listing them (email + bell).
 *
 * Used in two places:
 *  - every morning at 9:00 for everyone  → php artisan ideas:due-reminders
 *  - right after a user saves an idea   → only that user's ideas
 *
 * Every idea is reminded at most twice: once when it is due, once if it slips past.
 */
class DueReminders
{
    /**
     * @param  int|null  $userId  only this user's ideas, or null for everyone
     * @return int how many users got a reminder
     */
    public function send(?int $userId = null): int
    {
        $today = today()->toDateString();
        $tomorrow = today()->addDay()->toDateString();

        // Unfinished ideas with a due date, with their step counts and next step loaded.
        $openIdeas = fn () => Idea::query()
            ->withProgress()
            ->where('status', '!=', IdeaStatus::Completed->value)
            ->whereNotNull('due_on')
            ->when($userId, fn ($query) => $query->where('user_id', $userId));

        // Due today or tomorrow, and not reminded yet.
        $dueSoon = $openIdeas()
            ->whereNull('reminded_due_soon_at')
            ->whereDate('due_on', '>=', $today)
            ->whereDate('due_on', '<=', $tomorrow)
            ->get();

        // Past the due date, and not reminded about that yet.
        $overdue = $openIdeas()
            ->whereNull('reminded_overdue_at')
            ->whereDate('due_on', '<', $today)
            ->get();

        $userIds = $dueSoon->pluck('user_id')->merge($overdue->pluck('user_id'))->unique();

        if ($userIds->isEmpty()) {
            return 0;
        }

        // One reminder per user, with only their own ideas.
        foreach (User::whereIn('id', $userIds)->get() as $user) {
            $user->notify(new DueDateReminder(
                dueSoon: $dueSoon->where('user_id', $user->id)->values(),
                overdue: $overdue->where('user_id', $user->id)->values(),
            ));
        }

        // Remember what we reminded about. A plain query update does not fire
        // model events, so the "due date changed" reset in Idea is not triggered.
        $this->markReminded($dueSoon, 'reminded_due_soon_at');
        $this->markReminded($overdue, 'reminded_overdue_at');

        return $userIds->count();
    }

    private function markReminded(Collection $ideas, string $column): void
    {
        if ($ideas->isNotEmpty()) {
            Idea::whereKey($ideas->modelKeys())->update([$column => now()]);
        }
    }
}
