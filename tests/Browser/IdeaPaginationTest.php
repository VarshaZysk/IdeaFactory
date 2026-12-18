<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('the page links move between pages of ideas', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    Idea::factory()->count(13)->create(['user_id' => $user->id]);

    $this->actingAs($user);

    $page = visit('/ideas');

    $page->assertSee('Page 1 of 2')
        ->click('@next-page')
        ->assertSee('Page 2 of 2')
        ->click('@previous-page')
        ->assertSee('Page 1 of 2')
        ->assertNoJavaScriptErrors();
});
