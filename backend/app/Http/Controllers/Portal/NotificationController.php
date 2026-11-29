<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Notification\NotificationFeed;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class NotificationController extends Controller
{
    public function __invoke(Request $request, NotificationFeed $feed): View
    {
        $viewer = $request->user();
        $view = $request->query('view') === 'all' ? 'all' : 'unread';

        return view('portal.notifications.index', [
            'viewer' => $viewer,
            'notifications' => $feed->forUser($viewer, $view !== 'all'),
            'unreadCount' => $feed->unreadCountFor($viewer),
            'totalCount' => $feed->countFor($viewer),
            'view' => $view,
        ]);
    }
}
