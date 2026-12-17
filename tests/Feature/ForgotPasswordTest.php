<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

test('the login page links to forgot password', function () {
    /** @var TestCase $this */
    $this->get('/login')
        ->assertOk()
        ->assertSee(route('password.request'));
});

test('the forgot password page is displayed', function () {
    /** @var TestCase $this */
    $this->get('/forgot-password')
        ->assertOk()
        ->assertSee('Forgot your password?');
});

test('a reset link is emailed to a registered user', function () {
    /** @var TestCase $this */
    Notification::fake();
    $user = User::factory()->create();

    $this->from('/forgot-password')
        ->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);
});

test('an unknown email gets the same message and no email is sent', function () {
    /** @var TestCase $this */
    Notification::fake();

    $this->from('/forgot-password')
        ->post('/forgot-password', ['email' => 'nobody@example.com'])
        ->assertSessionHas('status')
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});

test('the email must be valid', function () {
    /** @var TestCase $this */
    $this->post('/forgot-password', ['email' => 'not-an-email'])
        ->assertSessionHasErrors('email');
});

test('the reset page opens from the emailed link', function () {
    /** @var TestCase $this */
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee($user->email);

        return true;
    });
});

test('a user can choose a new password and sign in with it', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['password' => 'old-password']);
    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('login'));

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();

    $this->post('/login', ['email' => $user->email, 'password' => 'new-password'])
        ->assertRedirect(route('idea.index'));
    $this->assertAuthenticatedAs($user);
});

test('a reset link works only once', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $token = Password::createToken($user);
    $data = [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ];

    $this->post('/reset-password', $data)->assertRedirect(route('login'));

    $this->post('/reset-password', array_merge($data, [
        'password' => 'another-password',
        'password_confirmation' => 'another-password',
    ]))->assertSessionHasErrors('email');

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('a wrong token is rejected', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['password' => 'old-password']);

    $this->post('/reset-password', [
        'token' => 'made-up-token',
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

test('the new password must be confirmed and at least 8 characters', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');
});

test('signed in users cannot open forgot password', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())
        ->get('/forgot-password')
        ->assertRedirect();
});