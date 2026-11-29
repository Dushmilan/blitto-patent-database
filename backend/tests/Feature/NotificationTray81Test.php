<?php

use App\Domain\Notification\NotificationFeed;
use App\Models\Notification;
use App\Models\User;

function makeTray81Notification(string $email, string $subject, string $sentAt, ?string $readAt = null): Notification
{
    $notification = new Notification([
        'recipient_email' => $email,
        'subject' => $subject,
        'body' => 'Body of '.$subject,
        'kind' => 'document_request',
    ]);
    $notification->sent_at = $sentAt;

    if ($readAt !== null) {
        $notification->read_at = $readAt;
    }

    $notification->save();

    return $notification;
}

it('returns only unread when the unread filter is asked', function () {
    makeTray81Notification('mine@pdn.ac.lk', 'Unread one', '2026-10-31 09:00:00');
    makeTray81Notification('mine@pdn.ac.lk', 'Already read', '2026-10-31 10:00:00', '2026-10-31 11:00:00');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $filtered = app(NotificationFeed::class)->forUser($viewer, true);

    expect($filtered->pluck('subject')->all())->toBe(['Unread one']);
});

it('returns unread-first capped rows for the popover', function () {
    makeTray81Notification('mine@pdn.ac.lk', 'Older unread', '2026-10-30 09:00:00');
    makeTray81Notification('mine@pdn.ac.lk', 'Newer unread', '2026-10-31 09:00:00');
    makeTray81Notification('mine@pdn.ac.lk', 'Newest read', '2026-11-01 09:00:00', '2026-11-01 10:00:00');
    makeTray81Notification('mine@pdn.ac.lk', 'Older read', '2026-10-29 09:00:00', '2026-10-29 10:00:00');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $rows = app(NotificationFeed::class)->latestForPopover($viewer, 3);

    expect($rows->pluck('subject')->all())->toBe(['Newer unread', 'Older unread', 'Newest read']);
});

it('shows unread only by default and all with view=all', function () {
    makeTray81Notification('md@pdn.ac.lk', 'Unread item', '2026-10-31 09:00:00');
    makeTray81Notification('md@pdn.ac.lk', 'Read item', '2026-10-31 10:00:00', '2026-10-31 11:00:00');

    $viewer = User::factory()->md()->create(['email' => 'md@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/admin/notifications')
        ->assertOk()
        ->assertSee('Unread item')
        ->assertDontSee('Read item');

    $this->actingAs($viewer)
        ->get('/admin/notifications?view=all')
        ->assertOk()
        ->assertSee('Unread item')
        ->assertSee('Read item');
});

it('renders own notification detail and 404s for others', function () {
    $mine = makeTray81Notification('mine@pdn.ac.lk', 'My detail', '2026-10-31 09:00:00');
    $theirs = makeTray81Notification('theirs@pdn.ac.lk', 'Not mine', '2026-10-31 09:00:00');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get("/notifications/{$mine->id}")
        ->assertOk()
        ->assertSee('My detail')
        ->assertSee('Body of My detail');

    $this->actingAs($viewer)
        ->get("/notifications/{$theirs->id}")
        ->assertNotFound();
});
