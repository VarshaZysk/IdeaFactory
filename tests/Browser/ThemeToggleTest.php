<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('the app starts in dark mode', function () {
    visit('/login')
        ->assertAttribute('html[data-theme]', 'data-theme', 'dark')
        ->assertAttribute('@theme-toggle', 'aria-checked', 'true')
        ->assertScript('getComputedStyle(document.body).backgroundColor', 'rgb(28, 20, 13)');
});

test('the header switch changes the colours and back again', function () {
    $page = visit('/login');

    $page->click('@theme-toggle')
        ->assertAttribute('html[data-theme]', 'data-theme', 'light')
        ->assertAttribute('@theme-toggle', 'aria-checked', 'false')
        ->assertScript('getComputedStyle(document.body).backgroundColor', 'rgb(228, 220, 207)');

    $page->click('@theme-toggle')
        ->assertAttribute('html[data-theme]', 'data-theme', 'dark')
        ->assertScript('getComputedStyle(document.body).backgroundColor', 'rgb(28, 20, 13)');
});

test('the chosen theme is remembered on other pages', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user);

    visit('/ideas')
        ->click('@theme-toggle')
        ->navigate('/ideas/'.$idea->id)
        ->assertAttribute('html[data-theme]', 'data-theme', 'light')
        ->assertAttribute('@theme-toggle', 'aria-checked', 'false');
});
