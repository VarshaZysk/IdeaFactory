<?php

use App\Jobs\GenerateIdeaEmbedding;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

beforeEach(function () {
    Storage::fake('public');
    Bus::fake([GenerateIdeaEmbedding::class]);
});

test('an idea can be created with an image', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user)->post('/ideas', [
        'title' => 'Food truck',
        'status' => 'pending',
        'image' => UploadedFile::fake()->image('truck.jpg'),
    ])->assertRedirect('/ideas');

    $idea = Idea::where('title', 'Food truck')->firstOrFail();

    Storage::disk('public')->assertExists($idea->featured_image);
});

test('an idea can be created without an image', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())->post('/ideas', [
        'title' => 'Food truck',
        'status' => 'pending',
    ])->assertRedirect('/ideas');

    expect(Idea::where('title', 'Food truck')->firstOrFail()->featured_image)->toBeNull();
});

test('a file that is not an image is rejected', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())->post('/ideas', [
        'title' => 'Food truck',
        'status' => 'pending',
        'image' => UploadedFile::fake()->create('notes.html', 10, 'text/html'),
    ])->assertSessionHasErrors('image');

    expect(Idea::count())->toBe(0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('an image larger than 2 MB is rejected', function () {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())->post('/ideas', [
        'title' => 'Food truck',
        'status' => 'pending',
        'image' => UploadedFile::fake()->image('huge.jpg')->size(2049),
    ])->assertSessionHasErrors('image');

    expect(Idea::count())->toBe(0);
});

test('replacing an image deletes the old file', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $oldPath = UploadedFile::fake()->image('old.jpg')->store('ideas', 'public');
    $idea = Idea::factory()->create(['user_id' => $user->id, 'featured_image' => $oldPath]);

    $this->actingAs($user)->patch('/ideas/'.$idea->id, [
        'title' => $idea->title,
        'status' => 'pending',
        'image' => UploadedFile::fake()->image('new.jpg'),
    ])->assertRedirect();

    $newPath = $idea->fresh()->featured_image;

    expect($newPath)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);
});

test('a file that is not an image is rejected when updating an idea', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->patch('/ideas/'.$idea->id, [
        'title' => $idea->title,
        'status' => 'pending',
        'image' => UploadedFile::fake()->create('notes.html', 10, 'text/html'),
    ])->assertSessionHasErrors('image');

    expect($idea->fresh()->featured_image)->toBeNull();
});
