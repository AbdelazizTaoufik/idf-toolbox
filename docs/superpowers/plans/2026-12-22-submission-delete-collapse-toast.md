# Submission Delete: Collapse Animation + Toast Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the full-page reload after deleting a Kummerkasten submission (admin area) with an in-place collapse animation and a toast notification.

**Architecture:** Mirror the existing `data-book-loan-id` / `removeBookLoanCard` pattern in `resources/js/app.js`: give each submission card a stable `data-submission-id`, wrap the list in `data-submission-list` with an always-rendered `data-submission-empty` placeholder, and drive the collapse + list-empty toggling from plain JS instead of `location.reload()`. Success feedback moves from the session-flash banner (which depended on a reload that no longer happens) to a new reusable global `<x-toast/>` component, mounted once in `layout.blade.php` exactly like `<x-confirm-dialog/>`.

**Tech Stack:** Laravel Blade, Alpine.js, vanilla JS (`resources/js/app.js`), Tailwind, PHPUnit feature tests (this repo has no JS test runner — JS behavior is pinned by asserting on rendered Blade markup and on `resources/js/app.js`'s source text, exactly like `tests/Feature/AnimationMarkupTest.php` already does for `app.css`).

**Spec:** GitHub issue #32 ("Admin: Löschen eines Kummerkastenbeitrags per Collapse-Animation statt Page-Reload")

## Global Constraints

- No full page reload on delete success or failure.
- Collapse animates height + margin + opacity, not just opacity (unlike `removeBookLoanCard`).
- Toast auto-dismisses after 2–3 seconds (use 2500ms).
- `prefers-reduced-motion`: collapse happens instantly (no transition), matching the JS-level reduced-motion check pattern in `resources/js/hero-text-reveal.js`.
- Last remaining card removed → `data-submission-empty` placeholder appears (list is never truly empty in the DOM; empty state is shown/hidden via a persistent element, same as `data-book-loan-empty`).
- Failure (404/500): card stays, no animation, existing `alert()` error message - just drop the `location.reload()` calls.
- Backend response for `destroy.submission` stays `204 No Content` (controller untouched).

## Review Focus

- Deleting the only card on the current filtered/paginated view must reveal the empty placeholder, not leave an empty `<div class="space-y-4">`.
- A 404 (already-deleted elsewhere) must not animate/remove the card, since the issue requires the card to stay untouched on failure.
- `prefers-reduced-motion` users must see the card disappear instantly, not skip removal entirely.
- The dead `@if(session('success'))` banner in `admin/submission.blade.php` must actually be removed, not left displaying stale text on some unrelated future reload of that page.
- Toast must not swallow a second rapid delete's message (re-triggering while already visible should reset its 2500ms timer, not leave it stuck showing the first message only).

---

### Task 1: Global toast component

**Files:**
- Create: `resources/views/components/toast.blade.php`
- Modify: `resources/views/components/layout.blade.php` (mount next to `<x-confirm-dialog/>`)
- Modify: `resources/js/app.js` (add `window.showToast`)
- Test: `tests/Feature/ToastComponentTest.php`

**Interfaces:**
- Produces: `window.showToast(message: string)` — dispatches `window.dispatchEvent(new CustomEvent('toast:show', { detail: { message } }))`. Any later task calls this to surface a success message without a reload.

- [ ] **Step 1: Write the failing test**

```php
class ToastComponentTest extends TestCase
{
    public function test_toast_component_is_mounted_in_layout(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('toast:show.window', $html);
    }

    public function test_toast_markup_has_status_role_and_live_region(): void
    {
        $html = view('components.toast')->render();
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
    }

    public function test_show_toast_helper_exists_in_app_js(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('window.showToast = function', $js);
        $this->assertStringContainsString("new CustomEvent('toast:show'", $js);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter ToastComponentTest`
Expected: FAIL (component/helper don't exist yet)

- [ ] **Step 3: Implement `resources/views/components/toast.blade.php`**

Follow `confirm-dialog.blade.php`'s convention exactly: a single `x-data` root with `show`, `message`, and a `timeoutId` for re-trigger handling, listening via `x-on:toast:show.window="message = $event.detail.message; show = true; clearTimeout(timeoutId); timeoutId = setTimeout(() => show = false, 2500)"`. Fixed position (bottom-center, e.g. `fixed bottom-6 left-1/2 -translate-x-1/2 z-50`), reuse the existing green success-banner look (`bg-green-50 dark:bg-green-900/40 text-green-700 dark:text-green-200 rounded-2xl ... border border-green-100 dark:border-green-800`, checkmark svg from `admin/submission.blade.php`'s current banner), `x-transition` for enter/leave, outer element carries `role="status" aria-live="polite"`.

- [ ] **Step 4: Mount it in `resources/views/components/layout.blade.php`**

Add `<x-toast/>` directly after the existing `<x-confirm-dialog/>` line (layout.blade.php:57).

- [ ] **Step 5: Add `window.showToast` to `resources/js/app.js`**

Place it near `window.showBookLoanSuccess` (app.js:122) with a one-line comment pointing at `toast.blade.php` as the listener, same convention as the existing `showBookLoanSuccess`/`confirmDialog` helpers.

```js
window.showToast = function (message) {
    window.dispatchEvent(new CustomEvent('toast:show', { detail: { message } }));
};
```

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter ToastComponentTest`
Expected: PASS

- [ ] **Step 7: Commit**

```bash
git add resources/views/components/toast.blade.php resources/views/components/layout.blade.php resources/js/app.js tests/Feature/ToastComponentTest.php
git commit -m "feat: add a reusable global toast component"
```

---

### Task 2: Submission list/card markup — stable IDs and a persistent empty placeholder

**Files:**
- Modify: `resources/views/components/submission-card.blade.php` (add `index` prop, move `data-submission-id`/`animate-fade-slide-in`/`--stagger-delay` onto its own root element)
- Modify: `resources/views/admin/submission.blade.php` (drop the per-item wrapper div, add `data-submission-list` + always-rendered `data-submission-empty` placeholder, remove the dead `@if(session('success'))` banner)
- Test: `tests/Feature/SubmissionCardLayoutTest.php` (extend existing file)

**Interfaces:**
- Consumes: none from Task 1.
- Produces: every rendered card is `<div data-submission-id="{id}" class="animate-fade-slide-in" style="--stagger-delay: N">...</div>` (root element, no extra wrapper). The list container is `<div class="space-y-4" data-submission-list>`, followed by a sibling `<div data-submission-empty style="display: {{ $submissions->isEmpty() ? 'block' : 'none' }};">...</div>`. Task 3's `removeSubmissionCard` relies on exactly these three attributes.

- [ ] **Step 1: Write the failing test**

```php
public function test_cards_carry_a_stable_submission_id_and_list_has_empty_placeholder(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $submission = Submission::create(['title' => 'x', 'text' => 'x']);

    $response = $this->actingAs($admin)->get('/admin/submissions');

    $response->assertOk();
    $response->assertSee('data-submission-list', false);
    $response->assertSee('data-submission-id="' . $submission->id . '"', false);
    $response->assertSee('data-submission-empty', false);
    $response->assertDontSee('session(\'success\')', false); // old flash banner gone from the compiled view's literal markup check below
}

public function test_empty_placeholder_is_hidden_when_submissions_exist(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    Submission::create(['title' => 'x', 'text' => 'x']);

    $html = $this->actingAs($admin)->get('/admin/submissions')->getContent();

    $start = strpos($html, 'data-submission-empty');
    $tagStart = strrpos(substr($html, 0, $start), '<div');
    $tagEnd = strpos($html, '>', $start);
    $this->assertStringContainsString("display: none", substr($html, $tagStart, $tagEnd - $tagStart));
}

public function test_old_session_flash_banner_is_removed(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    Submission::create(['title' => 'x', 'text' => 'x']);

    $html = $this->actingAs($admin)
        ->withSession(['success' => 'Der Beitrag wurde erfolgreich gelöscht.'])
        ->get('/admin/submissions')
        ->getContent();

    $this->assertStringNotContainsString('bg-green-100 dark:bg-green-900 text-green-700', $html);
}
```

(Drop the awkward `assertDontSee('session(...)...)` line from the first test above — it can't match compiled HTML; rely on the dedicated third test instead.)

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter SubmissionCardLayoutTest`
Expected: FAIL (no `data-submission-id`/`data-submission-list`/`data-submission-empty`; old banner still present)

- [ ] **Step 3: Update `submission-card.blade.php`**

Add `@props(['submission', 'lastViewed' => null, 'index' => 0])`. Change the root `<div class="bg-white/80 ...">` to carry `data-submission-id="{{ $submission->id }}" class="animate-fade-slide-in bg-white/80 ..." style="--stagger-delay: {{ min($index, 10) }}"` — i.e. fold in the classes/attributes currently on `admin/submission.blade.php`'s per-item wrapper div, same shape as `book-loan-card.blade.php`'s root element.

- [ ] **Step 4: Update `admin/submission.blade.php`**

Remove the `@if(session('success'))...@endif` banner block entirely (dead code now that delete no longer reloads). Replace:
```blade
<div class="space-y-4">
    @forelse($submissions as $submission)
        <div class="animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
            <x-submission-card :submission="$submission" :last-viewed="$lastViewedMap[$submission->id] ?? null" />
        </div>
    @empty
        <div class="bg-white/80 ... text-center text-stone-500 dark:text-stone-400">
            Keine Beiträge gefunden.
        </div>
    @endforelse
</div>
```
with the always-rendered placeholder pattern from `book-loans-index.blade.php:340-349`:
```blade
<div class="space-y-4" data-submission-list>
    @foreach($submissions as $submission)
        <x-submission-card :submission="$submission" :last-viewed="$lastViewedMap[$submission->id] ?? null" :index="$loop->index" />
    @endforeach
    <div
        class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-white/20 p-6 sm:p-8 text-center text-stone-500 dark:text-stone-400"
        data-submission-empty
        style="display: {{ $submissions->isEmpty() ? 'block' : 'none' }};"
    >
        Keine Beiträge gefunden.
    </div>
</div>
```

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --filter SubmissionCardLayoutTest`
Expected: PASS

- [ ] **Step 6: Run the full existing suite to catch regressions from removing the wrapper div / banner**

Run: `php artisan test --filter "SubmissionCardLayoutTest|SubmissionFilterTest|SubmissionMarkTest|SubmissionCommentTest|AnimationMarkupTest"`
Expected: PASS

- [ ] **Step 7: Commit**

```bash
git add resources/views/components/submission-card.blade.php resources/views/admin/submission.blade.php tests/Feature/SubmissionCardLayoutTest.php
git commit -m "refactor: give submission cards a stable id and a persistent empty-list placeholder"
```

---

### Task 3: Collapse-and-remove JS + wire up the delete modal

**Files:**
- Modify: `resources/js/app.js` (add `window.removeSubmissionCard`)
- Modify: `resources/views/components/modals/delete-item.blade.php` (drop `location.reload()`, call the new helpers)
- Test: `tests/Feature/AnimationMarkupTest.php` (extend) + `tests/Feature/SubmissionDeleteRouteTest.php` stays as-is (backend unchanged)

**Interfaces:**
- Consumes: Task 1's `window.showToast(message)`; Task 2's `data-submission-id` / `data-submission-list` / `data-submission-empty` attributes.
- Produces: `window.removeSubmissionCard(descendantEl)` — finds `descendantEl.closest('[data-submission-id]')`, collapses it (height → 0, margin-block → 0, opacity → 0 over ~300ms, skipped entirely under `prefers-reduced-motion`), removes it from the DOM, and shows `[data-submission-empty]` once `[data-submission-list]` has no more `[data-submission-id]` children. No other task calls this function.

- [ ] **Step 1: Write the failing test**

```php
// in AnimationMarkupTest.php
public function test_delete_item_modal_no_longer_reloads_the_page(): void
{
    $html = view('components.modals.delete-item', ['id' => 1])->render();

    $this->assertStringNotContainsString('location.reload()', $html);
    $this->assertStringContainsString('window.removeSubmissionCard', $html);
    $this->assertStringContainsString('window.showToast', $html);
}

public function test_remove_submission_card_helper_exists_and_is_reduced_motion_aware(): void
{
    $js = file_get_contents(resource_path('js/app.js'));

    $this->assertStringContainsString('window.removeSubmissionCard = function', $js);
    $this->assertStringContainsString("data-submission-id", $js);
    $this->assertStringContainsString("data-submission-empty", $js);
    $this->assertStringContainsString('prefers-reduced-motion', $js);
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter AnimationMarkupTest`
Expected: FAIL

- [ ] **Step 3: Implement `window.removeSubmissionCard` in `resources/js/app.js`**

Place near `removeBookLoanCard` (app.js:154-168). Needs its own `prefersReducedMotion()` check (duplicate the one-liner from `hero-text-reveal.js`, matching that file's documented convention of each module having its own copy). Non-reduced-motion path: read `card.scrollHeight`, set explicit `height`/`margin` inline styles to their current computed values first (so the transition has a defined starting point), force a reflow, then transition `height`, `margin-block`, `opacity` to `0` over e.g. 300ms `ease-out`; on `transitionend` (or a matching `setTimeout` fallback) remove the element and check the empty state. Reduced-motion path: remove immediately and check the empty state synchronously.

```js
window.removeSubmissionCard = function (descendantEl) {
    const card = descendantEl.closest('[data-submission-id]');
    if (!card) return;
    const list = card.closest('[data-submission-list]');

    const finish = () => {
        card.remove();
        const empty = list?.querySelector('[data-submission-empty]');
        if (empty && !list.querySelector('[data-submission-id]')) {
            empty.style.display = 'block';
        }
    };

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        finish();
        return;
    }
    // collapse height/margin/opacity, then finish() - see plan for the exact sequence
};
```

- [ ] **Step 4: Update `delete-item.blade.php`'s inline script**

Replace the `.then(response => {...})` block: on `response.ok`, call `window.removeSubmissionCard(submitButton)` and `window.showToast('Der Beitrag wurde erfolgreich gelöscht.')` instead of `location.reload()`. On `404`/other failure, keep the existing `alert(...)` call but drop the trailing `location.reload()` in both branches (card stays untouched, per spec).

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --filter "AnimationMarkupTest|SubmissionDeleteRouteTest"`
Expected: PASS

- [ ] **Step 6: Run the full test suite**

Run: `php artisan test`
Expected: PASS (no regressions)

- [ ] **Step 7: Commit**

```bash
git add resources/js/app.js resources/views/components/modals/delete-item.blade.php tests/Feature/AnimationMarkupTest.php
git commit -m "feat: collapse-animate submission deletion instead of reloading the page

Closes #32"
```

## Self-Review Notes

- Spec coverage: no-reload ✅(T3), collapse height/margin/opacity ✅(T3), reflow via normal DOM removal (no extra work needed - natural consequence of removing a block-level element) ✅, toast 2-3s ✅(T1), failure keeps card unchanged/no animation ✅(T3), empty placeholder ✅(T2/T3), reduced-motion ✅(T3). Out-of-scope book-loans untouched ✅ (no files touched there).
- Types: `window.removeSubmissionCard(descendantEl)` name/signature consistent between Task 3's interface block and delete-item.blade.php's call site.
- Only one commit per task (3 total) rather than squashing into a single end-of-issue commit, since each is independently testable; if a single commit for the whole issue is preferred, squash Tasks 1-3's commits after Step 7 of Task 3 instead of amending history mid-flight.
