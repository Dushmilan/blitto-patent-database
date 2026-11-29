<?php

namespace App\Http\Controllers;

use App\Domain\Notification\NotificationFeed;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * JSON parity with the reference SPA's `GET /notifications`, plus the summary
 * the bell polls and the mark-all-read action. The Blade pages read the feed
 * directly (same process).
 */
final class NotificationController extends Controller
{
    public function __invoke(Request $request, NotificationFeed $feed): JsonResponse
    {
        return response()->json($feed->forUser($request->user()));
    }

    public function summary(Request $request, NotificationFeed $feed): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread_count' => $feed->unreadCountFor($user),
            'notifications' => $feed->latestUnreadFor($user)
                ->map(static fn (Notification $notification): array => [
                    'id' => $notification->id,
                    'subject' => $notification->subject,
                    'body' => $notification->body,
                    'kind' => $notification->kind,
                    'sent_at' => $notification->sent_at,
                ])
                ->values(),
        ]);
    }

    public function show(Request $request, NotificationFeed $feed, string $notificationId): View
    {
        $notification = $feed->findForUser($request->user(), $notificationId);

        abort_if($notification === null, 404);

        return view('notifications.show', [
            'viewer' => $request->user(),
            'notification' => $notification,
            'notificationInboxRoute' => $request->user()->role === 'user'
                ? 'portal.notifications.index'
                : 'admin.notifications.index',
        ]);
    }

    public function markRead(Request $request, NotificationFeed $feed): JsonResponse|RedirectResponse
    {
        $feed->markAllReadFor($request->user());

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => 0]);
        }

        return back()->with('status', 'Notifications marked as read.');
    }

    public function markOneRead(Request $request, NotificationFeed $feed, string $notificationId): JsonResponse|RedirectResponse
    {
        $notification = $feed->findForUser($request->user(), $notificationId);

        abort_if($notification === null, 404);

        $feed->markReadFor($notification);

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => $feed->unreadCountFor($request->user())]);
        }

        return back()->with('status', 'Notification marked as read.');
    }

    public function markOneUnread(Request $request, NotificationFeed $feed, string $notificationId): JsonResponse|RedirectResponse
    {
        $notification = $feed->findForUser($request->user(), $notificationId);

        abort_if($notification === null, 404);

        $feed->markUnreadFor($notification);

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => $feed->unreadCountFor($request->user())]);
        }

        return back()->with('status', 'Notification marked as unread.')->with('markedUnread', true);
    }

    public function destroy(Request $request, NotificationFeed $feed, string $notificationId): Response|RedirectResponse
    {
        abort_unless($feed->deleteFor($request->user(), $notificationId), 404);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back()->with('status', 'Notification deleted.');
    }

    public function clear(Request $request, NotificationFeed $feed): Response|RedirectResponse
    {
        $feed->deleteAllFor($request->user());

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back()->with('status', 'All notifications deleted.');
    }
}
