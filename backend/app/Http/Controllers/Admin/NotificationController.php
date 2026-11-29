<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Notification\NotificationFeed;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The staff-facing inbox: the same durable feed the JSON endpoint exposes,
 * rendered for the admin panel so MD and Director can see document requests.
 */
final class NotificationController extends Controller
{
    public function __invoke(Request $request, NotificationFeed $feed): View
    {
        $viewer = $request->user();

        return view('admin.notifications.index', [
            'viewer' => $viewer,
            'notifications' => $feed->forUser($viewer),
            'unreadCount' => $feed->unreadCountFor($viewer),
            'totalCount' => $feed->countFor($viewer),
        ]);
    }
}
