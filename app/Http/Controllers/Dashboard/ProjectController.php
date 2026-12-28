<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $imageDisk = config('portfolio.image_disk', 'public');
        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk($imageDisk);

        $projects = $request->user()
            ->projects()
            ->with('images')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'title' => $project->title,
                'description' => $project->description,
                'category' => $project->category,
                'year' => $project->year,
                'role' => $project->role,
                'tools' => $project->tools ?? [],
                'project_url' => $project->project_url,
                'cover_image' => $project->cover_image
                    ? $storage->url($project->cover_image)
                    : null,
                'images' => $project->images
                    ->map(fn (ProjectImage $image): array => [
                        'id' => $image->id,
                        'url' => $storage->url($image->image_path),
                    ])
                    ->values()
                    ->all(),
                'is_published' => $project->is_published,
                'display_order' => $project->display_order,
            ])
            ->values()
            ->all();

        return Inertia::render('Dashboard/Projects/Index', [
            'projects' => $projects,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'string', 'max:20'],
            'role' => ['nullable', 'string', 'max:255'],
            'tools' => ['nullable', 'array'],
            'tools.*' => ['required', 'string', 'max:100'],
            'project_url' => ['nullable', 'url', 'max:2048'],
            'is_published' => ['required', 'boolean'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
            'gallery_images' => ['nullable', 'array', 'max:30'],
            'gallery_images.*' => ['required', 'image', 'max:5120'],
        ]);

        $user = $request->user();
        $newPaths = [];

        try {
            DB::transaction(function () use ($validated, $user, &$newPaths): void {
                $coverPath = isset($validated['cover_image'])
                    ? $this->storeImage($validated['cover_image'], $newPaths)
                    : null;

                $projectData = $validated;

                unset($projectData['cover_image'], $projectData['gallery_images']);

                $project = $user->projects()->create([
                    ...$projectData,
                    'tools' => $validated['tools'] ?? [],
                    'cover_image' => $coverPath,
                    'display_order' => ($user->projects()->max('display_order') ?? 0) + 1,
                ]);

                foreach ($validated['gallery_images'] ?? [] as $index => $image) {
                    $project->images()->create([
                        'image_path' => $this->storeImage($image, $newPaths),
                        'sort_order' => $index + 1,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($newPaths);

            throw $exception;
        }

        return back()->with('success', 'Project created successfully.');
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        abort_unless($project->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'string', 'max:20'],
            'role' => ['nullable', 'string', 'max:255'],
            'tools' => ['nullable', 'array'],
            'tools.*' => ['required', 'string', 'max:100'],
            'project_url' => ['nullable', 'url', 'max:2048'],
            'is_published' => ['required', 'boolean'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
            'gallery_images' => ['nullable', 'array', 'max:30'],
            'gallery_images.*' => ['required', 'image', 'max:5120'],
            'remove_gallery_images' => ['nullable', 'array'],
            'remove_gallery_images.*' => [
                'integer',
                'distinct',
                Rule::exists('project_images', 'id')
                    ->where('project_id', $project->id),
            ],
        ]);

        $newPaths = [];
        $oldPaths = [];

        try {
            DB::transaction(function () use (
                $validated,
                $project,
                &$newPaths,
                &$oldPaths
            ): void {
                $data = $validated;

                unset(
                    $data['cover_image'],
                    $data['gallery_images'],
                    $data['remove_gallery_images'],
                );

                if (isset($validated['cover_image'])) {
                    if ($project->cover_image) {
                        $oldPaths[] = $project->cover_image;
                    }

                    $data['cover_image'] = $this->storeImage(
                        $validated['cover_image'],
                        $newPaths
                    );
                }

                if (array_key_exists('tools', $validated)) {
                    $data['tools'] = $validated['tools'] ?? [];
                }

                $project->update($data);

                foreach ($validated['remove_gallery_images'] ?? [] as $imageId) {
                    $image = ProjectImage::query()
                        ->where('project_id', $project->id)
                        ->whereKey($imageId)
                        ->firstOrFail();

                    $oldPaths[] = $image->image_path;

                    $image->delete();
                }

                $nextOrder = (int) $project->images()->max('sort_order');

                foreach ($validated['gallery_images'] ?? [] as $image) {
                    $nextOrder++;

                    $project->images()->create([
                        'image_path' => $this->storeImage($image, $newPaths),
                        'sort_order' => $nextOrder,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($newPaths);

            throw $exception;
        }

        $this->deleteStoredFiles($oldPaths);

        return back()->with('success', 'Project updated successfully.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        abort_unless($project->user_id === $request->user()->id, 404);

        $paths = $project->images()->pluck('image_path')->all();

        if ($project->cover_image) {
            $paths[] = $project->cover_image;
        }

        DB::transaction(function () use ($project): void {
            $project->delete();
        });

        $this->deleteStoredFiles($paths);

        return back()->with('success', 'Project deleted successfully.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('projects', 'id')
                    ->where('user_id', $request->user()->id),
            ],
        ]);

        $user = $request->user();

        $submittedIds = array_map('intval', $validated['order']);
        sort($submittedIds);

        $ownedIds = array_map(
            'intval',
            $user->projects()->pluck('id')->all()
        );
        sort($ownedIds);

        abort_unless(
            $submittedIds === $ownedIds,
            422,
            'The project order must include every project exactly once.'
        );

        foreach ($validated['order'] as $index => $id) {
            $user->projects()
                ->whereKey($id)
                ->update(['display_order' => $index + 1]);
        }

        return back()->with('success', 'Project order updated.');
    }

    /** @param array<int, string> $newPaths */
    private function storeImage(UploadedFile $image, array &$newPaths): string
    {
        $path = $image->store(
            'projects',
            config('portfolio.image_disk', 'public')
        );

        if (! is_string($path)) {
            throw new RuntimeException('Unable to store the uploaded project image.');
        }

        $newPaths[] = $path;

        return $path;
    }

    /** @param array<int, string> $paths */
    private function deleteStoredFiles(array $paths): void
    {
        $paths = array_values(array_filter($paths));

        if ($paths !== []) {
            Storage::disk(config('portfolio.image_disk', 'public'))->delete($paths);
        }
    }
}
