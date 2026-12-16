<x-layout title="Kummerkasten">
    <script>const AUTO_REDIRECT_MS = 4200; // ~1.18s entrance (480ms delay + 700ms settle) + ~3s hold</script>
    <div class="relative flex flex-col items-center justify-center p-4 py-8 sm:py-16"
        x-data="{
            step: 1,
            titleError: false,
            textError: false,
            submitting: false,
            leaving: false,
            cardGone: false,
            showConfirm: false,
            genericError: null,
            goToStep2() {
                this.step = 2;
                this.$nextTick(() => this.$refs.titleInput.focus());
            },
            goToStep3() {
                this.titleError = this.$refs.titleInput.value.trim() === '';
                if (this.titleError) {
                    this.$refs.titleInput.focus();
                    return;
                }
                this.step = 3;
                this.$nextTick(() => this.$refs.textInput.focus());
            },
            handleSubmit(event) {
                event.preventDefault();
                this.textError = this.$refs.textInput.value.trim() === '';
                if (this.textError) {
                    this.$refs.textInput.focus();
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
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-400 dark:text-stone-500 text-center mb-5">Kummerkasten</p>

                <!-- Fortschritt: 3 schlichte Punkte statt nummerierter Kreise - passt zum zurückhaltenden Konversations-Stil -->
                <div class="flex items-center justify-center gap-2 mb-8">
                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 1 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 2 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 3 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                </div>

                <div class="grid">
                    <!-- Schritt 1: Sitzungsgruppe (optional) -->
                    <div
                        x-show="step === 1"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 translate-x-6"
                        x-transition:enter-end="opacity-100 translate-x-0"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100 translate-x-0"
                        x-transition:leave-end="opacity-0 -translate-x-6"
                        class="col-start-1 row-start-1 text-center"
                    >
                        <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-6 leading-snug">Gehört das zu einer<br>Sitzungsgruppe?</p>
                        <select name="meeting_group_id" id="meeting_group_id" class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-lg font-medium text-stone-900 dark:text-white py-2 transition">
                            <option value="" class="bg-white dark:bg-night-800 text-stone-900 dark:text-white">-- Keine Sitzungsgruppe --</option>
                            @foreach($meetingGroups as $group)
                                <option value="{{ $group->id }}" class="bg-white dark:bg-night-800 text-stone-900 dark:text-white">{{ $group->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" x-on:click="goToStep2()" class="mt-8 inline-flex items-center justify-center gap-2 text-white bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 font-semibold rounded-full text-sm px-6 py-2.5 transition shadow-warm hover:shadow-warm-lg">
                            Weiter
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </button>
                    </div>

                    <!-- Schritt 2: Betreff -->
                    <div
                        x-show="step === 2"
                        style="display: none;"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 translate-x-6"
                        x-transition:enter-end="opacity-100 translate-x-0"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100 translate-x-0"
                        x-transition:leave-end="opacity-0 -translate-x-6"
                        class="col-start-1 row-start-1 text-center"
                    >
                        <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-6 leading-snug">Worum geht es?</p>
                        <input type="text" name="title" id="title" x-ref="titleInput" x-on:input="titleError = false" x-on:keydown.enter.prevent="goToStep3()"
                               placeholder="Kurzer Betreff…"
                               class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-lg font-medium text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 py-2 transition">
                        <p x-show="titleError" style="display: none;" class="mt-2 text-sm text-brand-600 dark:text-wine-400">Bitte gib einen Betreff ein.</p>
                        <div class="flex items-center justify-center gap-2 mt-8">
                            <button type="button" x-on:click="step = 1" class="inline-flex items-center gap-1 px-4 py-2.5 text-sm font-semibold text-stone-700 dark:text-stone-200 bg-white dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-full hover:bg-stone-100 dark:hover:bg-night-600 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                Zurück
                            </button>
                            <button type="button" x-on:click="goToStep3()" class="inline-flex items-center justify-center gap-2 text-white bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 font-semibold rounded-full text-sm px-6 py-2.5 transition shadow-warm hover:shadow-warm-lg">
                                Weiter
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Schritt 3: Inhalt -->
                    <div
                        x-show="step === 3"
                        style="display: none;"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 translate-x-6"
                        x-transition:enter-end="opacity-100 translate-x-0"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100 translate-x-0"
                        x-transition:leave-end="opacity-0 -translate-x-6"
                        class="col-start-1 row-start-1 text-center"
                    >
                        <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-6 leading-snug">Was möchtest du uns<br>mitteilen?</p>
                        <textarea name="text" id="text" x-ref="textInput" x-on:input="textError = false" rows="4"
                                  placeholder="Deine Nachricht…"
                                  class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-lg font-medium text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 py-2 transition resize-none text-left"></textarea>
                        <p x-show="textError" style="display: none;" class="mt-2 text-sm text-brand-600 dark:text-wine-400">Bitte gib einen Inhalt ein.</p>
                        <div class="flex items-center justify-center gap-2 mt-8">
                            <button type="button" x-on:click="step = 2" :disabled="submitting" class="inline-flex items-center gap-1 px-4 py-2.5 text-sm font-semibold text-stone-700 dark:text-stone-200 bg-white dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-full hover:bg-stone-100 dark:hover:bg-night-600 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                Zurück
                            </button>
                            <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 text-white bg-green-600 hover:bg-green-700 focus:ring-4 focus:outline-none focus:ring-green-300 font-semibold rounded-full text-sm px-6 py-2.5 transition shadow-warm hover:shadow-warm-lg disabled:opacity-60 disabled:cursor-not-allowed">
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
                        </div>
                    </div>
                </div>

                <p x-show="genericError" x-text="genericError" role="alert" style="display: none;" class="mt-6 text-sm text-center text-brand-600 dark:text-wine-400"></p>
            </form>
        </div>
        <div
            x-show="showConfirm"
            style="display: none;"
            role="status"
            aria-live="polite"
            class="animate-confirm-drop absolute inset-0 m-auto h-fit w-fit max-w-xs bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm-lg border border-stone-100 dark:border-white/20 p-6 sm:p-8 flex flex-col items-center gap-3 text-center"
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
