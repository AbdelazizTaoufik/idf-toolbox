<x-layout title="Sitzungsgruppen">
    <div class="max-w-screen-xl mx-auto mt-6 sm:mt-8 px-4 pb-8 sm:pb-12">
        <!-- Zurück zum Admin -->
        <div class="mb-4 sm:mb-6">
            <a href="{{ route('admin.view') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Admin-Seite
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-8">
            <!-- Neue Sitzungsgruppe: Einstieg + 2-Schritt-Modal -->
            <div class="lg:col-span-1"
                x-data="{
                    show: false,
                    step: 1,
                    name: '',
                    submitting: false,
                    errors: {},
                    open() {
                        this.show = true;
                        this.step = 1;
                        this.submitting = false;
                        this.errors = {};
                        this.$nextTick(() => this.$refs.nameInput.focus());
                        window.animateModalMorphOpen(this.$refs.trigger, this.$refs.panel);
                    },
                    cancel() {
                        this.show = false;
                        window.animateModalMorphClose(this.$refs.panel, this.$refs.trigger);
                    },
                    goToStep2() {
                        if (this.name.trim() === '') { this.$refs.nameInput.focus(); return; }
                        this.step = 2;
                    },
                    goToStep3() {
                        this.step = 3;
                    },
                    async submit() {
                        this.submitting = true;
                        this.errors = {};
                        const form = this.$refs.createForm;
                        let response, data;
                        try {
                            response = await fetch(form.action, {
                                method: 'POST',
                                body: new FormData(form),
                                headers: { Accept: 'application/json' },
                            });
                            data = await response.json().catch(() => ({}));
                        } catch (e) {
                            this.submitting = false;
                            showFlash('Verbindungsfehler. Bitte erneut versuchen.', true);
                            return;
                        }
                        if (response.ok) {
                            addGroupRow(data.meetingGroup);
                            showFlash(data.message);
                            form.reset();
                            this.name = '';
                            this.cancel();
                        } else if (response.status === 422) {
                            this.errors = data.errors || {};
                            if (this.errors.name) this.step = 1;
                            else if (this.errors.description) this.step = 2;
                            else if (this.errors.weekday || this.errors.time) this.step = 3;
                            else this.step = 1;
                        } else {
                            showFlash('Ein Fehler ist aufgetreten.', true);
                        }
                        this.submitting = false;
                    },
                }"
            >
                <div class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-white/20 p-5 sm:p-6 sticky top-8 text-center">
                    <h2 class="text-xl font-bold text-stone-900 dark:text-white mb-2">
                        Neue Sitzungsgruppe
                    </h2>
                    <p class="text-sm text-stone-500 dark:text-stone-400 mb-4">
                        Name &amp; Beschreibung eingeben, dann optional Termin und Sichtbarkeit festlegen.
                    </p>
                    <button
                        type="button"
                        x-ref="trigger"
                        data-transition-id="meeting-group-create-panel"
                        data-transition-shape
                        @click="open()"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 text-white font-semibold rounded-full transition duration-200 shadow-warm hover:shadow-warm-lg"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                        Neue Sitzungsgruppe
                    </button>
                </div>

                <!-- Modal -->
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
                        data-transition-id="meeting-group-create-panel"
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

                        <form action="{{ route('meeting-groups.store') }}" method="POST" x-ref="createForm" x-on:submit.prevent="submit()">
                            @csrf

                            <div class="p-5 sm:p-6 pb-5 sm:pb-6 text-center">
                                <p class="text-xs font-semibold uppercase tracking-wider text-stone-400 dark:text-stone-500 mb-5">Neue Sitzungsgruppe</p>

                                <!-- Fortschritt: 3 schlichte Punkte statt nummerierter Kreise - passt zum zurückhaltenden Konversations-Stil -->
                                <div class="flex items-center justify-center gap-2 mb-8">
                                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 1 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 2 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                                    <div class="h-1.5 rounded-full transition-all duration-300" :class="step === 3 ? 'w-6 bg-brand-500 dark:bg-wine-500' : 'w-1.5 bg-stone-200 dark:bg-night-600'"></div>
                                </div>

                                <div class="grid">
                                <!-- Schritt 1: Name -->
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
                                    <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-6 leading-snug">Wie soll die Gruppe<br>heißen?</p>
                                    <input
                                        type="text"
                                        name="name"
                                        id="meeting-group-name"
                                        x-ref="nameInput"
                                        x-model="name"
                                        x-on:keydown.enter.prevent="goToStep2()"
                                        placeholder="z.B. Vorstand"
                                        class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-lg font-medium text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 py-2 transition text-center"
                                    >
                                    <p x-show="errors.name" x-text="errors.name && errors.name[0]" class="mt-2 text-sm text-brand-600 dark:text-wine-400"></p>
                                    <button type="button" x-on:click="goToStep2()" class="mt-8 inline-flex items-center justify-center gap-2 text-white bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 font-semibold rounded-full text-sm px-6 py-2.5 transition shadow-warm hover:shadow-warm-lg">
                                        Weiter
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                                    </button>
                                </div>

                                <!-- Schritt 2: Beschreibung -->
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
                                    <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-1 leading-snug">Noch eine Beschreibung?</p>
                                    <p class="text-sm text-stone-400 dark:text-stone-500 mb-6">Optional.</p>
                                    <textarea
                                        name="description"
                                        id="description"
                                        rows="2"
                                        placeholder="Beschreibung der Gruppe…"
                                        class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-lg font-medium text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 py-2 transition resize-none text-center"
                                    ></textarea>
                                    <p x-show="errors.description" x-text="errors.description && errors.description[0]" class="mt-2 text-sm text-brand-600 dark:text-wine-400"></p>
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

                                <!-- Schritt 3: Termin & Sichtbarkeit -->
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
                                    <p class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-white mb-6 leading-snug">Wann trifft sich<br>die Gruppe?</p>

                                    <div class="grid grid-cols-2 gap-3 text-left">
                                        <div>
                                            <label for="weekday" class="block text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">
                                                Wochentag <span class="text-stone-400 dark:text-stone-500">(optional)</span>
                                            </label>
                                            <select
                                                name="weekday"
                                                id="weekday"
                                                class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-base font-medium text-stone-900 dark:text-white py-2 transition"
                                            >
                                                <option value="" class="bg-white dark:bg-night-800 text-stone-900 dark:text-white">-- Nicht festgelegt --</option>
                                                @foreach($weekdays as $key => $label)
                                                    <option value="{{ $key }}" class="bg-white dark:bg-night-800 text-stone-900 dark:text-white">{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <p x-show="errors.weekday" x-text="errors.weekday && errors.weekday[0]" class="mt-1 text-xs text-brand-600 dark:text-wine-400"></p>
                                        </div>

                                        <div>
                                            <label for="time" class="block text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">
                                                Uhrzeit <span class="text-stone-400 dark:text-stone-500">(optional)</span>
                                            </label>
                                            <input
                                                type="text"
                                                name="time"
                                                id="time"
                                                oninput="window.maskTimeInput(event)"
                                                inputmode="numeric"
                                                maxlength="5"
                                                placeholder="HH:MM"
                                                class="w-full bg-transparent border-0 border-b-2 border-stone-300 dark:border-night-600 focus:border-brand-500 dark:focus:border-wine-400 focus:ring-0 text-base font-medium text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 py-2 transition"
                                            >
                                            <p x-show="errors.time" x-text="errors.time && errors.time[0]" class="mt-1 text-xs text-brand-600 dark:text-wine-400"></p>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-center gap-2 mt-6">
                                        <input
                                            type="checkbox"
                                            name="is_public"
                                            id="is_public"
                                            value="1"
                                            checked
                                            class="w-4 h-4 text-brand-600 rounded focus:ring-2 focus:ring-brand-500"
                                        >
                                        <label for="is_public" class="text-sm font-medium text-stone-700 dark:text-stone-300">
                                            Öffentlich sichtbar
                                        </label>
                                    </div>

                                    <div class="flex items-center justify-center gap-2 mt-8">
                                        <button
                                            type="button"
                                            x-on:click="step = 2"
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
                                            <span x-text="submitting ? 'Wird gespeichert…' : 'Hinzufügen'"></span>
                                        </button>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabelle mit existierenden Gruppen -->
            <div class="lg:col-span-2">
                <div id="flashMessage" class="{{ session('success') ? '' : 'hidden' }} mb-6 p-4 bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-100 rounded-2xl flex items-center gap-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    <span id="flashMessageText">{{ session('success') }}</span>
                </div>

                {{--
                    Mobile: a tappable name/weekday list instead of the table -
                    there's no room for 4 columns + actions on a phone screen.
                    Tapping a row reuses the same openEditModal() path as the
                    desktop "Bearbeiten" button, so the edit modal (all fields,
                    including the delete action) doubles as the "alle Optionen"
                    view for mobile.
                --}}
                <div id="groupsMobileList" class="lg:hidden space-y-3">
                    @forelse($meetingGroups as $group)
                        <button
                            type="button"
                            class="js-edit-btn w-full flex items-center justify-between gap-3 text-left bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-white/20 px-4 py-3 hover:bg-stone-50 dark:hover:bg-night-800/50 transition animate-fade-slide-in"
                            style="--stagger-delay: {{ min($loop->index, 10) }}"
                            data-group-id="{{ $group->id }}"
                            data-name="{{ $group->name }}"
                            data-description="{{ $group->description }}"
                            data-weekday="{{ $group->weekday }}"
                            data-time="{{ $group->time?->format('H:i') }}"
                            data-public="{{ $group->is_public ? '1' : '0' }}"
                        >
                            <div class="min-w-0">
                                <p class="font-medium text-stone-900 dark:text-white truncate" data-field="mobile-name">{{ $group->name }}</p>
                                <p class="text-sm text-stone-500 dark:text-stone-400" data-field="mobile-schedule">
                                    {{ $group->weekday ? $weekdays[$group->weekday] . ($group->time ? ', ' . $group->time->format('H:i') . ' Uhr' : '') : 'Kein Wochentag festgelegt' }}
                                </p>
                            </div>
                            <svg class="w-5 h-5 text-stone-400 dark:text-stone-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                        </button>
                    @empty
                    @endforelse
                    <div id="mobileEmptyState" class="{{ $meetingGroups->isNotEmpty() ? 'hidden' : '' }} bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-white/20 px-4 py-8 text-center text-stone-500 dark:text-stone-400">
                        Noch keine Sitzungsgruppen vorhanden.
                    </div>
                </div>

                <template id="mobileItemTemplate">
                    <button
                        type="button"
                        class="js-edit-btn w-full flex items-center justify-between gap-3 text-left bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-white/20 px-4 py-3 hover:bg-stone-50 dark:hover:bg-night-800/50 transition animate-fade-slide-in"
                    >
                        <div class="min-w-0">
                            <p class="font-medium text-stone-900 dark:text-white truncate" data-field="mobile-name"></p>
                            <p class="text-sm text-stone-500 dark:text-stone-400" data-field="mobile-schedule"></p>
                        </div>
                        <svg class="w-5 h-5 text-stone-400 dark:text-stone-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </button>
                </template>

                <div class="hidden lg:block bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-white/20 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            @php
                                $sortLink = fn (string $column) => route('meeting-groups.index', array_merge(
                                    request()->query(),
                                    ['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc']
                                ));
                            @endphp
                            <thead class="bg-brand-50 dark:bg-wine-900/30 text-brand-800 dark:text-wine-200 border-b-2 border-brand-200 dark:border-wine-800">
                                <tr>
                                    @foreach(['name' => 'Name', 'weekday' => 'Wochentag', 'time' => 'Uhrzeit', 'is_public' => 'Öffentlichkeit'] as $column => $label)
                                        <th class="px-4 py-3 {{ $column === 'is_public' ? 'text-center' : 'text-left' }} font-semibold">
                                            <a href="{{ $sortLink($column) }}" class="inline-flex items-center gap-1 hover:underline transition duration-150">
                                                {{ $label }}
                                                @if($sort === $column)
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        @if($direction === 'asc')
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 15.75l7.5-7.5 7.5 7.5"/>
                                                        @else
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                                        @endif
                                                    </svg>
                                                @else
                                                    <svg class="w-3.5 h-3.5 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 15L12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9"/></svg>
                                                @endif
                                            </a>
                                        </th>
                                    @endforeach
                                    <th class="px-4 py-3 text-center font-semibold">Aktionen</th>
                                </tr>
                            </thead>
                            <tbody id="groupsTbody" class="divide-y divide-stone-100 dark:divide-night-700">
                                @forelse($meetingGroups as $group)
                                    <tr
                                        class="hover:bg-stone-50 dark:hover:bg-night-800/50 transition animate-fade-slide-in"
                                        style="--stagger-delay: {{ min($loop->index, 10) }}"
                                        data-group-id="{{ $group->id }}"
                                        data-name="{{ $group->name }}"
                                        data-description="{{ $group->description }}"
                                        data-weekday="{{ $group->weekday }}"
                                        data-time="{{ $group->time?->format('H:i') }}"
                                        data-public="{{ $group->is_public ? '1' : '0' }}"
                                    >
                                        <td class="px-4 py-4 font-medium text-stone-900 dark:text-white" data-field="name">
                                            {{ $group->name }}
                                        </td>
                                        <td class="px-4 py-4 text-stone-600 dark:text-stone-400 text-sm" data-field="weekday">
                                            @if($group->weekday)
                                                {{ $weekdays[$group->weekday] }}
                                            @else
                                                <span class="text-stone-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-stone-600 dark:text-stone-400 text-sm" data-field="time">
                                            @if($group->time)
                                                {{ $group->time->format('H:i') }} Uhr
                                            @else
                                                <span class="text-stone-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-center" data-field="is_public">
                                            @if($group->is_public)
                                                <span class="inline-block px-2 py-1 bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-100 text-xs font-semibold rounded-full">Ja</span>
                                            @else
                                                <span class="inline-block px-2 py-1 bg-stone-100 dark:bg-night-800 text-stone-700 dark:text-stone-300 text-xs font-semibold rounded-full">Nein</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <div class="flex items-center justify-center gap-2">
                                                <button
                                                    type="button"
                                                    class="js-edit-btn inline-flex items-center justify-center p-2 text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900 rounded-full transition duration-200"
                                                    title="Bearbeiten"
                                                >
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                    </svg>
                                                </button>

                                                <button
                                                    type="button"
                                                    class="js-delete-btn inline-flex items-center justify-center p-2 text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 hover:bg-red-50 dark:hover:bg-red-900 rounded-full transition duration-200"
                                                    title="Löschen"
                                                >
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                @endforelse
                                <tr id="desktopEmptyRow" class="{{ $meetingGroups->isNotEmpty() ? 'hidden' : '' }}">
                                    <td colspan="5" class="px-4 py-8 text-center text-stone-500 dark:text-stone-400">
                                        Noch keine Sitzungsgruppen vorhanden.
                                    </td>
                                </tr>
                            </tbody>

                            <template id="desktopRowTemplate">
                                <tr class="hover:bg-stone-50 dark:hover:bg-night-800/50 transition">
                                    <td class="px-4 py-4 font-medium text-stone-900 dark:text-white" data-field="name"></td>
                                    <td class="px-4 py-4 text-stone-600 dark:text-stone-400 text-sm" data-field="weekday"></td>
                                    <td class="px-4 py-4 text-stone-600 dark:text-stone-400 text-sm" data-field="time"></td>
                                    <td class="px-4 py-4 text-center" data-field="is_public"></td>
                                    <td class="px-4 py-4 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" class="js-edit-btn inline-flex items-center justify-center p-2 text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900 rounded-full transition duration-200" title="Bearbeiten">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            <button type="button" class="js-delete-btn inline-flex items-center justify-center p-2 text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 hover:bg-red-50 dark:hover:bg-red-900 rounded-full transition duration-200" title="Löschen">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </table>
                    </div>
                </div>

                @if($meetingGroups->hasPages())
                    <div class="mt-6 flex justify-center">
                        {{ $meetingGroups->links('components.custom-pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <x-modal name="meeting-group-edit" max-width="md">
        <div>
            <div class="flex items-center justify-between px-5 sm:px-6 py-3 sm:py-4 border-b border-stone-200 dark:border-night-700 sticky top-0 bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-t-2xl">
                <h3 class="text-lg font-bold text-stone-900 dark:text-white">
                    Sitzungsgruppe bearbeiten
                </h3>
                <button type="button" class="text-stone-400 bg-transparent hover:bg-stone-100 hover:text-stone-900 rounded-full text-sm w-8 h-8 inline-flex justify-center items-center dark:hover:bg-night-800 dark:hover:text-white transition duration-150" x-on:click="$dispatch('close')">
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                    </svg>
                    <span class="sr-only">Schließen</span>
                </button>
            </div>

            <form id="editForm" method="POST" class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="editName" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                        Name
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="editName"
                        class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                        required
                    >
                    <p id="editNameError" class="hidden mt-1 text-sm text-brand-600 dark:text-wine-400"></p>
                </div>

                <div>
                    <label for="editDescription" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                        Beschreibung
                    </label>
                    <textarea
                        name="description"
                        id="editDescription"
                        rows="2"
                        class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                    ></textarea>
                    <p id="editDescriptionError" class="hidden mt-1 text-sm text-brand-600 dark:text-wine-400"></p>
                </div>

                <div>
                    <label for="editWeekday" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                        Wochentag
                    </label>
                    <select
                        name="weekday"
                        id="editWeekday"
                        class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                    >
                        <option value="">-- Nicht festgelegt --</option>
                        @foreach($weekdays as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p id="editWeekdayError" class="hidden mt-1 text-sm text-brand-600 dark:text-wine-400"></p>
                </div>

                <div>
                    <label for="editTime" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                        Uhrzeit
                    </label>
                    <input
                        type="text"
                        name="time"
                        id="editTime"
                        oninput="window.maskTimeInput(event)"
                        inputmode="numeric"
                        maxlength="5"
                        placeholder="HH:MM"
                        class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                    >
                    <p id="editTimeError" class="hidden mt-1 text-sm text-brand-600 dark:text-wine-400"></p>
                </div>

                <div class="flex items-center gap-2">
                    <input
                        type="checkbox"
                        name="is_public"
                        id="editIsPublic"
                        value="1"
                        class="w-4 h-4 text-brand-600 rounded focus:ring-2 focus:ring-brand-500"
                    >
                    <label for="editIsPublic" class="text-sm font-medium text-stone-700 dark:text-stone-300">
                        Öffentlich
                    </label>
                </div>

            </form>

            <div class="flex items-center gap-2 px-6 pb-6">
                <button
                    type="button"
                    id="modalDeleteBtn"
                    title="Löschen"
                    aria-label="Löschen"
                    class="mr-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 hover:bg-red-100 dark:hover:bg-red-900/50 rounded-full transition duration-200"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    Löschen
                </button>
                <button
                    type="submit"
                    form="editForm"
                    class="px-6 py-2 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-full transition duration-200"
                >
                    Speichern
                </button>
            </div>
        </div>
    </x-modal>

    <script>
        const weekdaysMap = @json($weekdays);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let currentEditingId = null;
        let flashTimeout = null;

        function renderWeekdayCell(group) {
            return group.weekday ? weekdaysMap[group.weekday] : '<span class="text-stone-400">-</span>';
        }

        function renderTimeCell(group) {
            return group.time ? `${group.time} Uhr` : '<span class="text-stone-400">-</span>';
        }

        function renderPublicBadge(group) {
            return group.is_public
                ? '<span class="inline-block px-2 py-1 bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-100 text-xs font-semibold rounded-full">Ja</span>'
                : '<span class="inline-block px-2 py-1 bg-stone-100 dark:bg-night-800 text-stone-700 dark:text-stone-300 text-xs font-semibold rounded-full">Nein</span>';
        }

        function renderMobileSchedule(group) {
            return group.weekday
                ? weekdaysMap[group.weekday] + (group.time ? ', ' + group.time + ' Uhr' : '')
                : 'Kein Wochentag festgelegt';
        }

        function populateDesktopRow(tr, group) {
            tr.dataset.groupId = group.id;
            tr.dataset.name = group.name;
            tr.dataset.description = group.description || '';
            tr.dataset.weekday = group.weekday || '';
            tr.dataset.time = group.time || '';
            tr.dataset.public = group.is_public ? '1' : '0';
            tr.querySelector('[data-field="name"]').textContent = group.name;
            tr.querySelector('[data-field="weekday"]').innerHTML = renderWeekdayCell(group);
            tr.querySelector('[data-field="time"]').innerHTML = renderTimeCell(group);
            tr.querySelector('[data-field="is_public"]').innerHTML = renderPublicBadge(group);
        }

        function populateMobileItem(btn, group) {
            btn.dataset.groupId = group.id;
            btn.dataset.name = group.name;
            btn.dataset.description = group.description || '';
            btn.dataset.weekday = group.weekday || '';
            btn.dataset.time = group.time || '';
            btn.dataset.public = group.is_public ? '1' : '0';
            btn.querySelector('[data-field="mobile-name"]').textContent = group.name;
            btn.querySelector('[data-field="mobile-schedule"]').textContent = renderMobileSchedule(group);
        }

        function toggleEmptyStates() {
            const hasDesktopRows = document.querySelector('#groupsTbody tr[data-group-id]') !== null;
            document.getElementById('desktopEmptyRow').classList.toggle('hidden', hasDesktopRows);

            const hasMobileItems = document.querySelector('#groupsMobileList [data-group-id]') !== null;
            document.getElementById('mobileEmptyState').classList.toggle('hidden', hasMobileItems);
        }

        function addGroupRow(group) {
            const tr = document.getElementById('desktopRowTemplate').content.firstElementChild.cloneNode(true);
            populateDesktopRow(tr, group);
            document.getElementById('groupsTbody').appendChild(tr);

            const item = document.getElementById('mobileItemTemplate').content.firstElementChild.cloneNode(true);
            populateMobileItem(item, group);
            document.getElementById('groupsMobileList').appendChild(item);

            toggleEmptyStates();
        }

        function updateGroupRow(group) {
            const tr = document.querySelector(`#groupsTbody tr[data-group-id="${group.id}"]`);
            if (tr) populateDesktopRow(tr, group);

            const item = document.querySelector(`#groupsMobileList [data-group-id="${group.id}"]`);
            if (item) populateMobileItem(item, group);
        }

        function removeGroupRow(id) {
            document.querySelectorAll(`[data-group-id="${id}"]`).forEach((el) => el.remove());
            toggleEmptyStates();
        }

        function showFlash(message, isError = false) {
            const el = document.getElementById('flashMessage');
            document.getElementById('flashMessageText').textContent = message;
            el.classList.remove('hidden', 'bg-green-100', 'dark:bg-green-900', 'text-green-700', 'dark:text-green-100', 'bg-red-100', 'dark:bg-red-900', 'text-red-700', 'dark:text-red-100');
            el.classList.add(...(isError
                ? ['bg-red-100', 'dark:bg-red-900', 'text-red-700', 'dark:text-red-100']
                : ['bg-green-100', 'dark:bg-green-900', 'text-green-700', 'dark:text-green-100']));
            clearTimeout(flashTimeout);
            flashTimeout = setTimeout(() => el.classList.add('hidden'), 4000);
        }

        function setFieldError(errorId, messages) {
            const el = document.getElementById(errorId);
            if (messages && messages.length) {
                el.textContent = messages[0];
                el.classList.remove('hidden');
            } else {
                el.textContent = '';
                el.classList.add('hidden');
            }
        }

        function clearEditErrors() {
            ['editNameError', 'editDescriptionError', 'editWeekdayError', 'editTimeError'].forEach((id) => setFieldError(id, null));
        }

        function applyEditErrors(errors) {
            setFieldError('editNameError', errors.name);
            setFieldError('editDescriptionError', errors.description);
            setFieldError('editWeekdayError', errors.weekday);
            setFieldError('editTimeError', errors.time);
        }

        function openEditModal(data) {
            currentEditingId = data.id;
            document.getElementById('editForm').action = `/admin/meeting-groups/${data.id}`;
            document.getElementById('editName').value = data.name;
            document.getElementById('editDescription').value = data.description;
            document.getElementById('editWeekday').value = data.weekday;
            document.getElementById('editTime').value = data.time;
            document.getElementById('editIsPublic').checked = data.is_public;
            clearEditErrors();
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'meeting-group-edit' }));
        }

        function closeEditModal() {
            document.getElementById('editForm').dispatchEvent(new CustomEvent('close', { bubbles: true }));
        }

        async function deleteGroup(id, triggerEl, { closeModal = false } = {}) {
            if (!(await window.confirmDialog('Möchten Sie diese Sitzungsgruppe wirklich löschen?'))) return;
            if (triggerEl) triggerEl.disabled = true;
            try {
                const response = await fetch(`/admin/meeting-groups/${id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok) {
                    removeGroupRow(id);
                    showFlash(data.message);
                    if (closeModal) closeEditModal();
                } else {
                    showFlash('Löschen fehlgeschlagen.', true);
                }
            } catch (e) {
                showFlash('Verbindungsfehler. Bitte erneut versuchen.', true);
            } finally {
                if (triggerEl) triggerEl.disabled = false;
            }
        }

        document.getElementById('editForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.target;
            const saveBtn = document.querySelector('button[form="editForm"]');
            saveBtn.disabled = true;
            clearEditErrors();
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok) {
                    updateGroupRow(data.meetingGroup);
                    showFlash(data.message);
                    closeEditModal();
                } else if (response.status === 422) {
                    applyEditErrors(data.errors || {});
                } else {
                    showFlash('Speichern fehlgeschlagen.', true);
                }
            } catch (e) {
                showFlash('Verbindungsfehler. Bitte erneut versuchen.', true);
            } finally {
                saveBtn.disabled = false;
            }
        });

        document.getElementById('modalDeleteBtn').addEventListener('click', (event) => {
            if (currentEditingId) deleteGroup(currentEditingId, event.currentTarget, { closeModal: true });
        });

        document.addEventListener('click', (event) => {
            const editBtn = event.target.closest('.js-edit-btn');
            if (editBtn) {
                const source = editBtn.closest('[data-group-id]');
                openEditModal({
                    id: source.dataset.groupId,
                    name: source.dataset.name,
                    description: source.dataset.description,
                    weekday: source.dataset.weekday,
                    time: source.dataset.time,
                    is_public: source.dataset.public === '1',
                });
                return;
            }

            const deleteBtn = event.target.closest('.js-delete-btn');
            if (deleteBtn) {
                const source = deleteBtn.closest('[data-group-id]');
                deleteGroup(source.dataset.groupId, deleteBtn);
            }
        });
    </script>
</x-layout>
