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
