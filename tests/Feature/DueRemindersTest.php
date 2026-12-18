<?php

use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use App\Notifications\DueDateReminder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    Notification::fake();
});

/**
 * An unfinished idea of this user that is due in $days days (0 = today, negative = overdue).
 */
function dueIdea(User $user, int $days): Idea
{
    return Idea::factory()->create([
        'user_id' => $user->id,
        'status' => IdeaStatus::InProgress,
        'due_on' => today()->addDays($days),
    ]);
}

/**
 * Puts a reminder for this idea in the user's bell (the real notification is faked above).
 * Returns the notification id.
 */
function storedReminder(User $user, Idea $idea): string
{
    $reminder = new DueDateReminder(collect([$idea]), collect());

    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => DueDateReminder::class,
        'data' => $reminder->toArray($user),
    ])->id;
}

/* ---------- Right away, when an idea is saved ---------- */

test('creating an idea due tomorrow reminds right away', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user)->post('/ideas', [
        'title' => 'Plan a trip',
        'status' => 'pending',
        'due_on' => today()->addDay()->toDateString(),
    ])->assertRedirect('/ideas');

    Notification::assertSentTo($user, DueDateReminder::class, fn (DueDateReminder $reminder) => $reminder->dueSoon->pluck('title')->all() === ['Plan a trip']);
    expect(Idea::where('title', 'Plan a trip')->first()->reminded_due_soon_at)->not->toBeNull();
});

test('creating an idea due next week does not remind yet', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user)->post('/ideas', [
        'title' => 'Later idea',
        'status' => 'pending',
        'due_on' => today()->addDays(7)->toDateString(),
    ]);

    Notification::assertNothingSent();
});

test('moving a due date to tomorrow reminds right away', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = dueIdea($user, 10);

    $this->actingAs($user)->patch('/ideas/'.$idea->id, [
        'title' => $idea->title,
        'status' => 'in_progress',
        'due_on' => today()->addDay()->toDateString(),
    ]);

    Notification::assertSentToTimes($user, DueDateReminder::class, 1);
});

test('saving an idea only reminds the person who saved it', function () {
    /** @var TestCase $this */
    $me = User::factory()->create();
    $someoneElse = User::factory()->create();
    dueIdea($someoneElse, 1);

    $this->actingAs($me)->post('/ideas', [
        'title' => 'My idea',
        'status' => 'pending',
        'due_on' => today()->addDay()->toDateString(),
    ]);

    Notification::assertSentTo($me, DueDateReminder::class);
    Notification::assertNotSentTo($someoneElse, DueDateReminder::class);
});

/* ---------- Clicking a reminder ---------- */

test('a reminder link made on another host still opens the idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = dueIdea($user, 1);
    $id = storedReminder($user, $idea);

    // e.g. made by the 9 am job as http://localhost:8000/... while you browse 127.0.0.1:8000
    $this->actingAs($user)
        ->post(route('notifications.open', ['notification' => $id, 'to' => 'http://some-other-host:8000/ideas/'.$idea->id]))
        ->assertRedirect(url('/ideas/'.$idea->id));
});

test('reminders store a short link that works on any host', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = dueIdea($user, 1);

    $this->artisan('ideas:due-reminders');

    Notification::assertSentTo($user, DueDateReminder::class, fn (DueDateReminder $reminder) => $reminder->items()->first()['url'] === '/ideas/'.$idea->id);
});

test('the bell links its reminder to the idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = dueIdea($user, 1);
    storedReminder($user, $idea);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertInertia(fn (Assert $page) => $page
            ->where('reminders.unread_count', 1)
            ->has('reminders.latest', 1)
            ->where('reminders.latest.0.open_url', fn (string $url) => str_contains(urldecode($url), 'to=/ideas/'.$idea->id)));
});
test('opening a reminder marks it as read', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = dueIdea($user, 1);
    $id = storedReminder($user, $idea);

    $this->actingAs($user)
        ->post(route('notifications.open', ['notification' => $id, 'to' => '/ideas/'.$idea->id]))
        ->assertRedirect(url('/ideas/'.$idea->id));

    expect($user->notifications()->find($id)->read_at)->not->toBeNull();
});

test('a link alone can not mark a reminder as read', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = dueIdea($user, 1);
    $id = storedReminder($user, $idea);

    $this->actingAs($user)
        ->get('/notifications/'.$id)
        ->assertMethodNotAllowed();

    expect($user->notifications()->find($id)->read_at)->toBeNull();
});

test('a reminder of another user can not be opened', function () {
    /** @var TestCase $this */
    $owner = User::factory()->create();
    $id = storedReminder($owner, dueIdea($owner, 1));

    $this->actingAs(User::factory()->create())
        ->post(route('notifications.open', ['notification' => $id]))
        ->assertNotFound();
});
