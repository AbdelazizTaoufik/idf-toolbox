// Split-text mask reveal for the homepage hero (Islamische Denkfabrik
// Toolbox). Mirrors the "slow, staggered character/word cascade" pattern
// from motion.dev's gallery, adapted for this app's own copy instead of a
// literal port. This is the first real use of the `motion` package in the
// project - see docs/design-system.md's Animation section.
import { animate, stagger } from 'motion';

// Duplicated locally rather than imported/shared, matching the existing
// convention in resources/js/profile-modal-morph.js (that module doesn't
// export its own check either - every animation module makes this same
// one-line call itself).
function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

// Same easing already used by .animate-liquid-in and the modal morph
// (see docs/design-system.md), for visual continuity with the rest of the
// app's entrance animations.
const EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';

function wrapInMask(text) {
    const mask = document.createElement('span');
    mask.className = 'reveal-mask';
    const inner = document.createElement('span');
    inner.className = 'reveal-inner';
    inner.textContent = text;
    mask.appendChild(inner);
    return { mask, inner };
}

// Replaces `el`'s content with one mask-wrapped <span> per character,
// keeping the given hard line breaks (the headline is 3 short fixed words,
// not reflowing text, so forced breaks - not responsive wrapping - are the
// right call here, same as the plain <br> tags this replaces).
function splitCharsPreservingLines(el, lines) {
    el.textContent = '';
    const spans = [];
    lines.forEach((line, lineIndex) => {
        [...line].forEach((char) => {
            const { mask, inner } = wrapInMask(char === ' ' ? ' ' : char);
            el.appendChild(mask);
            spans.push(inner);
        });
        if (lineIndex < lines.length - 1) el.appendChild(document.createElement('br'));
    });
    return spans;
}

// Word-level split for the subtitle: plain text nodes (not spans) sit
// between the masked words so the browser's normal line-wrapping still
// works at any viewport width - this sentence genuinely reflows, unlike
// the headline's 3 fixed lines.
function splitWords(el) {
    const words = el.textContent.trim().split(/\s+/);
    el.textContent = '';
    const spans = [];
    words.forEach((word, i) => {
        const { mask, inner } = wrapInMask(word);
        el.appendChild(mask);
        spans.push(inner);
        if (i < words.length - 1) el.appendChild(document.createTextNode(' '));
    });
    return spans;
}

export function initHeroTextReveal() {
    const heading = document.querySelector('[data-hero-heading]');
    const subtitle = document.querySelector('[data-hero-subtitle]');
    if (!heading || !subtitle) return;

    // Reduced motion: leave the original plain text/line breaks untouched -
    // same "show final content immediately, no animation" outcome as today.
    if (prefersReducedMotion()) return;

    const lines = JSON.parse(heading.dataset.revealLines);
    const headingSpans = splitCharsPreservingLines(heading, lines);
    const subtitleSpans = splitWords(subtitle);

    animate(
        headingSpans,
        { transform: ['translateY(110%)', 'translateY(0%)'] },
        { duration: 1, delay: stagger(0.035), ease: EASING },
    );
    animate(
        subtitleSpans,
        { transform: ['translateY(110%)', 'translateY(0%)'] },
        { duration: 0.9, delay: stagger(0.045, { startDelay: 0.5 }), ease: EASING },
    );
}
