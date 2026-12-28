<?php

namespace Tests\Support;

use App\Models\Contact;

final class ContactInboxTestData
{
    public static function contact(array $attributes = []): Contact
    {
        $isRead = $attributes['is_read'] ?? false;
        unset($attributes['is_read']);

        $contact = Contact::query()->create(array_merge([
            'name' => 'Portfolio Visitor',
            'email' => 'visitor@example.test',
            'subject' => null,
            'message' => 'A message sent from the public contact form.',
        ], $attributes));

        if ($isRead) {
            $contact->markAsRead();
        }

        return $contact;
    }
}
