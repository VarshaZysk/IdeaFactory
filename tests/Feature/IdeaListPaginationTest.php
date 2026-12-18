<?php

use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

test('the ideas list shows 12 ideas per page', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    Idea::factory()->count(14)->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('ideas', 12)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 2)
            ->where('pagination.prev_url', null)
            ->whereNot('pagination.next_url', null));
});

test('the second page has the rest and no ideas repeat', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    Idea::factory()->count(14)->create(['user_id' => $user->id]);

    $firstPage = collect($this->actingAs($user)->get('/ideas')->viewData('page')['props']['ideas'])->pluck('id');

    $this->actingAs($user)
        ->get('/ideas?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('ideas', 2)
            ->where('pagination.current_page', 2)
            ->where('pagination.next_url', null)
            ->whereNot('pagination.prev_url', null));

    $secondPage = collect($this->actingAs($user)->get('/ideas?page=2')->viewData('page')['props']['ideas'])->pluck('id');

    expect($firstPage->intersect($secondPage))->toBeEmpty()
        ->and($firstPage->merge($secondPage))->toHaveCount(14);
});

test('page links keep the status filter', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    Idea::factory()->count(13)->create(['user_id' => $user->id, 'status' => IdeaStatus::Completed]);
    Idea::factory()->count(3)->create(['user_id' => $user->id, 'status' => IdeaStatus::Pending]);

    $this->actingAs($user)
        ->get('/ideas?status=completed')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('ideas', 12)
            ->where('pagination.last_page', 2)
            ->where('pagination.next_url', fn ($url) => str_contains($url, 'status=completed')));
});

test('a short list has no pagination links', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    Idea::factory()->count(3)->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get('/ideas')
        ->assertInertia(fn (Assert $page) => $page
            ->has('ideas', 3)
            ->where('pagination.last_page', 1));
});

test('the plain list does not load the heavy embedding column', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    Idea::factory()->count(2)->create(['user_id' => $user->id]);

    DB::enableQueryLog();

    $this->actingAs($user)->get('/ideas')->assertOk();

    $ideaQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $sql) => str_contains($sql, 'from "ideas"') && str_contains($sql, 'select'));

    expect($ideaQueries)->not->toBeEmpty();
    // "select *" would pull the embedding too, so the list must name its columns.
    $ideaQueries->each(fn (string $sql) => expect($sql)->not->toContain('"ideas".*')->not->toContain('embedding'));
});
