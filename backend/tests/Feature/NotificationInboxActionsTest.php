<?php

use App\Models\Notification;
use App\Models\User;

function makeActionableNotification(
    string $email,
    string $subject,
    string $sentAt = '2026-10-31 09:00:00',
): Notification {
    $notification = new Notification([
        'recipient_email' => $email,
        'subject' => $subject,
        'body' => 'Body of '.$subject,
        'kind' => 'document_request',
    ]);
    $notification->sent_at = $sentAt;
    $notification->save();

    return $notification;
}

it('marks a single notification read and leaves the others alone', function () {
    $mine = makeActionableNotification('mine@pdn.ac.lk', 'Mine');
    $other = makeActionableNotification('mine@pdn.ac.lk', 'Other');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->patch("/notifications/{$mine->id}/read")
        ->assertRedirect();

    expect($mine->fresh()->read_at)->not->toBeNull()
        ->and($other->fresh()->read_at)->toBeNull();
});

it('marks a read notification unread again', function () {
    $read = makeActionableNotification('mine@pdn.ac.lk', 'Already read');
    $read->update(['read_at' => now()]);

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->patch("/notifications/{$read->id}/unread")
        ->assertRedirect();

    expect($read->fresh()->read_at)->toBeNull();
});

it('deletes a single notification', function () {
    $mine = makeActionableNotification('mine@pdn.ac.lk', 'Mine');
    $other = makeActionableNotification('mine@pdn.ac.lk', 'Other');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->delete("/notifications/{$mine->id}")
        ->assertRedirect();

    expect(Notification::query()->whereKey($mine->id)->exists())->toBeFalse()
        ->and(Notification::query()->whereKey($other->id)->exists())->toBeTrue();
});

it('deletes every notification for the viewer and leaves other recipients alone', function () {
    makeActionableNotification('mine@pdn.ac.lk', 'One');
    makeActionableNotification('mine@pdn.ac.lk', 'Two');
    $theirs = makeActionableNotification('theirs@pdn.ac.lk', 'Theirs');

    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->delete('/notifications')
        ->assertRedirect();

    expect(Notification::query()->where('recipient_email', 'mine@pdn.ac.lk')->count())->toBe(0)
        ->and(Notification::query()->whereKey($theirs->id)->exists())->toBeTrue();
});

it('refuses to read or delete another recipient’s notification', function () {
    $theirs = makeActionableNotification('theirs@pdn.ac.lk', 'Theirs');
    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)->patch("/notifications/{$theirs->id}/read")->assertNotFound();
    $this->actingAs($viewer)->delete("/notifications/{$theirs->id}")->assertNotFound();

    expect($theirs->fresh())->not->toBeNull()
        ->and($theirs->fresh()->read_at)->toBeNull();
});

it('requires authentication to change notifications', function () {
    $notification = makeActionableNotification('mine@pdn.ac.lk', 'Mine');

    $this->delete("/notifications/{$notification->id}")->assertRedirect('/login');
    $this->patch("/notifications/{$notification->id}/read")->assertRedirect('/login');

    expect($notification->fresh())->not->toBeNull()
        ->and($notification->fresh()->read_at)->toBeNull();
});

it('shows read, unread and delete controls in the staff inbox', function () {
    $unread = makeActionableNotification('md@pdn.ac.lk', 'Unread one');
    $read = makeActionableNotification('md@pdn.ac.lk', 'Read one');
    $read->update(['read_at' => now()]);

    $viewer = User::factory()->md()->create(['email' => 'md@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/admin/notifications?view=all')
        ->assertOk()
        ->assertSee('Mark as read')
        ->assertSee('Mark as unread')
        ->assertSee('Mark all read')
        ->assertSee('Delete all')
        ->assertSee(route('notifications.mark-read', $unread), false)
        ->assertSee(route('notifications.mark-unread', $read), false)
        ->assertSee(route('notifications.destroy', $unread), false)
        ->assertSee(route('notifications.clear'), false)
        ->assertSee('data-dialog-open', false);
});

it('shows the same controls in the inventor inbox', function () {
    $unread = makeActionableNotification('mine@pdn.ac.lk', 'One');
    $viewer = User::factory()->create(['email' => 'mine@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/user/notifications')
        ->assertOk()
        ->assertSee('Mark as read')
        ->assertSee('Mark all read')
        ->assertSee('Delete all')
        ->assertSee(route('notifications.mark-read', $unread), false);
});

it('marks unread rows in the inbox and leaves read rows plain', function () {
    makeActionableNotification('md@pdn.ac.lk', 'Unread one');
    $read = makeActionableNotification('md@pdn.ac.lk', 'Read one');
    $read->update(['read_at' => now()]);

    $viewer = User::factory()->md()->create(['email' => 'md@pdn.ac.lk']);

    $this->actingAs($viewer)
        ->get('/admin/notifications?view=all')
        ->assertOk()
        ->assertSee('Unread')
        ->assertSee('Mark as unread');
});
