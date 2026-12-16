import './bootstrap';

import Alpine from 'alpinejs';

import 'flowbite';

import { initProfileModalMorph, animateModalMorphOpen, animateModalMorphClose } from './profile-modal-morph';
import { initHeroTextReveal } from './hero-text-reveal';

window.Alpine = Alpine;
// Exposed for inline Alpine expressions (x-data methods) that want the same
// shared-element morph as the profile-edit modal on a page-local modal -
// see book-loans-index.blade.php's "Buch ausleihen" button for an example.
window.animateModalMorphOpen = animateModalMorphOpen;
window.animateModalMorphClose = animateModalMorphClose;

Alpine.start();
initProfileModalMorph();
initHeroTextReveal();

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
