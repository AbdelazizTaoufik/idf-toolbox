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

        @if(session('success'))
            <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/40 text-green-700 dark:text-green-200 rounded-2xl flex items-center gap-2 border border-green-100 dark:border-green-800">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Buch ausleihen: Einstieg + 2-Schritt-Modal -->
            <div class="lg:col-span-1"
                x-data="{
                    show: {{ $errors->any() ? 'true' : 'false' }},
                    step: {{ $errors->has('photo') && !$errors->has('title') ? 2 : 1 }},
                    title: @js(old('title', '')),
                    suggestions: [],
                    showSuggestions: false,
                    submitting: false,
                    photoMissing: false,
                    open() {
                        this.show = true;
                        this.step = 1;
                        this.submitting = false;
                        this.photoMissing = false;
                        this.$nextTick(() => this.$refs.titleInput.focus());
                        window.animateModalMorphOpen(this.$refs.trigger, this.$refs.panel);
                    },
                    cancel() {
                        this.show = false;
                        window.animateModalMorphClose(this.$refs.panel, this.$refs.trigger);
                    },
                    goToStep2() {
                        if (this.title.trim() === '') { this.$refs.titleInput.focus(); return; }
                        this.showSuggestions = false;
                        this.step = 2;
                    },
                    submit(event) {
                        const photoInput = event.target.querySelector('#photo');
                        if (photoInput && photoInput.files.length === 0) {
                            event.preventDefault();
                            this.step = 2;
                            this.photoMissing = true;
                            return;
                        }
                        this.submitting = true;
                    },
                    async fetchSuggestions() {
                        if (this.title.trim().length < 2) { this.suggestions = []; this.showSuggestions = false; return; }
                        const response = await fetch('{{ route('book-loans.titles') }}?q=' + encodeURIComponent(this.title));
                        this.suggestions = await response.json();
                        this.showSuggestions = this.suggestions.length > 0;
                    },
                    selectSuggestion(value) {
                        this.title = value;
                        this.showSuggestions = false;
                    },
                }"
            >
                <div class="bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-night-700 p-6 sticky top-8 text-center">
                    <h2 class="text-xl font-bold text-stone-900 dark:text-white mb-2">
                        Buch ausleihen
                    </h2>
                    <p class="text-sm text-stone-500 dark:text-stone-400 mb-4">
                        Titel &amp; Notiz eingeben, dann die Vorderseite des Buches fotografieren.
                    </p>
                    <button
                        type="button"
                        x-ref="trigger"
                        data-transition-id="book-loan-create-panel"
                        data-transition-shape
                        @click="open()"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 text-white font-semibold rounded-full transition duration-200 shadow-warm hover:shadow-warm-lg"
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
                        class="relative mb-6 bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-2xl overflow-hidden shadow-warm-lg sm:max-w-md sm:mx-auto text-left"
                    >
                        <button
                            type="button"
                            x-on:click="cancel()"
                            x-show="!submitting"
                            aria-label="Abbrechen"
                            class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-full bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 text-white z-10"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>

                        <form action="{{ route('book-loans.store') }}" method="POST" enctype="multipart/form-data" x-on:submit="submit($event)">
                            @csrf

                            <div class="p-6 pb-4">
                                <h3 class="text-lg font-extrabold text-stone-900 dark:text-white">Buch ausleihen</h3>
                                <p class="text-xs text-stone-500 dark:text-stone-400 mb-5">Schritt <span x-text="step"></span> von 2</p>

                                <div class="grid">
                                <!-- Schritt 1: Angaben -->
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
                                    <div class="relative mb-4">
                                        <label for="title" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                                            Titel <span class="text-brand-600 dark:text-wine-400">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            name="title"
                                            id="title"
                                            x-ref="titleInput"
                                            x-model="title"
                                            x-on:input.debounce.300ms="fetchSuggestions()"
                                            x-on:focus="fetchSuggestions()"
                                            x-on:click.outside="showSuggestions = false"
                                            autocomplete="off"
                                            class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                                            placeholder="Titel des Buches"
                                        >
                                        <div
                                            x-show="showSuggestions"
                                            style="display: none;"
                                            class="absolute left-0 right-0 top-full mt-1 bg-white dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-xl shadow-warm overflow-hidden z-10"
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
                                        @error('title')
                                            <p class="mt-1 text-sm text-brand-600 dark:text-wine-400">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="mb-1">
                                        <label for="note" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                                            Notiz <span class="text-stone-400 dark:text-stone-500">(optional)</span>
                                        </label>
                                        <textarea
                                            name="note"
                                            id="note"
                                            x-ref="note"
                                            rows="2"
                                            class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                                            placeholder="z.B. Zustand, Autor, ..."
                                        >{{ old('note') }}</textarea>
                                        @error('note')
                                            <p class="mt-1 text-sm text-brand-600 dark:text-wine-400">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Schritt 2: Foto -->
                                <div
                                    x-show="step === 2"
                                    x-transition:enter="transition ease-out duration-500"
                                    x-transition:enter-start="opacity-0 translate-x-6"
                                    x-transition:enter-end="opacity-100 translate-x-0"
                                    x-transition:leave="transition ease-in duration-300"
                                    x-transition:leave-start="opacity-100 translate-x-0"
                                    x-transition:leave-end="opacity-0 -translate-x-6"
                                    class="col-start-1 row-start-1"
                                >
                                    <div class="bg-brand-50 dark:bg-night-800 border border-brand-100 dark:border-night-600 rounded-2xl p-3 mb-4 flex gap-3 items-start">
                                        <svg class="w-5 h-5 text-brand-700 dark:text-wine-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                                        <p class="text-sm text-brand-800 dark:text-wine-200">
                                            Bitte fotografiere die <strong>Vorderseite (Cover)</strong> des Buches, damit der Titel gut erkennbar ist.
                                        </p>
                                    </div>

                                    <div x-data="{ photoName: '' }">
                                        <label for="photo" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                                            Foto des Buches <span class="text-brand-600 dark:text-wine-400">*</span>
                                        </label>
                                        <p class="text-sm text-stone-500 dark:text-stone-400 mb-2" x-text="photoName || 'Keine Datei ausgewählt'"></p>
                                        <button
                                            type="button"
                                            x-on:click="$refs.photoInput.click()"
                                            class="w-full px-4 py-2 bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 text-white font-semibold rounded-full transition duration-200"
                                        >
                                            Datei auswählen
                                        </button>
                                        <input
                                            type="file"
                                            name="photo"
                                            id="photo"
                                            x-ref="photoInput"
                                            x-on:change="photoName = $event.target.files[0] ? $event.target.files[0].name : ''; $parent.photoMissing = false"
                                            accept="image/jpeg,image/png,image/webp"
                                            capture="environment"
                                            class="sr-only"
                                        >
                                    </div>
                                    <p class="mt-1 text-xs text-stone-400 dark:text-stone-500">Große Fotos werden automatisch komprimiert.</p>
                                    <p x-show="photoMissing" style="display: none;" class="mt-1 text-sm text-brand-600 dark:text-wine-400">Bitte wähle ein Foto des Buches aus.</p>
                                    @error('photo')
                                        <p class="mt-1 text-sm text-brand-600 dark:text-wine-400">{{ $message }}</p>
                                    @enderror
                                </div>
                                </div>

                                <!-- Fortschritt -->
                                <div class="flex items-start justify-center gap-2 mt-6">
                                    <div class="flex flex-col items-center">
                                        <div
                                            class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold"
                                            :class="step >= 1 ? 'bg-brand-600 dark:bg-wine-600 text-white' : 'bg-stone-200 dark:bg-night-600 text-stone-500 dark:text-stone-300'"
                                        >
                                            <svg x-show="step > 1" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                            <span x-show="step <= 1">1</span>
                                        </div>
                                        <span class="text-[11px] mt-1 font-medium" :class="step >= 1 ? 'text-brand-700 dark:text-wine-300' : 'text-stone-400'">Angaben</span>
                                    </div>
                                    <div class="h-0.5 w-10 rounded-full mt-[13px]" :class="step >= 2 ? 'bg-brand-600 dark:bg-wine-600' : 'bg-stone-200 dark:bg-night-600'"></div>
                                    <div class="flex flex-col items-center">
                                        <div
                                            class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold"
                                            :class="step >= 2 ? 'bg-brand-600 dark:bg-wine-600 text-white' : 'bg-stone-200 dark:bg-night-600 text-stone-500 dark:text-stone-300'"
                                        >2</div>
                                        <span class="text-[11px] mt-1 font-medium" :class="step >= 2 ? 'text-brand-700 dark:text-wine-300' : 'text-stone-400'">Foto</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 px-6 py-4 bg-stone-50 dark:bg-night-800/50 border-t border-stone-100 dark:border-night-700">
                                <button
                                    type="button"
                                    x-show="step === 2"
                                    x-on:click="step = 1"
                                    :disabled="submitting"
                                    class="mr-auto inline-flex items-center gap-1 px-4 py-2 text-sm font-semibold text-stone-700 dark:text-stone-200 bg-white dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-full hover:bg-stone-100 dark:hover:bg-night-600 whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                    Zurück
                                </button>
                                <button
                                    type="button"
                                    x-show="step === 1"
                                    x-on:click="goToStep2()"
                                    class="inline-flex items-center gap-1 px-4 py-2 text-sm font-semibold text-white bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 rounded-full transition whitespace-nowrap"
                                >
                                    Weiter
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                                </button>
                                <button
                                    type="submit"
                                    x-show="step === 2"
                                    :disabled="submitting"
                                    :class="submitting ? 'bg-stone-400 dark:bg-night-600 cursor-not-allowed shadow-none' : 'bg-green-600 hover:bg-green-700 shadow-warm hover:shadow-warm-lg'"
                                    class="min-w-[11rem] inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white rounded-full transition whitespace-nowrap"
                                >
                                    <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <span x-text="submitting ? 'Wird gespeichert…' : 'Ausleihe bestätigen'"></span>
                                </button>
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

                <div class="space-y-4">
                    @forelse($bookLoans as $loan)
                        <div
                            x-data="{
                                show: false,
                                step: 1,
                                submitting: false,
                                returnPhotoName: '',
                                zoomed: false,
                                open() {
                                    this.show = true;
                                    this.step = 1;
                                    this.submitting = false;
                                    this.returnPhotoName = '';
                                    this.zoomed = false;
                                    window.animateModalMorphOpen(this.$refs.trigger, this.$refs.panel);
                                },
                                cancel() {
                                    if (this.step === 2 && this.returnPhotoName) {
                                        if (!confirm('Eingaben verwerfen?')) return;
                                    }
                                    this.show = false;
                                    window.animateModalMorphClose(this.$refs.panel, this.$refs.trigger);
                                },
                            }"
                            class="animate-fade-slide-in"
                            style="--stagger-delay: {{ min($loop->index, 10) }}"
                        >
                            {{--
                                The visual card is a separate inner element from the x-data
                                wrapper above specifically so backdrop-blur-xl (a containing
                                block for position:fixed descendants, like transform/filter/
                                perspective/will-change) doesn't trap the Rückgabe-Modal/
                                photo-zoom overlays below inside this card's bounds instead of
                                covering the viewport (see docs/design-system.md).
                            --}}
                            <div class="bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-night-700 p-4 flex gap-4">
                                <img
                                    src="{{ route('book-loans.photo', ['bookLoan' => $loan->id, 'type' => 'loan']) }}"
                                    alt="Foto von {{ $loan->title }}"
                                    class="w-20 h-20 object-cover rounded-2xl flex-shrink-0"
                                >

                                <div class="flex-1">
                                    <p class="font-semibold text-stone-900 dark:text-white">{{ $loan->title }}</p>
                                    @if($loan->note)
                                        <p class="text-sm text-stone-600 dark:text-stone-400">{{ $loan->note }}</p>
                                    @endif
                                    <p class="text-xs text-stone-400 dark:text-stone-500 mt-1">
                                        Ausgeliehen am {{ $loan->loaned_at->format('d.m.Y H:i') }} Uhr
                                    </p>

                                    <button
                                        type="button"
                                        x-ref="trigger"
                                        data-transition-id="book-loan-return-panel-{{ $loan->id }}"
                                        data-transition-shape
                                        @click="open()"
                                        class="mt-3 px-3 py-1.5 text-sm bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 text-white font-semibold rounded-full transition duration-200"
                                    >
                                        Zurückgeben
                                    </button>
                                </div>
                            </div>

                            <!-- Rückgabe-Modal -->
                            <div
                                x-show="show"
                                x-on:keydown.escape.window="cancel()"
                                class="fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-50"
                                style="display: none;"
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
                                    data-transition-id/data-transition-shape hand this panel's
                                    entrance/exit entirely to the shared-element morph (see
                                    resources/js/profile-modal-morph.js), wired from open()/cancel()
                                    above - Alpine's usual translate/scale transition is deliberately
                                    skipped here to avoid animating the real panel at the same time
                                    as the clone.
                                --}}
                                <div
                                    x-show="show"
                                    x-ref="panel"
                                    data-transition-id="book-loan-return-panel-{{ $loan->id }}"
                                    data-transition-shape
                                    class="relative mb-6 bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-2xl overflow-hidden shadow-warm-lg sm:max-w-md sm:mx-auto text-left"
                                >
                                    <button
                                        type="button"
                                        x-on:click="cancel()"
                                        x-show="!submitting"
                                        aria-label="Abbrechen"
                                        class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-full bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 text-white z-10"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>

                                    <form action="{{ route('book-loans.return', $loan->id) }}" method="POST" enctype="multipart/form-data" x-on:submit="submitting = true">
                                        @csrf

                                        <div class="p-6 pb-4">
                                            <h3 class="text-lg font-extrabold text-stone-900 dark:text-white">Buch zurückgeben</h3>
                                            <p class="text-xs text-stone-500 dark:text-stone-400 mb-5">Schritt <span x-text="step"></span> von 2</p>

                                            <!-- Schritt 1: Übersicht -->
                                            <div x-show="step === 1">
                                                <p class="text-xs text-stone-400 dark:text-stone-500 mb-3">
                                                    Ausgeliehen am {{ $loan->loaned_at->format('d.m.Y H:i') }} Uhr
                                                </p>

                                                <button type="button" x-on:click="zoomed = true" class="block mb-4 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                                                    <img
                                                        src="{{ route('book-loans.photo', ['bookLoan' => $loan->id, 'type' => 'loan']) }}"
                                                        alt="Cover von {{ $loan->title }} - antippen zum Vergrößern"
                                                        class="w-24 h-24 object-cover rounded-2xl border border-stone-100 dark:border-night-700"
                                                    >
                                                </button>

                                                <p class="text-sm font-semibold text-stone-900 dark:text-white mb-1">{{ $loan->title }}</p>
                                                @if($loan->note)
                                                    <p class="text-sm text-stone-600 dark:text-stone-400">{{ $loan->note }}</p>
                                                @endif
                                            </div>

                                            <!-- Schritt 2: Foto -->
                                            <div x-show="step === 2">
                                                <div class="bg-brand-50 dark:bg-night-800 border border-brand-100 dark:border-night-600 rounded-2xl p-3 mb-4 flex gap-3 items-start">
                                                    <svg class="w-5 h-5 text-brand-700 dark:text-wine-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                                                    <p class="text-sm text-brand-800 dark:text-wine-200">
                                                        Bitte fotografiere das Buch <strong>zurück im Regal</strong>, um die Rückgabe zu bestätigen.
                                                    </p>
                                                </div>

                                                <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                                                    Rückgabefoto <span class="text-brand-600 dark:text-wine-400">*</span>
                                                </label>
                                                <p class="text-sm text-stone-500 dark:text-stone-400 mb-2" x-text="returnPhotoName || 'Keine Datei ausgewählt'"></p>
                                                <button
                                                    type="button"
                                                    x-on:click="$refs.returnPhotoInput.click()"
                                                    class="w-full px-4 py-2 bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 text-white font-semibold rounded-full transition duration-200"
                                                >
                                                    Datei auswählen
                                                </button>
                                                <input
                                                    type="file"
                                                    name="return_photo"
                                                    x-ref="returnPhotoInput"
                                                    x-on:change="returnPhotoName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                                    accept="image/jpeg,image/png,image/webp"
                                                    capture="environment"
                                                    class="sr-only"
                                                    required
                                                >
                                                <p class="mt-1 text-xs text-stone-400 dark:text-stone-500">Große Fotos werden automatisch komprimiert.</p>
                                            </div>

                                            <!-- Fortschritt -->
                                            <div class="flex items-start justify-center gap-2 mt-6">
                                                <div class="flex flex-col items-center">
                                                    <div
                                                        class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold"
                                                        :class="step >= 1 ? 'bg-brand-600 dark:bg-wine-600 text-white' : 'bg-stone-200 dark:bg-night-600 text-stone-500 dark:text-stone-300'"
                                                    >
                                                        <svg x-show="step > 1" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                                        <span x-show="step <= 1">1</span>
                                                    </div>
                                                    <span class="text-[11px] mt-1 font-medium" :class="step >= 1 ? 'text-brand-700 dark:text-wine-300' : 'text-stone-400'">Details</span>
                                                </div>
                                                <div class="h-0.5 w-10 rounded-full mt-[13px]" :class="step >= 2 ? 'bg-brand-600 dark:bg-wine-600' : 'bg-stone-200 dark:bg-night-600'"></div>
                                                <div class="flex flex-col items-center">
                                                    <div
                                                        class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold"
                                                        :class="step >= 2 ? 'bg-brand-600 dark:bg-wine-600 text-white' : 'bg-stone-200 dark:bg-night-600 text-stone-500 dark:text-stone-300'"
                                                    >2</div>
                                                    <span class="text-[11px] mt-1 font-medium" :class="step >= 2 ? 'text-brand-700 dark:text-wine-300' : 'text-stone-400'">Foto</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-end gap-2 px-6 py-4 bg-stone-50 dark:bg-night-800/50 border-t border-stone-100 dark:border-night-700">
                                            <button
                                                type="button"
                                                x-show="step === 2"
                                                x-on:click="step = 1"
                                                :disabled="submitting"
                                                class="mr-auto inline-flex items-center gap-1 px-4 py-2 text-sm font-semibold text-stone-700 dark:text-stone-200 bg-white dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-full hover:bg-stone-100 dark:hover:bg-night-600 whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                                Zurück
                                            </button>
                                            <button
                                                type="button"
                                                x-show="step === 1"
                                                x-on:click="step = 2"
                                                class="inline-flex items-center gap-1 px-4 py-2 text-sm font-semibold text-white bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 rounded-full transition whitespace-nowrap"
                                            >
                                                Weiter
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                                            </button>
                                            <button
                                                type="submit"
                                                x-show="step === 2"
                                                :disabled="submitting"
                                                :class="submitting ? 'bg-stone-400 dark:bg-night-600 cursor-not-allowed shadow-none' : 'bg-green-600 hover:bg-green-700 shadow-warm hover:shadow-warm-lg'"
                                                class="min-w-[11rem] inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white rounded-full transition whitespace-nowrap"
                                            >
                                                <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                                </svg>
                                                <span x-text="submitting ? 'Wird gespeichert…' : 'Rückgabe bestätigen'"></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Cover-Foto vergrößert -->
                            <div
                                x-show="zoomed"
                                x-on:click="zoomed = false"
                                style="display: none;"
                                class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4"
                                x-transition:enter="ease-out duration-300"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="ease-in duration-200"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                            >
                                <img
                                    src="{{ route('book-loans.photo', ['bookLoan' => $loan->id, 'type' => 'loan']) }}"
                                    alt="Cover von {{ $loan->title }} (groß)"
                                    class="max-w-full max-h-full rounded-xl"
                                >
                            </div>
                        </div>
                    @empty
                        <div class="bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-night-700 p-8 text-center text-stone-500 dark:text-stone-400">
                            Du hast aktuell keine Bücher ausgeliehen.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layout>
