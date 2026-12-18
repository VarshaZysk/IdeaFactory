<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

test('registration page is displayed', function () {
    /** @var TestCase $this */
    $response = $this->get('/register');

    $response->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
});

test('a user can register successfully', function () {
    /** @var TestCase $this */
    $response = $this->post('/register', [
        'name' => 'Varsha',
        'email' => 'varsha@example.com',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('idea.index'));
    $this->assertAuthenticated();

    $this->assertDatabaseHas('users', [
        'email' => 'varsha@example.com',
    ]);
});

test('name is required', function () {
    /** @var TestCase $this */
    $response = $this->post('/register', [
        'name' => '',
        'email' => 'varsha@example.com',
        'password' => 'password123',
    ]);

    $response->assertSessionHasErrors('name');
});

test('email must be valid', function () {
    /** @var TestCase $this */
    $response = $this->post('/register', [
        'name' => 'Varsha',
        'email' => 'invalid-email',
        'password' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('email must be unique', function () {
    /** @var TestCase $this */
    User::factory()->create([
        'email' => 'varsha@example.com',
    ]);

    $response = $this->post('/register', [
        'name' => 'Varsha',
        'email' => 'varsha@example.com',
        'password' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('password must be at least 8 characters', function () {
    /** @var TestCase $this */
    $response = $this->post('/register', [
        'name' => 'Varsha',
        'email' => 'varsha@example.com',
        'password' => '123',
    ]);

    $response->assertSessionHasErrors('password');
});

test('registration is blocked after too many attempts in a minute', function () {
    /** @var TestCase $this */
    foreach (range(1, 5) as $attempt) {
        $this->post('/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
        ])->assertSessionHasErrors(['name', 'email', 'password']);
    }

    $this->post('/register', [
        'name' => 'Asha Rao',
        'email' => 'asha@example.com',
        'password' => 'password123',
    ])->assertStatus(429);

    $this->assertDatabaseMissing('users', ['email' => 'asha@example.com']);
});
