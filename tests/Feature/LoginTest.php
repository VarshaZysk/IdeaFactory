<?php

use App\Models\User;
use Tests\TestCase;

test('login page is displayed', function () {
    /** @var TestCase $this */
    $this->get('/login')->assertOk();
});

test('a user can log in and is sent to their ideas', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['password' => 'password123']);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ])->assertRedirect(route('idea.index'));

    $this->assertAuthenticatedAs($user);
});

test('a user cannot log in with the wrong password', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['password' => 'password123']);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
});

test('login is blocked after too many attempts in a minute', function () {
    /** @var TestCase $this */
    $user = User::factory()->create(['password' => 'password123']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('password');
    }

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ])->assertStatus(429);

    $this->assertGuest();
});
