<?php

namespace Tests\Support;

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\User;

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
