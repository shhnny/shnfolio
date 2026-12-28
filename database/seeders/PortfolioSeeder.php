<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * @phpstan-type ProjectData array{
 *     title: string,
 *     description: string,
 *     category: string,
 *     year: string,
 *     role: string,
 *     tools: list<string>,
 *     cover_image: string,
 *     project_url: string|null,
 *     is_published: bool,
 *     display_order: int,
 *     gallery: list<string>
 * }
 */
class PortfolioSeeder extends Seeder
{
    /**
     * Seed the starter portfolio projects for the existing owner account.
     *
     * This is a one-time starter seeder: it does nothing once the owner has
     * any project, so it never overwrites or duplicates existing content.
     * The owner account itself is created by `php artisan portfolio:set-password`.
     */
    public function run(): void
    {
        $owner = $this->owner();

        if ($owner->projects()->exists()) {
            $this->command?->info('The owner already has projects. Nothing to seed.');

            return;
        }

        $projects = $this->projects();

        $this->assertImagesExist($projects);

        DB::transaction(function () use ($owner, $projects): void {
            foreach ($projects as $data) {
                $project = $owner->projects()->create(Arr::except($data, ['gallery']));

                foreach ($data['gallery'] as $index => $path) {
                    $project->images()->create([
                        'image_path' => $path,
                        'sort_order' => $index + 1,
                    ]);
                }
            }
        });

        $this->command?->info('Seeded '.count($projects).' portfolio projects.');
    }

    /**
     * Find the existing owner account. Seeders never create or change users.
     */
    private function owner(): User
    {
        $email = config('portfolio.owner.email');

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('PORTFOLIO_OWNER_EMAIL is missing or is not a valid email address. Check your .env file.');
        }

        $owner = User::where('email', $email)->first();

        if (! $owner) {
            throw new RuntimeException('The portfolio owner account does not exist. Run "php artisan portfolio:set-password" first.');
        }

        return $owner;
    }

    /**
     * Stop before touching the database if any referenced image file is missing.
     *
     * @param  list<ProjectData>  $projects
     */
    private function assertImagesExist(array $projects): void
    {
        $missing = [];

        foreach ($projects as $data) {
            foreach ([$data['cover_image'], ...$data['gallery']] as $path) {
                if (! Storage::disk(config('portfolio.image_disk', 'public'))->exists($path)) {
                    $missing[] = $path;
                }
            }
        }

        if ($missing !== []) {
            throw new RuntimeException("Missing image files in storage/app/public:\n - ".implode("\n - ", $missing));
        }
    }

    /**
     * @return list<string>
     */
    private function numbered(string $folder, string $prefix, int $count, string $extension): array
    {
        $paths = [];

        for ($number = 1; $number <= $count; $number++) {
            $paths[] = "projects/{$folder}/gallery/{$prefix}{$number}.{$extension}";
        }

        return $paths;
    }

    /**
     * @return list<ProjectData>
     */
    private function projects(): array
    {
        return [
            [
                'title' => 'CARA',
                'description' => "Placed Champion in Techno Fest 2026 CCIS Wide Pitching Competition: An application + IoT Device that analyzes or decodes the emotions of a baby through crying and automates responses to soothe the baby, providing parents with insights and assistance in understanding their baby's needs.",
                'category' => 'web',
                'year' => '2026',
                'role' => 'Project Manager, Designer',
                'tools' => ['Figma'],
                'cover_image' => 'projects/cara/cover.png',
                'project_url' => null,
                'is_published' => true,
                'display_order' => 1,
                'gallery' => $this->numbered('cara', 'cara', 6, 'png'),
            ],
            [
                'title' => 'SMART SHELF',
                'description' => 'A UI/UX design project for an interactive smart shelf app that allows CSUan students to borrow and return books, providing features such as categorization, search, and personalized recommendations.',
                'category' => 'motion',
                'year' => '2025',
                'role' => 'UI/UX Designer',
                'tools' => ['Figma'],
                'cover_image' => 'projects/smart-shelf/cover.png',
                'project_url' => null,
                'is_published' => true,
                'display_order' => 2,
                'gallery' => $this->numbered('smart-shelf', 'lms', 4, 'png'),
            ],
            [
                'title' => 'BCWD Website Redesign',
                'description' => 'A Human-Computer Interaction (HCI) project focused on redesigning the Butuan City Water District (BCWD) website to improve usability, accessibility, visual consistency, and overall user experience through a more intuitive and user-centered interface.',
                'category' => 'web',
                'year' => '2026',
                'role' => 'Project Manager, UIX',
                'tools' => ['figma', 'html', 'css', 'javascript'],
                'cover_image' => 'projects/bcwd/cover.png',
                'project_url' => null,
                'is_published' => true,
                'display_order' => 3,
                'gallery' => $this->numbered('bcwd', 'bcwd', 11, 'png'),
            ],
            [
                'title' => 'Photoworks',
                'description' => 'click photographs to view in lightbox',
                'category' => 'photography',
                'year' => '2025',
                'role' => 'photographer, director',
                'tools' => ['sony a6400'],
                'cover_image' => 'projects/photoworks/cover.jpg',
                'project_url' => null,
                'is_published' => true,
                'display_order' => 4,
                'gallery' => $this->numbered('photoworks', 'pj', 6, 'jpg'),
            ],
        ];
    }
}
