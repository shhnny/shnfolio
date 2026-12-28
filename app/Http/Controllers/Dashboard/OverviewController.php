<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $owner = $request->user();

        abort_unless($owner instanceof User, 403);

        /** @var array{totalProjects: int, publishedProjects: int, expertiseEntries: int, unreadMessages: int} $overview */
        $overview = [
            'totalProjects' => $owner->projects()->count(),
            'publishedProjects' => $owner->projects()
                ->where('is_published', true)
                ->count(),
            'expertiseEntries' => $owner->expertises()->count(),
            'unreadMessages' => Contact::query()
                ->where('is_read', false)
                ->count(),
        ];

        /** @var list<array{id: int, name: string, email: string, preview: string, createdAt: string|null}> $recentInquiries */
        $recentInquiries = Contact::query()
            ->select(['id', 'name', 'email', 'message', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Contact $contact): array => [
                'id' => $contact->id,
                'name' => $contact->name,
                'email' => $contact->email,
                'preview' => Str::limit($contact->message, 180),
                'createdAt' => $contact->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return Inertia::render('Dashboard', [
            'overview' => $overview,
            'recentInquiries' => $recentInquiries,
        ]);
    }
}
