<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * The props every Inertia page receives (the nav needs the user and the bell).
     * Closures keep them lazy: nothing is queried unless an Inertia page is rendered.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn () => $request->user()
                ? ['user' => ['name' => $request->user()->name]]
                : null,
            'reminders' => fn () => $request->user()
                ? $this->reminders($request)
                : null,
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'status' => $request->session()->get('status'),
                'ai_error' => $request->session()->get('ai_error'),
                'step_suggestions' => $request->session()->get('step_suggestions'),
            ],
        ];
    }

    /**
     * The bell: how many are unread, and the latest five reminders.
     *
     * @return array{unread_count: int, latest: array<int, array<string, mixed>>}
     */
    private function reminders(Request $request): array
    {
        $user = $request->user();

        return [
            'unread_count' => $user->unreadNotifications()->count(),
            'latest' => $user->notifications()
                ->latest()
                ->take(5)
                ->get()
                ->map(fn (DatabaseNotification $notification) => $this->reminder($notification))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reminder(DatabaseNotification $notification): array
    {
        $items = collect($notification->data['items'] ?? []);

        // Opening a reminder marks it read, then goes to the idea.
        $openUrl = fn (?string $to) => route('notifications.open', [
            'notification' => $notification->id,
            'to' => $to ?? '',
        ]);

        return [
            'id' => $notification->id,
            'read' => $notification->read_at !== null,
            'summary' => $notification->data['summary'] ?? 'Reminder',
            // The heading opens the first idea in the reminder (most reminders have just one).
            'open_url' => $openUrl($items->first()['url'] ?? null),
            'created_at_human' => $notification->created_at->diffForHumans(),
            'items' => $items->map(fn (array $item) => [
                'label' => $item['label'],
                'title' => $item['title'],
                'next' => $item['next'],
                'overdue' => ($item['state'] ?? '') === 'overdue',
                'open_url' => $openUrl($item['url']),
            ])->all(),
        ];
    }
}
