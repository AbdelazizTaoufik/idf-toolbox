<x-layout title="Bücher-Ausleihe">
    <div class="max-w-screen-xl mx-auto mt-8 px-4 pb-16">
        <div class="mb-6">
            <a href="{{ route('welcome') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Startseite
            </a>
        </div>

        <h1 class="text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white mb-6">
            Bücher-Ausleihe
        </h1>

        <div
            x-data="{ successMessage: @js(session('success')) }"
            x-on:book-loan-success.window="successMessage = $event.detail.message"
        >
            <div
                x-show="successMessage"
                x-transition
                style="display: {{ session('success') ? 'block' : 'none' }};"
                class="mb-6 p-4 bg-green-50 dark:bg-green-900/40 text-green-700 dark:text-green-200 rounded-2xl flex items-center gap-2 border border-green-100 dark:border-green-800"
            >
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span x-text="successMessage"></span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Buch ausleihen: Einstieg + 2-Schritt-Modal -->
            <div class="lg:col-span-1"
                x-data="{
                    show: false,
                    step: 1,
                    title: '',
                    titleEdited: false,
                    recognizingTitle: false,
                    suggestions: [],
                    showSuggestions: false,
                    submitting: false,
                    photoMissing: false,
                    photoName: '',
                    errors: { title: null, note: null, photo: null },
                    open() {
                        this.show = true;
                        this.step = 1;
                        this.submitting = false;
                        this.photoMissing = false;
                        this.photoName = '';
                        this.title = '';
                        this.titleEdited = false;
                        this.recognizingTitle = false;
                        this.errors = { title: null, note: null, photo: null };
                        window.animateModalMorphOpen(this.$refs.trigger, this.$refs.panel);
                    },
                    cancel() {
                        this.show = false;
                        window.animateModalMorphClose(this.$refs.panel, this.$refs.trigger);
                    },
                    goToStep2() {
                        if (this.$refs.photoInput.files.length === 0) {
                            this.photoMissing = true;
                            return;
                        }
                        this.photoMissing = false;
                        this.step = 2;
                        this.$nextTick(() => this.$refs.titleInput.focus());
                        this.recognizeTitleFromPhoto();
                    },
                    goToStep3() {
                        if (this.title.trim() === '') { this.$refs.titleInput.focus(); return; }
                        this.showSuggestions = false;
                        this.step = 3;
                    },
                    // Fires right after the photo step, in parallel with already moving on to
                    // the title step - never blocks navigation. If OCR finds nothing, or the
                    // user has already started typing their own title by the time it resolves,
                    // the field is left exactly as the user sees it.
                    recognizeTitleFromPhoto() {
                        const file = this.$refs.photoInput.files[0];
                        if (!file) return;
                        this.recognizingTitle = true;
                        window.recognizeBookTitle(file, '{{ route('book-loans.recognize-title') }}')
                            .then((data) => {
                                if (!this.titleEdited && data.title) {
                                    this.title = data.title;
                                    this.fetchSuggestions();
                                }
                            })
                            .finally(() => { this.recognizingTitle = false; });
                    },
                    async submit(event) {
                        this.submitting = true;
                        this.errors = { title: null, note: null, photo: null };
                        try {
                            const data = await window.submitAjaxForm(event.target);
                            this.show = false;
                            window.animateModalMorphClose(this.$refs.panel, this.$refs.trigger);
                            window.showBookLoanSuccess(data.message);
                            window.insertBookLoanCard(data.card_html);
                            event.target.reset();
                            this.title = '';
                            this.titleEdited = false;
                            this.photoName = '';
                        } catch (e) {
                            this.submitting = false;
                            if (e.errors) {
                                this.errors.title = e.errors.title ? e.errors.title[0] : null;
                                this.errors.note = e.errors.note ? e.errors.note[0] : null;
                                this.errors.photo = e.errors.photo ? e.errors.photo[0] : null;
                                if (this.errors.photo) this.step = 1;
                                else if (this.errors.title) this.step = 2;
                                else if (this.errors.note) this.step = 3;
                            }
                        }
                    },
                    async fetchSuggestions() {
                        if (this.title.trim().length < 2) { this.suggestions = []; this.showSuggestions = false; return; }
                        const response = await fetch('{{ route('book-loans.titles') }}?q=' + encodeURIComponent(this.title));
                        this.suggestions = await response.json();
                        this.showSuggestions = this.suggestions.length > 0;
                    },
                    selectSuggestion(value) {
                        this.title = value;
                        this.titleEdited = true;
                        this.showSuggestions = false;
                    },
                }"
            >
                <div class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-white/20 p-6 sticky top-8 text-center">
                    <h2 class="text-xl font-bold text-stone-900 dark:text-white mb-2">
                        Buch ausleihen
                    </h2>
                    <p class="text-sm text-stone-500 dark:text-stone-400 mb-4">
                        Vorderseite fotografieren – der Titel wird automatisch erkannt.
                    </p>
                    <button
                        type="button"
                        x-ref="trigger"
                        data-transition-id="book-loan-create-panel"
                        data-transition-shape
                        @click="open()"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 text-white font-semibold rounded-full transition duration-200 shadow-warm hover:shadow-warm-lg"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
                        Buch ausleihen
                    </button>
                </div>

                <!-- Modal -->
                <div
                    x-show="show"
                    x-on:keydown.escape.window="cancel()"
                    class="fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-50"
                    style="display: {{ $errors->any() ? 'block' : 'none' }};"
                >
                    <div
                        x-show="show"
                        class="fixed inset-0 bg-gray-500 dark:bg-gray-900 opacity-75"
                        x-on:click="cancel()"
                        x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                    ></div>

                    {{--
                        data-transition-id/data-transition-shape hand this panel's entrance/exit
                        entirely to the shared-element morph (resources/js/profile-modal-morph.js,
                        wired from open()/cancel() above) - a clone covers it while hidden via
                        opacity, so Alpine's usual translate/scale transition is deliberately
                        skipped here to avoid animating the real panel at the same time as the
                        clone (see modal.blade.php for the same pattern).
                    --}}
                    <div
                        x-show="show"
                        x-ref="panel"
                        data-transition-id="book-loan-create-panel"
                        data-transition-shape
                        class="relative mb-6 bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl overflow-hidden shadow-warm-lg sm:max-w-md sm:mx-auto text-left"
                    >
                        <button
                            type="button"
                            x-on:click="cancel()"
                            x-show="!submitting"
                            aria-label="Abbrechen"
                            class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-full bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 text-white z-10"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>

                        <form action="{{ route('book-loans.store') }}" method="POST" enctype="multipart/form-data" x-on:submit.prevent="submit($event)">
                            @csrf

                            <div class="p-6 pb-6 text-center">
                                <p class="text-xs font-semibold uppercase tracking-wider text-stone-400 dark:text-stone-500 mb-5">Buch ausleihen</p>

                                <!-- Fortschritt: 3 schlichte Punkte statt nummerierter Kreise - passt zum zurückhaltenden Konversations-Stil -->
                                <div class="flex items-center justify-center gap-2 mb-8">
                                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 1 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 2 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 3 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                                </div>

                                <div class="grid">
                                <!-- Schritt 1: Foto -->
                                <div
                                    x-show="step === 1"
                                    x-transition:enter="transition ease-out duration-500"
                                    x-transition:enter-start="opacity-0 translate-x-6"
                                    x-transition:enter-end="opacity-100 translate-x-0"
                                    x-transition:leave="transition ease-in duration-300"
                                    x-transition:leave-start="opacity-100 translate-x-0"
                                    x-transition:leave-end="opacity-0 -translate-x-6"
                                    class="col-start-1 row-start-1"
                                >
                                    <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-1 leading-snug">Fotografiere das Cover</p>
                                    <p class="text-sm text-stone-400 dark:text-stone-500 mb-6">Damit der Titel automatisch erkannt werden kann.</p>

                                    <div>
                                        <p class="text-sm text-stone-500 dark:text-stone-400 mb-3" x-text="photoName || 'Keine Datei ausgewählt'"></p>
                                        <button
                                            type="button"
                                            x-on:click="$refs.photoInput.click()"
                                            class="px-6 py-2.5 bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 text-white font-semibold rounded-full transition duration-200"
                                        >
                                            Datei auswählen
                                        </button>
                                        <input
                                            type="file"
                                            name="photo"
                                            id="photo"
                                            x-ref="photoInput"
                                            x-on:change="photoName = $event.target.files[0] ? $event.target.files[0].name : ''; photoMissing = false"
                                            accept="image/jpeg,image/png,image/webp"
                                            capture="environment"
                                            class="sr-only"
                                        >
                                    </div>
                                    <p class="mt-3 text-xs text-stone-400 dark:text-stone-500">Große Fotos werden automatisch komprimiert.</p>
                                    <p x-show="photoMissing" style="display: none;" class="mt-2 text-sm text-brand-600 dark:text-wine-400">Bitte wähle ein Foto des Buches aus.</p>
                                    <p x-show="errors.photo" x-text="errors.photo" style="display: none;" class="mt-2 text-sm text-brand-600 dark:text-wine-400"></p>
                                    <button type="button" x-on:click="goToStep2()" class="mt-8 inline-flex items-center justify-center gap-2 text-white bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 font-semibold rounded-full text-sm px-6 py-2.5 transition shadow-warm hover:shadow-warm-lg">
                                        Weiter
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                                    </button>
                                </div>

                                <!-- Schritt 2: Titel -->
                                <div
                                    x-show="step === 2"
                                    style="display: none;"
                                    x-transition:enter="transition ease-out duration-500"
                                    x-transition:enter-start="opacity-0 translate-x-6"
                                    x-transition:enter-end="opacity-100 translate-x-0"
                                    x-transition:leave="transition ease-in duration-300"
                                    x-transition:leave-start="opacity-100 translate-x-0"
                                    x-transition:leave-end="opacity-0 -translate-x-6"
                                    class="col-start-1 row-start-1"
                                >
                                    <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-6 leading-snug">Wie heißt das Buch?</p>
                                    <div class="relative">
                                        <input
                                            type="text"
                                            name="title"
                                            id="title"
                                            x-ref="titleInput"
                                            x-model="title"
                                            x-on:input="titleEdited = true"
                                            x-on:input.debounce.300ms="fetchSuggestions()"
                                            x-on:focus="fetchSuggestions()"
                                            x-on:click.outside="showSuggestions = false"
                                            x-on:keydown.enter.prevent="goToStep3()"
                                            autocomplete="off"
                                            placeholder="Titel des Buches…"
                                            class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-lg font-medium text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 py-2 transition text-center"
                                        >
                                        <div
                                            x-show="showSuggestions"
                                            style="display: none;"
                                            class="absolute left-0 right-0 top-full mt-1 bg-white dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-xl shadow-warm overflow-hidden z-10 text-left"
                                        >
                                            <template x-for="suggestion in suggestions" :key="suggestion">
                                                <button
                                                    type="button"
                                                    x-on:click="selectSuggestion(suggestion)"
                                                    x-text="suggestion"
                                                    class="w-full text-left px-4 py-2 text-sm text-stone-700 dark:text-stone-200 hover:bg-brand-50 dark:hover:bg-night-600"
                                                ></button>
                                            </template>
                                        </div>
                                    </div>
                                    <p x-show="recognizingTitle" style="display: none;" class="mt-2 text-xs text-stone-400 dark:text-stone-500">Titel wird aus dem Foto erkannt…</p>
                                    <p x-show="errors.title" x-text="errors.title" style="display: none;" class="mt-2 text-sm text-brand-600 dark:text-wine-400"></p>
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

                                <!-- Schritt 3: Notiz -->
                                <div
                                    x-show="step === 3"
                                    style="display: none;"
                                    x-transition:enter="transition ease-out duration-500"
                                    x-transition:enter-start="opacity-0 translate-x-6"
                                    x-transition:enter-end="opacity-100 translate-x-0"
                                    x-transition:leave="transition ease-in duration-300"
                                    x-transition:leave-start="opacity-100 translate-x-0"
                                    x-transition:leave-end="opacity-0 -translate-x-6"
                                    class="col-start-1 row-start-1"
                                >
                                    <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-1 leading-snug">Noch eine Notiz?</p>
                                    <p class="text-sm text-stone-400 dark:text-stone-500 mb-6">Optional, z.B. Zustand oder Autor.</p>
                                    <textarea
                                        name="note"
                                        id="note"
                                        x-ref="note"
                                        rows="2"
                                        placeholder="z.B. Zustand, Autor …"
                                        class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-lg font-medium text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 py-2 transition resize-none text-center"
                                    ></textarea>
                                    <p x-show="errors.note" x-text="errors.note" style="display: none;" class="mt-2 text-sm text-brand-600 dark:text-wine-400"></p>
                                    <div class="flex items-center justify-center gap-2 mt-8">
                                        <button type="button" x-on:click="step = 2" :disabled="submitting" class="inline-flex items-center gap-1 px-4 py-2.5 text-sm font-semibold text-stone-700 dark:text-stone-200 bg-white dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-full hover:bg-stone-100 dark:hover:bg-night-600 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                            Zurück
                                        </button>
                                        <button
                                            type="submit"
                                            :disabled="submitting"
                                            :class="submitting ? 'bg-stone-400 dark:bg-night-600 cursor-not-allowed shadow-none' : 'bg-green-600 hover:bg-green-700 shadow-warm hover:shadow-warm-lg'"
                                            class="min-w-[11rem] inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-full transition whitespace-nowrap"
                                        >
                                            <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                            </svg>
                                            <span x-text="submitting ? 'Wird gespeichert…' : 'Ausleihe bestätigen'"></span>
                                        </button>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Liste der aktuell ausgeliehenen Bücher -->
            <div class="lg:col-span-2">
                <h2 class="text-xl font-bold text-stone-900 dark:text-white mb-4">
                    Meine ausgeliehenen Bücher
                </h2>

                <div class="space-y-4" data-book-loan-list>
                    @foreach($bookLoans as $loan)
                        <x-book-loan-card :loan="$loan" :index="$loop->index" />
                    @endforeach
                    <div
                        class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-white/20 p-8 text-center text-stone-500 dark:text-stone-400"
                        data-book-loan-empty
                        style="display: {{ $bookLoans->isEmpty() ? 'block' : 'none' }};"
                    >
                        Du hast aktuell keine Bücher ausgeliehen.
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layout>
