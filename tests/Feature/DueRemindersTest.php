<?php

use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use App\Notifications\DueDateReminder;
use Illuminate\Console\Scheduling\Schedule;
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

/* ---------- The morning command: php artisan ideas:due-reminders ---------- */

test('the command reminds everyone with ideas due today or tomorrow', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    dueIdea($first, 0);
    dueIdea($second, 1);

    $this->artisan('ideas:due-reminders')
        ->expectsOutput('Sent reminders to 2 user(s).')
        ->assertSuccessful();

    Notification::assertSentTo($first, DueDateReminder::class);
    Notification::assertSentTo($second, DueDateReminder::class);
});

test('the command says so when nothing is due', function () {
    dueIdea(User::factory()->create(), 5);

    $this->artisan('ideas:due-reminders')
        ->expectsOutput('No ideas are due. No reminders sent.')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

test('the command sends one reminder per user, listing overdue ideas before due ones', function () {
    $user = User::factory()->create();
    $dueTomorrow = dueIdea($user, 1);
    $late = dueIdea($user, -3);
    dueIdea($user, 0);

    $this->artisan('ideas:due-reminders')->expectsOutput('Sent reminders to 1 user(s).');

    Notification::assertSentToTimes($user, DueDateReminder::class, 1);
    Notification::assertSentTo($user, DueDateReminder::class, function (DueDateReminder $reminder) use ($late, $dueTomorrow) {
        return $reminder->overdue->modelKeys() === [$late->id]
            && $reminder->dueSoon->contains('id', $dueTomorrow->id)
            && $reminder->dueSoon->count() === 2
            && $reminder->items()->first()['state'] === 'overdue';
    });
});

test('the command only reminds about unfinished ideas that have a due date', function () {
    $user = User::factory()->create();
    Idea::factory()->create(['user_id' => $user->id, 'status' => IdeaStatus::Completed, 'due_on' => today()]);
    Idea::factory()->create(['user_id' => $user->id, 'status' => IdeaStatus::InProgress, 'due_on' => null]);
    dueIdea($user, 2);

    $this->artisan('ideas:due-reminders');

    Notification::assertNothingSent();
});

test('the command never repeats a reminder for the same idea and stage', function () {
    $user = User::factory()->create();
    $idea = dueIdea($user, 1);

    $this->artisan('ideas:due-reminders');
    $this->artisan('ideas:due-reminders')->expectsOutput('No ideas are due. No reminders sent.');

    Notification::assertSentToTimes($user, DueDateReminder::class, 1);
    expect($idea->fresh()->reminded_due_soon_at)->not->toBeNull()
        ->and($idea->fresh()->reminded_overdue_at)->toBeNull();
});

test('an idea is reminded once when due and once more when it slips past its date', function () {
    $user = User::factory()->create();
    $idea = dueIdea($user, 1);

    $this->artisan('ideas:due-reminders');

    $this->travel(3)->days();
    $this->artisan('ideas:due-reminders');
    $this->artisan('ideas:due-reminders');

    Notification::assertSentToTimes($user, DueDateReminder::class, 2);
    expect($idea->fresh()->reminded_overdue_at)->not->toBeNull();
});

test('a new due date gets its own reminder', function () {
    $user = User::factory()->create();
    $idea = dueIdea($user, 1);

    $this->artisan('ideas:due-reminders');

    $idea->update(['due_on' => today()->addDay()->addWeek()]);
    expect($idea->fresh()->reminded_due_soon_at)->toBeNull();

    $idea->update(['due_on' => today()->addDay()]);
    $this->artisan('ideas:due-reminders');

    Notification::assertSentToTimes($user, DueDateReminder::class, 2);
});

test('a reminder only lists the ideas of the user it is sent to', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $mine = dueIdea($me, 1);
    $theirs = dueIdea($other, 1);

    $this->artisan('ideas:due-reminders');

    Notification::assertSentTo($me, DueDateReminder::class, fn (DueDateReminder $reminder) => $reminder->dueSoon->modelKeys() === [$mine->id]);
    Notification::assertSentTo($other, DueDateReminder::class, fn (DueDateReminder $reminder) => $reminder->dueSoon->modelKeys() === [$theirs->id]);
});

test('a reminder tells the user what is due and the next step', function () {
    $user = User::factory()->create(['name' => 'Asha']);
    $idea = dueIdea($user, 1);
    $idea->steps()->create(['description' => 'Take photos of three dishes', 'completed' => false]);

    $this->artisan('ideas:due-reminders');

    Notification::assertSentTo($user, DueDateReminder::class, function (DueDateReminder $reminder) use ($user, $idea) {
        $mail = $reminder->toMail($user);

        return $reminder->subject() === "{$idea->title} is due tomorrow"
            && $mail->greeting === 'Hi Asha,'
            && in_array('Next step: Take photos of three dishes', $mail->introLines, true)
            && $reminder->via($user) === ['mail', 'database'];
    });
});

test('the command is scheduled every morning', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'ideas:due-reminders'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 9 * * *');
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
