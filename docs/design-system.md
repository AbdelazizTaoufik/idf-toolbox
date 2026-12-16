# Design system: "Hyper-Saturated Fluid" (red variant)

This is now the app's **general design language**, not a one-off exception.
It started as a showcase limited to the welcome/login pages, then the
navbar/footer, and was then rolled out project-wide, replacing the old
per-user color theme (red/green/purple/blue/yellow, picked in profile
settings) entirely. There is now only one color scheme, app-wide.

## How the rollout actually works

The single biggest lever is `resources/css/app.css`: `brand-*` and `wine-*`
(the two color scales almost every existing button/badge/accent in the app
already uses, via `tailwind.config.js`'s CSS-variable-backed `brand`/`wine`
config) are **no longer theme-switchable** — `:root` now holds exactly one
palette, a vivid red matching Tailwind's own `red` scale. This means the
~330 pre-existing `bg-brand-*`/`border-wine-*`/etc. call sites across the
whole app automatically render in the new vivid red *without being touched
file-by-file* — the muted old brand-red (`rgb(181 57 48)`-ish) was swapped
for a true saturated red (`rgb(239 68 68)`-ish) at the token level.

Most of the app's *shapes* (pill buttons via `rounded-full`, generously
rounded cards via `rounded-2xl`/`rounded-3xl`, soft `shadow-warm`) already
matched this design system's vocabulary before any of this work started —
the app was already built in a soft, heavily-rounded style. So "apply the
design everywhere" mostly *was* the color-token swap above, plus the
liquid-hero/glassmorphism showcase treatment that remains specific to a
few surfaces (see below) — it deliberately does **not** mean every page grew
a liquid-hero blob header; that only makes sense for a handful of
low-density entry surfaces, not table/form-heavy admin pages.

A second pass made the color and the glass effect actually *visible* on
every inner page, not just present in theory:

- `components/layout.blade.php`'s `<body>` now has a fixed, `-z-10`,
  `pointer-events-none` layer of a few large low-opacity red blurred blobs
  (`blur-3xl`), present behind every page in the app. This is what gives
  glass panels something colorful to blur - without it, translucent panels
  over the plain `bg-stone-50`/`bg-night-950` page background read as flat,
  not glassy (see "Glassmorphism needs something to blur" below).
- The recurring `bg-white dark:bg-night-900` card/panel/dropdown/modal
  background (45 call sites across ~25 files - admin tables, book-loan and
  meeting-group cards, the shared `<x-modal>`, dropdowns, buttons, …) became
  `bg-white/80 dark:bg-night-900/60 backdrop-blur-xl`, picking up the ambient
  blobs as a genuine frosted-glass look in both modes. This was a single
  literal-string `sed` pass (`grep -rl` + `sed -i`) across all matches at
  once, not a file-by-file rewrite - safe here specifically because the
  string had exactly one variant everywhere (verified with
  `grep -rhoE ... | sort | uniq -c` first).

## Where the full liquid-hero/glass showcase is applied

- `resources/views/welcome.blade.php` — full liquid hero + void with glass
  cards.
- `resources/views/components/auth-flip-card.blade.php` — login/register
  card, same void/glass treatment, flip mechanics unchanged.
- `resources/views/components/navbar.blade.php` and
  `resources/views/components/footer.blade.php` — void/glass styled navbar
  and footer, since they render on *every* page.
- Everywhere else (admin pages, Kummerkasten, Bücher-Ausleihe,
  Sitzungsgruppen, profile, legal pages, …): keeps its existing
  table/form/card structure, just now rendering in the app-wide vivid red
  instead of the old muted brand-red. Don't add liquid-hero blobs or
  glassmorphic panels to data-dense pages without a fresh explicit ask —
  the vocabulary there is "same shapes, new color," not "same showcase."

## Core idea (showcase surfaces)

A vivid, saturated "shout" color anchors the hero, which liquid-bleeds
(organic asymmetric rounding, not a straight edge) into a near-black "void"
section holding frosted-glass cards. Contrast is the whole point: loud color
next to deep black, massive type next to tiny functional text.

## Color tokens

- **Shout color / app-wide accent — vivid red**: driven by the `brand-*`
  (mirrors Tailwind's `red` scale) and `wine-*` (same scale, used for
  toned-down dark-mode accents) CSS variables in `resources/css/app.css`.
  Existing call sites use `bg-brand-600`, `dark:text-wine-300`, etc. New
  showcase-only code can use Tailwind's stock `red-500`/`red-600`/`red-400`
  directly (e.g. `bg-red-500/20` for tinted icon chips) - functionally the
  same color, but doesn't depend on the CSS-variable indirection.
- **Void — near-black**: the existing `night-950` / `night-900` / `night-800`
  custom tokens (`tailwind.config.js`) already match Deep Onyx/Charcoal
  almost exactly.
- **Glass**: `bg-white/10` (or `/5` for muted/disabled states) +
  `backdrop-blur-xl`/`backdrop-blur-2xl` + `border border-white/20` in dark
  mode; `bg-white` + `shadow-warm` + `border-stone-100` in light mode (see
  below) — showcase surfaces only, not the general card style.
- **Text on void/glass**: `text-white`, `text-white/70`, `text-white/50`,
  `text-white/30` for decreasing emphasis in dark mode (light-mode
  counterparts: `text-stone-900`, `text-stone-500`, `text-stone-400`, …).
  Headline text on the red hero is `text-white` (changed from an earlier
  `text-black` - black-on-red-500 tested as lower-contrast than expected).

## Light/dark mode

Every void/glass surface carries a `dark:` pair, same convention as the rest
of the app: the void background is `bg-stone-50 dark:bg-night-950`, glass
cards are `bg-white dark:bg-white/10` (i.e. an ordinary light card with a
soft `shadow-warm` border in light mode, a real frosted glass panel in dark
mode), and all `text-white/NN` on dark surfaces has a `text-stone-NNN`
light-mode counterpart. Only the red hero itself stays the same vivid red in
both modes (it's the one deliberately "loud" element).

## Glassmorphism needs something to blur

`backdrop-blur` over a flat solid color is indistinguishable from a plain
semi-transparent box — there has to be color/texture *behind* the glass
element for the blur to read as glass. Always pair glass cards with a
blurred color blob (`absolute`, `blur-3xl`, low-opacity `bg-red-500/20`-ish,
with a lighter-opacity light-mode pair) positioned behind/under them, or
place them over the hero's own bleed-through. See `welcome.blade.php`'s void
section and `auth-flip-card.blade.php`'s center blob for the pattern.

## `backdrop-blur-xl` can break modals - check for nested `position: fixed`

`backdrop-filter` (same as `transform`/`filter`/`perspective`/
`will-change: transform`) establishes a new **containing block** for any
descendant with `position: fixed` or `position: absolute`. A `fixed`
element's containing block is normally the viewport, which is how it covers
the whole screen regardless of where it sits in the DOM - but if *any*
ancestor has `backdrop-blur-xl`, that ancestor becomes the containing block
instead, and the "fixed, covers the viewport" modal/overlay gets trapped
inside that ancestor's own bounds (visually: a modal that only opens inside
a card's edges, or a navbar-sized box instead of a full-screen dialog).

This bit us for real during the project-wide glass-ification: the recurring
`bg-white dark:bg-night-900` → `bg-white/80 dark:bg-night-900/60
backdrop-blur-xl` sed pass (see above) added `backdrop-blur-xl` to several
containers that happen to have a modal/overlay as a DOM descendant -
`<nav>` (wrapping the profile-edit modal), the per-loan card in
`book-loans-index.blade.php` (wrapping the Zurückgeben modal and the
photo-zoom overlay), `submission-card.blade.php` (wrapping the
information/delete-item modals), and three admin table/`<details>`
wrappers (wrapping `<x-modals.photo>`). All of these broke silently - no
console error, just a modal that visually "opens in the wrong place."

**Before adding `backdrop-blur-xl` to any container, check whether it (or
any of its descendants at any depth) contains a `position: fixed` element**
(`grep` for `fixed inset-0`, `x-modal`, `x-modals.*`, `data-modal-toggle`).
If it does, either:
- Don't blur that specific container - keep the translucent background
  (`bg-white/80 dark:bg-night-900/60`) without `backdrop-blur-xl`. Still
  reads as "glass-ish," just not frosted. Used for the admin table wrappers
  and `submission-card.blade.php`.
- Or split it: a plain, unblurred outer wrapper that holds both the blurred
  visual card *and* the modal as siblings (not the modal nested inside the
  blurred card). Used for `book-loans-index.blade.php`'s per-loan card.
- Or move the modal to render outside the blurred ancestor entirely in the
  DOM. Used for `<x-modals.profile-edit>`, moved from inside `<nav>` to
  right after it.
- Or blur the modal's *backdrop overlay* instead of its panel - the overlay
  and the panel are siblings, so blurring the overlay doesn't trap anything,
  and the panel still looks frosted because it's painted on top of an
  already-blurred backdrop. Used for the shared `components/modal.blade.php`.

## Shapes & radii

- **Liquid hero cut**: asymmetric, organic bottom edge, e.g.
  `rounded-b-[72px] sm:rounded-br-[180px] sm:rounded-bl-[56px]`. Showcase
  surfaces only.
- **Glass cards**: `rounded-[32px]`. Showcase surfaces only - the rest of the
  app's cards stay at their existing `rounded-2xl`/`rounded-3xl`.
- **Pills**: `rounded-full` for every button/badge - this was already the
  app-wide convention (see `components/primary-button.blade.php`,
  `secondary-button.blade.php`, `danger-button.blade.php`) before this
  design system existed, nothing to change there.
- **Mobile menu panel**: `rounded-[28px]` (slightly tighter than cards).

## Typography

Font stays **Nunito** (the app's existing sitewide font) — not Inter, to
stay visually continuous with the rest of the app's chrome. Scale (showcase
surfaces):

- Hero headline: `text-5xl sm:text-7xl md:text-8xl font-extrabold
  tracking-tight leading-[0.95]`.
- Card/section titles: `text-lg font-bold`.
- Body/sub-header: `text-sm`/`text-lg`, `text-white/50`–`/70` on dark,
  `text-white/80` on the red hero.
- Labels/badges: `text-[11px] uppercase tracking-widest font-bold`.

## Components

- **Pill CTA button**: `rounded-full`, solid `bg-red-500 hover:bg-red-400
  text-black font-bold` (shout-color pill) or `bg-white/10 hover:bg-white/20
  text-white` (quiet glass pill). Add `hover:scale-105 active:scale-95` for
  the squish micro-interaction (skip on card-sized elements where
  `hover:-translate-y-1` already carries the hover feedback).
- **Glass data card**: `bg-white dark:bg-white/10 backdrop-blur-2xl border
  border-stone-100 dark:border-white/20 rounded-[32px] shadow-warm
  dark:shadow-2xl`, with a small `bg-red-50 dark:bg-red-500/20
  text-red-500 dark:text-red-400 rounded-2xl` icon chip and a `bg-red-500
  text-black` pill badge for its call-to-action.

## Animation

Two custom utilities in `resources/css/app.css` (`@layer utilities`),
both registered in the existing `prefers-reduced-motion: reduce` guard:

- **`.animate-float`** — slow vertical drift (`4s ease-in-out infinite`,
  `±8px`) for glass cards. Stagger multiple cards with an inline
  `--float-delay` custom property (seconds) so they don't move in lockstep.
- **`.animate-liquid-in`** — elastic slide-up-and-settle entrance
  (`700ms cubic-bezier(0.22, 1, 0.36, 1)`, `backwards` fill so content
  stays hidden through its delay instead of flashing). Reuses the exact
  easing curve already used by the shared-element modal morph
  (`resources/js/profile-modal-morph.js`) for continuity. Stagger with the
  existing `--stagger-delay` convention (already used by
  `.animate-fade-slide-in` elsewhere) at `80ms` per step.

- **Split-text mask reveal** (`resources/js/hero-text-reveal.js`) — the
  homepage hero headline/subtitle, powered by the `motion` npm package
  (the vanilla-JS "Motion" library) rather than CSS `@keyframes`. Each
  character (headline) or word (subtitle) is split at runtime into a
  `.reveal-mask` (an `overflow: hidden` window) wrapping a `.reveal-inner`
  span; `animate()` + `stagger()` slide each inner span from
  `translateY(110%)` to `0`, using the same `cubic-bezier(0.22, 1, 0.36, 1)`
  easing as `.animate-liquid-in`. This is the project's first real use of
  `motion` - prefer it over hand-rolled CSS `@keyframes`/WAAPI for any
  *new* animation along these lines (per-element stagger, more elaborate
  sequencing); existing `.animate-*` CSS utilities weren't migrated to it,
  since the trigger for adopting `motion` was wanting this effect
  specifically, not a performance problem with the existing ones (plain
  CSS `transform`/`opacity` keyframes are already about as cheap as it
  gets). Reduced motion is handled in JS, not CSS: `initHeroTextReveal()`
  checks `prefers-reduced-motion` itself (same one-line
  `matchMedia` check duplicated in `profile-modal-morph.js` - there's no
  shared export, every animation module makes this same call) and simply
  returns before touching the DOM, leaving the original plain text/line
  breaks exactly as server-rendered.

Gotcha already hit once: with `animation-delay` + `backwards` fill, content
is invisible until its delay elapses. Keep `--stagger-delay` steps small
(we use 0–6) — a long chain of staggered hero/card delays makes first paint
feel sluggish and can make a quick screenshot/test look "broken" when it's
actually just mid-fade.

Gotcha hit twice: a literal `*/` inside prose inside a `/* ... */` CSS
comment (e.g. writing `bg-brand-*/border-wine-*` with no space) closes the
comment early. Everything after becomes real CSS/text, which silently broke
the *entire* site's compiled stylesheet (every page rendered unstyled) until
caught. Always put a space or backtick between a trailing `*` and a `/` in
CSS comments.

## Known limitations / deliberately not done

- `x-input-error` and `x-auth-session-status` (shared components used by
  many other forms) were **not** restyled — validation/status text on the
  login/register glass card uses their default red-600/green-600 colors,
  which is slightly lower-contrast on the dark glass than ideal, but
  changing the shared component would affect every other form in the app.
- The per-user color theme picker (profile settings, `User::THEMES`,
  `data-theme` attribute) has been **removed entirely** - not just visually
  superseded. The `users.theme` database column still exists (migration not
  reverted, low-risk to leave) but is no longer read, written, or validated
  anywhere.
- **Correction to an earlier version of this doc**: it previously claimed a
  "stuck in the top-left corner, overlapping the navbar" profile-edit modal
  glitch was pre-existing/unrelated. It wasn't - see the backdrop-filter
  containing-block section above. It was introduced by the navbar redesign
  (giving `<nav>` `backdrop-blur-xl` while `<x-modals.profile-edit>` still
  rendered *inside* `<nav>`) and is now fixed.
- Admin pages, Kummerkasten, Bücher-Ausleihe, Sitzungsgruppen, profile,
  legal pages etc. keep their existing structure (tables stay tables, forms
  stay forms) — only their color token resolved to the new red. Don't add
  liquid-hero blobs or glass panels there without a fresh explicit ask.
