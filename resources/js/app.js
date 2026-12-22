import './bootstrap';

import Alpine from 'alpinejs';

import 'flowbite';

import { initProfileModalMorph, animateModalMorphOpen, animateModalMorphClose } from './profile-modal-morph';
import { initHeroTextReveal } from './hero-text-reveal';
import { initAvatarCropper } from './avatar-cropper';

window.Alpine = Alpine;
// Exposed for inline Alpine expressions (x-data methods) that want the same
// shared-element morph as the profile-edit modal on a page-local modal -
// see book-loans-index.blade.php's "Buch ausleihen" button for an example.
window.animateModalMorphOpen = animateModalMorphOpen;
window.animateModalMorphClose = animateModalMorphClose;

Alpine.start();
initProfileModalMorph();
initHeroTextReveal();
initAvatarCropper();

const SPINNER_SVG_MARKUP = '<svg class="js-submit-spinner inline-block w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>';

function isSubmitButton(el) {
    if (el instanceof HTMLButtonElement) {
        return !el.type || el.type === 'submit';
    }
    return el instanceof HTMLInputElement && el.type === 'submit';
}

// Styled replacement for window.confirm(), backed by the single
// <x-confirm-dialog/> mounted in layout.blade.php. Resolves true/false once
// the user picks an option.
let confirmDialogRequestId = 0;
window.confirmDialog = function (message, opts = {}) {
    return new Promise((resolve) => {
        const requestId = ++confirmDialogRequestId;
        const onResolve = (event) => {
            if (event.detail.requestId !== requestId) return;
            window.removeEventListener('confirm-dialog:resolve', onResolve);
            resolve(event.detail.confirmed);
        };
        window.addEventListener('confirm-dialog:resolve', onResolve);
        window.dispatchEvent(new CustomEvent('confirm-dialog:open', {
            detail: { requestId, message, ...opts },
        }));
    });
};

// For plain (non-AJAX) forms: use as onsubmit="return window.confirmSubmit(event, '...')".
// Blocks the native submit, shows the styled confirm dialog, and resubmits
// via form.submit() (bypassing listeners, so this can't re-trigger itself) if confirmed.
window.confirmSubmit = function (event, message, opts = {}) {
    event.preventDefault();
    const form = event.target;
    window.confirmDialog(message, opts).then((confirmed) => {
        if (confirmed) form.submit();
    });
    return false;
};

// Native <input type="time">/<input type="date"> render their value using the
// browser's locale (12h AM/PM, mm/dd/yyyy), not the page's lang - there's no
// way to force that from HTML/CSS. These two mask plain text inputs into a
// fixed German display instead.

// Use as oninput="window.maskTimeInput(event)" on an <input type="text"> whose
// name/id matches what the backend already expects in H:i format.
window.maskTimeInput = function (event) {
    const input = event.target;
    const digits = input.value.replace(/\D/g, '').slice(0, 4);
    input.value = digits.length > 2 ? `${digits.slice(0, 2)}:${digits.slice(2)}` : digits;
};

// Use as oninput="window.maskDateInput(event)" on a display-only <input type="text">
// (no name attribute) that sits next to a sibling <input type="hidden"
// data-date-mask-target> carrying the real yyyy-mm-dd value submitted to the server.
window.maskDateInput = function (event) {
    const input = event.target;
    const digits = input.value.replace(/\D/g, '').slice(0, 8);
    input.value = digits.length > 4
        ? `${digits.slice(0, 2)}.${digits.slice(2, 4)}.${digits.slice(4)}`
        : digits.length > 2
            ? `${digits.slice(0, 2)}.${digits.slice(2)}`
            : digits;

    const hidden = input.parentElement.querySelector('[data-date-mask-target]');
    if (!hidden) return;

    const day = parseInt(digits.slice(0, 2), 10);
    const month = parseInt(digits.slice(2, 4), 10);
    const year = digits.slice(4, 8);
    const valid = digits.length === 8 && day >= 1 && day <= 31 && month >= 1 && month <= 12;
    hidden.value = valid ? `${year}-${digits.slice(2, 4)}-${digits.slice(0, 2)}` : '';
};

// Submits a <form> (incl. file uploads) via fetch instead of a native
// navigation, so the page never reloads. Backed by BookLoanController's
// $request->expectsJson() branch - see book-loans-index.blade.php and
// components/book-loan-card.blade.php for the callers.
window.submitAjaxForm = async function (form) {
    const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const error = new Error(data.message || 'Request failed');
        error.status = response.status;
        error.errors = data.errors || {};
        throw error;
    }
    return data;
};

// Shows the global <x-toast/> (mounted once in layout.blade.php) without a
// page reload - see components/modals/delete-item.blade.php for the first
// caller, and book-loans-index.blade.php/book-loan-card.blade.php for the
// loan/return success messages.
window.showToast = function (message) {
    window.dispatchEvent(new CustomEvent('toast:show', { detail: { message } }));
};

// Inserts a freshly server-rendered <x-book-loan-card> (see
// BookLoanController::store's card_html) at the top of the list with a
// fade-in, and hides the "keine Bücher ausgeliehen" placeholder. Alpine's
// mutation observer auto-initializes the new node's x-data.
window.insertBookLoanCard = function (html) {
    if (!html) return;
    const list = document.querySelector('[data-book-loan-list]');
    if (!list) return;

    const empty = list.querySelector('[data-book-loan-empty]');
    if (empty) empty.style.display = 'none';

    const template = document.createElement('template');
    template.innerHTML = html.trim();
    const card = template.content.firstElementChild;
    if (!card) return;

    card.style.opacity = '0';
    list.insertBefore(card, list.firstChild);
    requestAnimationFrame(() => {
        card.style.transition = 'opacity 300ms ease-in';
        requestAnimationFrame(() => { card.style.opacity = '1'; });
    });
};

// Fades out and removes a returned book's card - see
// components/book-loan-card.blade.php's submitReturn(). Shows the "keine
// Bücher ausgeliehen" placeholder again once the list is empty.
window.removeBookLoanCard = function (descendantEl) {
    const card = descendantEl.closest('[data-book-loan-id]');
    if (!card) return;

    const list = card.closest('[data-book-loan-list]');
    card.style.transition = 'opacity 300ms ease-out';
    card.style.opacity = '0';
    setTimeout(() => {
        card.remove();
        const empty = list?.querySelector('[data-book-loan-empty]');
        if (empty && !list.querySelector('[data-book-loan-id]')) {
            empty.style.display = 'block';
        }
    }, 300);
};

// Collapses (height/margin/opacity) and removes a deleted submission's card -
// see components/modals/delete-item.blade.php. Shows the "keine Beiträge
// gefunden" placeholder again once the list is empty. Unlike
// removeBookLoanCard's plain opacity fade, this also collapses layout space
// so the cards below visibly slide up into the gap (issue #32), and checks
// prefers-reduced-motion itself (each animation module in this app duplicates
// that one-liner rather than sharing it - see hero-text-reveal.js).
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

    const { height, marginTop, marginBottom } = window.getComputedStyle(card);
    card.style.height = height;
    card.style.marginTop = marginTop;
    card.style.marginBottom = marginBottom;
    card.style.overflow = 'hidden';
    // Force a reflow so the browser registers the explicit start values above
    // before they're transitioned to 0 - otherwise it collapses the computed
    // "auto" height instantly instead of animating from it.
    void card.offsetHeight;

    card.style.transition = 'height 300ms ease-out, margin 300ms ease-out, opacity 300ms ease-out';
    card.style.height = '0px';
    card.style.marginTop = '0px';
    card.style.marginBottom = '0px';
    card.style.opacity = '0';

    // Not { once: true } on its own: transitionend bubbles, and this card
    // contains the delete-confirmation modal (.modal-fade), which Flowbite
    // closes by synchronously adding its own `hidden` class the instant the
    // button is clicked - well before this fetch resolves. That starts the
    // modal's own 200ms opacity/visibility transition (app.css's .modal-fade
    // rule), independently of the 300ms collapse started above. If this
    // listener reacted to any transitionend reaching `card`, a fetch that
    // resolves faster than those 200ms would let the *modal's* bubbled
    // transitionend reach this listener first, consuming it and calling
    // finish() before the collapse had time to actually play - the bug this
    // comment is pinning down. Only an event whose target is the card itself
    // (its own collapsing height/margin/opacity, not a descendant's) may
    // trigger removal.
    const onTransitionEnd = (event) => {
        if (event.target !== card) return;
        card.removeEventListener('transitionend', onTransitionEnd);
        finish();
    };
    card.addEventListener('transitionend', onTransitionEnd);
    setTimeout(finish, 350);
};

// Disables every submit button in a form once it is submitted, and shows a
// spinner, so slow requests (login, profile updates, deletions, ...) can't be
// triggered twice by an impatient double-click. Forms that already manage
// their own "submitting" state (e.g. via Alpine's x-on:submit) opt out by
// carrying that attribute, so they aren't double-handled here.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;

    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.hasAttribute('x-on:submit') || form.hasAttribute('@submit')) return;
    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';

    form.querySelectorAll('button, input[type="submit"]').forEach((el) => {
        if (!isSubmitButton(el)) return;

        el.disabled = true;
        el.classList.add('opacity-60', 'cursor-not-allowed');

        if (el instanceof HTMLButtonElement && !el.querySelector('.js-submit-spinner')) {
            el.insertAdjacentHTML('afterbegin', SPINNER_SVG_MARKUP);
        }
    });
}, false);

// Toggles a submission's "Markieren" state via AJAX instead of a full page
// reload - see components/submission-mark-button.blade.php (the
// data-submission-mark-form this targets) and
// components/submission-mark-section.blade.php. Both the button and the
// "Markiert von:" section are swapped in as fresh server-rendered HTML
// rather than reimplemented in JS, so there's a single source of truth for
// that markup. Registered after the generic spinner listener above (not
// opted out via x-on:submit/@submit), so that listener still disables the
// button and shows a spinner first - this one only takes over once that has
// already run.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-submission-mark-form')) return;
    event.preventDefault();

    window.submitAjaxForm(form).then((data) => {
        const card = form.closest('[data-submission-id]');
        const markSection = card?.querySelector('[data-submission-mark-section]');
        if (markSection) markSection.innerHTML = data.markSectionHtml;
        form.outerHTML = data.markButtonHtml;
    }).catch((error) => {
        console.error('Error:', error);
        form.querySelectorAll('button, input[type="submit"]').forEach((el) => {
            el.disabled = false;
            el.classList.remove('opacity-60', 'cursor-not-allowed');
            el.querySelector('.js-submit-spinner')?.remove();
        });
    });
});
