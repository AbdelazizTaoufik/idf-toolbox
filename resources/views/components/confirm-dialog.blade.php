{{--
    Single global confirmation dialog, mounted once in layout.blade.php.
    Triggered via window.confirmDialog()/window.confirmSubmit() (resources/js/app.js)
    instead of every call site rolling its own modal - replaces the native,
    unstyled window.confirm() used for destructive actions across the app.
--}}
<div
    x-data="{
        show: false,
        title: 'Bitte bestätigen',
        message: '',
        confirmLabel: 'Ja, ich bin sicher',
        cancelLabel: 'Abbrechen',
        requestId: null,
        resolve(confirmed) {
            this.show = false;
            window.dispatchEvent(new CustomEvent('confirm-dialog:resolve', { detail: { requestId: this.requestId, confirmed } }));
        },
    }"
    x-on:confirm-dialog:open.window="
        requestId = $event.detail.requestId;
        title = $event.detail.title || 'Bitte bestätigen';
        message = $event.detail.message;
        confirmLabel = $event.detail.confirmLabel || 'Ja, ich bin sicher';
        cancelLabel = $event.detail.cancelLabel || 'Abbrechen';
        show = true;
    "
    x-on:keydown.escape.window="show ? resolve(false) : null"
    x-show="show"
    class="fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-50"
    style="display: none;"
>
    <div
        x-show="show"
        class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/75 backdrop-blur-sm"
        x-on:click="resolve(false)"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    ></div>

    <div
        x-show="show"
        class="relative mb-6 bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl overflow-hidden shadow-warm-lg sm:max-w-md sm:mx-auto"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
    >
        <div class="p-5 sm:p-6 text-center">
            <svg class="mx-auto mb-4 text-stone-400 dark:text-stone-500 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m0 3.75h.007v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <h3 class="text-lg font-bold text-stone-900 dark:text-white" x-text="title"></h3>
            <p class="mt-2 text-sm text-stone-600 dark:text-stone-300" x-text="message"></p>

            <div class="mt-6 flex items-center justify-center gap-3">
                <button
                    type="button"
                    x-on:click="resolve(false)"
                    class="px-5 py-2.5 text-sm font-medium text-stone-900 dark:text-stone-300 bg-white dark:bg-night-900 rounded-full border border-stone-200 dark:border-night-600 hover:bg-stone-100 dark:hover:bg-night-800 transition duration-150"
                    x-text="cancelLabel"
                ></button>
                <button
                    type="button"
                    x-on:click="resolve(true)"
                    class="px-5 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-full transition duration-150"
                    x-text="confirmLabel"
                ></button>
            </div>
        </div>
    </div>
</div>
