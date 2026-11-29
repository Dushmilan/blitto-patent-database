<?php

use App\Domain\Notification\NotificationFeed;
use App\Models\Notification;
use App\Models\User;

function makeFeedNotification(
    string $email,
    string $subject,
    string $sentAt = '2026-10-31 09:00:00',
    ?string $readAt = null,
): Notification {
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

it('counts only the viewer’s unread notifications', function () {
    makeFeedNotification('mine@pdn.ac.lk', 'Unread one');
    makeFeedNotification('mine@pdn.ac.lk', 'Unread two');
    makeFeedNotification('mine@pdn.ac.lk', 'Already read', readAt: '2026-10-31 10:00:00');
    makeFeedNotification('theirs@pdn.ac.lk', 'Not mine');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    expect(app(NotificationFeed::class)->unreadCountFor($viewer))->toBe(2);
});

it('marks every notification for the viewer as read and leaves others alone', function () {
    $mine = makeFeedNotification('mine@pdn.ac.lk', 'Mine');
    $theirs = makeFeedNotification('theirs@pdn.ac.lk', 'Theirs');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);
    $feed = app(NotificationFeed::class);

    $feed->markAllReadFor($viewer);

    expect($mine->fresh()->read_at)->not->toBeNull()
        ->and($theirs->fresh()->read_at)->toBeNull()
        ->and($feed->unreadCountFor($viewer))->toBe(0);
});

it('returns the latest unread notifications through the summary endpoint', function () {
    makeFeedNotification('mine@pdn.ac.lk', 'Older', '2026-10-30 09:00:00');
    makeFeedNotification('mine@pdn.ac.lk', 'Newer', '2026-10-31 09:00:00');
    makeFeedNotification('mine@pdn.ac.lk', 'Already read', '2026-11-01 09:00:00', '2026-11-01 10:00:00');
    makeFeedNotification('theirs@pdn.ac.lk', 'Not Mine', '2026-11-02 09:00:00');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->getJson('/notifications/summary')
        ->assertOk()
        ->assertJsonPath('unread_count', 2)
        ->assertJsonCount(2, 'notifications')
        ->assertJsonPath('notifications.0.subject', 'Newer')
        ->assertJsonPath('notifications.1.subject', 'Older')
        ->assertJsonMissing(['subject' => 'Not Mine'])
        ->assertJsonStructure([
            'unread_count',
            'notifications' => [['id', 'subject', 'body', 'kind', 'sent_at']],
        ]);
});

it('requires authentication for the summary', function () {
    $this->getJson('/notifications/summary')->assertUnauthorized();
});

it('marks the viewer’s notifications read over HTTP', function () {
    $mine = makeFeedNotification('mine@pdn.ac.lk', 'Mine');
    $theirs = makeFeedNotification('theirs@pdn.ac.lk', 'Theirs');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->postJson('/notifications/read')
        ->assertOk()
        ->assertJsonPath('unread_count', 0);

    expect($mine->fresh()->read_at)->not->toBeNull()
        ->and($theirs->fresh()->read_at)->toBeNull();
});

it('shows an inventor the bell, unread count and portal inbox link', function () {
    makeFeedNotification('mine@pdn.ac.lk', 'One');
    makeFeedNotification('mine@pdn.ac.lk', 'Two');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/user')
        ->assertOk()
        ->assertSee('data-notification-bell', false)
        ->assertSee('data-unread="2"', false)
        ->assertSee('data-notification-badge', false)
        ->assertSee(route('notifications.summary'), false)
        ->assertSee(route('portal.notifications.index'), false);
});

it('shows staff the bell with the admin inbox link', function () {
    makeFeedNotification('director@pdn.ac.lk', 'One');

    $this->actingAs(User::factory()->director()->create(['email' => 'director@pdn.ac.lk']))
        ->get('/admin')
        ->assertOk()
        ->assertSee('data-notification-bell', false)
        ->assertSee('data-unread="1"', false)
        ->assertSee(route('admin.notifications.index'), false);
});

it('shows a zero unread count when the viewer has nothing unread', function () {
    $this->actingAs(User::factory()->md()->create(['email' => 'md@pdn.ac.lk']))
        ->get('/admin')
        ->assertOk()
        ->assertSee('data-unread="0"', false);
});

it('does not render a visible badge when the viewer has nothing unread', function () {
    $response = $this->actingAs(User::factory()->md()->create(['email' => 'md@pdn.ac.lk']))
        ->get('/admin')
        ->assertOk();

    preg_match('/data-notification-badge[^>]*class="([^"]*)"/', $response->getContent(), $matches);

    expect($matches[1] ?? '')->toContain('hidden')
        ->not->toContain('inline-flex');
});

it('leaves the inventor’s notifications unread when the portal inbox opens', function () {
    $notification = makeFeedNotification('mine@pdn.ac.lk', 'One');
    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/user/notifications')
        ->assertOk()
        ->assertSee('One');

    expect($notification->fresh()->read_at)->toBeNull()
        ->and(app(NotificationFeed::class)->unreadCountFor($viewer))->toBe(1);
});

it('leaves the staff notifications unread when the admin inbox opens', function () {
    $notification = makeFeedNotification('md@pdn.ac.lk', 'One');
    $viewer = User::factory()->md()->create(['email' => 'md@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/admin/notifications')
        ->assertOk()
        ->assertSee('One');

    expect($notification->fresh()->read_at)->toBeNull()
        ->and(app(NotificationFeed::class)->unreadCountFor($viewer))->toBe(1);
});
