# Design system: "Hyper-Saturated Fluid" (red variant)

This describes a design system applied to the app's **public entry
surfaces** — the welcome page, login/register, and the shared navbar/footer
that wrap every page. It is a deliberate, fixed-palette exception, not the
app's general design language. Most of the app (admin pages, Kummerkasten,
Bücher-Ausleihe, Sitzungsgruppen, …) keeps its original warm/stone +
per-user brand-theme look untouched.

## Where it's applied

- `resources/views/welcome.blade.php` — full liquid hero + dark void with
  glass cards.
- `resources/views/components/auth-flip-card.blade.php` — login/register
  card, same void/glass treatment, flip mechanics unchanged.
- `resources/views/components/navbar.blade.php` and
  `resources/views/components/footer.blade.php` — restyled to match, since
  they render on *every* page. These are the only pieces of this system
  that show up outside the welcome/login pages.
- Everywhere else: unchanged. Don't bleed this palette into admin tables,
  modals, forms, etc. unless explicitly asked.

## Core idea

A vivid, saturated "shout" color anchors the hero, which liquid-bleeds
(organic asymmetric rounding, not a straight edge) into a near-black "void"
section holding frosted-glass cards. Contrast is the whole point: loud color
next to deep black, massive type next to tiny functional text.

## Color tokens

- **Shout color — vivid red**: Tailwind's stock `red-500`/`red-600`/`red-400`
  (e.g. `bg-red-500`, `text-red-400`, `bg-red-500/20` for tinted icon
  chips). This is the *design-system-prescribed* yellow, swapped to red per
  the user's instruction. **Not** the same thing as the app's existing
  `brand-*`/`wine-*` tokens.
- **Void — near-black**: the existing `night-950` / `night-900` / `night-800`
  custom tokens (`tailwind.config.js`) already match Deep Onyx/Charcoal
  almost exactly — reuse them, don't invent new hex values.
- **Glass**: `bg-white/10` (or `/5` for muted/disabled states) +
  `backdrop-blur-xl`/`backdrop-blur-2xl` + `border border-white/20`.
- **Text on void/glass**: `text-white`, `text-white/70`, `text-white/50`,
  `text-white/30` for decreasing emphasis. Primary headline text on the red
  hero is `text-black` (contrast against red-500 is good enough for large
  bold type; wouldn't be for small text).

### Why fixed colors, not the `brand-*` theme system

The app has a per-user color theme (`data-theme="red|green|purple|blue|yellow"`
on `<html>`, driven by CSS vars in `resources/css/app.css`, picked in profile
settings). This design system **deliberately ignores that** — it's an
art-directed exception that always looks the same regardless of the viewer's
chosen theme. This was an explicit decision (not an oversight) because the
navbar/footer are shared chrome and a half-themed, half-fixed look would be
more inconsistent than a fully fixed one.

This is a *separate* axis from the light/dark toggle, which this system
**does** still respect (see below) — only the brand-accent-color theming is
ignored, not light/dark.

### Light/dark mode

Every void/glass surface carries a `dark:` pair, same convention as the rest
of the app: the void background is `bg-stone-50 dark:bg-night-950`, glass
cards are `bg-white dark:bg-white/10` (i.e. an ordinary light card with a
soft `shadow-warm` border in light mode, a real frosted glass panel in dark
mode), and all `text-white/NN` on dark surfaces has a `text-stone-NNN`
light-mode counterpart. Only the red hero itself stays the same vivid red in
both modes (it's the one deliberately "loud" element, and black text on
red-500 has enough contrast either way). An earlier version of this doc
claimed light/dark had no effect here — that was wrong and has been
corrected; toggling light/dark should visibly brighten/darken the whole
page, same as everywhere else in the app.

## Glassmorphism needs something to blur

`backdrop-blur` over a flat solid color is indistinguishable from a plain
semi-transparent box — there has to be color/texture *behind* the glass
element for the blur to read as glass. Always pair glass cards with a
blurred color blob (`absolute`, `blur-3xl`, low-opacity `bg-red-500/20`-ish)
positioned behind/under them, or place them over the hero's own
bleed-through. See `welcome.blade.php`'s void section and
`auth-flip-card.blade.php`'s center blob for the pattern.

## Shapes & radii

- **Liquid hero cut**: asymmetric, organic bottom edge, e.g.
  `rounded-b-[72px] sm:rounded-br-[180px] sm:rounded-bl-[56px]`. Never a
  plain straight section divider in this system.
- **Glass cards**: `rounded-[32px]`.
- **Pills**: `rounded-full` for every button/badge.
- **Mobile menu panel**: `rounded-[28px]` (slightly tighter than cards).

## Typography

Font stays **Nunito** (the app's existing sitewide font) — not Inter, to
stay visually continuous with the rest of the app's chrome. Scale:

- Hero headline: `text-5xl sm:text-7xl md:text-8xl font-extrabold
  tracking-tight leading-[0.95]`.
- Card/section titles: `text-lg font-bold`.
- Body/sub-header: `text-sm`/`text-lg`, `text-white/50`–`/70` on dark,
  `text-black/70` on the red hero.
- Labels/badges: `text-[11px] uppercase tracking-widest font-bold`.

## Components

- **Pill CTA button**: `rounded-full`, solid `bg-red-500 hover:bg-red-400
  text-black font-bold` (shout-color pill) or `bg-white/10 hover:bg-white/20
  text-white` (quiet glass pill). Add `hover:scale-105 active:scale-95` for
  the squish micro-interaction (skip on card-sized elements where
  `hover:-translate-y-1` already carries the hover feedback).
- **Glass data card**: `bg-white/10 backdrop-blur-2xl border
  border-white/20 rounded-[32px] shadow-2xl`, with a small
  `bg-red-500/20 text-red-400 rounded-2xl` icon chip and a `bg-red-500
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

Gotcha already hit once: with `animation-delay` + `backwards` fill, content
is invisible until its delay elapses. Keep `--stagger-delay` steps small
(we use 0–6) — a long chain of staggered hero/card delays makes first paint
feel sluggish and can make a quick screenshot/test look "broken" when it's
actually just mid-fade.

## Known limitations / deliberately not done

- `x-input-error` and `x-auth-session-status` (shared components used by
  many other forms) were **not** restyled — validation/status text on the
  login/register glass card uses their default red-600/green-600 colors,
  which is slightly lower-contrast on the dark glass than ideal, but
  changing the shared component would affect every other form in the app.
- Don't extend this palette to inner app pages (admin tables, modals,
  book-loan/meeting-group flows, etc.) without a fresh explicit ask — they
  intentionally keep the original warm/stone + themeable `brand-*` look.
