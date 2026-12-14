<x-layout title="Kummerkasteneinträge">
    <div class="max-w-screen-lg mx-auto mt-8 px-4">
        <div class="mb-6">
            <a href="{{ route('admin.view') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Admin-Seite
            </a>
        </div>

        <form method="GET" action="{{ route('admin.submission.view') }}" class="bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-night-700 p-6 mb-8">
            <input type="hidden" name="marked" value="{{ request('marked') }}">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <!-- Search -->
                <div class="flex items-center space-x-2 md:col-span-4">
                    <svg class="w-5 h-5 text-stone-400 dark:text-stone-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" name="search"
                           list="submission-search-suggestions"
                           placeholder="Suche nach Beitrag..."
                           value="{{ request('search') }}"
                           autocomplete="off"
                           class="px-4 py-2 w-full bg-stone-50 dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 dark:text-white">
                    <datalist id="submission-search-suggestions">
                        @foreach($searchSuggestions as $suggestion)
                            <option value="{{ $suggestion }}">
                        @endforeach
                    </datalist>
                </div>

                <!-- Filter by Meeting Group -->
                <div class="flex items-center space-x-2 md:col-span-4">
                    <svg class="w-5 h-5 text-stone-400 dark:text-stone-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                    <select name="meeting_group_id" class="px-4 py-2 w-full bg-stone-50 dark:bg-night-800 border border-stone-200 dark:border-night-600 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 dark:text-white">
                        <option value="">-- Alle Sitzungsgruppen --</option>
                        <option value="none" {{ request('meeting_group_id') === 'none' ? 'selected' : '' }}>Keine Gruppe</option>
                        @foreach($meetingGroups as $group)
                            <option value="{{ $group->id }}" {{ request('meeting_group_id') == $group->id ? 'selected' : '' }}>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Buttons -->
                <div class="flex gap-2 md:col-span-4">
                    <button type="submit" class="flex items-center justify-center gap-2 px-4 py-2 bg-brand-600 dark:bg-wine-600 text-white rounded-full hover:bg-brand-700 dark:hover:bg-wine-700 transition duration-300 font-medium flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                        </svg>
                        <span class="hidden sm:inline">Filtern</span>
                    </button>

                    @if(request('search') || request('meeting_group_id'))
                        <a href="{{ route('admin.submission.view') }}" class="flex items-center justify-center gap-2 px-4 py-2 bg-stone-200 dark:bg-night-600 text-stone-700 dark:text-white rounded-full hover:bg-stone-300 dark:hover:bg-stone-500 transition duration-300 font-medium flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                            <span class="hidden sm:inline">Zurücksetzen</span>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>


    <div class="max-w-screen-lg mx-auto px-4">
        @if(session('success'))
            <div class="mb-6 p-4 bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-100 rounded-2xl flex items-center gap-2">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                {{ session('success') }}
            </div>
        @endif

        <!-- Filter-Pillen -->
        <div class="flex flex-wrap gap-2 mb-6">
            @php
                $markedPill = request('marked');
            @endphp
            <a href="{{ request()->fullUrlWithQuery(['marked' => null, 'page' => null]) }}"
               class="px-4 py-2 rounded-full text-sm font-medium transition {{ $markedPill ? 'bg-white/80 dark:bg-night-900/60 backdrop-blur-xl text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-night-600 hover:bg-stone-100 dark:hover:bg-night-800' : 'bg-brand-600 dark:bg-wine-600 text-white shadow-warm' }}">
                Alle
            </a>
            <a href="{{ request()->fullUrlWithQuery(['marked' => 'any', 'page' => null]) }}"
               class="px-4 py-2 rounded-full text-sm font-medium transition {{ $markedPill === 'any' ? 'bg-brand-600 dark:bg-wine-600 text-white shadow-warm' : 'bg-white/80 dark:bg-night-900/60 backdrop-blur-xl text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-night-600 hover:bg-stone-100 dark:hover:bg-night-800' }}">
                Markiert
            </a>
            <a href="{{ request()->fullUrlWithQuery(['marked' => 'mine', 'page' => null]) }}"
               class="px-4 py-2 rounded-full text-sm font-medium transition {{ $markedPill === 'mine' ? 'bg-brand-600 dark:bg-wine-600 text-white shadow-warm' : 'bg-white/80 dark:bg-night-900/60 backdrop-blur-xl text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-night-600 hover:bg-stone-100 dark:hover:bg-night-800' }}">
                Meine Markierungen
            </a>
            <a href="{{ request()->fullUrlWithQuery(['marked' => 'none', 'page' => null]) }}"
               class="px-4 py-2 rounded-full text-sm font-medium transition {{ $markedPill === 'none' ? 'bg-brand-600 dark:bg-wine-600 text-white shadow-warm' : 'bg-white/80 dark:bg-night-900/60 backdrop-blur-xl text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-night-600 hover:bg-stone-100 dark:hover:bg-night-800' }}">
                Ohne Markierung
            </a>
        </div>

        <div class="space-y-4">
            @forelse($submissions as $submission)
                <div class="animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
                    <x-submission-card :submission="$submission" :last-viewed="$lastViewedMap[$submission->id] ?? null" />
                </div>
            @empty
                <div class="bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-night-700 p-8 text-center text-stone-500 dark:text-stone-400">
                    Keine Beiträge gefunden.
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="m-6 flex justify-center">
            {{ $submissions->links('components.custom-pagination')}}
        </div>
    </div>
</x-layout>
