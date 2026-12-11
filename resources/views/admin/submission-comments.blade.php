<x-layout title="Kommentare">
    <div class="max-w-screen-lg mx-auto mt-8 px-4">
        <div class="mb-6">
            <a href="{{ route('admin.submission.view') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Übersicht
            </a>
        </div>

        <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 dark:text-white mb-1">{{ $submission->title }}</h1>
        <p class="text-stone-500 dark:text-stone-400 mb-6">Kommentare</p>

        {{-- mb-24 keeps the last comment clear of the sticky input bar underneath it. --}}
        <div class="bg-white dark:bg-night-900 rounded-2xl shadow-warm border border-stone-100 dark:border-night-700 divide-y divide-stone-100 dark:divide-night-700 mb-24">
            @forelse($comments as $comment)
                {{-- Uses >= (not strict >) because both created_at and viewed_at have second precision only: a comment created in the same second as a prior visit's viewed_at must be shown as new, since strict > would hide it. The alternative risk (old comment re-flagged as new due to second-precision collision) cannot occur because previousViewedAt is always from a prior visit. --}}
                @if($previousViewedAt !== null && !$comment->created_at->lessThan($previousViewedAt) && (!isset($dividerShown)))
                    @php($dividerShown = true)
                    <div class="px-6 py-2 text-center text-xs font-semibold uppercase tracking-wide text-brand-700 dark:text-wine-300 bg-brand-50 dark:bg-wine-900/30">
                        Neue Kommentare
                    </div>
                @endif
                <div class="px-6 py-4 flex items-start gap-4 animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
                    @if($comment->user)
                        <x-avatar :user="$comment->user" size="sm" />
                    @else
                        <span class="h-7 w-7 inline-flex items-center justify-center rounded-full bg-stone-200 dark:bg-night-700 overflow-hidden shrink-0">
                            <svg class="h-2/3 w-2/3 text-stone-400 dark:text-stone-500" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.866 0-11 1.944-11 5.8V22h22v-2.2c0-3.856-7.134-5.8-11-5.8z"/>
                            </svg>
                        </span>
                    @endif
                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="font-medium text-stone-900 dark:text-white">
                                {{ $comment->user->name ?? 'Ehemaliger Nutzer' }}
                            </span>
                            <span class="text-xs text-stone-500 dark:text-stone-400">
                                {{ $comment->created_at->format('d.m.Y H:i') }} Uhr
                            </span>
                        </div>
                        <p class="text-stone-700 dark:text-stone-200 mt-1 whitespace-pre-line">{{ $comment->body }}</p>

                        @if($comment->user_id !== null && (int) $comment->user_id === (int) auth()->id())
                            <form method="POST" action="{{ route('admin.submission.comments.destroy', [$submission, $comment]) }}"
                                  onsubmit="return confirm('Diesen Kommentar wirklich löschen?');" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-red-600 dark:text-red-400 hover:underline">
                                    Löschen
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-stone-500 dark:text-stone-400 text-center py-8">Noch keine Kommentare vorhanden.</p>
            @endforelse
        </div>

        {{-- Spec: "Eingabefeld unten fixiert, direkt über der Tastatur". The wrapper is sticky
             (not fixed) so it stays in the document flow — no content ends up permanently
             underneath it — and carries the page background (bg-stone-50 / dark:bg-night-950)
             so scrolled comments don't shine through. -mx-4 px-4 lets that background bleed
             to the container's padding edges. --}}
        <div class="sticky bottom-0 z-30 -mx-4 px-4 pt-4 pb-6 bg-stone-50 dark:bg-night-950">
        <form method="POST" action="{{ route('admin.submission.comments.store', $submission) }}"
              class="bg-white dark:bg-night-900 rounded-2xl shadow-warm border border-stone-100 dark:border-night-700 p-6">
            @csrf
            <label for="body" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-2">Neuer Kommentar</label>
            <textarea id="body" name="body" rows="3" maxlength="2000" required
                      class="w-full px-4 py-2 border border-stone-200 dark:border-night-600 rounded-xl bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500">{{ old('body') }}</textarea>
            @error('body')
                <p class="text-sm text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
            @enderror
            <div class="mt-4 flex justify-end">
                <button type="submit" class="px-6 py-2 bg-brand-600 dark:bg-wine-600 hover:bg-brand-700 dark:hover:bg-wine-700 text-white rounded-full transition duration-300 font-medium">
                    Senden
                </button>
            </div>
        </form>
        </div>
    </div>
</x-layout>
