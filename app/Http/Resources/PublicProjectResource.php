<?php

namespace App\Http\Resources;

use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * The visitor-safe shape of a project for the public portfolio.
 *
 * @mixin Project
 */
class PublicProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'year' => $this->year,
            'role' => $this->role,
            'tools' => $this->tools ?? [],
            'project_url' => $this->project_url,
            'cover_image' => $this->storageUrl($this->cover_image),
            'images' => $this->images
                ->map(fn (ProjectImage $image): array => [
                    'id' => $image->id,
                    'url' => Storage::disk(config('portfolio.image_disk', 'public'))
                        ->url($image->image_path),
                ])
                ->values()
                ->all(),
        ];
    }

    private function storageUrl(?string $path): ?string
    {
        return $path
            ? Storage::disk(config('portfolio.image_disk', 'public'))->url($path)
            : null;
    }
}
