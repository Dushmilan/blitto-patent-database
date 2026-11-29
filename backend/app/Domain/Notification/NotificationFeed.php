<?php

namespace App\Domain\Notification;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read side of the notification log: what the addressed user may see, plus the
 * unread projection the bell badge and inbox use (spec §9).
 */
final class NotificationFeed
{
    public const MAX_ROWS = 100;

    public const MAX_SUMMARY_ROWS = 5;

    /**
     * @return Collection<int, Notification>
     */
    public function forUser(User $user): Collection
    {
        return Notification::query()
            ->where('recipient_email', $user->email)
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit(self::MAX_ROWS)
            ->get();
    }

    public function countFor(User $user): int
    {
        return Notification::query()->where('recipient_email', $user->email)->count();
    }

    public function unreadCountFor(User $user): int
    {
        return Notification::query()
            ->where('recipient_email', $user->email)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * @return Collection<int, Notification>
     */
    public function latestUnreadFor(User $user, int $limit = self::MAX_SUMMARY_ROWS): Collection
    {
        return Notification::query()
            ->where('recipient_email', $user->email)
            ->whereNull('read_at')
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return int the number of rows marked read
     */
    public function markAllReadFor(User $user): int
    {
        return Notification::query()
            ->where('recipient_email', $user->email)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function findForUser(User $user, string $notificationId): ?Notification
    {
        return Notification::query()
            ->where('recipient_email', $user->email)
            ->whereKey($notificationId)
            ->first();
    }

    public function markReadFor(Notification $notification): void
    {
        $notification->update(['read_at' => now()]);
    }

    public function markUnreadFor(Notification $notification): void
    {
        $notification->update(['read_at' => null]);
    }

    public function deleteFor(User $user, string $notificationId): bool
    {
        $notification = $this->findForUser($user, $notificationId);

        if ($notification === null) {
            return false;
        }

        return (bool) $notification->delete();
    }

    /**
     * @return int the number of rows deleted
     */
    public function deleteAllFor(User $user): int
    {
        return Notification::query()
            ->where('recipient_email', $user->email)
            ->delete();
    }
}
