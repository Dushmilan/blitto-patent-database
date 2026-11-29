@props(['notification', 'linkSubject' => false])

@php
    $isUnread = $notification->read_at === null;
@endphp

<x-ui.card>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-2">
            @if ($isUnread)
                <span class="mt-2 h-2 w-2 shrink-0 rounded-pill bg-brand-tag" aria-hidden="true"></span>
            @endif
            <h2 @class(['text-body-md text-ink', 'font-semibold' => $isUnread, 'font-medium' => ! $isUnread])>
                @if ($linkSubject)
                    <a href="{{ route('notifications.show', $notification) }}" class="underline">{{ $notification->subject }}</a>
                @else
                    {{ $notification->subject }}
                @endif
            </h2>
        </div>

        <div class="flex items-center gap-2">
            @if ($isUnread)
                <x-ui.badge tone="info">Unread</x-ui.badge>
            @endif
            <x-ui.badge tone="neutral">{{ $notification->kind }}</x-ui.badge>
        </div>
    </div>

    <p class="mt-2 whitespace-pre-line text-body-sm text-slate">{{ $notification->body }}</p>
    <p class="mt-2 text-caption text-steel">{{ $notification->sent_at?->toDayDateTimeString() }}</p>

    <div class="mt-4 flex flex-wrap items-center gap-4 border-t border-hairline-soft pt-3">
        <form method="POST" action="{{ $isUnread ? route('notifications.mark-read', $notification) : route('notifications.mark-unread', $notification) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="text-body-sm text-ink underline">
                {{ $isUnread ? 'Mark as read' : 'Mark as unread' }}
            </button>
        </form>

        <button
            type="button"
            data-dialog-open="#confirm-delete-notification-{{ $notification->id }}"
            class="text-body-sm text-brand-error underline"
        >Delete</button>

        <dialog id="confirm-delete-notification-{{ $notification->id }}" class="rounded-card border border-hairline bg-canvas p-6 text-ink">
            <p class="text-body-md">Delete this notification?</p>
            <p class="mt-2 text-body-sm text-steel">This cannot be undone.</p>
            <div class="mt-4 flex gap-3">
                <form method="POST" action="{{ route('notifications.destroy', $notification) }}">
                    @csrf
                    @method('DELETE')
                    <x-ui.button variant="danger" type="submit">Delete</x-ui.button>
                </form>
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-pill border border-hairline px-5 py-2.5 text-body-sm">Cancel</button>
            </div>
        </dialog>
    </div>
</x-ui.card>
