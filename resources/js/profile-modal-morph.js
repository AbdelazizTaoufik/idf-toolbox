// Morphs the navbar's profile button into the profile-edit modal: the
// button's pill shape and avatar fly to the modal panel/avatar-preview
// position while the modal opens, and reverse on close. Everything happens
// within a single document - the modal (Alpine's <x-modal>) already owns
// open/close state, body-scroll lock, focus trap and Escape handling; this
// module only adds the shared-element animation alongside it, independent
// of which of those internal paths triggered the open/close.
const TRANSITION_SELECTOR = '[data-transition-id]';
const DURATION = 450;
const EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function isVisible(el) {
    return !!el && el.offsetParent !== null;
}

// Viewport-relative: clones live inside a `position: fixed` overlay layer,
// so their coordinates never need to account for document scroll.
function snapshot(el) {
    const rect = el.getBoundingClientRect();
    const style = window.getComputedStyle(el);
    return {
        top: rect.top, left: rect.left, width: rect.width, height: rect.height,
        backgroundColor: style.backgroundColor,
        // Tailwind's `rounded-full` computes to a literal 9999px - a
        // deliberate over-the-top value the browser then clamps to half the
        // box's own (smaller) side when rendering a pill. Scaling that raw
        // 9999 by 1/scale produces an even more absurd number that's *still*
        // clamped-to-max on the bigger box, which is why the corrected
        // radius looked like a stretched stadium instead of a rounded
        // rectangle. Replicating the browser's own clamp first gives the
        // real effective radius to scale from.
        borderRadiusPx: Math.min(parseFloat(style.borderRadius) || 0, rect.width / 2, rect.height / 2),
        boxShadow: style.boxShadow,
        color: style.color,
        display: style.display,
        alignItems: style.alignItems,
        justifyContent: style.justifyContent,
    };
}

// Framer Motion's layout animations never animate top/left/width/height
// directly - only `transform`, which runs on the compositor and never
// triggers a layout reflow. Animating geometry directly (our first attempt)
// forces the browser to recompute layout on every single frame, which is
// what made the open/close morph visibly stutter on the larger "card" box.
// Scaling non-uniformly distorts border-radius into an ellipse unless it's
// compensated the other way, so it's expressed as `rx / ry` to cancel that
// out (see motion.dev's layout-animations docs on distortion correction).
function correctedBorderRadius(radiusPx, scaleX, scaleY) {
    if (!radiusPx) return '0px';
    return `${radiusPx / (scaleX || 1)}px / ${radiusPx / (scaleY || 1)}px`;
}

let layer = null;
function getLayer() {
    if (!layer) {
        layer = document.createElement('div');
        Object.assign(layer.style, {
            position: 'fixed',
            inset: '0',
            zIndex: '55', // above the modal (z-50), so clones are never hidden behind it
            pointerEvents: 'none',
        });
        document.body.appendChild(layer);
    }
    return layer;
}

// "Shape" clones (data-transition-shape) only morph the background box
// itself (button pill / modal panel); content clones also carry over the
// inner markup (the avatar image/fallback) so it keeps rendering while it
// flies to its target.
function createClone(el, snap, isShape) {
    const clone = isShape ? document.createElement('div') : el.cloneNode(true);
    clone.removeAttribute('id');
    clone.querySelectorAll?.('[id]').forEach((node) => node.removeAttribute('id'));
    // Cloned markup can carry Alpine directives (x-show, :src, @click, ...)
    // from reactive content like the avatar preview. Alpine's mutation
    // observer picks up the detached clone as a "new" component instance,
    // but its x-data scope wasn't cloned along with it, so every binding
    // throws a reference error. It's a frozen visual snapshot, not a live
    // component, so strip anything Alpine would try to process.
    if (!isShape) {
        [clone, ...clone.querySelectorAll('*')].forEach((node) => {
            Array.from(node.attributes).forEach((attr) => {
                if (attr.name.startsWith('x-') || attr.name.startsWith(':') || attr.name.startsWith('@')) {
                    node.removeAttribute(attr.name);
                }
            });
            // An <img> Alpine had toggled off via x-show is still
            // `display: none`, not removed - cloning it would re-issue its
            // (possibly 404ing) request for an alternate that was never
            // actually shown.
            if (node.tagName === 'IMG' && node.style.display === 'none') {
                node.removeAttribute('src');
            }
        });
    }
    Object.assign(clone.style, {
        position: 'absolute',
        margin: '0',
        boxSizing: 'border-box',
        zIndex: isShape ? '9990' : '9999',
        pointerEvents: 'none',
        transition: 'none',
        transformOrigin: '0 0',
        willChange: 'transform',
        overflow: 'hidden',
        display: snap.display === 'none' ? 'flex' : snap.display,
        alignItems: snap.alignItems,
        justifyContent: snap.justifyContent,
        top: `${snap.top}px`,
        left: `${snap.left}px`,
        width: `${snap.width}px`,
        height: `${snap.height}px`,
        backgroundColor: snap.backgroundColor,
        borderRadius: `${snap.borderRadiusPx}px`,
        boxShadow: snap.boxShadow,
        color: snap.color,
    });
    return clone;
}

// `root.querySelectorAll` only matches *descendants* - it silently skips
// `root` itself even when `root` carries the attribute, which both the
// trigger button and the modal panel do here.
function queryTransitionElements(root) {
    const found = Array.from(root.querySelectorAll(TRANSITION_SELECTOR));
    if (root.matches?.(TRANSITION_SELECTOR)) found.unshift(root);
    return found;
}

// Phase 1 (read the *current* layout before anything moves): snapshot every
// shared element within `root` and park a positioned clone over each one.
function captureStart(root) {
    return queryTransitionElements(root).map((el) => {
        const isShape = el.hasAttribute('data-transition-shape');
        const snap = snapshot(el);
        const clone = createClone(el, snap, isShape);
        getLayer().appendChild(clone);
        return { id: el.dataset.transitionId, snap, clone };
    });
}

function findTarget(root, id) {
    return root.dataset?.transitionId === id ? root : root.querySelector(`[data-transition-id="${id}"]`);
}

// Hide the real destination elements *immediately*, synchronously, in the
// same tick as the click - not after the rAF delay revealEnd() uses to wait
// for layout to settle. Alpine's `show = true` can paint the modal at full
// opacity before that delay elapses, flashing the fully-formed panel for a
// frame; hiding it up front (even while it's still `display: none`, which
// is harmless) closes that window.
function hideTargets(root, prepared) {
    prepared.forEach(({ id }) => {
        const target = findTarget(root, id);
        if (target) {
            // The panel/button both carry a Tailwind `transition`/
            // `transition-all` class for their own hover/focus states. Left
            // alone, that turns our *instant* opacity flips into the
            // browser's own ~150ms CSS transition, running uncoordinated
            // with the clone's fade - which is what made the real content
            // seem to vanish for a moment before it was in fact a glitch
            // between two competing animations.
            target.style.transition = 'none';
            target.style.opacity = '0';
        }
    });
}

// Phase 2 (after the destination has been made visible/stable): measure
// where each shared element ends up in `root` and animate the clones there.
function revealEnd(root, prepared) {
    prepared.forEach(({ id, snap, clone }) => {
        const target = findTarget(root, id);
        if (!target) {
            clone.remove();
            return;
        }

        const endSnap = snapshot(target);
        const scaleX = endSnap.width / snap.width;
        const scaleY = endSnap.height / snap.height;
        const dx = endSnap.left - snap.left;
        const dy = endSnap.top - snap.top;

        // The clone's own box stays at its *source* size/position for the
        // whole flight (set once, in createClone) - only `transform` moves
        // and scales it to the destination. Scaling the box itself (the
        // earlier approach) only looks right if every descendant is sized
        // in percentages; the avatar form's preview images are fixed-size
        // (h-28 w-28) regardless of their wrapper, so resizing the wrapper
        // left them uncropped-but-clipped instead of shrinking. A transform
        // scales the whole painted subtree uniformly no matter how its
        // descendants size themselves.
        const animation = clone.animate(
            [
                {
                    transform: 'translate(0px, 0px) scale(1, 1)',
                    borderRadius: `${snap.borderRadiusPx}px`,
                    backgroundColor: snap.backgroundColor,
                    boxShadow: snap.boxShadow,
                    color: snap.color,
                },
                {
                    transform: `translate(${dx}px, ${dy}px) scale(${scaleX}, ${scaleY})`,
                    borderRadius: correctedBorderRadius(endSnap.borderRadiusPx, scaleX, scaleY),
                    backgroundColor: endSnap.backgroundColor,
                    boxShadow: endSnap.boxShadow,
                    color: endSnap.color,
                },
            ],
            { duration: DURATION, easing: EASING, fill: 'forwards' },
        );

        animation.addEventListener('finish', () => {
            // The clone and the real target are pixel-identical at this
            // exact instant (that's the whole point of the flip), so reveal
            // the target immediately - invisibly, since the still-opaque
            // clone sitting on top of it masks the swap - and only fade the
            // clone away. Cross-fading both independently (clone 1->0 while
            // target 0->1) used different easing curves on each, which
            // could put both at low opacity at the same moment and read as
            // the content briefly vanishing.
            target.style.opacity = '';

            const fadeOut = clone.animate(
                [{ opacity: 1 }, { opacity: 0 }],
                { duration: 200, easing: 'ease-out', fill: 'forwards' },
            );
            fadeOut.addEventListener('finish', () => {
                clone.remove();
                // Safe to let the target's own transitions (hover, focus,
                // ...) resume now that nothing is still masking it.
                target.style.transition = '';
            });
        });
    });
}

// Generic two-ends morph: flies whatever carries `data-transition-id` inside
// `triggerRoot` to its same-id counterpart inside `panelRoot` (open), or the
// reverse (close). Both ends normally carry a single `data-transition-shape`
// element (the button pill / modal panel box itself); a caller that also
// wants specific inner content (e.g. an avatar image) to fly along just
// gives that element a second, independent `data-transition-id` of its own -
// `captureStart`/`revealEnd` handle any number of matched pairs in one pass.
export function animateModalMorphOpen(triggerRoot, panelRoot) {
    if (prefersReducedMotion()) return;
    if (!triggerRoot || !panelRoot) return;

    const prepared = captureStart(triggerRoot);
    // Hide both ends: the panel is about to appear there, and the trigger
    // should stay hidden for as long as the modal is open (it's revealed
    // again - symmetrically - by animateModalMorphClose's own revealEnd
    // once the modal has shrunk back into it).
    hideTargets(panelRoot, prepared);
    hideTargets(triggerRoot, prepared);
    // Double rAF: give Alpine's reactive `show = true` a chance to actually
    // remove `display: none` and paint before we measure the now-visible
    // panel's real (settled) position.
    requestAnimationFrame(() => {
        requestAnimationFrame(() => revealEnd(panelRoot, prepared));
    });
}

export function animateModalMorphClose(panelRoot, triggerRoot) {
    if (prefersReducedMotion()) return;
    if (!panelRoot || !triggerRoot) return;
    if (!isVisible(panelRoot)) return;

    const prepared = captureStart(panelRoot);
    hideTargets(triggerRoot, prepared);
    revealEnd(triggerRoot, prepared);
}

export function initProfileModalMorph() {
    const panel = document.querySelector('[data-transition-id="profile-card"]:not([data-modal-trigger])');
    if (!panel) return;

    let lastTrigger = null;

    function pickTrigger() {
        if (isVisible(lastTrigger)) return lastTrigger;
        return document.querySelector('[data-modal-trigger="profile-edit"]');
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-modal-trigger="profile-edit"]');
        if (trigger) {
            lastTrigger = trigger;
            animateModalMorphOpen(trigger, panel);
            return;
        }
        if (event.target.closest('[data-modal-close], [data-modal-backdrop]') && isVisible(panel)) {
            const trigger = pickTrigger();
            if (trigger) animateModalMorphClose(panel, trigger);
        }
    }, { capture: true });

    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isVisible(panel)) {
            const trigger = pickTrigger();
            if (trigger) animateModalMorphClose(panel, trigger);
        }
    }, { capture: true });
}
