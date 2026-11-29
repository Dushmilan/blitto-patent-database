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

    // Scope to the inbox list: the bell popover intentionally also shows
    // recent read rows, so whole-page assertions would false-positive.
    $listHtml = function ($response): string {
        $html = $response->getContent();
        $start = strpos($html, 'data-notification-list');

        return $start === false ? '' : substr($html, $start);
    };

    $default = $this->actingAs($viewer)->get('/admin/notifications')->assertOk();
    expect($listHtml($default))->toContain('Unread item')->not->toContain('Read item');

    $all = $this->actingAs($viewer)->get('/admin/notifications?view=all')->assertOk();
    expect($listHtml($all))->toContain('Unread item')->toContain('Read item');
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

it('renders a hidden popover with recent rows for signed-in viewers', function () {
    makeTray81Notification('md@pdn.ac.lk', 'Popover newest', '2026-10-31 09:00:00');

    $viewer = User::factory()->md()->create(['email' => 'md@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/admin/notifications')
        ->assertOk()
        ->assertSee('data-notification-popover', false)
        ->assertSee('Popover newest')
        ->assertSee('View all');
});

it('renders no popover markup for guests', function () {
    $this->get('/login')->assertOk()->assertDontSee('data-notification-popover', false);
});

it('exposes auto-mark hook on unread detail', function () {
    $unread = makeTray81Notification('mine@pdn.ac.lk', 'Unread detail', '2026-10-31 09:00:00');
    $read = makeTray81Notification('mine@pdn.ac.lk', 'Read detail', '2026-10-31 10:00:00', '2026-10-31 11:00:00');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get("/notifications/{$unread->id}")
        ->assertOk()
        ->assertSee('data-auto-mark-read', false)
        ->assertSee("/notifications/{$unread->id}/read", false);

    $this->actingAs($viewer)
        ->get("/notifications/{$read->id}")
        ->assertOk()
        ->assertDontSee('data-auto-mark-read', false);
});

it('exposes dialog semantics on the popover', function () {
    makeTray81Notification('md@pdn.ac.lk', 'Popover a11y', '2026-10-31 09:00:00');

    $viewer = User::factory()->md()->create(['email' => 'md@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/admin/notifications')
        ->assertOk()
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-label="Notifications"', false)
        ->assertSee('aria-controls="notification-popover"', false);
});

it('keeps mark-unread sticky against the auto-mark hook', function () {
    $viewer = User::factory()->create(['email' => 'reader@pdn.ac.lk']);
    $notification = makeTray81Notification('reader@pdn.ac.lk', 'Sticky unread', '2026-11-01 09:00:00', '2026-11-01 10:00:00');

    $this->actingAs($viewer)
        ->patch("/notifications/{$notification->id}/unread")
        ->assertRedirect();

    expect($notification->fresh()->read_at)->toBeNull();

    $landing = $this->actingAs($viewer)
        ->get("/notifications/{$notification->id}")
        ->assertOk()
        ->assertDontSee('data-auto-mark-read', false)
        ->assertSee('Mark as read', false);

    expect($landing->getContent())->toContain('Notification marked as unread');

    // single-shot: a fresh open auto-marks again
    $this->actingAs($viewer)
        ->get("/notifications/{$notification->id}")
        ->assertOk()
        ->assertSee('data-auto-mark-read', false);
});

it('links inbox subjects to their detail pages', function () {
    $md = User::factory()->md()->create(['email' => 'md@pdn.ac.lk']);
    $admin = makeTray81Notification('md@pdn.ac.lk', 'Admin link row', '2026-11-02 09:00:00');
    $member = User::factory()->create(['email' => 'member@pdn.ac.lk']);
    $portal = makeTray81Notification('member@pdn.ac.lk', 'Portal link row', '2026-11-02 09:00:00');

    $adminHtml = $this->actingAs($md)->get('/admin/notifications')->assertOk()->getContent();
    $portalHtml = $this->actingAs($member)->get('/user/notifications')->assertOk()->getContent();
    $detailHtml = $this->actingAs($md)->get("/notifications/{$admin->id}")->assertOk()->getContent();

    $listAfter = fn (string $html): string => substr($html, (int) strpos($html, 'data-notification-list'));
    $detailAfter = fn (string $html): string => substr($html, (int) strpos($html, 'Back to notifications'));

    expect($listAfter($adminHtml))->toContain('href="'.route('notifications.show', $admin).'"');
    expect($listAfter($portalHtml))->toContain('href="'.route('notifications.show', $portal).'"');
    expect($detailAfter($detailHtml))->not->toContain('href="'.route('notifications.show', $admin).'"');
});
