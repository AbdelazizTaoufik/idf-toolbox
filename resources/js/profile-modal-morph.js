// Shared-element "button becomes modal" morph for the profile-edit trigger,
// via the native View Transitions API. Falls back to the plain open-modal/
// close events (the existing fade+scale <x-modal> behaviour) when the API
// isn't supported or the user prefers reduced motion.

let lastTriggerEl = null;
let lastTriggerWasDesktopBreakpoint = null;

// Tailwind's `md` breakpoint - the desktop pill and mobile menu item swap
// visibility at this width. Used to detect a breakpoint change between open
// and close, independent of the button's own x-show="!open" hide-while-open
// state (which is expected/normal and must NOT be mistaken for "wrong
// trigger"): checking the button's actual rendered visibility (offsetParent/
// computed display) would always read as hidden while the modal is open,
// since that's this task's own intentional behaviour.
function isDesktopBreakpoint() {
    return window.matchMedia('(min-width: 768px)').matches;
}

const VT_NAMES = {
    trigger: 'profile-trigger',
    avatar: 'profile-avatar',
    name: 'profile-name',
};

function usesFallback() {
    return !('startViewTransition' in document)
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

// Locates the profile-edit modal's own avatar/name anchors - the ones that
// aren't inside either trigger <button> - and, from there, its panel element
// (the nearest ancestor sharing <x-modal>'s literal `x-show="show"` panel
// attribute; the backdrop and outer wrapper also carry that same attribute,
// but .closest() stops at the nearest match, which is the panel).
function findModalRefs() {
    const modalAvatarEl = [...document.querySelectorAll('[data-vt="profile-avatar"]')].find((el) => !el.closest('button'));
    const modalNameEl = [...document.querySelectorAll('[data-vt="profile-name"]')].find((el) => !el.closest('button'));
    const modalPanelEl = modalAvatarEl ? modalAvatarEl.closest('[x-show="show"]') : null;
    return { modalAvatarEl, modalNameEl, modalPanelEl };
}

// <x-modal> listens for `close` via plain `x-on:close.stop` (no `.window`
// modifier) - it only catches a real bubbling DOM event from a descendant
// (how Alpine's own $dispatch('close') behaves), not one dispatched directly
// on `window`. Dispatching here from the modal's own panel element, with
// bubbles:true, reaches that listener the same way $dispatch('close') does
// from inside the modal's own markup elsewhere (e.g. the "Abbrechen" button
// in the meeting-group edit modal) - without needing to change the shared,
// generic <x-modal> component's contract.
function dispatchCloseOnModal(modalPanelEl) {
    const target = modalPanelEl || window;
    target.dispatchEvent(new CustomEvent('close', { bubbles: true }));
}

function assignNames(buttonEl, modalRefs) {
    buttonEl.style.viewTransitionName = VT_NAMES.trigger;

    const avatarEl = buttonEl.querySelector('[data-vt="profile-avatar"]');
    if (avatarEl) avatarEl.style.viewTransitionName = VT_NAMES.avatar;

    const nameEl = buttonEl.querySelector('[data-vt="profile-name"]');
    if (nameEl) nameEl.style.viewTransitionName = VT_NAMES.name;

    const { modalAvatarEl, modalNameEl, modalPanelEl } = modalRefs;
    if (modalAvatarEl) modalAvatarEl.style.viewTransitionName = VT_NAMES.avatar;
    if (modalNameEl) modalNameEl.style.viewTransitionName = VT_NAMES.name;
    if (modalPanelEl) modalPanelEl.style.viewTransitionName = VT_NAMES.trigger;

    return { avatarEl, nameEl, modalAvatarEl, modalNameEl, modalPanelEl };
}

function clearNames(buttonEl, { avatarEl, nameEl, modalAvatarEl, modalNameEl, modalPanelEl }) {
    buttonEl.style.viewTransitionName = '';
    if (avatarEl) avatarEl.style.viewTransitionName = '';
    if (nameEl) nameEl.style.viewTransitionName = '';
    if (modalAvatarEl) modalAvatarEl.style.viewTransitionName = '';
    if (modalNameEl) modalNameEl.style.viewTransitionName = '';
    if (modalPanelEl) modalPanelEl.style.viewTransitionName = '';
}

// Waits a microtask tick after the open-modal/close event dispatch, so Alpine's
// (largely synchronous) reactive update to the DOM has applied before the
// View Transition's "after" snapshot is captured. Deliberately NOT using
// requestAnimationFrame (can be throttled/deferred in background tabs or
// some automation contexts, which caused the transition's own update-callback
// to time out during testing) or Alpine.nextTick() (confirmed via manual
// testing to never resolve specifically when called from inside
// startViewTransition's own update callback - likely an interaction between
// Alpine's internal flush scheduling and this callback's special execution
// context, not something worth chasing further given a plain microtask tick
// works reliably and the browser itself still performs its own style/layout
// flush after this callback resolves, before capturing the "after" state).
function waitForAlpineUpdate() {
    return Promise.resolve();
}

export function openProfileModalMorph(buttonEl, modalName = 'profile-edit') {
    lastTriggerEl = buttonEl;
    lastTriggerWasDesktopBreakpoint = isDesktopBreakpoint();

    if (usesFallback()) {
        window.dispatchEvent(new CustomEvent('open-modal', { detail: modalName }));
        return;
    }

    const refs = assignNames(buttonEl, findModalRefs());
    const transition = document.startViewTransition(() => {
        window.dispatchEvent(new CustomEvent('open-modal', { detail: modalName }));
        return waitForAlpineUpdate();
    });
    transition.finished.finally(() => clearNames(buttonEl, refs));
}

export function closeProfileModalMorph() {
    const buttonEl = lastTriggerEl;
    const breakpointChanged = lastTriggerWasDesktopBreakpoint !== null
        && lastTriggerWasDesktopBreakpoint !== isDesktopBreakpoint();
    lastTriggerEl = null;
    lastTriggerWasDesktopBreakpoint = null;

    if (!buttonEl || breakpointChanged || usesFallback()) {
        dispatchCloseOnModal(findModalRefs().modalPanelEl);
        return;
    }

    const refs = assignNames(buttonEl, findModalRefs());
    const transition = document.startViewTransition(() => {
        dispatchCloseOnModal(refs.modalPanelEl);
        return waitForAlpineUpdate();
    });
    transition.finished.finally(() => clearNames(buttonEl, refs));
}
