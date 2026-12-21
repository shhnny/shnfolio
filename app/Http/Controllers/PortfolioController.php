<?php

namespace App\Http\Controllers;

use App\Http\Resources\PublicExpertiseResource;
use App\Http\Resources\PublicProjectResource;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioController extends Controller
{
    /**
     * Show the public portfolio with the owner's published projects.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Portfolio', [
            'projects' => $this->publishedProjects(),
            'expertises' => $this->publishedExpertises(),
        ]);
    }

    /**
     * Published projects that belong to the configured portfolio owner.
     *
     * Returns an empty list when no owner is configured or the owner account
     * does not exist, so the public page never fails or shows another
     * user's work.
     *
     * @return array<mixed>
     */
    private function publishedProjects(): array
    {
        $email = config('portfolio.owner.email');

        if (! is_string($email) || $email === '') {
            return [];
        }

        $owner = User::query()->where('email', $email)->first();

        if (! $owner) {
            return [];
        }

        $projects = $owner->projects()
            ->where('is_published', true)
            ->with('images')
            ->orderBy('display_order')
            ->orderByDesc('id')
            ->get();

        return PublicProjectResource::collection($projects)->resolve();
    }

    /**
     * @return array<mixed>
     */
    private function publishedExpertises(): array
    {
        $email = config('portfolio.owner.email');

        if (! is_string($email) || $email === '') {
            return [];
        }

        $owner = User::query()->where('email', $email)->first();

        if (! $owner) {
            return [];
        }

        $expertises = $owner->expertises()
            ->where('is_published', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        return PublicExpertiseResource::collection($expertises)->resolve();
    }
}
