<x-layouts.app :title="'Notification'">
    <div class="space-y-6">
        <a href="{{ route($notificationInboxRoute) }}" class="text-body-sm text-ink underline">&larr; Back to notifications</a>

        @if ($notification->read_at === null && ! session('markedUnread'))
            <form method="POST" action="{{ route('notifications.mark-read', $notification) }}" data-auto-mark-read hidden>
                @csrf
                @method('PATCH')
            </form>
        @endif

        <x-notifications.item :notification="$notification" />
    </div>
</x-layouts.app>
