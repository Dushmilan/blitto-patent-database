# Notification Tray (#81) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implement issue #81 decisions (unread-default inbox, bell popover with history page retained, linkable detail view with auto-mark-read) behind TDD.

**Architecture:** Extend `NotificationFeed` with view filtering and popover ordering, keeping the JSON `GET /notifications` parity (all 100). Add a recipient-scoped `GET /notifications/{id}` detail route with `whereUuid`, reuse existing PATCH/DELETE endpoints from popover/detail via fetch with no-JS fallbacks.

**Tech Stack:** PHP 8.3, Laravel 13, Blade + vanilla JS (`backend/resources/js/app.js`), Pest, Tailwind utility classes already in use.

**Spec:** GitHub issue #81 (notification tray Q1=B unread-default, Q2=popover+history page, auto-mark on open) plus current code: `NotificationFeed::forUser/max rows 100`, `NotificationController::summary` (unread 5), bell `<a>` + 20s polling in `app.js`, `components/notifications/{item,toolbar}.blade.php`.

## Global Constraints

- PHP 8.3 APIs only; confirm package versions via `composer show` before relying on new APIs.
- Follow `backend/AGENTS.md` conventions and sibling file structure; reuse `x-ui` components.
- No new dependencies without approval.
- Every endpoint stays dual-mode (JSON + redirect) as today.
- Recipient scoping mandatory: never leak another recipient's notification (404 otherwise).
- Pest tests via `php artisan make:test --pest`; run narrowest tests per change; `vendor/bin/pint --dirty --format agent` after PHP changes.
- Do not delete tests without approval.

## Review Focus

- Direct GET of another recipient's detail id must 404 and mark nothing read.
- Opening inbox list or popover must never mark anything read by itself.
- `GET /notifications/summary` must still resolve when a detail route with `{id}` exists (route collision on `summary`/`read`).
- Popover with 0 notifications and with 200 notifications must render sane capped output (empty state, max 8 rows).
- No-JS fallback: bell link navigates to inbox, detail page still shows Mark-as-read button and works via plain forms.

---

### Task 1: Feed filtering + popover ordering

**Files:**
- Modify: `backend/app/Domain/Notification/NotificationFeed.php`
- Test: `backend/tests/Feature/NotificationTray81Test.php`

**Interfaces:**
- Consumes: `Notification::where recipient_email, read_at, sent_at` as today.
- Produces: `forUser(User $user, bool $unreadOnly = false): Collection` (default false preserves JSON parity); `latestForPopover(User $user, int $limit = 8): Collection` (unread newest-first, then newest read to fill cap).

- [ ] **Step 1: Write the failing test**

```php
it('returns only unread by default filter and all when asked', function () {
    // one unread + one read for mine; assert forUser($viewer, true) hides read, forUser($viewer) shows both
});
it('returns unread-first capped rows for the popover', function () {
    // 2 unread + 2 read; assert latestForPopover($viewer, 3) order = newest unread, older unread, newest read
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=NotificationTray81`
Expected: FAIL with "Call to undefined method" for new signature/method.

- [ ] **Step 3: Implement `forUser` unread flag + `latestForPopover` in `backend/app/Domain/Notification/NotificationFeed.php`**

Keep `MAX_ROWS=100`, `MAX_SUMMARY_ROWS=5`; add `MAX_POPOVER_ROWS=8`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=NotificationTray81`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add backend/app/Domain/Notification/NotificationFeed.php backend/tests/Feature/NotificationTray81Test.php
git commit -m "feat(notifications): unread filter and popover ordering for #81"
```

### Task 2: Inbox defaults to unread with Show-read toggle

**Files:**
- Modify: `backend/app/Http/Controllers/Admin/NotificationController.php`
- Modify: `backend/app/Http/Controllers/Portal/NotificationController.php`
- Modify: `backend/resources/views/components/notifications/toolbar.blade.php`
- Modify: `backend/resources/views/admin/notifications/index.blade.php`
- Modify: `backend/resources/views/portal/notifications/index.blade.php`
- Test: `backend/tests/Feature/NotificationTray81Test.php`

**Interfaces:**
- Consumes: Task 1 `forUser($viewer, $unreadOnly)`.
- Produces: `?view=all` query handling in both inbox controllers; toolbar toggle link preserving behavior.

- [ ] **Step 1: Write the failing test**

```php
it('shows unread only by default and all with view=all', function () {
    // actingAs mine get /admin/notifications sees unread, hides read; get with ?view=all sees both
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="shows unread only"`
Expected: FAIL (read row still visible by default).

- [ ] **Step 3: Implement `?view` handling in Admin + Portal `NotificationController::__invoke` and toolbar toggle in `toolbar.blade.php`**

Pass `view` + counts to index blades; update empty-state copy for unread-empty vs all-empty.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=NotificationTray81`
Expected: PASS; also `php artisan test --compact --filter=Notification` still PASS (update old inbox tests only if default change breaks them).

- [ ] **Step 5: Commit**

```bash
git add backend/app/Http/Controllers/Admin/NotificationController.php backend/app/Http/Controllers/Portal/NotificationController.php backend/resources/views/components/notifications/toolbar.blade.php backend/resources/views/admin/notifications/index.blade.php backend/resources/views/portal/notifications/index.blade.php backend/tests/Feature/NotificationTray81Test.php
git commit -m "feat(notifications): unread-default inbox with show-read toggle for #81"
```

### Task 3: Linkable detail view with auto-mark-read

**Files:**
- Create: `backend/resources/views/notifications/show.blade.php` (or `components/notifications/detail` per sibling convention — decide at implementation, keep one clear owner)
- Modify: `backend/routes/web.php`
- Modify: `backend/app/Http/Controllers/NotificationController.php` (add `show`)
- Test: `backend/tests/Feature/NotificationTray81Test.php`

**Interfaces:**
- Consumes: `NotificationFeed::findForUser`.
- Produces: `GET /notifications/{notificationId}` named `notifications.show`, `whereUuid`, auth middleware, recipient-scoped 404; detail view with back link + existing mark-read/unread + delete forms.

- [ ] **Step 1: Write the failing test**

```php
it('renders own notification detail and 404s for others', function () {
    // actingAs mine get /notifications/{mine} 200 sees subject; get /notifications/{theirs} 404
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="renders own notification detail"`
Expected: FAIL with 404 (route missing).

- [ ] **Step 3: Implement `show` in `NotificationController` + `GET` route with `whereUuid` placed after `/summary` in `backend/routes/web.php` + detail Blade**

Reuse `x-notifications.item`-style markup plus back link to inbox.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=NotificationTray81`
Expected: PASS; verify `php artisan route:list --name=notifications` shows `summary` still resolving.

- [ ] **Step 5: Commit**

```bash
git add backend/routes/web.php backend/app/Http/Controllers/NotificationController.php backend/resources/views/notifications/show.blade.php backend/tests/Feature/NotificationTray81Test.php
git commit -m "feat(notifications): linkable detail view for #81"
```

### Task 4: Bell popover (progressive enhancement)

**Files:**
- Create: `backend/resources/views/components/notifications/popover.blade.php`
- Modify: `backend/resources/views/components/layouts/app.blade.php`
- Modify: `backend/app/Providers/AppServiceProvider.php` (share popover rows)
- Modify: `backend/resources/js/app.js`
- Test: `backend/tests/Feature/NotificationTray81Test.php`

**Interfaces:**
- Consumes: Task 1 `latestForPopover`; existing `notifications.summary`, `notifications.read`, `notifications.show` routes.
- Produces: Hidden popover markup (`data-notification-popover`), JS open/close with `Escape`/outside-click/focus-return, `Mark all read` fetch updating `[data-notification-badge]`.

- [ ] **Step 1: Write the failing test**

```php
it('renders a hidden popover with recent rows for signed-in viewers', function () {
    // get /admin sees data-notification-popover with newest subject + View-all link; guests see none
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="hidden popover"`
Expected: FAIL (missing `data-notification-popover`).

- [ ] **Step 3: Implement `popover.blade.php` (max 8 rows, unread dot, snippet, footer Mark-all-read + View-all, no Delete-all) + layout include + provider share + `app.js` wiring**

Bell stays a real link; JS intercepts click. Below `sm` popover becomes full-width sheet via Tailwind classes.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=NotificationTray81`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add backend/resources/views/components/notifications/popover.blade.php backend/resources/views/components/layouts/app.blade.php backend/app/Providers/AppServiceProvider.php backend/resources/js/app.js backend/tests/Feature/NotificationTray81Test.php
git commit -m "feat(notifications): bell popover with history page for #81"
```

### Task 5: Toast detail links + detail auto-mark wiring

**Files:**
- Modify: `backend/resources/js/app.js`
- Modify: `backend/resources/views/notifications/show.blade.php` (add `data-auto-mark-read` hook)
- Test: `backend/tests/Feature/NotificationTray81Test.php` (JS behavior asserted via markup hooks, not a browser run)

**Interfaces:**
- Consumes: Tasks 3–4 routes/endpoints.
- Produces: Toast `View` href targets `notifications.show`; detail page auto-fires existing PATCH read endpoint on load and updates badge; no-JS button remains.

- [ ] **Step 1: Write the failing test**

```php
it('exposes auto-mark hook on unread detail', function () {
    // get unread detail sees data-auto-mark-read + PATCH endpoint; read detail does not
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="auto-mark hook"`
Expected: FAIL (missing hook).

- [ ] **Step 3: Implement toast href change + detail auto-mark fetch in `app.js` + hook in `show.blade.php`**

Opening list/popover still marks nothing; only detail open fires PATCH.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=NotificationTray81`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add backend/resources/js/app.js backend/resources/views/notifications/show.blade.php backend/tests/Feature/NotificationTray81Test.php
git commit -m "feat(notifications): toast detail links and auto-mark for #81"
```

### Task 6: Polish — a11y, mobile, pint, suite, graph

**Files:**
- Modify: touched Blade/JS as needed
- Test: full suite

**Interfaces:**
- Consumes: Tasks 1–5.
- Produces: `aria-expanded`/`role=dialog`/focus trap pass, mobile sheet verified, clean suite.

- [ ] **Step 1: Write the failing test (a11y hooks)**

```php
it('exposes dialog semantics on the popover', function () {
    // popover has role=dialog, aria-label, bell has aria-expanded=false initially
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="dialog semantics"`
Expected: FAIL

- [ ] **Step 3: Implement a11y + mobile sheet fixes**

- [ ] **Step 4: Run verifications**

Run: `vendor/bin/pint --dirty --format agent`
Run: `php artisan test --compact --filter=Notification`
Run: `php artisan test --compact`
Expected: all PASS, pristine output

- [ ] **Step 5: Update graph + commit**

```bash
graphify update .
git add -A
git commit -m "feat(notifications): a11y and mobile polish for #81"
```
