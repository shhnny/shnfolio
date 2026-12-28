<?php

use App\Models\User;
use Database\Seeders\PortfolioSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['portfolio.owner.email' => 'owner@example.test']);
});

test('dashboard project previews use the configured image disk urls', function () {
    Storage::fake('s3', [
        'url' => 'https://images.example.test/portfolio',
    ]);
    config(['portfolio.image_disk' => 's3']);

    $owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);

    $project = $owner->projects()->create([
        'title' => 'Storage test project',
        'description' => 'Project description.',
        'category' => 'web',
        'cover_image' => 'projects/test/cover.png',
    ]);

    $project->images()->create([
        'image_path' => 'projects/test/gallery.png',
        'sort_order' => 1,
    ]);

    $this->actingAs($owner)
        ->get(route('dashboard.projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Projects/Index')
            ->where(
                'projects.0.cover_image',
                'https://images.example.test/portfolio/projects/test/cover.png',
            )
            ->where(
                'projects.0.images.0.url',
                'https://images.example.test/portfolio/projects/test/gallery.png',
            )
        );
});

test('public project images use the configured image disk urls', function () {
    Storage::fake('s3', [
        'url' => 'https://images.example.test/portfolio',
    ]);
    config(['portfolio.image_disk' => 's3']);

    $owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);

    $project = $owner->projects()->create([
        'title' => 'Storage test project',
        'description' => 'Project description.',
        'category' => 'web',
        'cover_image' => 'projects/test/cover.png',
    ]);

    $project->images()->create([
        'image_path' => 'projects/test/gallery.png',
        'sort_order' => 1,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->where(
                'projects.0.cover_image',
                'https://images.example.test/portfolio/projects/test/cover.png',
            )
            ->where(
                'projects.0.images.0.url',
                'https://images.example.test/portfolio/projects/test/gallery.png',
            )
        );
});

test('project cover and gallery uploads use the configured image disk', function () {
    Storage::fake('public');
    Storage::fake('s3');
    config(['portfolio.image_disk' => 's3']);

    /** @var FilesystemAdapter $s3Disk */
    $s3Disk = Storage::disk('s3');

    /** @var FilesystemAdapter $publicDisk */
    $publicDisk = Storage::disk('public');

    $owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);

    $this->actingAs($owner)
        ->from(route('dashboard.projects.index'))
        ->post(route('dashboard.projects.store'), [
            'title' => 'Uploaded project',
            'description' => 'Project description.',
            'category' => 'web',
            'is_published' => true,
            'cover_image' => UploadedFile::fake()->image('cover.png'),
            'gallery_images' => [
                UploadedFile::fake()->image('gallery.png'),
            ],
        ])
        ->assertRedirect(route('dashboard.projects.index'));

    $project = $owner->projects()->with('images')->firstOrFail();

    $s3Disk->assertExists($project->cover_image);
    $s3Disk->assertExists($project->images->first()->image_path);
    $publicDisk->assertEmpty();
});

test('replacing and removing project images deletes them from the configured disk', function () {
    /** @var FilesystemAdapter $imageDisk */
    $imageDisk = Storage::fake('s3');
    config(['portfolio.image_disk' => 's3']);

    $owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);

    $project = $owner->projects()->create([
        'title' => 'Existing project',
        'description' => 'Project description.',
        'category' => 'web',
        'cover_image' => 'projects/existing/cover.png',
    ]);

    $galleryImage = $project->images()->create([
        'image_path' => 'projects/existing/gallery.png',
        'sort_order' => 1,
    ]);

    $imageDisk->put('projects/existing/cover.png', 'old cover');
    $imageDisk->put('projects/existing/gallery.png', 'old gallery');

    $this->actingAs($owner)
        ->from(route('dashboard.projects.index'))
        ->put(route('dashboard.projects.update', $project), [
            'title' => 'Updated project',
            'description' => 'Updated description.',
            'category' => 'web',
            'is_published' => true,
            'cover_image' => UploadedFile::fake()->image('new-cover.png'),
            'gallery_images' => [
                UploadedFile::fake()->image('new-gallery.png'),
            ],
            'remove_gallery_images' => [$galleryImage->id],
        ])
        ->assertRedirect(route('dashboard.projects.index'));

    $project->refresh()->load('images');

    $imageDisk->assertMissing([
        'projects/existing/cover.png',
        'projects/existing/gallery.png',
    ]);
    $imageDisk->assertExists($project->cover_image);
    $imageDisk->assertExists($project->images->first()->image_path);
    $this->assertDatabaseMissing('project_images', ['id' => $galleryImage->id]);
});

test('deleting a project removes its images from the configured disk', function () {
    /** @var FilesystemAdapter $imageDisk */
    $imageDisk = Storage::fake('s3');
    config(['portfolio.image_disk' => 's3']);

    $owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);

    $project = $owner->projects()->create([
        'title' => 'Project to delete',
        'description' => 'Project description.',
        'category' => 'web',
        'cover_image' => 'projects/delete/cover.png',
    ]);

    $project->images()->create([
        'image_path' => 'projects/delete/gallery.png',
        'sort_order' => 1,
    ]);

    $imageDisk->put('projects/delete/cover.png', 'cover');
    $imageDisk->put('projects/delete/gallery.png', 'gallery');

    $this->actingAs($owner)
        ->delete(route('dashboard.projects.destroy', $project))
        ->assertRedirect();

    $imageDisk->assertMissing([
        'projects/delete/cover.png',
        'projects/delete/gallery.png',
    ]);
    $this->assertDatabaseMissing('projects', ['id' => $project->id]);
});

test('portfolio seeding checks images on the configured disk', function () {
    $projectAssets = Storage::disk('public')->allFiles('projects');
    Storage::fake('public');

    foreach ($projectAssets as $path) {
        Storage::disk('public')->put($path, 'existing project image');
    }

    Storage::fake('s3');
    config(['portfolio.image_disk' => 's3']);

    User::factory()->create([
        'email' => 'owner@example.test',
    ]);

    expect(fn () => app(PortfolioSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'Missing image files');
});

test('portfolio seeding succeeds when starter images exist on the configured disk', function () {
    $projectAssets = Storage::disk('public')->allFiles('projects');
    Storage::fake('public');
    Storage::fake('s3');

    foreach ($projectAssets as $path) {
        Storage::disk('s3')->put($path, 'starter project image');
    }

    config(['portfolio.image_disk' => 's3']);

    $owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);

    app(PortfolioSeeder::class)->run();

    $this->assertDatabaseCount('projects', 4);
    $this->assertDatabaseCount('project_images', 27);
});
