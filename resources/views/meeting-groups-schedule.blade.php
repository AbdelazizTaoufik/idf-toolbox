<x-layout title="Wochenplan">
    <div class="max-w-screen-xl mx-auto px-4 py-8 sm:py-16">
        <div class="mb-6">
            <a href="{{ route('welcome') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Startseite
            </a>
        </div>

        <div class="text-center mb-6 sm:mb-10">
            <h1 class="text-2xl sm:text-5xl font-extrabold tracking-tight text-stone-900 dark:text-white">
                Wochenplan
            </h1>
            <p class="mt-2 sm:mt-4 text-base sm:text-lg text-stone-600 dark:text-stone-300 max-w-2xl mx-auto">
                Übersicht aller öffentlichen Sitzungsgruppen der Islamischen Denkfabrik e.V.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-4">
            @foreach($weekdays as $key => $label)
                <div class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-white/20 overflow-hidden flex flex-col">
                    <div class="bg-brand-500 dark:bg-wine-500 text-white text-center font-semibold py-2 sm:py-3">
                        {{ $label }}
                    </div>
                    <div class="p-2 sm:p-3 flex-1 flex flex-col gap-2 sm:gap-3">
                        @forelse($meetingGroups->get($key, collect()) as $group)
                            <div class="rounded-2xl bg-brand-50 dark:bg-wine-900/30 border border-brand-100 dark:border-wine-900 p-2.5 sm:p-3 animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
                                @if($group->time)
                                    <p class="text-sm font-bold text-brand-700 dark:text-wine-300">{{ $group->time->format('H:i') }} Uhr</p>
                                @endif
                                <p class="font-semibold text-stone-900 dark:text-white">{{ $group->name }}</p>
                                @if($group->description)
                                    <p class="text-xs text-stone-600 dark:text-stone-400 mt-1">{{ $group->description }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-stone-400 dark:text-stone-400 text-center italic my-auto">Keine Termine</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>

        @if($meetingGroups->get('', collect())->isNotEmpty())
            <div class="mt-10">
                <h2 class="text-xl font-bold text-stone-900 dark:text-white mb-4">Ohne festen Wochentag</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($meetingGroups->get('', collect()) as $group)
                        <div class="rounded-2xl bg-white/80 dark:bg-white/10 backdrop-blur-xl shadow-warm border border-stone-100 dark:border-white/20 p-4 animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
                            @if($group->time)
                                <p class="text-sm font-bold text-brand-700 dark:text-wine-300">{{ $group->time->format('H:i') }} Uhr</p>
                            @endif
                            <p class="font-semibold text-stone-900 dark:text-white">{{ $group->name }}</p>
                            @if($group->description)
                                <p class="text-xs text-stone-600 dark:text-stone-400 mt-1">{{ $group->description }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($meetingGroups->isEmpty())
            <p class="text-center text-stone-600 dark:text-stone-300 mt-10">
                Aktuell sind keine öffentlichen Sitzungsgruppen eingetragen.
            </p>
        @endif
    </div>
</x-layout>
