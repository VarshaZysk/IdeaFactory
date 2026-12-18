<?php

use App\Models\Idea;
use App\Models\User;
use Tests\TestCase;

test('clicking create twice at once creates only one idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user);

    $page = visit('/ideas');

    $page->click('@create-idea-button')
        ->fill('#title', 'Double click idea');

    // Two clicks in the same instant, before the page has had time to disable the button.
    $page->script("const button = document.querySelector('#title').form.querySelector('button[type=submit]'); button.click(); button.click();");

    $page->assertSee('Idea created!')
        ->assertNoJavaScriptErrors();

    expect(Idea::where('title', 'Double click idea')->count())->toBe(1);
});
