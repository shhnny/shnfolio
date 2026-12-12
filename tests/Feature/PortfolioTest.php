
<?php

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

final class PortfolioTestData
{
    public static function project(User $user, array $attributes = []): Project
    {
        return Project::query()->create(array_merge([
            'user_id' => $user->id,
            'title' => 'Test Project',
            'description' => 'A test project description.',
            'category' => 'web',
            'year' => '2026',
            'role' => 'Developer',
            'tools' => ['Vue', 'Laravel'],
            'cover_image' => 'projects/test/cover.png',
            'project_url' => 'https://example.test/project',
            'is_published' => true,
            'display_order' => 1,
        ], $attributes));
    }

    public static function image(
        Project $project,
        string $path,
        int $sortOrder,
    ): ProjectImage {
        return ProjectImage::query()->create([
            'project_id' => $project->id,
            'image_path' => $path,
            'sort_order' => $sortOrder,
        ]);
    }
}

beforeEach(function () {
    config(['portfolio.owner.email' => 'owner@example.test']);

    $this->owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);
});

test('guests can view the public homepage', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 0)
        );
});

test('the homepage displays the owners published projects', function () {
    PortfolioTestData::project($this->owner, [
        'title' => 'CARA',
    ]);

    PortfolioTestData::project($this->owner, [
        'title' => 'SMART SHELF',
        'display_order' => 2,
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 2)
            ->where('projects.0.title', 'CARA')
            ->where('projects.1.title', 'SMART SHELF')
        );
});

test('unpublished projects are excluded from the homepage', function () {
    PortfolioTestData::project($this->owner);

    PortfolioTestData::project($this->owner, [
        'title' => 'Unpublished Project',
        'is_published' => false,
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 1)
            ->where('projects.0.title', 'Test Project')
        );
});

test('projects belonging to other users are excluded', function () {
    PortfolioTestData::project($this->owner);

    $otherUser = User::factory()->create();

    PortfolioTestData::project($otherUser, [
        'title' => 'Another Users Project',
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 1)
            ->where('projects.0.title', 'Test Project')
        );
});

test('authenticated visitors still see the configured owners projects', function () {
    PortfolioTestData::project($this->owner, [
        'title' => 'Owners Project',
    ]);

    $visitor = User::factory()->create();

    PortfolioTestData::project($visitor, [
        'title' => 'Visitors Project',
    ]);

    $this->actingAs($visitor)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 1)
            ->where('projects.0.title', 'Owners Project')
        );
});

test('the homepage returns no projects when the owner email is missing or empty', function (?string $email) {
    PortfolioTestData::project($this->owner);

    config(['portfolio.owner.email' => $email]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 0)
        );
})->with([
    'missing email' => [null],
    'empty email' => [''],
]);

test('the homepage returns no projects when the configured owner account does not exist', function () {
    config(['portfolio.owner.email' => 'missing@example.test']);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 0)
        );
});

test('projects are ordered by display order and newest id first when tied', function () {
    $first = PortfolioTestData::project($this->owner, [
        'title' => 'First Project',
        'display_order' => 1,
    ]);

    $second = PortfolioTestData::project($this->owner, [
        'title' => 'Second Project',
        'display_order' => 1,
    ]);

    $third = PortfolioTestData::project($this->owner, [
        'title' => 'Third Project',
        'display_order' => 2,
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 3)
            ->where('projects.0.id', $second->id)
            ->where('projects.1.id', $first->id)
            ->where('projects.2.id', $third->id)
        );
});

test('project data contains only the intended visitor safe fields', function () {
    $project = PortfolioTestData::project($this->owner);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 1)
            ->where('projects.0', [
                'id' => $project->id,
                'title' => 'Test Project',
                'description' => 'A test project description.',
                'category' => 'web',
                'year' => '2026',
                'role' => 'Developer',
                'tools' => ['Vue', 'Laravel'],
                'project_url' => 'https://example.test/project',
                'cover_image' => asset('storage/projects/test/cover.png'),
                'images' => [],
            ])
        );
});

test('gallery images are returned in sort order with storage urls', function () {
    $project = PortfolioTestData::project($this->owner);

    PortfolioTestData::image(
        $project,
        'projects/test/gallery/third.png',
        3,
    );

    PortfolioTestData::image(
        $project,
        'projects/test/gallery/first.png',
        1,
    );

    PortfolioTestData::image(
        $project,
        'projects/test/gallery/second.png',
        2,
    );

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects.0.images', 3)
            ->where(
                'projects.0.images.0.url',
                asset('storage/projects/test/gallery/first.png'),
            )
            ->where(
                'projects.0.images.1.url',
                asset('storage/projects/test/gallery/second.png'),
            )
            ->where(
                'projects.0.images.2.url',
                asset('storage/projects/test/gallery/third.png'),
            )
        );
});

test('optional project fields can be null or empty', function () {
    PortfolioTestData::project($this->owner, [
        'year' => null,
        'role' => null,
        'tools' => null,
        'cover_image' => null,
        'project_url' => null,
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->has('projects', 1)
            ->where('projects.0.year', null)
            ->where('projects.0.role', null)
            ->where('projects.0.tools', [])
            ->where('projects.0.cover_image', null)
            ->where('projects.0.project_url', null)
        );
});
