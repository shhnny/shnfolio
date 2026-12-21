<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Expertise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpertiseController extends Controller
{
    /**
     * Display the owner's expertise entries.
     */
    public function index(Request $request): Response
    {
        $expertises = $request->user()
            ->expertises()
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        return Inertia::render('Dashboard/Expertises/Index', [
            'expertises' => $expertises,
        ]);
    }

    /**
     * Store a new expertise entry.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'is_published' => ['required', 'boolean'],
        ]);

        $nextOrder = $request->user()
            ->expertises()
            ->max('display_order') + 1;

        $request->user()->expertises()->create([
            ...$validated,
            'display_order' => $nextOrder,
        ]);

        return back()->with('success', 'Expertise added successfully.');
    }

    /**
     * Update an existing expertise entry.
     */
    public function update(Request $request, Expertise $expertise): RedirectResponse
    {
        abort_unless($expertise->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'is_published' => ['required', 'boolean'],
        ]);

        $expertise->update($validated);

        return back()->with('success', 'Expertise updated successfully.');
    }

    /**
     * Delete an expertise entry.
     */
    public function destroy(Request $request, Expertise $expertise): RedirectResponse
    {
        abort_unless($expertise->user_id === $request->user()->id, 404);

        $expertise->delete();

        return back()->with('success', 'Expertise deleted successfully.');
    }

    /**
     * Update the display order of expertise entries.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('expertises', 'id')
                    ->where('user_id', $request->user()->id),
            ],
        ]);

        foreach ($validated['order'] as $index => $id) {
            $request->user()
                ->expertises()
                ->whereKey($id)
                ->update(['display_order' => $index + 1]);
        }

        return back()->with('success', 'Expertise order updated.');
    }
}
