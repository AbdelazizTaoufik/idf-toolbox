<x-layout title="Kummerkasten">
    <script>const AUTO_REDIRECT_MS = 4200; // ~1.18s entrance (480ms delay + 700ms settle) + ~3s hold</script>
    <div class="relative flex flex-col items-center justify-center p-4 py-16"
        x-data="{
            titleError: false,
            textError: false,
            submitting: false,
            leaving: false,
            cardGone: false,
            showConfirm: false,
            genericError: null,
            handleSubmit(event) {
                event.preventDefault();
                this.titleError = this.$refs.titleInput.value.trim() === '';
                this.textError = this.$refs.textInput.value.trim() === '';
                if (this.titleError || this.textError) {
                    (this.titleError ? this.$refs.titleInput : this.$refs.textInput).focus();
                    return;
                }
                this.genericError = null;
                this.submitting = true;
                fetch(event.target.action, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { Accept: 'application/json' },
                }).then((response) => {
                    if (response.ok) {
                        this.leaving = true;
                        this.showConfirm = true;
                        setTimeout(() => { window.location.href = '{{ route('welcome') }}'; }, AUTO_REDIRECT_MS);
                    } else {
                        this.genericError = 'Senden fehlgeschlagen. Bitte versuche es erneut.';
                        this.submitting = false;
                    }
                }).catch(() => {
                    this.genericError = 'Verbindungsfehler. Bitte erneut versuchen.';
                    this.submitting = false;
                });
            },
        }">
        <div class="max-w-md w-full mb-6">
            <a href="{{ route('welcome') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Startseite
            </a>
        </div>
        <div
            :class="{ 'animate-card-toss': leaving, 'invisible': cardGone }"
            x-on:animationend="if (leaving) cardGone = true"
            class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm-lg border border-stone-100 dark:border-white/20 max-w-md w-full"
        >
            <form
                id="submissionForm"
                action="{{ route('store.submission') }}"
                method="POST"
                class="p-6 md:p-8"
                x-on:submit="handleSubmit($event)"
            >
                @csrf
                <h1 class="text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white mb-6">
                    Kummerkasten
                </h1>
                <div class="grid gap-4 mb-4 grid-cols-2">
                    <div class="col-span-2">
                        <label for="meeting_group_id" class="text-left block mb-2 text-sm font-medium text-stone-700 dark:text-stone-200">Sitzungsgruppe <span class="text-stone-400 dark:text-stone-500">(optional)</span></label>
                        <select name="meeting_group_id" id="meeting_group_id" class="bg-stone-50 dark:bg-night-800 border border-stone-200 dark:border-night-600 text-stone-900 dark:text-white text-sm rounded-xl focus:ring-brand-500 focus:border-brand-500 focus:ring-2 block w-full p-2.5 dark:placeholder-stone-400 transition">
                            <option value="">-- Keine Sitzungsgruppe --</option>
                            @foreach($meetingGroups as $group)
                                <option value="{{ $group->id }}">{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label for="title" class="text-left block mb-2 text-sm font-medium text-stone-700 dark:text-stone-200">Betreff</label>
                        <input type="text" name="title" id="title" x-ref="titleInput" x-on:input="titleError = false" class="bg-stone-50 dark:bg-night-800 border border-stone-200 dark:border-night-600 text-stone-900 dark:text-white text-sm rounded-xl focus:ring-brand-500 focus:border-brand-500 focus:ring-2 block w-full p-2.5 transition dark:placeholder-stone-400">
                        <p x-show="titleError" style="display: none;" class="mt-1 text-sm text-brand-600 dark:text-wine-400">Bitte gib einen Betreff ein.</p>
                    </div>
                    <div class="col-span-2">
                        <label for="text" class="text-left block mb-2 text-sm font-medium text-stone-700 dark:text-stone-200">Inhalt</label>
                        <textarea name="text" id="text" x-ref="textInput" x-on:input="textError = false" rows="4" class="block p-2.5 w-full text-sm text-stone-900 dark:text-white bg-stone-50 dark:bg-night-800 rounded-xl border border-stone-200 dark:border-night-600 focus:ring-brand-500 focus:border-brand-500 focus:ring-2 transition dark:placeholder-stone-400"></textarea>
                        <p x-show="textError" style="display: none;" class="mt-1 text-sm text-brand-600 dark:text-wine-400">Bitte gib einen Inhalt ein.</p>
                    </div>
                </div>
                <button type="submit" :disabled="submitting" class="w-full text-white inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 focus:ring-4 focus:outline-none focus:ring-green-300 font-semibold rounded-full text-sm px-5 py-2.5 text-center transition shadow-warm hover:shadow-warm-lg disabled:opacity-60 disabled:cursor-not-allowed">
                    <svg x-show="!submitting" class="w-5 h-5 text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd" d="M18 14a1 1 0 1 0-2 0v2h-2a1 1 0 1 0 0 2h2v2a1 1 0 1 0 2 0v-2h2a1 1 0 1 0 0-2h-2v-2Z" clip-rule="evenodd"/>
                        <path fill-rule="evenodd" d="M15.026 21.534A9.994 9.994 0 0 1 12 22C6.477 22 2 17.523 2 12S6.477 2 12 2c2.51 0 4.802.924 6.558 2.45l-7.635 7.636L7.707 8.87a1 1 0 0 0-1.414 1.414l3.923 3.923a1 1 0 0 0 1.414 0l8.3-8.3A9.956 9.956 0 0 1 22 12a9.994 9.994 0 0 1-.466 3.026A2.49 2.49 0 0 0 20 14.5h-.5V14a2.5 2.5 0 0 0-5 0v.5H14a2.5 2.5 0 0 0 0 5h.5v.5c0 .578.196 1.11.526 1.534Z" clip-rule="evenodd"/>
                    </svg>
                    <svg x-show="submitting" style="display: none;" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    Absenden
                </button>
                <p x-show="genericError" x-text="genericError" role="alert" style="display: none;" class="mt-2 text-sm text-center text-brand-600 dark:text-wine-400"></p>
            </form>
        </div>
        <div
            x-show="showConfirm"
            style="display: none;"
            role="status"
            aria-live="polite"
            class="animate-confirm-drop absolute inset-0 m-auto h-fit w-fit max-w-xs bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm-lg border border-stone-100 dark:border-white/20 p-8 flex flex-col items-center gap-3 text-center"
        >
            <div class="w-14 h-14 rounded-full bg-green-100 dark:bg-green-900/40 flex items-center justify-center">
                <svg class="w-7 h-7 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <p class="font-bold text-lg text-stone-900 dark:text-white">Vielen Dank für deinen Beitrag!</p>
        </div>
    </div>
</x-layout>
