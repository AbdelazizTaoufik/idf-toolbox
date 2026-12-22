{{--
    Single global toast/snackbar, mounted once in layout.blade.php. Triggered
    via window.showToast() (resources/js/app.js) instead of relying on a
    session-flash banner that only ever rendered after a full page reload -
    see resources/views/components/modals/delete-item.blade.php for the first
    caller. Same "global component + window custom event" convention as
    <x-confirm-dialog/>.
--}}
<div
    x-data="{
        show: false,
        message: '',
        timeoutId: null,
    }"
    x-on:toast:show.window="
        message = $event.detail.message;
        show = true;
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => show = false, 2500);
    "
    x-show="show"
    role="status"
    aria-live="polite"
    class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-full max-w-sm px-4"
    style="display: none;"
    x-transition:enter="ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-4"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-4"
>
    <div class="p-4 bg-green-50 dark:bg-green-900/40 text-green-700 dark:text-green-200 rounded-2xl shadow-warm-lg border border-green-100 dark:border-green-800 flex items-center gap-2">
        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <span x-text="message"></span>
    </div>
</div>
