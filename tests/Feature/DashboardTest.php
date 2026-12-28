<?php

use App\Models\Contact;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['portfolio.owner.email' => 'owner@example.test']);
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('the portfolio owner sees accurate dashboard statistics and recent inquiries', function () {
    $owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);
    $otherUser = User::factory()->create();

    $owner->projects()->create([
        'title' => 'Published project',
        'description' => 'A published project description.',
        'category' => 'Web',
        'is_published' => true,
    ]);
    $owner->projects()->create([
        'title' => 'Draft project',
        'description' => 'A draft project description.',
        'category' => 'Web',
        'is_published' => false,
    ]);
    $otherUser->projects()->create([
        'title' => 'Another user project',
        'description' => 'A project outside the portfolio owner.',
        'category' => 'Web',
        'is_published' => true,
    ]);

    $owner->expertises()->create([
        'name' => 'Web development',
        'percentage' => 90,
    ]);
    $owner->expertises()->create([
        'name' => 'Photography',
        'percentage' => 80,
    ]);
    $otherUser->expertises()->create([
        'name' => 'Another user expertise',
        'percentage' => 70,
    ]);

    $baseTime = now()->startOfSecond();

    foreach (range(1, 7) as $number) {
        $contact = Contact::query()->create([
            'name' => "Sender {$number}",
            'email' => "sender{$number}@example.test",
            'subject' => null,
            'message' => "Inquiry message {$number}.",
        ]);

        $contact->forceFill([
            'created_at' => $baseTime->copy()->subDays(8 - $number),
        ])->save();

        if ($number % 2 === 0) {
            $contact->markAsRead();
        }
    }

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('overview.totalProjects', 2)
            ->where('overview.publishedProjects', 1)
            ->where('overview.expertiseEntries', 2)
            ->where('overview.unreadMessages', 4)
            ->has('recentInquiries', 5)
            ->where('recentInquiries.0.name', 'Sender 7')
            ->where('recentInquiries.0.email', 'sender7@example.test')
            ->where('recentInquiries.0.preview', 'Inquiry message 7.')
            ->where(
                'recentInquiries.0.createdAt',
                $baseTime->copy()->subDay()->toIso8601String(),
            )
            ->where('recentInquiries.4.name', 'Sender 3')
        );
});

test('authenticated non-owners are denied access to the dashboard', function () {
    $nonOwner = User::factory()->create([
        'email' => 'member@example.test',
    ]);

    $this->actingAs($nonOwner)
        ->get(route('dashboard'))
        ->assertForbidden();
});

test('the dashboard returns empty statistics and inquiries when no records exist', function () {
    $owner = User::factory()->create([
        'email' => 'owner@example.test',
    ]);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('overview.totalProjects', 0)
            ->where('overview.publishedProjects', 0)
            ->where('overview.expertiseEntries', 0)
            ->where('overview.unreadMessages', 0)
            ->has('recentInquiries', 0)
        );
});
