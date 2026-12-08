# More animation across the app — design

## Intent & why

The user wants the whole application to feel significantly more animated and
alive, not just one or two spots. Three concrete asks drove this, in
increasing order of technical risk:

1. A broad animation pass across the entire app (buttons, modals/dropdowns,
   lists/cards) — user explicitly chose the largest-scope option ("alles
   davon") when asked to prioritize.
2. The mobile hamburger menu should fade+slide open/closed smoothly instead
   of its current instant `hidden`-class toggle, with the hamburger icon
   morphing into an X.
3. The "Profil bearbeiten" button (both the desktop navbar pill and the
   mobile menu's profile item) should visually grow/morph into the profile
   modal when clicked — a true shared-element transition, not just a
   cross-fade — with the avatar image and name sliding from their
   in-button position to their final in-modal position. User explicitly
   chose "pixel-genauer Morph für beide Buttons" (the most demanding
   option) over simpler approximations.

## Current state (confirmed by codebase survey)

- Only the shared `<x-modal>` component (`resources/views/components/modal.blade.php`)
  has real `x-transition` enter/leave animations. Everything else that
  shows/hides is instant:
  - The mobile burger menu in `navbar.blade.php` (plain `classList.toggle('hidden')`).
  - 3 Alpine `x-show` overlays in `book-loans-index.blade.php` (create-loan,
    return-loan, photo-zoom) — no `x-transition`.
  - 4 Flowbite-driven modals (`delete-item`, `information`, `photo`
    components, plus the edit modal in `meeting-groups-index.blade.php`) —
    toggled by Flowbite's own JS via plain class swaps, not Alpine state.
- ~40% of hover-styled buttons/links lack a `transition` class at all
  (mostly Flowbite modal chrome, a couple of text links on
  `meeting-groups-index.blade.php`, `auth-flip-card.blade.php`, and the
  legal pages).
- Rows/cards in `@foreach`/`@forelse` lists (admin users, admin book loans
  + history, admin submissions, book-loans-index cards, meeting-groups
  index + schedule) render fully formed with no entrance animation.
- `tailwind.config.js` has no animation/keyframe customization yet;
  `app.css` has no `@keyframes` at all. Clean slate.
- Both profile-trigger buttons already open the same modal via
  `$dispatch('open-modal', 'profile-edit')` / `x-on:open-modal.window`,
  decoupled from which button was clicked — the modal itself doesn't know
  or care who opened it today.

## Goals

- Every modal/dropdown/overlay in the app animates open and closed with
  consistent timing (not just `<x-modal>`).
- Every interactive button/link has hover/press feedback with a
  transition, no hard color snaps.
- Lists and tables fade/slide their rows in on load, staggered, instead of
  appearing all at once.
- The mobile burger menu fades + slides open/closed, and the hamburger
  icon morphs smoothly into an X (and back).
- Clicking either profile-trigger button (desktop pill or mobile menu
  item) causes a true shared-element morph into the profile modal: the
  button's box visually becomes the modal's box (position, size,
  border-radius all interpolate), and the avatar image + name text
  continue moving from their position inside the button to their final
  position inside the modal, rather than cross-fading or popping.
- The same morph effect, run in reverse, applies when the modal closes
  (shrinks back into whichever trigger button is currently on screen).
- While the modal is open, the trigger button that was clicked is hidden
  (it visually *is* the modal now) — it reappears once the modal closes.

## Non-goals / anti-goals

- Not introducing a JS animation library (GSAP, Framer Motion, anime.js,
  etc.) — everything stays CSS transitions/keyframes + Alpine
  `x-transition` + the native View Transitions API. No new npm
  dependency for this.
- Not re-animating list entrances on every filter/search submit — this is
  a server-rendered app (no SPA re-render for filters), so "entrance"
  animation only applies to the initial page load.
- Not guaranteeing the pixel-perfect morph in browsers without View
  Transitions API support (e.g. older Firefox). Those get the existing
  fade+scale modal behavior as a fallback — still smooth, just not a
  literal shared-element morph. This is a deliberate trade-off: a true
  cross-browser FLIP engine built from scratch would be a much larger,
  more fragile undertaking than using the browser-native primitive built
  for exactly this.
- Not touching the global submit-button spinner/disable behavior in
  `resources/js/app.js` — forms stay plain POST submissions.
- Would fail even if "technically working": animations that ignore
  `prefers-reduced-motion`, or a morph effect that only works for one of
  the two trigger buttons.

## Constraints

- Stack stays Laravel Blade + Alpine.js + Tailwind + vanilla JS
  (`resources/js/app.js`) + Flowbite (where already used). No framework
  swap.
- Primary target browser is Chromium (per the user's own screenshots:
  Chrome/Edge), but the rest of the app must still degrade gracefully
  elsewhere — this is why the View Transitions API path always needs a
  feature-detected fallback.
- Respect `prefers-reduced-motion: reduce` by disabling/shortening the new
  animations (accessibility default — my call, not explicitly requested,
  but a near-zero-cost standard to apply).
- Keep existing component/class conventions (rounded-full pills, the
  brand/wine/night/stone color tokens, German copy).

## Approach

### A. App-wide animation pass

1. **Modals/dropdowns** — bring every show/hide surface to the same
   enter/leave timing as `<x-modal>` (fade ~200-300ms, slight
   scale/translate):
   - Add `x-transition` to the 3 Alpine overlays in
     `book-loans-index.blade.php`.
   - For the 4 Flowbite-driven modals, confirmed by checking their call
     sites: `delete-item`, `photo`, and `information` are each
     instantiated *once per row* inside `@foreach`/`@forelse` loops
     (`admin/submission.blade.php`, `admin/book-loans.blade.php`,
     `admin/book-loans-history.blade.php`). Only the `editModal` in
     `meeting-groups-index.blade.php` is a page-level singleton (defined
     once outside its loop, populated via JS per click).
     **My call**: migrate only that singleton to the `<x-modal>`/Alpine
     pattern. The three per-row components stay on Flowbite's own
     show/hide (migrating them would multiply a full Alpine component
     per table row) — they instead get a CSS-transition treatment bolted
     onto Flowbite's existing toggle (e.g. via Flowbite's instance
     show/hide callbacks, or a small shared helper), so they fade/scale
     in and out without changing their DOM/instantiation pattern. Exact
     hook mechanism left to the builder.
2. **Buttons/links hover feedback** — add `transition` + a sensible
   `duration-150`/`duration-200` to the identified gaps (Flowbite modal
   chrome, a couple of links in `meeting-groups-index.blade.php` and
   `auth-flip-card.blade.php`, the legal pages). No visual/color redesign,
   purely adding the missing transition.
3. **List/card stagger-in** — add one small reusable animation utility
   (a `@keyframes fade-slide-in` + a class, with per-item delay) and apply
   it to the repeated rows/cards across: `admin/users.blade.php`,
   `admin/book-loans.blade.php`, `admin/book-loans-history.blade.php`,
   `admin/submission.blade.php`, `book-loans-index.blade.php` cards,
   `meeting-groups-index.blade.php` rows, `meeting-groups-schedule.blade.php`.
   Cap the stagger so long tables don't take forever to finish appearing
   (exact cutoff left to the builder).
4. Add a `prefers-reduced-motion` guard in `app.css` that disables the new
   keyframe-based animations.

### B. Mobile burger menu

- Replace the plain `classList.toggle('hidden')` in `navbar.blade.php`
  with a height+opacity transition (so the menu fades and slides open/
  closed), implemented with either Alpine `x-show`/`x-transition` or a CSS
  grid-rows trick driven by a toggled class — builder's choice of
  mechanism, but it must not break the existing `aria-expanded` handling.
- The hamburger icon should morph into an X via CSS transform (rotating/
  translating the lines into an X shape) rather than the current hard
  swap between two separate `<svg>` elements — exact keyframe values left
  to the builder, but it needs to read as one continuous icon morphing,
  not a cut.
- **My call**: clicking the profile item inside the open mobile menu also
  closes the mobile menu (runs B's close animation) at the same time C's
  morph opens the modal, instead of leaving the menu expanded behind the
  modal's backdrop. Today nothing closes the menu in that case — leaving
  it open is harmless visually (the modal backdrop covers it) but means
  it's still expanded, unclosed, once the modal is dismissed, which reads
  as a leftover state rather than something the user intended.

### C. Profile button → modal shared-element morph

- **Technical approach: the native View Transitions API**
  (`document.startViewTransition`), feature-detected with the existing
  modal fade+scale as the fallback for unsupported browsers. This is the
  practical way to get a true "button becomes modal" effect without
  hand-rolling a FLIP engine.
- Both trigger buttons (desktop pill and mobile menu item in
  `navbar.blade.php`) exist in the DOM simultaneously (one hidden via
  responsive classes at any given viewport width). Since
  `view-transition-name` must be unique in the DOM when the transition
  starts, a small JS helper assigns the shared name (e.g.
  `profile-trigger`) only to whichever button was actually clicked, right
  before calling `document.startViewTransition`, and clears it afterward.
- Since the button visually *becomes* the modal, the clicked trigger
  button is hidden for as long as the modal is open (added requirement)
  — otherwise it would keep sitting in the navbar/mobile menu right next
  to the modal it supposedly turned into, breaking the illusion. It
  reappears when the modal closes, in sync with the reverse morph (or
  immediately, on the plain-fade fallback path).
- The avatar element and the name text inside the clicked button get their
  own `view-transition-name`s (e.g. `profile-avatar`, `profile-name`)
  matched to the corresponding elements in the modal, so the browser
  interpolates their position/size automatically instead of a hard cut.
  Two things this needs to handle, checked against the actual modal
  markup (`update-profile-information-form.blade.php`):
  - The modal's avatar is one of three mutually-exclusive `x-show`
    branches (live preview / selected preset / default `<x-avatar>`),
    not a single stable element. **My call**: put the `view-transition-name`
    on the *stable wrapping container* (the `h-28 w-28` box), not on the
    individual conditional branches — exactly one child is ever visible
    inside it, so the wrapper is a safe, simple anchor on both the button
    and modal side, regardless of which avatar variant happens to be
    showing.
  - The modal has no plain-text name display — the name only exists as
    the value of the editable `<x-text-input>`. **My call**: the
    `view-transition-name` goes on the name input's wrapper on the modal
    side (matched to the button's name text on the button side). The
    View Transitions API always works by cross-dissolving a snapshot of
    the "before" and "after" element while interpolating position/size —
    it was never going to morph individual letterforms either way, so a
    text label becoming an input box reads the same as any other
    before/after pairing under this API: the box smoothly moves/resizes
    into place while its content cross-fades. No new "read-only name"
    markup needs to be added to the modal for this to work.
- The same mechanism applies in reverse on close. **My call**: if the
  viewport changed breakpoints between open and close (so the originally
  clicked button is no longer the visible one), fall back to a plain
  fade-out rather than attempting to morph into a hidden element.
- This wraps the *existing* `$dispatch('open-modal', ...)` / Alpine `show`
  boolean mechanism — `document.startViewTransition(() => { <existing
  state change> })` — it does not change the modal's open/close trigger
  contract, so nothing else that relies on `open-modal` breaks.

## What's left to the builder

- Exact easing curves/durations beyond "feels smooth, matches existing
  `duration-200`/`duration-300` usage elsewhere in the app".
- Exact stagger delay increments and max-item cutoff for list animations.
- Exact keyframe values for the hamburger→X icon morph.
- Exact mechanism for bolting a CSS transition onto the 3 per-row Flowbite
  modals' existing toggle (Flowbite callback hook vs. small shared JS
  helper).
- Whether the burger menu conversion uses Alpine `x-show`/`x-transition`
  or a vanilla CSS/class-toggle approach — pick whichever is the smaller
  diff against the current vanilla-JS implementation in `navbar.blade.php`.
