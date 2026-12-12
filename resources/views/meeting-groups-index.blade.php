<x-layout title="Sitzungsgruppen">
    <div class="max-w-screen-xl mx-auto mt-8 px-4 pb-12">
        <!-- Zurück zum Admin -->
        <div class="mb-6">
            <a href="{{ route('admin.view') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Admin-Seite
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Neue Sitzungsgruppe: Einstieg + 2-Schritt-Modal -->
            <div class="lg:col-span-1"
                x-data="{
                    show: {{ $errors->any() ? 'true' : 'false' }},
                    step: {{ ($errors->has('weekday') || $errors->has('time')) && !$errors->has('name') && !$errors->has('description') ? 2 : 1 }},
                    name: @js(old('name', '')),
                    submitting: false,
                    open() {
                        this.show = true;
                        this.step = 1;
                        this.submitting = false;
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
                }"
            >
                <div class="bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-night-700 p-6 sticky top-8 text-center">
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
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 text-white font-semibold rounded-full transition duration-200 shadow-warm hover:shadow-warm-lg"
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
                        data-transition-id="meeting-group-create-panel"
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

                        <form action="{{ route('meeting-groups.store') }}" method="POST" x-on:submit="submitting = true">
                            @csrf

                            <div class="p-6 pb-4">
                                <h3 class="text-lg font-extrabold text-stone-900 dark:text-white">Neue Sitzungsgruppe</h3>
                                <p class="text-xs text-stone-500 dark:text-stone-400 mb-5">Schritt <span x-text="step"></span> von 2</p>

                                <div class="grid">
                                <!-- Schritt 1: Name & Beschreibung -->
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
                                    <div class="mb-4">
                                        <label for="name" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                                            Name <span class="text-brand-600 dark:text-wine-400">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            name="name"
                                            id="name"
                                            x-ref="nameInput"
                                            x-model="name"
                                            class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                                            placeholder="z.B. Vorstand"
                                        >
                                        @error('name')
                                            <p class="mt-1 text-sm text-brand-600 dark:text-wine-400">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="mb-1">
                                        <label for="description" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                                            Beschreibung <span class="text-stone-400 dark:text-stone-500">(optional)</span>
                                        </label>
                                        <textarea
                                            name="description"
                                            id="description"
                                            rows="2"
                                            class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                                            placeholder="Beschreibung der Gruppe..."
                                        >{{ old('description') }}</textarea>
                                        @error('description')
                                            <p class="mt-1 text-sm text-brand-600 dark:text-wine-400">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Schritt 2: Termin & Sichtbarkeit -->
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
                                    <div class="mb-4">
                                        <label for="weekday" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                                            Wochentag <span class="text-stone-400 dark:text-stone-500">(optional)</span>
                                        </label>
                                        <select
                                            name="weekday"
                                            id="weekday"
                                            class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                                        >
                                            <option value="">-- Nicht festgelegt --</option>
                                            @foreach($weekdays as $key => $label)
                                                <option value="{{ $key }}" {{ old('weekday') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('weekday')
                                            <p class="mt-1 text-sm text-brand-600 dark:text-wine-400">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="mb-4">
                                        <label for="time" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                                            Uhrzeit <span class="text-stone-400 dark:text-stone-500">(optional)</span>
                                        </label>
                                        <input
                                            type="time"
                                            name="time"
                                            id="time"
                                            value="{{ old('time') }}"
                                            class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                                        >
                                        @error('time')
                                            <p class="mt-1 text-sm text-brand-600 dark:text-wine-400">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            name="is_public"
                                            id="is_public"
                                            value="1"
                                            {{ old('is_public', '1') ? 'checked' : '' }}
                                            class="w-4 h-4 text-brand-600 rounded focus:ring-2 focus:ring-brand-500"
                                        >
                                        <label for="is_public" class="text-sm font-medium text-stone-700 dark:text-stone-300">
                                            Öffentlich
                                        </label>
                                    </div>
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
                                        <span class="text-[11px] mt-1 font-medium" :class="step >= 2 ? 'text-brand-700 dark:text-wine-300' : 'text-stone-400'">Termin</span>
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
                                    <span x-text="submitting ? 'Wird gespeichert…' : 'Hinzufügen'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabelle mit existierenden Gruppen -->
            <div class="lg:col-span-2">
                @if(session('success'))
                    <div class="mb-6 p-4 bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-100 rounded-2xl flex items-center gap-2">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        {{ session('success') }}
                    </div>
                @endif

                {{--
                    Mobile: a tappable name/weekday list instead of the table -
                    there's no room for 4 columns + actions on a phone screen.
                    Tapping a row reuses the exact same editGroup()/open-modal
                    call as the desktop "Bearbeiten" button, so the edit modal
                    (all fields, including the delete action) doubles as the
                    "alle Optionen" view for mobile.
                --}}
                <div class="lg:hidden space-y-3">
                    @forelse($meetingGroups as $group)
                        <button
                            type="button"
                            onclick="editGroup('{{ $group->id }}', '{{ $group->name }}', '{{ addslashes($group->description) }}', '{{ $group->weekday }}', '{{ $group->time?->format('H:i') }}', {{ $group->is_public ? 'true' : 'false' }}); window.dispatchEvent(new CustomEvent('open-modal', { detail: 'meeting-group-edit' }))"
                            class="w-full flex items-center justify-between gap-3 text-left bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-night-700 px-4 py-3 hover:bg-stone-50 dark:hover:bg-night-800/50 transition animate-fade-slide-in"
                            style="--stagger-delay: {{ min($loop->index, 10) }}"
                        >
                            <div class="min-w-0">
                                <p class="font-medium text-stone-900 dark:text-white truncate">{{ $group->name }}</p>
                                <p class="text-sm text-stone-500 dark:text-stone-400">
                                    {{ $group->weekday ? $weekdays[$group->weekday] . ($group->time ? ', ' . $group->time->format('H:i') . ' Uhr' : '') : 'Kein Wochentag festgelegt' }}
                                </p>
                            </div>
                            <svg class="w-5 h-5 text-stone-400 dark:text-stone-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                        </button>
                    @empty
                        <div class="bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-night-700 px-4 py-8 text-center text-stone-500 dark:text-stone-400">
                            Noch keine Sitzungsgruppen vorhanden.
                        </div>
                    @endforelse
                </div>

                <div class="hidden lg:block bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-night-700 overflow-hidden">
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
                            <tbody class="divide-y divide-stone-100 dark:divide-night-700">
                                @forelse($meetingGroups as $group)
                                    <tr class="hover:bg-stone-50 dark:hover:bg-night-800/50 transition animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
                                        <td class="px-4 py-4 font-medium text-stone-900 dark:text-white">
                                            {{ $group->name }}
                                        </td>
                                        <td class="px-4 py-4 text-stone-600 dark:text-stone-400 text-sm">
                                            @if($group->weekday)
                                                {{ $weekdays[$group->weekday] }}
                                            @else
                                                <span class="text-stone-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-stone-600 dark:text-stone-400 text-sm">
                                            @if($group->time)
                                                {{ $group->time->format('H:i') }} Uhr
                                            @else
                                                <span class="text-stone-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            @if($group->is_public)
                                                <span class="inline-block px-2 py-1 bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-100 text-xs font-semibold rounded-full">Ja</span>
                                            @else
                                                <span class="inline-block px-2 py-1 bg-stone-100 dark:bg-night-800 text-stone-700 dark:text-stone-300 text-xs font-semibold rounded-full">Nein</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <div class="flex items-center justify-center gap-2">
                                                <button
                                                    onclick="editGroup('{{ $group->id }}', '{{ $group->name }}', '{{ addslashes($group->description) }}', '{{ $group->weekday }}', '{{ $group->time?->format('H:i') }}', {{ $group->is_public ? 'true' : 'false' }}); window.dispatchEvent(new CustomEvent('open-modal', { detail: 'meeting-group-edit' }))"
                                                    type="button"
                                                    class="inline-flex items-center justify-center p-2 text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900 rounded-full transition duration-200"
                                                    title="Bearbeiten"
                                                >
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                    </svg>
                                                </button>

                                                <form
                                                    action="{{ route('meeting-groups.destroy', $group->id) }}"
                                                    method="POST"
                                                    style="display: inline;"
                                                    onsubmit="return confirm('Möchten Sie diese Sitzungsgruppe wirklich löschen?');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center p-2 text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 hover:bg-red-50 dark:hover:bg-red-900 rounded-full transition duration-200"
                                                        title="Löschen"
                                                    >
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-stone-500 dark:text-stone-400">
                                            Noch keine Sitzungsgruppen vorhanden.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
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
            <div class="flex items-center justify-between px-6 py-4 border-b border-stone-200 dark:border-night-700 sticky top-0 bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-t-2xl">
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

            <form id="editForm" method="POST" class="p-6 space-y-4">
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
                </div>

                <div>
                    <label for="editTime" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">
                        Uhrzeit
                    </label>
                    <input
                        type="time"
                        name="time"
                        id="editTime"
                        class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                    >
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

            {{--
                A separate form rather than nested inside #editForm (forms can't
                nest) - its submit button below links back via the HTML5
                form="editDeleteForm" attribute. Exists mainly so the mobile
                list (no separate per-row delete button) still has a way to
                delete a group, via the same modal that already shows every
                other option.
            --}}
            <form id="editDeleteForm" method="POST" onsubmit="return confirm('Möchten Sie diese Sitzungsgruppe wirklich löschen?');">
                @csrf
                @method('DELETE')
            </form>

            <div class="flex items-center gap-2 px-6 pb-6">
                <button
                    type="submit"
                    form="editDeleteForm"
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
                    class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-full transition duration-200"
                >
                    Speichern
                </button>
                <button
                    type="button"
                    x-on:click="$dispatch('close')"
                    class="flex-1 px-4 py-2 bg-stone-200 dark:bg-night-600 hover:bg-stone-300 dark:hover:bg-stone-500 text-stone-900 dark:text-white font-semibold rounded-full transition duration-200"
                >
                    Abbrechen
                </button>
            </div>
        </div>
    </x-modal>

    <script>
        function editGroup(id, name, description, weekday, time, isPublic) {
            document.getElementById('editForm').action = `/admin/meeting-groups/${id}`;
            document.getElementById('editDeleteForm').action = `/admin/meeting-groups/${id}`;
            document.getElementById('editName').value = name;
            document.getElementById('editDescription').value = description;
            document.getElementById('editWeekday').value = weekday;
            document.getElementById('editTime').value = time || '';
            document.getElementById('editIsPublic').checked = isPublic;
        }
    </script>
</x-layout>
