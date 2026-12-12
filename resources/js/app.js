import './bootstrap';

import Alpine from 'alpinejs';

import 'flowbite';

import { initProfileModalMorph, animateModalMorphOpen, animateModalMorphClose } from './profile-modal-morph';

window.Alpine = Alpine;
// Exposed for inline Alpine expressions (x-data methods) that want the same
// shared-element morph as the profile-edit modal on a page-local modal -
// see book-loans-index.blade.php's "Buch ausleihen" button for an example.
window.animateModalMorphOpen = animateModalMorphOpen;
window.animateModalMorphClose = animateModalMorphClose;

Alpine.start();
initProfileModalMorph();

const SPINNER_SVG_MARKUP = '<svg class="js-submit-spinner inline-block w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>';

function isSubmitButton(el) {
    if (el instanceof HTMLButtonElement) {
        return !el.type || el.type === 'submit';
    }
    return el instanceof HTMLInputElement && el.type === 'submit';
}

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
