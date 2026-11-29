<x-layouts.app :title="'Notification'">
    <div class="space-y-6">
        <a href="{{ route($notificationInboxRoute) }}" class="text-body-sm text-ink underline">&larr; Back to notifications</a>

        <x-notifications.item :notification="$notification" />
    </div>
</x-layouts.app>
