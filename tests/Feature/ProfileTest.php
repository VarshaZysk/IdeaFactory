<?php

use App\Models\User;
use App\Notifications\EmailChanged;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

test('guests are redirected to login from the edit profile page', function () {
    /** @var TestCase $this */
    $this->get('/profile/edit')
        ->assertRedirect('/login');
});

test('a signed in user sees their current details on the edit page', function () {
    /** @var TestCase $this */
    $user = User::factory()->create([
        'name' => 'Varsha',
        'email' => 'varsha@example.com',
    ]);

    $this->actingAs($user)
        ->get('/profile/edit')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Profile/Edit')
            ->where('profile.name', 'Varsha')
            ->where('profile.email', 'varsha@example.com'));
});

test('a user can update their name', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['name' => 'Old Name']);

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => 'New Name',
            'email' => $user->email,
        ])
        ->assertRedirect('/profile/edit')
        ->assertSessionHas('success', 'Profile updated.');

    expect($user->fresh()->name)->toBe('New Name');
});

test('leaving the password blank keeps the current password', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['password' => 'old-password']);

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

test('a user can change their password', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['password' => 'old-password']);

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('the new password must be confirmed', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'something-else',
        ])
        ->assertSessionHasErrors('password');
});

test('the email cannot belong to another user', function () {
    /** @var TestCase $this */
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => 'taken@example.com',
        ])
        ->assertSessionHasErrors('email');
});

test('changing the email saves it and notifies the original address', function () {
    /** @var TestCase $this */
    Notification::fake();

    $user = User::factory()->create(['email' => 'old@example.com']);

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => 'new@example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->email)->toBe('new@example.com');

    Notification::assertSentOnDemand(
        EmailChanged::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'old@example.com'
    );
});

test('no notification is sent when the email stays the same', function () {
    /** @var TestCase $this */
    Notification::fake();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => 'Another Name',
            'email' => $user->email,
        ]);

    Notification::assertNothingSent();
});
