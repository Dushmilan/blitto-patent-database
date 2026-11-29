@props(['notifications', 'inboxRoute'])

<div
    id="notification-popover"
    data-notification-popover
    hidden
    role="dialog"
    aria-label="Notifications"
    class="fixed inset-x-4 top-16 z-50 rounded-card border border-hairline bg-canvas shadow-lg sm:absolute sm:inset-x-auto sm:right-0 sm:top-12 sm:w-96"
>
    <div class="flex items-center justify-between border-b border-hairline-soft px-4 py-3">
        <p class="text-body-sm font-semibold text-ink">Notifications</p>
        <form method="POST" action="{{ route('notifications.read') }}" data-notification-mark-all-form>
            @csrf
            <button type="submit" class="text-body-sm text-ink underline">Mark all read</button>
        </form>
    </div>

    @if ($notifications->isEmpty())
        <p class="px-4 py-6 text-body-sm text-steel">You&rsquo;re all caught up.</p>
    @else
        <ul class="max-h-96 divide-y divide-hairline-soft overflow-y-auto">
            @foreach ($notifications as $notification)
                <li>
                    <a href="{{ route('notifications.show', $notification) }}" class="flex items-start gap-2 px-4 py-3 hover:bg-surface-soft">
                        @if ($notification->read_at === null)
                            <span class="mt-2 h-2 w-2 shrink-0 rounded-pill bg-brand-tag" aria-hidden="true"></span>
                        @endif
                        <span>
                            <span class="block text-body-sm font-medium text-ink">{{ $notification->subject }}</span>
                            <span class="mt-0.5 block line-clamp-2 text-body-sm text-steel">{{ \Illuminate\Support\Str::limit($notification->body, 80) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="border-t border-hairline-soft px-4 py-3">
        <a href="{{ route($inboxRoute) }}" class="text-body-sm text-ink underline">View all</a>
    </div>
</div>
