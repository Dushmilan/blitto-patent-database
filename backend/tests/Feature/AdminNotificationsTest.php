<?php

use App\Models\Notification;
use App\Models\User;

function adminInboxNotification(
    string $email,
    string $subject,
    string $sentAt,
    string $kind = 'document_request',
): void {
    $notification = new Notification([
        'recipient_email' => $email,
        'subject' => $subject,
        'body' => 'Body of '.$subject,
        'kind' => $kind,
    ]);
    $notification->sent_at = $sentAt;
    $notification->save();
}

it('shows an MD the notifications addressed to them, newest first', function () {
    adminInboxNotification('md@pdn.ac.lk', 'Older request', '2026-10-30 09:00:00');
    adminInboxNotification('md@pdn.ac.lk', 'Newer request', '2026-10-31 09:00:00');
    adminInboxNotification('director@pdn.ac.lk', 'Not Mine', '2026-11-01 09:00:00');

    $this->actingAs(User::factory()->md()->create(['email' => 'md@pdn.ac.lk']))
        ->get('/admin/notifications')
        ->assertOk()
        ->assertSeeInOrder(['Newer request', 'Older request'])
        ->assertSee('document_request')
        ->assertDontSee('Not Mine');
});

it('shows a director the notifications addressed to them', function () {
    adminInboxNotification('director@pdn.ac.lk', 'Filing follow-up', '2026-10-31 09:00:00', 'nipo_follow_up');

    $this->actingAs(User::factory()->director()->create(['email' => 'director@pdn.ac.lk']))
        ->get('/admin/notifications')
        ->assertOk()
        ->assertSee('Filing follow-up')
        ->assertSee('nipo_follow_up');
});

it('shows the empty state to staff with no notifications', function () {
    $this->actingAs(User::factory()->md()->create())
        ->get('/admin/notifications')
        ->assertOk()
        ->assertSee('No notifications yet.');
});

it('forbids an inventor from the admin inbox', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/notifications')
        ->assertForbidden();
});

it('shows the Notifications nav item to an MD', function () {
    $this->actingAs(User::factory()->md()->create())
        ->get('/admin')
        ->assertOk()
        ->assertSeeInOrder(['Overview', 'Patents', 'Notifications', 'Users'])
        ->assertSee('>Notifications</a>', false);
});

it('shows the Notifications nav item to a director', function () {
    $this->actingAs(User::factory()->director()->create())
        ->get('/admin')
        ->assertOk()
        ->assertSeeInOrder(['Overview', 'Patents', 'Notifications'])
        ->assertSee('>Notifications</a>', false)
        ->assertDontSee('>Users</a>', false);
});
