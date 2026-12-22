@props(['loan', 'index' => 0])

<div
    data-book-loan-id="{{ $loan->id }}"
    x-data="{
        show: false,
        step: 1,
        submitting: false,
        returnPhotoName: '',
        zoomed: false,
        errors: { return_photo: null },
        open() {
            this.show = true;
            this.step = 1;
            this.submitting = false;
            this.returnPhotoName = '';
            this.zoomed = false;
            this.errors = { return_photo: null };
            window.animateModalMorphOpen(this.$refs.trigger, this.$refs.panel);
        },
        async cancel() {
            if (this.step === 2 && this.returnPhotoName) {
                if (!(await window.confirmDialog('Eingaben verwerfen?'))) return;
            }
            this.show = false;
            window.animateModalMorphClose(this.$refs.panel, this.$refs.trigger);
        },
        async submitReturn(event) {
            this.submitting = true;
            this.errors = { return_photo: null };
            try {
                const data = await window.submitAjaxForm(event.target);
                this.show = false;
                window.animateModalMorphClose(this.$refs.panel, this.$refs.trigger);
                window.showToast(data.message);
                window.removeBookLoanCard(this.$el);
            } catch (e) {
                this.submitting = false;
                if (e.errors) {
                    this.errors.return_photo = e.errors.return_photo ? e.errors.return_photo[0] : null;
                }
            }
        },
    }"
    class="animate-fade-slide-in"
    style="--stagger-delay: {{ min($index, 10) }}"
>
    {{--
        The visual card is a separate inner element from the x-data
        wrapper above specifically so backdrop-blur-xl (a containing
        block for position:fixed descendants, like transform/filter/
        perspective/will-change) doesn't trap the Rückgabe-Modal/
        photo-zoom overlays below inside this card's bounds instead of
        covering the viewport (see docs/design-system.md).
    --}}
    <div class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-white/20 p-4 flex gap-4">
        <button type="button" x-on:click="zoomed = true" class="flex-shrink-0 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500">
            <img
                src="{{ route('book-loans.photo', ['bookLoan' => $loan->id, 'type' => 'loan']) }}"
                alt="Foto von {{ $loan->title }} - antippen zum Vergrößern"
                class="w-20 h-20 object-cover rounded-2xl border border-stone-100 dark:border-white/20"
            >
        </button>

        <div class="flex-1">
            <p class="font-semibold text-stone-900 dark:text-white">{{ $loan->title }}</p>
            @if($loan->note)
                <p class="text-sm text-stone-600 dark:text-stone-400">{{ $loan->note }}</p>
            @endif
            <p class="text-xs text-stone-400 dark:text-stone-400 mt-1">
                Ausgeliehen am {{ $loan->loaned_at->format('d.m.Y H:i') }} Uhr
            </p>

            <button
                type="button"
                x-ref="trigger"
                data-transition-id="book-loan-return-panel-{{ $loan->id }}"
                data-transition-shape
                @click="open()"
                class="mt-3 px-3 py-1.5 text-sm bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 text-white font-semibold rounded-full transition duration-200"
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

            <form action="{{ route('book-loans.return', $loan->id) }}" method="POST" enctype="multipart/form-data" x-on:submit.prevent="submitReturn($event)">
                @csrf

                <div class="p-6 pb-6 text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-400 dark:text-stone-400 mb-5">Buch zurückgeben</p>

                    <!-- Fortschritt: 2 schlichte Punkte statt nummerierter Kreise - passt zum zurückhaltenden Konversations-Stil -->
                    <div class="flex items-center justify-center gap-2 mb-8">
                        <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 1 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                        <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 2 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                    </div>

                    <div class="grid">
                    <!-- Schritt 1: Übersicht -->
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
                        <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-6 leading-snug">Dieses Buch<br>zurückgeben?</p>

                        <button type="button" x-on:click="zoomed = true" class="block mx-auto mb-4 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <img
                                src="{{ route('book-loans.photo', ['bookLoan' => $loan->id, 'type' => 'loan']) }}"
                                alt="Cover von {{ $loan->title }} - antippen zum Vergrößern"
                                class="w-24 h-24 object-cover rounded-2xl border border-stone-100 dark:border-white/20 mx-auto"
                            >
                        </button>

                        <p class="text-sm font-semibold text-stone-900 dark:text-white mb-1">{{ $loan->title }}</p>
                        @if($loan->note)
                            <p class="text-sm text-stone-600 dark:text-stone-400">{{ $loan->note }}</p>
                        @endif
                        <p class="text-xs text-stone-400 dark:text-stone-400 mt-2">
                            Ausgeliehen am {{ $loan->loaned_at->format('d.m.Y H:i') }} Uhr
                        </p>

                        <button type="button" x-on:click="step = 2" class="mt-8 inline-flex items-center justify-center gap-2 text-white bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 font-semibold rounded-full text-sm px-6 py-2.5 transition shadow-warm hover:shadow-warm-lg">
                            Weiter
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </button>
                    </div>

                    <!-- Schritt 2: Foto -->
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
                        <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-1 leading-snug">Fotografiere es<br>zurück im Regal</p>
                        <p class="text-sm text-stone-400 dark:text-stone-400 mb-6">Zur Bestätigung der Rückgabe.</p>

                        <p class="text-sm text-stone-500 dark:text-stone-400 mb-3" x-text="returnPhotoName || 'Keine Datei ausgewählt'"></p>
                        <button
                            type="button"
                            x-on:click="$refs.returnPhotoInput.click()"
                            class="px-6 py-2.5 bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 text-white font-semibold rounded-full transition duration-200"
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
                        <p class="mt-3 text-xs text-stone-400 dark:text-stone-400">Große Fotos werden automatisch komprimiert.</p>
                        <p x-show="errors.return_photo" x-text="errors.return_photo" style="display: none;" class="mt-2 text-sm text-brand-600 dark:text-wine-400"></p>

                        <div class="flex items-center justify-center gap-2 mt-8">
                            <button
                                type="button"
                                x-on:click="step = 1"
                                :disabled="submitting"
                                class="inline-flex items-center gap-1 px-4 py-2.5 text-sm font-semibold text-stone-700 dark:text-stone-200 bg-white dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-full hover:bg-stone-100 dark:hover:bg-night-600 transition disabled:opacity-50 disabled:cursor-not-allowed"
                            >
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
                                <span x-text="submitting ? 'Wird gespeichert…' : 'Rückgabe bestätigen'"></span>
                            </button>
                        </div>
                    </div>
                    </div>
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
        {{--
            Fixed w-full max-w-lg aspect-square box regardless of the photo's own
            dimensions/aspect ratio - object-contain fits the image inside without
            cropping, so the modal's footprint never changes from one cover photo
            to the next (see resources/views/components/modals/photo.blade.php for
            the same border treatment used on profile pictures).
        --}}
        <div class="w-full max-w-lg aspect-square bg-white/10 rounded-2xl border border-stone-100 dark:border-white/20 overflow-hidden flex items-center justify-center">
            <img
                src="{{ route('book-loans.photo', ['bookLoan' => $loan->id, 'type' => 'loan']) }}"
                alt="Cover von {{ $loan->title }} (groß)"
                class="w-full h-full object-contain"
            >
        </div>
    </div>
</div>
