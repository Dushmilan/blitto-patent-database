@props(['unreadCount' => 0, 'totalCount' => 0, 'view' => 'unread'])

@if ($unreadCount > 0 || $totalCount > 0)
    <div class="flex flex-wrap items-center justify-end gap-4">
        @if ($view === 'all')
            <a href="{{ url()->current() }}" class="text-body-sm text-ink underline">Hide read</a>
        @else
            <a href="{{ url()->current().'?view=all' }}" class="text-body-sm text-ink underline">Show read</a>
        @endif

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read') }}">
                @csrf
                <button type="submit" class="text-body-sm text-ink underline">Mark all read</button>
            </form>
        @endif

        @if ($totalCount > 0)
            <button
                type="button"
                data-dialog-open="#confirm-delete-all-notifications"
                class="text-body-sm text-brand-error underline"
            >Delete all</button>

            <dialog id="confirm-delete-all-notifications" class="rounded-card border border-hairline bg-canvas p-6 text-ink">
                <p class="text-body-md">Delete all {{ $totalCount }} notifications?</p>
                <p class="mt-2 text-body-sm text-steel">This cannot be undone.</p>
                <div class="mt-4 flex gap-3">
                    <form method="POST" action="{{ route('notifications.clear') }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button variant="danger" type="submit">Delete all</x-ui.button>
                    </form>
                    <button type="button" onclick="this.closest('dialog').close()" class="rounded-pill border border-hairline px-5 py-2.5 text-body-sm">Cancel</button>
                </div>
            </dialog>
        @endif
    </div>
@endif
