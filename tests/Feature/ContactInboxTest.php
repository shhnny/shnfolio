<?php

use App\Models\Contact;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ContactInboxTestData;

beforeEach(function () {
    config(['portfolio.owner.email' => 'owner@example.test']);

    $this->owner = User::factory()->create([
        'email' => 'owner@example.test',
        'email_verified_at' => now(),
    ]);
});

test('visitors can submit a valid contact message without signing in', function () {
    $this->post(route('contact.store'), [
        'name' => 'A Visitor',
        'email' => 'visitor@example.test',
        'message' => 'Hello from the portfolio.',
        'website' => '',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('contacts', [
        'name' => 'A Visitor',
        'email' => 'visitor@example.test',
        'subject' => null,
        'message' => 'Hello from the portfolio.',
        'is_read' => false,
    ]);
});

test('contact submissions are validated before they are stored', function () {
    $this->from(route('home'))
        ->post(route('contact.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'message' => '',
        ])
        ->assertSessionHasErrors(['name', 'email', 'message']);

    expect(Contact::query()->count())->toBe(0);
});

test('the contact honeypot rejects automated submissions', function () {
    $this->from(route('home'))
        ->post(route('contact.store'), [
            'name' => 'A Visitor',
            'email' => 'visitor@example.test',
            'message' => 'Hello from the portfolio.',
            'website' => 'https://spam.example.test',
        ])
        ->assertSessionHasErrors('website');

    expect(Contact::query()->count())->toBe(0);
});

test('the public contact endpoint is rate limited', function () {
    $payload = [
        'name' => 'A Visitor',
        'email' => 'visitor@example.test',
        'message' => 'Hello from the portfolio.',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('contact.store'), $payload)
            ->assertSessionHasNoErrors();
    }

    $this->post(route('contact.store'), $payload)
        ->assertTooManyRequests();
});

test('guests are redirected away from the inbox', function () {
    $contact = ContactInboxTestData::contact();

    $this->get(route('dashboard.inbox.index'))
        ->assertRedirect(route('login'));

    $this->get(route('dashboard.inbox.index', ['message' => $contact->id]))
        ->assertRedirect(route('login'));

    $this->patch(route('dashboard.inbox.read', $contact))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('contacts', [
        'id' => $contact->id,
        'is_read' => false,
    ]);
});

test('authenticated non-owners cannot view or change inbox messages', function () {
    $contact = ContactInboxTestData::contact();
    $nonOwner = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($nonOwner)
        ->get(route('dashboard.inbox.index'))
        ->assertForbidden();

    $this->actingAs($nonOwner)
        ->patch(route('dashboard.inbox.read', $contact))
        ->assertForbidden();

    $this->assertDatabaseHas('contacts', [
        'id' => $contact->id,
        'is_read' => false,
    ]);
});

test('the configured owner can search and filter actual inbox messages', function () {
    ContactInboxTestData::contact([
        'name' => 'Unread Sender',
        'message' => 'Contains the searchable phrase.',
    ]);

    ContactInboxTestData::contact([
        'name' => 'Read Sender',
        'message' => 'Contains the searchable phrase.',
        'is_read' => true,
    ]);

    ContactInboxTestData::contact([
        'name' => 'Other Sender',
        'message' => 'A different message.',
    ]);

    $this->actingAs($this->owner)
        ->get(route('dashboard.inbox.index', [
            'search' => 'searchable phrase',
            'status' => 'unread',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Inbox/Index')
            ->where('filters.search', 'searchable phrase')
            ->where('filters.status', 'unread')
            ->has('contacts', 1)
            ->where('contacts.0.name', 'Unread Sender')
            ->where('contacts.0.is_read', false)
            ->where('selectedContact', null)
        );
});

test('the owner can view the full message and mark it as read', function () {
    $contact = ContactInboxTestData::contact([
        'message' => "First line.\nSecond line.",
    ]);

    $this->actingAs($this->owner)
        ->get(route('dashboard.inbox.index', ['message' => $contact->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Inbox/Index')
            ->where('selectedContact.id', $contact->id)
            ->where('selectedContact.name', 'Portfolio Visitor')
            ->where('selectedContact.email', 'visitor@example.test')
            ->where('selectedContact.message', "First line.\nSecond line.")
        );

    $this->actingAs($this->owner)
        ->patch(route('dashboard.inbox.read', $contact))
        ->assertRedirect();

    $this->assertDatabaseHas('contacts', [
        'id' => $contact->id,
        'is_read' => true,
    ]);
});

test('public portfolio props never include inbox records', function () {
    ContactInboxTestData::contact([
        'name' => 'Private Sender',
        'message' => 'A private message.',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio')
            ->missing('contacts')
            ->missing('selectedContact')
        );
});
