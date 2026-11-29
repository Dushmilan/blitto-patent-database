// The whole client-side surface: confirmation dialogs, the mobile drawer and
// toast dismissal. Everything else is server-rendered (spec §7.4).

document.addEventListener('change', (event) => {
    const control = event.target.closest('[data-auto-submit]');

    if (control?.form) {
        control.form.requestSubmit();
    }
});

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');

    if (opener) {
        event.preventDefault();
        const dialog = document.querySelector(opener.dataset.dialogOpen);

        if (dialog) {
            dialog.showModal();
        }

        return;
    }

    const dismiss = event.target.closest('[data-toast-dismiss]');

    if (dismiss) {
        dismiss.closest('[data-toast]')?.remove();

        return;
    }

    const toggle = event.target.closest('[data-drawer-toggle]');

    if (toggle) {
        const drawer = document.querySelector('#sidebar');

        if (drawer) {
            const hidden = drawer.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', String(! hidden));
        }
    }
});

// Notification bell: poll for unread count and toast arrivals while the app is
// open. The first successful poll primes the seen set so existing unread rows
// do not all pop at once.
const NOTIFICATION_POLL_MS = 20000;
const NOTIFICATION_TOAST_MS = 6000;

const notificationBell = document.querySelector('[data-notification-bell]');
const notificationToasts = document.querySelector('[data-notification-toasts]');
const notificationPopover = document.querySelector('[data-notification-popover]');
const notificationAutoMark = document.querySelector('[data-auto-mark-read]');

if (notificationAutoMark) {
    // Opening the detail page marks it read; the list and popover never do.
    // The visible Mark-as-read button remains the no-JS fallback.
    fetch(notificationAutoMark.action, {
        method: 'POST',
        body: new FormData(notificationAutoMark),
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    }).then(async (response) => {
        if (! response.ok) {
            return;
        }

        const data = await response.json();
        const count = Number(data.unread_count);

        if (! Number.isFinite(count) || ! notificationBell) {
            return;
        }

        notificationBell.dataset.unread = String(count);
        notificationBell.setAttribute('aria-label', `Notifications, ${count} unread`);

        const badge = notificationBell.querySelector('[data-notification-badge]');

        if (badge) {
            badge.textContent = String(count);
            badge.classList.toggle('hidden', count === 0);
            badge.classList.toggle('inline-flex', count > 0);
        }
    }).catch(() => {
        // Transient failure: the unread state simply persists.
    });
}

if (notificationBell && notificationPopover) {
    const setExpanded = (open) => {
        notificationBell.setAttribute('aria-expanded', String(open));
    };

    notificationBell.addEventListener('click', (event) => {
        event.preventDefault();
        notificationPopover.hidden = ! notificationPopover.hidden;
        setExpanded(! notificationPopover.hidden);
    });

    document.addEventListener('click', (event) => {
        if (notificationPopover.hidden) {
            return;
        }

        if (! event.target.closest('[data-notification-popover]') && ! event.target.closest('[data-notification-bell]')) {
            notificationPopover.hidden = true;
            setExpanded(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && ! notificationPopover.hidden) {
            notificationPopover.hidden = true;
            setExpanded(false);
            notificationBell.focus({ preventScroll: true });
        }
    });

    const markAllForm = notificationPopover.querySelector('[data-notification-mark-all-form]');

    markAllForm?.addEventListener('submit', async (event) => {
        event.preventDefault();

        try {
            const response = await fetch(markAllForm.action, {
                method: 'POST',
                body: new FormData(markAllForm),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                markAllForm.submit();

                return;
            }

            const data = await response.json();
            const badge = notificationBell.querySelector('[data-notification-badge]');

            if (badge) {
                const count = Number(data.unread_count) || 0;
                badge.textContent = String(count);
                badge.classList.toggle('hidden', count === 0);
                badge.classList.toggle('inline-flex', count > 0);
            }

            notificationPopover.querySelectorAll('.bg-brand-tag').forEach((dot) => dot.remove());
        } catch {
            markAllForm.submit();
        }
    });
}

if (notificationBell && notificationToasts) {
    const endpoint = notificationBell.dataset.notificationEndpoint;
    const seen = new Set();
    let primed = false;
    let inFlight = false;

    const updateBadge = (count) => {
        notificationBell.dataset.unread = String(count);
        notificationBell.setAttribute('aria-label', `Notifications, ${count} unread`);

        const badge = notificationBell.querySelector('[data-notification-badge]');

        if (!badge) {
            return;
        }

        badge.textContent = String(count);
        badge.classList.toggle('hidden', count === 0);
        badge.classList.toggle('inline-flex', count > 0);
    };

    const showToast = (notification) => {
        const toast = document.createElement('div');
        toast.dataset.notificationToast = '';
        toast.className = 'pointer-events-auto rounded-card border border-hairline border-l-4 border-l-brand-tag bg-canvas px-4 py-3 text-body-sm text-ink shadow-lg';

        const header = document.createElement('div');
        header.className = 'flex items-start justify-between gap-3';

        const title = document.createElement('p');
        title.className = 'font-medium';
        title.textContent = notification.subject;

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'text-steel hover:text-ink';
        close.setAttribute('aria-label', 'Dismiss notification');
        close.textContent = '\u00d7';
        close.addEventListener('click', () => toast.remove());

        header.append(title, close);

        const body = document.createElement('p');
        body.className = 'mt-1 line-clamp-2 text-steel';
        body.textContent = notification.body;

        const view = document.createElement('a');
        view.href = endpoint.replace(/\/summary$/, `/${notification.id}`);
        view.className = 'mt-2 inline-block text-brand-tag underline';
        view.textContent = 'View';

        toast.append(header, body, view);
        notificationToasts.append(toast);
        window.setTimeout(() => toast.remove(), NOTIFICATION_TOAST_MS);
    };

    const poll = async () => {
        if (inFlight || document.visibilityState === 'hidden') {
            return;
        }

        inFlight = true;

        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                return;
            }

            const data = await response.json();
            updateBadge(Number(data.unread_count) || 0);

            const notifications = Array.isArray(data.notifications) ? data.notifications : [];

            if (! primed) {
                notifications.forEach((notification) => seen.add(notification.id));
                primed = true;

                return;
            }

            notifications.forEach((notification) => {
                if (seen.has(notification.id)) {
                    return;
                }

                seen.add(notification.id);
                showToast(notification);
            });
        } catch {
            // A failed poll is transient; the next tick retries.
        } finally {
            inFlight = false;
        }
    };

    poll();
    window.setInterval(poll, NOTIFICATION_POLL_MS);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            poll();
        }
    });
    window.addEventListener('focus', poll);
}
