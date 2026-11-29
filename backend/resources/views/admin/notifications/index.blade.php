<x-layouts.app :title="'Notifications'">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-3 font-semibold text-ink">Notifications</h1>
                <p class="mt-1 text-body-sm text-steel">Document requests and system updates, newest first.</p>
            </div>

            <x-notifications.toolbar :unread-count="$unreadCount" :total-count="$totalCount" :view="$view" />
        </div>

        @if ($notifications->isEmpty())
            @if ($totalCount === 0)
                <x-ui.empty-state title="No notifications yet." description="Document requests and system updates will appear here." />
            @else
                <x-ui.empty-state title="You're all caught up." description="No unread notifications. Show read to revisit earlier updates." />
            @endif
        @else
            <ul class="space-y-4" data-notification-list>
                @foreach ($notifications as $notification)
                    <li>
                        <x-notifications.item :notification="$notification" :link-subject="true" />
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
