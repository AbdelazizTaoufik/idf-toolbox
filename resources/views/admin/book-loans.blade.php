<x-layout title="Bücherverleih">
    <div class="max-w-screen-lg mx-auto mt-8 px-4 pb-12">
        <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
            <a href="{{ route('admin.view') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Admin-Seite
            </a>

            <a href="{{ route('admin.book-loans.history') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-brand-500 dark:bg-wine-500 rounded-full hover:bg-brand-600 dark:hover:bg-wine-600 transition shadow-warm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Historie
            </a>
        </div>

        <x-admin-tabs />

        <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 dark:text-white mb-6">Bücherverleih</h1>

        <form method="GET" action="{{ route('admin.book-loans.index') }}" class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-white/20 p-4 sm:p-6 mb-4 sm:mb-6">
            <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
                <div class="flex-1">
                    <label for="search" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Nutzer suchen</label>
                    <input type="text" name="search" id="search" list="user-suggestions" value="{{ request('search') }}" placeholder="Name..." autocomplete="off" class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                    <datalist id="user-suggestions">
                        @foreach($users as $user)
                            <option value="{{ $user->name }}">
                        @endforeach
                    </datalist>
                </div>
                <div class="flex gap-2">
                    @if(request('search'))
                        <a href="{{ route('admin.book-loans.index') }}" class="px-4 py-2 bg-stone-200 dark:bg-night-600 text-stone-700 dark:text-white rounded-full hover:bg-stone-300 dark:hover:bg-stone-500 transition duration-300 font-medium">Zurücksetzen</a>
                    @endif
                    <button type="submit" class="px-6 py-2 bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 text-white rounded-full transition duration-300 font-medium">Filtern</button>
                </div>
            </div>
        </form>

        <div class="space-y-3">
            @forelse($userGroups as $group)
                {{-- No backdrop-blur-xl here: this row contains an <x-modals.photo>, whose
                     fixed inset-0 overlay would otherwise be trapped inside this <details>
                     element's bounds instead of covering the viewport (backdrop-filter is a
                     containing block for position:fixed descendants - see docs/design-system.md). --}}
                <details class="group bg-white/80 dark:bg-white/10 rounded-2xl shadow-warm border border-stone-100 dark:border-white/20 overflow-hidden animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
                    <summary class="cursor-pointer list-none px-6 py-4 flex items-center justify-between">
                        <span class="flex items-center gap-3 font-medium text-stone-900 dark:text-white">
                            <x-avatar :user="$group['user']" size="sm" />
                            {{ $group['user']->name }}
                        </span>
                        <span class="flex items-center gap-3">
                            <span class="px-3 py-1 bg-brand-100 dark:bg-wine-900/50 text-brand-800 dark:text-wine-200 rounded-full text-xs font-semibold">
                                {{ $group['loans']->count() }} {{ $group['loans']->count() === 1 ? 'Buch' : 'Bücher' }}
                            </span>
                            <svg class="w-5 h-5 text-stone-400 transition group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </span>
                    </summary>
                    <div class="border-t border-stone-100 dark:border-white/20 divide-y divide-stone-100 dark:divide-night-700">
                        @foreach($group['loans'] as $loan)
                            <div class="px-6 py-4 flex items-center gap-4 animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
                                <x-modals.photo
                                    :id="'loan-photo-'.$loan->id"
                                    title="Leihfoto – {{ $loan->title }}"
                                    :src="route('admin.book-loans.photo', [$loan, 'loan'])"
                                >
                                    <img src="{{ route('admin.book-loans.photo', [$loan, 'loan']) }}"
                                         alt="Leihfoto {{ $loan->title }}"
                                         class="w-16 h-16 object-cover rounded-xl border border-stone-100 dark:border-white/20 flex-shrink-0 hover:opacity-80 transition">
                                </x-modals.photo>
                                <div>
                                    <p class="font-medium text-stone-900 dark:text-white">{{ $loan->title }}</p>
                                    <p class="text-sm text-stone-500 dark:text-stone-400">
                                        Ausgeliehen am {{ $loan->loaned_at->format('d.m.Y H:i') }} Uhr
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>
            @empty
                <p class="text-stone-500 dark:text-stone-400 text-center py-8">
                    @if(request('search'))
                        Keine Nutzer mit offenen Ausleihen gefunden.
                    @else
                        Aktuell hat niemand ein Buch ausgeliehen.
                    @endif
                </p>
            @endforelse
        </div>
    </div>
</x-layout>
