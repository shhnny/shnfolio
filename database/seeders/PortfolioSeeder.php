<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PortfolioSeeder extends Seeder
{
    /**
     * Seed the portfolio owner and existing projects.
     */
    public function run(): void
    {
        // Create the portfolio owner if the account does not exist yet.
        // The temporary random password will be replaced securely later.
        $user = User::firstOrCreate(
            ['email' => 'crystalabacajen8@gmail.com'],
            [
                'name' => 'Crystal Abacajen',
                'password' => Str::random(64),
                'email_verified_at' => now(),
            ]
        );

        // Keep the owner's account name and verified status up to date.
        $user->update([
            'name' => 'Crystal Abacajen',
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        $projects = [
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
                'gallery' => [
                    'projects/cara/gallery/cara1.png',
                    'projects/cara/gallery/cara2.png',
                    'projects/cara/gallery/cara3.png',
                    'projects/cara/gallery/cara4.png',
                    'projects/cara/gallery/cara5.png',
                    'projects/cara/gallery/cara6.png',
                ],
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
                'gallery' => [
                    'projects/smart-shelf/gallery/lms1.png',
                    'projects/smart-shelf/gallery/lms2.png',
                    'projects/smart-shelf/gallery/lms3.png',
                    'projects/smart-shelf/gallery/lms4.png',
                ],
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
                'gallery' => [
                    'projects/bcwd/gallery/bcwd1.png',
                    'projects/bcwd/gallery/bcwd2.png',
                    'projects/bcwd/gallery/bcwd3.png',
                    'projects/bcwd/gallery/bcwd4.png',
                    'projects/bcwd/gallery/bcwd5.png',
                    'projects/bcwd/gallery/bcwd6.png',
                    'projects/bcwd/gallery/bcwd7.png',
                    'projects/bcwd/gallery/bcwd8.png',
                    'projects/bcwd/gallery/bcwd9.png',
                    'projects/bcwd/gallery/bcwd10.png',
                    'projects/bcwd/gallery/bcwd11.png',
                ],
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
                'gallery' => [
                    'projects/photoworks/gallery/pj1.jpg',
                    'projects/photoworks/gallery/pj2.jpg',
                    'projects/photoworks/gallery/pj3.jpg',
                    'projects/photoworks/gallery/pj4.jpg',
                    'projects/photoworks/gallery/pj5.jpg',
                    'projects/photoworks/gallery/pj6.jpg',
                ],
            ],
        ];

        foreach ($projects as $projectData) {
            $gallery = $projectData['gallery'];

            unset($projectData['gallery']);

            $project = $user->projects()->updateOrCreate(
                ['title' => $projectData['title']],
                $projectData
            );

            foreach ($gallery as $index => $imagePath) {
                $project->images()->updateOrCreate(
                    ['image_path' => $imagePath],
                    ['sort_order' => $index + 1]
                );
            }
        }
    }
}
