# App-Wide Animations Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the whole app feel animated — consistent transitions on every modal/dropdown/button/list, a smooth fade+slide mobile menu with a morphing hamburger icon, and a true shared-element "button becomes modal" morph for the profile-edit trigger.

**Architecture:** Pure CSS transitions/keyframes (new utilities in `resources/css/app.css`) plus Alpine `x-transition` for anything already Alpine-driven, and the native View Transitions API (feature-detected, with the existing fade+scale modal as fallback) for the profile-button-to-modal morph. No new JS framework or animation library. Markup-level additions (classes, `x-transition`, `data-vt` anchors) are covered by Laravel Feature tests asserting the rendered HTML; genuinely visual/animation behavior (does it *look* smooth, does the icon morph read correctly) is verified manually in a real browser via a throwaway Playwright script per task, since this repo has no JS/visual test runner and adding one is out of scope.

**Tech Stack:** Laravel Blade, Alpine.js, Tailwind CSS, vanilla JS (`resources/js/app.js`), Flowbite (kept only where it already drives per-row modals), PHPUnit for markup assertions, Playwright (dev-only, `--no-save`) for manual visual verification.

**Spec:** `docs/superpowers/specs/2026-12-08-app-animations-design.md`

## Global Constraints

- No new animation JS library (GSAP, Framer Motion, anime.js, etc.) — CSS transitions/keyframes + Alpine `x-transition` + the native View Transitions API only.
- Every new animation must be disabled/shortened under `prefers-reduced-motion: reduce`.
- `resources/js/app.js`'s existing submit-button disable/spinner behavior (`document.addEventListener('submit', ...)`) must keep working unmodified.
- Entrance animations apply only on initial page load — this is a server-rendered app, no SPA re-render on filter/search submits.
- Keep the existing `<x-modal>` component's public contract (`open-modal` window event, `close` event, `show` boolean) unchanged — other callers of it (delete-user-form, photo modal usages elsewhere, the profile-edit modal) must keep working without modification.
- German UI copy throughout; no new user-facing text beyond what a task specifies.
- View Transitions API usage must feature-detect (`'startViewTransition' in document`) and fall back to the current plain fade+scale modal behavior when unsupported, or when `prefers-reduced-motion: reduce` is set.

## Review Focus

- `prefers-reduced-motion: reduce` users: every new animation is disabled/instant, but nothing functional breaks (forms still submit, the mobile menu and all modals still open/close, the profile modal still opens without the morph). Covered in Task 1 (CSS guard) and Task 9 (manual end-to-end check).
- Mobile menu keyboard/screen-reader behavior: `aria-expanded` must still correctly reflect open/closed state through the new Alpine-driven toggle, not regress now that the vanilla `classList.toggle` is gone. Covered in Task 7.
- Browsers without View Transitions API support (or with it disabled) must still open and close the profile modal normally via the existing fade+scale path — not silently do nothing. Covered in Task 8.
- Resizing the viewport across the `md` breakpoint while the profile modal is open, then closing it: the originally-clicked trigger button may no longer be the visible one, and the close must fall back to a plain fade instead of erroring or morphing into a hidden element. Covered in Task 8.
- Migrating `meeting-groups-index.blade.php`'s edit modal off Flowbite's `data-modal-*` attributes must not break the existing `editGroup(id, name, description, weekday, time, isPublic)` inline-JS field population — editing two different rows in a row must still load the correct row's data each time. Covered in Task 6.

---

## Task 1: Shared animation CSS primitives + reduced-motion guard

**Files:**
- Modify: `resources/css/app.css`
- Test: `tests/Feature/AnimationMarkupTest.php` (new)

**Interfaces:**
- Produces (consumed by Tasks 3, 5, 7):
  - `.animate-fade-slide-in` class + `@keyframes fade-slide-in` (opacity 0→1, `translateY(8px)→0`, ~300ms ease-out)
  - `--stagger-delay` CSS custom property read by `.animate-fade-slide-in` as `animation-delay: calc(var(--stagger-delay, 0) * 60ms)`
  - `.modal-fade` utility: `.modal-fade.hidden { opacity: 0; visibility: hidden; pointer-events: none; }` / `.modal-fade:not(.hidden) { opacity: 1; visibility: visible; }`, both with `transition: opacity 200ms ease-in-out, visibility 200ms` on `.modal-fade` itself. Must keep `display` constant (e.g. `display: flex`) so Flowbite's own `hidden` class toggle (which this repo's Tailwind build treats as `display:none`) is overridden by the more specific `.modal-fade.hidden`/`.modal-fade:not(.hidden)` selectors — do not rely on `!important`.
  - A `@media (prefers-reduced-motion: reduce)` block that zeroes out `animation-duration`/`transition-duration` for `.animate-fade-slide-in`, `.modal-fade`, and the burger-icon-morph classes added in Task 7 (add a `.icon-morph-line` placeholder selector now, Task 7 will use it).

- [ ] **Step 1: Write the markup/CSS assertion test**

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class AnimationMarkupTest extends TestCase
{
    private function appCss(): string
    {
        return file_get_contents(resource_path('css/app.css'));
    }

    public function test_fade_slide_in_keyframe_and_stagger_delay_exist(): void
    {
        $css = $this->appCss();

        $this->assertStringContainsString('@keyframes fade-slide-in', $css);
        $this->assertStringContainsString('.animate-fade-slide-in', $css);
        $this->assertStringContainsString('--stagger-delay', $css);
    }

    public function test_modal_fade_utility_exists(): void
    {
        $css = $this->appCss();

        $this->assertStringContainsString('.modal-fade.hidden', $css);
        $this->assertStringContainsString('.modal-fade:not(.hidden)', $css);
    }

    public function test_reduced_motion_guard_exists(): void
    {
        $css = $this->appCss();

        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: FAIL (CSS not added yet)

- [ ] **Step 3: Add the CSS to `resources/css/app.css`**

Add a new `@layer utilities` block (or extend the existing one) with the `@keyframes fade-slide-in`, `.animate-fade-slide-in`, `.modal-fade`/`.modal-fade.hidden`/`.modal-fade:not(.hidden)` rules, and the `@media (prefers-reduced-motion: reduce)` guard described above. Leave a comment noting `.icon-morph-line` is a placeholder used by Task 7.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add resources/css/app.css tests/Feature/AnimationMarkupTest.php
git commit -m "feat: add shared animation CSS primitives and reduced-motion guard"
```

---

## Task 2: Hover/press transition coverage gaps

**Files:**
- Modify: `resources/views/components/modals/delete-item.blade.php`
- Modify: `resources/views/components/modals/information.blade.php`
- Modify: `resources/views/components/modals/photo.blade.php`
- Modify: `resources/views/meeting-groups-index.blade.php` (sort link ~line 136, modal close button ~line 246 — line numbers approximate, locate by the `hover:` classes lacking `transition`)
- Modify: `resources/views/components/auth-flip-card.blade.php` (lines ~88, ~159)
- Modify: `resources/views/datenschutz.blade.php` (lines ~13, ~32)
- Modify: `resources/views/impressum.blade.php` (lines ~24, ~38)
- Test: `tests/Feature/AnimationMarkupTest.php` (extend)

**Interfaces:** None (pure class additions, no new names produced or consumed).

- [ ] **Step 1: Write failing tests for a representative sample**

Add to `AnimationMarkupTest`:

```php
    public function test_delete_item_modal_buttons_have_transition(): void
    {
        $html = view('components.modals.delete-item', ['id' => 1])->render();

        // every hover: class on a button must be paired with `transition` somewhere in the same class attribute
        $this->assertMatchesRegularExpression('/class="[^"]*transition[^"]*hover:bg-red-700/', $html);
    }

    public function test_legal_pages_links_have_transition(): void
    {
        $this->get('/datenschutz')->assertOk()->assertSee('transition', false);
        $this->get('/impressum')->assertOk()->assertSee('transition', false);
    }
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: FAIL on the two new tests (current markup has no `transition` class on these elements)

- [ ] **Step 3: Add `transition duration-150` (or `duration-200`, matching each file's existing sibling buttons) to every identified button/link missing it**

Go through each file listed above and add the missing `transition` (+ duration, matching neighboring elements in the same file for consistency) to every `hover:`-styled `<button>`/`<a>` that doesn't already have one. No color/visual redesign — only the missing transition timing class.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add resources/views/components/modals/delete-item.blade.php resources/views/components/modals/information.blade.php resources/views/components/modals/photo.blade.php resources/views/meeting-groups-index.blade.php resources/views/components/auth-flip-card.blade.php resources/views/datenschutz.blade.php resources/views/impressum.blade.php tests/Feature/AnimationMarkupTest.php
git commit -m "feat: add missing hover transitions across buttons and links"
```

---

## Task 3: List/card stagger-in entrance animation

**Files:**
- Modify: `resources/views/admin/users.blade.php` (row loop ~line 94)
- Modify: `resources/views/admin/book-loans.blade.php` (row loop ~lines 40/55)
- Modify: `resources/views/admin/book-loans-history.blade.php` (row loop ~line 61)
- Modify: `resources/views/admin/submission.blade.php` (row loop ~line 82)
- Modify: `resources/views/book-loans-index.blade.php` (card loop ~line 264)
- Modify: `resources/views/meeting-groups-index.blade.php` (row loop ~line 156)
- Modify: `resources/views/meeting-groups-schedule.blade.php` (loops ~lines 27/49)
- Test: `tests/Feature/AnimationMarkupTest.php` (extend)

**Interfaces:**
- Consumes: `.animate-fade-slide-in` class and `--stagger-delay` custom property from Task 1.

- [ ] **Step 1: Write failing tests**

```php
    public function test_admin_users_table_rows_have_stagger_animation(): void
    {
        \App\Models\User::factory()->count(3)->create();
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(\App\Models\AdminModule::where('key', \App\Models\AdminModule::USERS)->firstOrFail());

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();
        $response->assertSee('animate-fade-slide-in', false);
        $response->assertSee('--stagger-delay', false);
    }

    public function test_book_loans_index_cards_have_stagger_animation(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        $response->assertSee('animate-fade-slide-in', false);
    }
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: FAIL

- [ ] **Step 3: Apply the stagger class + delay variable to each loop**

For each `@foreach`/`@forelse` listed above, add `class="... animate-fade-slide-in"` to the repeated row/card element, plus an inline `style="--stagger-delay: {{ min($loop->index, 10) }}"` (use the loop's actual variable name per file; cap at 10 so long tables don't take increasingly long to finish appearing — items beyond index 10 all animate at the same max delay).

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: PASS

- [ ] **Step 5: Manual browser verification**

Start the dev server, log in, visit `/admin/users`, `/buecher`, `/admin/book-loans`, `/admin/book-loans/history`, `/admin/submissions`, `/admin/meeting-groups`, and the public meeting-groups schedule page. Confirm rows/cards visibly fade+slide in with a staggered cascade, not all at once, and that reloading with `prefers-reduced-motion: reduce` (DevTools → Rendering → emulate CSS media) shows them appearing instantly instead.

- [ ] **Step 6: Commit**

```bash
git add resources/views/admin/users.blade.php resources/views/admin/book-loans.blade.php resources/views/admin/book-loans-history.blade.php resources/views/admin/submission.blade.php resources/views/book-loans-index.blade.php resources/views/meeting-groups-index.blade.php resources/views/meeting-groups-schedule.blade.php tests/Feature/AnimationMarkupTest.php
git commit -m "feat: stagger list and card entrance animations on page load"
```

---

## Task 4: `book-loans-index.blade.php` Alpine overlay transitions

**Files:**
- Modify: `resources/views/book-loans-index.blade.php` (create-loan modal ~line 75, return-loan modal ~line 308, photo-zoom overlay ~line 449 — locate by their `x-show` attributes)
- Test: `tests/Feature/AnimationMarkupTest.php` (extend)

**Interfaces:** None new — reuses the same `x-transition:enter`/`:leave` pattern already in `resources/views/components/modal.blade.php:55-60` (backdrop) and `:68-73` (panel), for consistency.

- [ ] **Step 1: Write failing test**

```php
    public function test_book_loans_index_overlays_have_transitions(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        // 3 overlays × their own x-transition:enter block
        $this->assertSame(3, substr_count($response->getContent(), 'x-transition:enter='));
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: FAIL (0 matches today)

- [ ] **Step 3: Add `x-transition:enter`/`:enter-start`/`:enter-end`/`:leave`/`:leave-start`/`:leave-end` to each of the 3 `x-show` overlays**

Match the timing already used in `components/modal.blade.php` (fade, `ease-out duration-300` enter / `ease-in duration-200` leave, with the panel adding a slight `translate-y-4`/`scale-95` on top of opacity).

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: PASS

- [ ] **Step 5: Manual browser verification**

Open `/buecher`, trigger the create-loan modal, the return-loan modal, and a book-cover photo zoom. Confirm all three fade/scale in and out smoothly instead of popping.

- [ ] **Step 6: Commit**

```bash
git add resources/views/book-loans-index.blade.php tests/Feature/AnimationMarkupTest.php
git commit -m "feat: animate book-loans-index modals and photo overlay"
```

---

## Task 5: Flowbite per-row modal fade (delete-item, photo, information)

**Files:**
- Modify: `resources/views/components/modals/delete-item.blade.php:8`
- Modify: `resources/views/components/modals/photo.blade.php:18`
- Modify: `resources/views/components/modals/information.blade.php:9`
- Test: `tests/Feature/AnimationMarkupTest.php` (extend)

**Interfaces:**
- Consumes: `.modal-fade` utility from Task 1.

- [ ] **Step 1: Write failing test**

```php
    public function test_flowbite_modals_have_fade_treatment(): void
    {
        $this->assertStringContainsString('modal-fade', view('components.modals.delete-item', ['id' => 1])->render());
        $this->assertStringContainsString('modal-fade', view('components.modals.photo', ['id' => 1, 'title' => 'x', 'src' => 'x'])->render());
        $this->assertStringContainsString('modal-fade', view('components.modals.information', ['id' => 1, 'title' => 'x', 'text' => 'x'])->render());
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: FAIL

- [ ] **Step 3: Add `modal-fade` to each modal's root `<div id="...">` element**

Add the class alongside the existing `hidden overflow-y-auto ...` classes on the root div in each of the 3 files. Do not touch the `data-modal-*` attributes or the Flowbite-injected backdrop (Flowbite creates its own backdrop element at runtime) — this task only smooths the panel's own show/hide, since `.modal-fade` keeps `display` constant and only transitions `opacity`/`visibility`, it doesn't fight Flowbite's `hidden`-class toggle logic.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: PASS

- [ ] **Step 5: Manual browser verification**

Visit `/admin/submissions` (information + delete-item modals) and `/admin/book-loans` or its history page (photo modal). Open and close each. Confirm the panel fades instead of snapping. If Flowbite's own backdrop still snaps instantly, that's an acceptable, documented trade-off (see spec's "what's left to the builder") — note it in the commit message if so, don't attempt to patch Flowbite's internals.

- [ ] **Step 6: Commit**

```bash
git add resources/views/components/modals/delete-item.blade.php resources/views/components/modals/photo.blade.php resources/views/components/modals/information.blade.php tests/Feature/AnimationMarkupTest.php
git commit -m "feat: fade in/out the per-row Flowbite modals"
```

---

## Task 6: Migrate `meeting-groups-index.blade.php` edit modal to `<x-modal>`

**Files:**
- Modify: `resources/views/meeting-groups-index.blade.php` (edit button ~line 184-194, edit modal ~lines 238-343, `editGroup()` script ~lines 344-353)
- Test: `tests/Feature/AnimationMarkupTest.php` (extend)

**Interfaces:**
- Consumes: `<x-modal name="..." max-width="...">` from `resources/views/components/modal.blade.php` (existing component, contract unchanged — `$dispatch('open-modal', name)` to open, `$dispatch('close')` to close from inside).

- [ ] **Step 1: Write failing test**

```php
    public function test_meeting_group_edit_modal_uses_shared_modal_component(): void
    {
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(\App\Models\AdminModule::where('key', \App\Models\AdminModule::MEETING_GROUPS)->firstOrFail());
        \App\Models\MeetingGroup::create(['name' => 'Test Gruppe']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups');

        $response->assertOk();
        $response->assertSee("open-modal', 'meeting-group-edit", false);
        $response->assertDontSee('data-modal-target="editModal"', false);
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: FAIL

- [ ] **Step 3: Replace the Flowbite wiring with the `<x-modal>` pattern**

- Wrap the existing edit-modal content (header, `editForm` with all its fields, footer buttons) inside `<x-modal name="meeting-group-edit" max-width="md">...</x-modal>`, removing the old root `<div id="editModal" ...>` wrapper (the component supplies its own).
- Change the edit button at ~line 184-194: remove `data-modal-target="editModal" data-modal-toggle="editModal"`; keep the existing `onclick="editGroup(...)"` call, and additionally dispatch the open event from it — simplest is to change `onclick="editGroup(...)"` to `onclick="editGroup(...); window.dispatchEvent(new CustomEvent('open-modal', { detail: 'meeting-group-edit' }))"`.
- Change both `data-modal-hide="editModal"` buttons (close ✕ button, "Abbrechen" button) to `x-on:click="$dispatch('close')"` instead (same pattern used by `update-profile-information-form.blade.php`'s "Schließen" button).
- The `editGroup(id, name, description, weekday, time, isPublic)` function body (setting `editForm.action` and the 5 field values) stays exactly as-is — only how the modal becomes visible changes, not how it's populated.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: PASS

- [ ] **Step 5: Add a regression test that editing two different rows loads the correct data each time**

```php
    public function test_edit_buttons_carry_each_rows_own_data(): void
    {
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(\App\Models\AdminModule::where('key', \App\Models\AdminModule::MEETING_GROUPS)->firstOrFail());
        $a = \App\Models\MeetingGroup::create(['name' => 'Gruppe A', 'weekday' => 'monday']);
        $b = \App\Models\MeetingGroup::create(['name' => 'Gruppe B', 'weekday' => 'friday']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups');

        $response->assertOk();
        $response->assertSee("editGroup('{$a->id}', 'Gruppe A'", false);
        $response->assertSee("editGroup('{$b->id}', 'Gruppe B'", false);
    }
```

Run: `php artisan test --filter=AnimationMarkupTest` — Expected: PASS (this characterizes existing `editGroup()` wiring was preserved, not just the modal shell).

- [ ] **Step 6: Manual browser verification**

Visit `/admin/meeting-groups`, click "Bearbeiten" on two different rows in turn, confirm each opens with that row's own data (name/weekday/time/public flag) and the modal fades/scales in via the shared `<x-modal>` transition. Submit an edit and confirm it still saves correctly.

- [ ] **Step 7: Commit**

```bash
git add resources/views/meeting-groups-index.blade.php tests/Feature/AnimationMarkupTest.php
git commit -m "feat: migrate meeting-group edit modal onto the shared animated modal component"
```

---

## Task 7: Mobile burger menu — fade+slide + icon morph

**Files:**
- Modify: `resources/views/components/navbar.blade.php` (hamburger button ~lines 62-78, mobile menu ~lines 83-110, inline script ~lines 117-149)
- No change needed to `resources/css/app.css` in this task — Task 1 already added the `.icon-morph-line` reduced-motion rule; this task only needs to put that class name on the 3 markup elements (see Step 3)
- Test: `tests/Feature/AnimationMarkupTest.php` (extend)

**Interfaces:**
- Produces (consumed by Task 8): an Alpine scope on the mobile-menu wrapper with a boolean named `mobileMenuOpen`, so Task 8's auto-close step can set `mobileMenuOpen = false` from the profile-button click handler in the same markup region.

- [ ] **Step 1: Write failing test**

```php
    public function test_mobile_menu_uses_alpine_transition(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('mobileMenuOpen', false);
        $response->assertSee('x-transition:enter', false);
        $response->assertSee(':aria-expanded', false);
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: FAIL

- [ ] **Step 3: Convert the hamburger button + menu to Alpine `x-data`/`x-show`/`x-transition`**

- Wrap the hamburger button and the `#mobile-menu` div in a shared `<div class="md:hidden" x-data="{ mobileMenuOpen: false }">`.
- Button: `x-on:click="mobileMenuOpen = !mobileMenuOpen"`, `:aria-expanded="mobileMenuOpen.toString()"` (remove the old `aria-controls`/manual `setAttribute` JS for this button).
- Menu div: replace `class="md:hidden hidden px-4 pb-4"` with `x-show="mobileMenuOpen"` plus `x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"` and `class="px-4 pb-4"`.
- Replace the two separate `#icon-open`/`#icon-close` `<svg>` elements with a single `<svg>` containing 3 `<path>` "bar" elements bound via `:class`, e.g. top bar `:class="mobileMenuOpen ? 'translate-y-[5px] rotate-45' : ''"`, middle bar `:class="mobileMenuOpen ? 'opacity-0' : 'opacity-100'"`, bottom bar `:class="mobileMenuOpen ? '-translate-y-[5px] -rotate-45' : ''"`, each with base `class="icon-morph-line origin-center transition duration-200"` (the `icon-morph-line` class is the one Task 1's reduced-motion guard targets — it must be present on all 3 bars, alongside the Tailwind utility classes, not instead of them) so they morph instead of hard-swapping.
- In the inline `<script>` block, delete the hamburger-specific JS (the `btn`/`menu`/`iconOpen`/`iconClose` toggle logic) — Alpine now owns that entirely. Leave the theme-toggle JS untouched.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: PASS

- [ ] **Step 5: Manual browser verification**

At a mobile viewport width, click the hamburger: confirm the menu fades+slides open, the icon morphs into an X (not a hard cut), `aria-expanded` flips in DevTools' Accessibility pane, and clicking again reverses both animations. Then re-check with `prefers-reduced-motion: reduce` emulated — menu should still open/close, just instantly.

- [ ] **Step 6: Commit**

```bash
git add resources/views/components/navbar.blade.php resources/css/app.css tests/Feature/AnimationMarkupTest.php
git commit -m "feat: animate mobile menu open/close and hamburger-to-X icon morph"
```

---

## Task 8: Profile button → modal shared-element morph

**Files:**
- Create: `resources/js/profile-modal-morph.js`
- Modify: `resources/js/app.js` (import and wire up the new module)
- Modify: `resources/views/components/navbar.blade.php` (both profile-trigger buttons, `data-vt` anchors, hide-while-open state, mobile-menu auto-close)
- Modify: `resources/views/profile/partials/update-profile-information-form.blade.php` (`data-vt` anchors on the modal's avatar wrapper and name-input wrapper)
- Test: `tests/Feature/AnimationMarkupTest.php` (extend)

**Interfaces:**
- Produces two functions in `profile-modal-morph.js`, sharing one module-level `let lastTriggerEl = null`:
  - `export function openProfileModalMorph(buttonEl, modalName = 'profile-edit')` — called from each trigger button's `x-on:click`.
    1. `lastTriggerEl = buttonEl`.
    2. If `!('startViewTransition' in document)` or `window.matchMedia('(prefers-reduced-motion: reduce)').matches`: `window.dispatchEvent(new CustomEvent('open-modal', { detail: modalName }))` and return (fallback path).
    3. Otherwise: find `buttonEl`'s own node plus the elements carrying `[data-vt="profile-avatar"]`/`[data-vt="profile-name"]` inside it, set `.style.viewTransitionName` to `profile-trigger`/`profile-avatar`/`profile-name` respectively on them, and the same three names on the matching `[data-vt="profile-avatar"]`/`[data-vt="profile-name"]` elements already present inside the modal (query globally via `document.querySelector`, since only one modal instance exists on the page; the modal's own root element gets `profile-trigger`).
    4. Call `document.startViewTransition(() => new Promise(resolve => { window.dispatchEvent(new CustomEvent('open-modal', { detail: modalName })); requestAnimationFrame(() => requestAnimationFrame(resolve)); }))` — the double-`requestAnimationFrame` ensures Alpine's reactive DOM update (batched onto a microtask) has actually painted before the API captures the "after" snapshot.
    5. After the transition's `.finished` promise resolves, clear all the `viewTransitionName` assignments made in step 3 (set back to `''`) so a later click/close can reassign them without "duplicate name" errors.
  - `export function closeProfileModalMorph(modalName = 'profile-edit')` — called from the modal's "Schließen" button only (see Step 6; backdrop-click and Escape are deliberately out of scope for the morph — see note below).
    1. If `!lastTriggerEl` or `lastTriggerEl.offsetParent === null` (it's no longer the visible trigger — e.g. the viewport crossed the `md` breakpoint while the modal was open) or the same unsupported/reduced-motion check as above: `window.dispatchEvent(new CustomEvent('close'))` directly (plain fallback, matches `<x-modal>`'s existing `x-on:close.stop` listener), clear `lastTriggerEl = null`, and return.
    2. Otherwise: re-assign the same `profile-trigger`/`profile-avatar`/`profile-name` view-transition-names (on `lastTriggerEl` and the modal, exactly as in `openProfileModalMorph` step 3), then `document.startViewTransition(() => new Promise(resolve => { window.dispatchEvent(new CustomEvent('close')); requestAnimationFrame(() => requestAnimationFrame(resolve)); }))`.
    3. After `.finished`, clear the `viewTransitionName` assignments and set `lastTriggerEl = null`.
  - **Scoping note (deliberate, not an oversight):** only the explicit "Schließen" button triggers the reverse morph. Closing via backdrop-click or Escape still works (via `<x-modal>`'s own existing `show = false`, unmodified) but uses the plain fade+scale, not the morph — wiring every close path through the morph would require changing `<x-modal>`'s generic `show` contract used by every other modal in the app, which is out of scope for this plan.
- Consumes (from Task 7): the `mobileMenuOpen` Alpine state on the mobile-menu wrapper, to auto-close the menu when its profile button is clicked.

- [ ] **Step 1: Write failing markup test**

```php
    public function test_navbar_has_view_transition_anchors(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        // both desktop and mobile trigger buttons call the morph helper
        $this->assertSame(2, substr_count($response->getContent(), 'openProfileModalMorph'));
        $this->assertSame(2, substr_count($response->getContent(), 'data-vt="profile-avatar"'));
        $this->assertSame(2, substr_count($response->getContent(), 'data-vt="profile-name"'));
    }

    public function test_profile_modal_close_button_uses_morph_close(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('closeProfileModalMorph', false);
    }

    public function test_profile_modal_has_view_transition_anchors(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        // 2 on the navbar buttons + 1 inside the modal each
        $this->assertSame(3, substr_count($response->getContent(), 'data-vt="profile-avatar"'));
        $this->assertSame(3, substr_count($response->getContent(), 'data-vt="profile-name"'));
    }
```

(Second test's counts supersede the first's narrower count once the modal's own anchors are added — keep both, update the first test's assertion to the modal-inclusive totals once Step 3 is done, since both views render in the same `/` response.)

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: FAIL

- [ ] **Step 3: Create `resources/js/profile-modal-morph.js` with `openProfileModalMorph`/`closeProfileModalMorph` as specified above**

- [ ] **Step 4: Wire it into `resources/js/app.js`**

```js
import { openProfileModalMorph, closeProfileModalMorph } from './profile-modal-morph';
window.openProfileModalMorph = openProfileModalMorph;
window.closeProfileModalMorph = closeProfileModalMorph;
```

(Exposed on `window` so the Blade `x-on:click` attributes — plain inline Alpine expressions, no bundler-level import available there — can call them directly, matching how `editGroup()` is already called from inline `onclick` elsewhere in this codebase.)

- [ ] **Step 5: Update both trigger buttons in `navbar.blade.php`**

For each of the two `@auth` buttons (desktop pill ~line 46-57, mobile item ~line 97-107):
- Replace `x-on:click="$dispatch('open-modal', 'profile-edit')"` with `x-on:click="openProfileModalMorph($el, 'profile-edit')"`.
- Wrap the `<x-avatar>` usage with `data-vt="profile-avatar"` on its existing wrapping element (or add one if `<x-avatar>` renders a single root — check `components/avatar.blade.php`; its root `<span>` can carry the attribute directly).
- Wrap `{{ Auth::user()->name }}` in `<span data-vt="profile-name">{{ Auth::user()->name }}</span>`.
- Give each button itself a local Alpine scope that hides it while the modal is open and, for the mobile button only, also closes the mobile menu: desktop button's `x-data=""` becomes `x-data="{ open: false }"` with `x-show="!open"`, `x-on:open-modal.window="if ($event.detail === 'profile-edit') open = true"`, `x-on:close.window="open = false"`. The mobile button's version additionally sets `mobileMenuOpen = false` in the same `open-modal` handler (it already lives inside the `x-data="{ mobileMenuOpen: false }"` wrapper from Task 7, so it can reach that variable directly): `x-on:open-modal.window="if ($event.detail === 'profile-edit') { open = true; mobileMenuOpen = false }"`.

- [ ] **Step 6: Add the matching `data-vt` anchors inside the profile modal, and switch its "Schließen" button to the morph close**

In `update-profile-information-form.blade.php`:
- Add `data-vt="profile-avatar"` to the outer `h-28 w-28 shrink-0` avatar wrapper div (~line 38 area).
- Add `data-vt="profile-name"` to a wrapper div around the `<x-text-input id="name" ...>` (~line 80 area) — wrap the input in `<div data-vt="profile-name"><x-text-input .../></div>` if it isn't already inside a dedicated div.
- Change the `<x-secondary-button>` "Schließen" button's `x-on:click="$dispatch('close')"` (~line 91) to `x-on:click="closeProfileModalMorph('profile-edit')"`.

- [ ] **Step 7: Run tests to verify they pass**

Run: `php artisan test --filter=AnimationMarkupTest`
Expected: PASS

- [ ] **Step 8: Manual browser verification (Chromium, where View Transitions API is supported)**

Using a throwaway Playwright script against the running dev server (same pattern used earlier in this project for avatar/button verification — write it to `scripts/`, delete it after):
- Click the desktop profile pill: confirm the button visually grows into the modal position/size, the avatar and name continue moving into their modal positions rather than popping, and the button itself is gone from the navbar while the modal is open.
- Click "Schließen": confirm the reverse morph plays and the button reappears.
- Open the modal again and close it via backdrop-click, then via Escape: confirm both still close the modal correctly (plain fade+scale, no morph expected here — that's the deliberate scoping from this task's Interfaces block).
- Repeat the open+Schließen-close cycle at a mobile viewport via the mobile menu's profile item: confirm the hamburger menu closes at the same time the modal opens, and the button is hidden from the (now-closed) menu while the modal is open.
- Resize the window across the `md` breakpoint while the modal is open, then click "Schließen": confirm no console error and a plain fade-out (the now-invisible original button is not force-morphed into).
- In DevTools console, run `document.startViewTransition = undefined` before clicking a trigger button: confirm the modal still opens via the plain fade+scale fallback, and "Schließen" still closes it.

- [ ] **Step 9: Commit**

```bash
git add resources/js/profile-modal-morph.js resources/js/app.js resources/views/components/navbar.blade.php resources/views/profile/partials/update-profile-information-form.blade.php resources/views/components/avatar.blade.php tests/Feature/AnimationMarkupTest.php
git commit -m "feat: morph the profile trigger button into the profile modal via View Transitions"
```

---

## Task 9: Whole-feature verification pass

**Files:** None (verification only; fix-up commits land in whichever file the issue is in).

- [ ] **Step 1: Run the full automated suite**

Run: `php artisan test`
Expected: PASS (all prior tasks' tests, plus the full existing suite — confirms nothing earlier in the app regressed)

- [ ] **Step 2: `npm run build` (or `npm run dev` for local check) to confirm the new JS module and CSS compile without errors**

Run: `npm run build`
Expected: build succeeds, no console errors about `profile-modal-morph.js` or the new CSS.

- [ ] **Step 3: Manual cross-page pass with `prefers-reduced-motion: reduce` emulated**

Walk through: `/`, `/profile`, `/buecher`, `/admin/users`, `/admin/book-loans`, `/admin/book-loans/history`, `/admin/submissions`, `/admin/meeting-groups`. Confirm every animation added by Tasks 1-8 is instant/disabled, and every interaction (mobile menu, all modals, profile morph, list display) still fully works.

- [ ] **Step 4: Manual cross-page pass with motion enabled (normal settings)**

Same page list. Confirm: hover feedback everywhere, modals/dropdowns all animate consistently, lists stagger in, mobile menu fades+slides with a morphing icon, and the profile button morph works both directions on both desktop and mobile.

- [ ] **Step 5: Fix any issue found, re-run the affected test(s), and commit the fix**

```bash
git add <fixed files>
git commit -m "fix: <specific issue found during verification>"
```

(Repeat Steps 3-5 until nothing is left to fix.)
