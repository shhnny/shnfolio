<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'unread', 'read'])],
            'message' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = $filters['search'] ?? '';
        $status = $filters['status'] ?? 'all';

        $contacts = Contact::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('message', 'like', '%'.$search.'%');
                });
            })
            ->when(
                $status === 'unread',
                fn ($query) => $query->where('is_read', false)
            )
            ->when(
                $status === 'read',
                fn ($query) => $query->where('is_read', true)
            )
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $selectedContact = isset($filters['message'])
            ? Contact::query()
                ->whereKey($filters['message'])
                ->firstOrFail()
            : null;

        return Inertia::render('Dashboard/Inbox/Index', [
            'contacts' => $contacts->getCollection()
                ->map(fn (Contact $contact): array => [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'email' => $contact->email,
                    'preview' => $contact->message,
                    'is_read' => $contact->is_read,
                    'created_at' => $contact->created_at?->toIso8601String(),
                ])
                ->all(),
            'pagination' => [
                'current_page' => $contacts->currentPage(),
                'last_page' => $contacts->lastPage(),
                'total' => $contacts->total(),
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'selectedContact' => $selectedContact ? [
                'id' => $selectedContact->id,
                'name' => $selectedContact->name,
                'email' => $selectedContact->email,
                'message' => $selectedContact->message,
                'is_read' => $selectedContact->is_read,
                'created_at' => $selectedContact->created_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function markAsRead(Contact $contact): RedirectResponse
    {
        $contact->markAsRead();

        return back()->with('success', 'Message marked as read.');
    }
}
