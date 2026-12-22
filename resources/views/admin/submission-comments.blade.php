<x-layout title="Kommentare" hide-footer>
    <div class="max-w-screen-lg mx-auto mt-6 sm:mt-8 px-4">
        <div class="mb-4 sm:mb-6">
            <a href="{{ route('admin.submission.view') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-stone-700 bg-white rounded-full border border-stone-200 shadow-warm hover:bg-stone-100 hover:text-brand-700 transition dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:bg-night-800 dark:hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Zurück zur Übersicht
            </a>
        </div>

        @php
            // x-avatar expects ->avatar_url / ->name; fall back to a stand-in for comments whose
            // author was deleted (user_id is nullable with nullOnDelete on submission_comments).
            // Same pattern as resources/views/components/marker-stack.blade.php.
            $fallbackUser = (object) ['avatar_url' => null, 'name' => 'Ehemaliger Nutzer'];
        @endphp

        <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-stone-900 dark:text-white mb-1">{{ $submission->title }}</h1>
        <p class="text-stone-500 dark:text-stone-400 mb-4 sm:mb-6">Kommentare</p>

        {{-- mb-24 keeps the last comment clear of the sticky input bar underneath it. --}}
        <div class="bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl shadow-warm border border-stone-100 dark:border-white/20 divide-y divide-stone-100 dark:divide-night-700 mb-24">
            @forelse($comments as $comment)
                {{-- Uses >= (not strict >) because both created_at and viewed_at have second precision only: a comment created in the same second as a prior visit's viewed_at must be shown as new, since strict > would hide it. The alternative risk (old comment re-flagged as new due to second-precision collision) cannot occur because previousViewedAt is always from a prior visit. --}}
                @if($previousViewedAt !== null && !$comment->created_at->lessThan($previousViewedAt) && (!isset($dividerShown)))
                    @php($dividerShown = true)
                    <div class="px-6 py-2 text-center text-xs font-semibold uppercase tracking-wide text-brand-700 dark:text-wine-300 bg-brand-50 dark:bg-wine-900/30">
                        Neue Kommentare
                    </div>
                @endif
                <div class="px-4 sm:px-6 py-3 sm:py-4 flex items-start gap-3 sm:gap-4 animate-fade-slide-in" style="--stagger-delay: {{ min($loop->index, 10) }}">
                    <x-avatar :user="$comment->user ?? $fallbackUser" size="sm" />
                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span @class([
                                'font-medium' => true,
                                'text-stone-900 dark:text-white' => $comment->user !== null,
                                'italic text-stone-500 dark:text-stone-400' => $comment->user === null,
                            ])>
                                {{ $comment->user->name ?? 'Ehemaliger Nutzer' }}
                            </span>
                            <span class="text-xs text-stone-500 dark:text-stone-400">
                                {{ $comment->created_at->format('d.m.Y H:i') }} Uhr
                            </span>
                        </div>
                        <p class="text-stone-700 dark:text-stone-200 mt-1 whitespace-pre-line">{{ $comment->body }}</p>

                        {{-- Any admin with submissions module access may delete any
                             comment, not just their own (issue #54) - matching every
                             other admin area (Benutzerverwaltung, Sitzungsgruppen). --}}
                        <form method="POST" action="{{ route('admin.submission.comments.destroy', [$submission, $comment]) }}"
                              onsubmit="return window.confirmSubmit(event, 'Diesen Kommentar wirklich löschen?');" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-red-600 dark:text-red-400 hover:underline">
                                Löschen
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-stone-500 dark:text-stone-400 text-center py-8">Noch keine Kommentare vorhanden.</p>
            @endforelse
        </div>

        {{-- Spec: "Eingabefeld unten fixiert, direkt über der Tastatur". `fixed` (not
             `sticky`) because `sticky` only pins within its parent's own box - on a short
             comment thread that box ends well above the viewport bottom, leaving the input
             floating mid-page instead of pinned to the screen's bottom edge. The outer div
             is a plain full-width positioning anchor; the inner one re-establishes the
             page's max-w-screen-lg column and carries the page background (bg-stone-50 /
             dark:bg-night-950) so scrolled comments don't shine through. --}}
        <div class="fixed inset-x-0 bottom-0 z-30">
            <div
                x-data="{ body: @js(old('body', '')), sending: false }"
                class="max-w-screen-lg mx-auto px-4 pt-3 pb-4 bg-stone-50 dark:bg-night-950"
            >
                <form method="POST" action="{{ route('admin.submission.comments.store', $submission) }}"
                      x-ref="form" x-on:submit="sending = true" class="flex items-end gap-2">
                    @csrf
                    {{-- Messenger-style: Enter sends, Shift+Enter inserts a newline. The textarea
                         grows with its content (x-on:input) instead of offering fixed rows. --}}
                    <textarea
                        id="body" name="body" rows="1" maxlength="2000" required
                        x-model="body"
                        x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); if (body.trim() !== '') { $refs.form.requestSubmit(); } }"
                        x-on:input="
                            $el.style.height = 'auto';
                            const maxHeight = 160;
                            if ($el.scrollHeight > maxHeight) {
                                $el.style.height = maxHeight + 'px';
                                $el.style.overflowY = 'auto';
                            } else {
                                $el.style.height = $el.scrollHeight + 'px';
                                $el.style.overflowY = 'hidden';
                            }
                        "
                        placeholder="Nachricht schreiben…"
                        class="flex-1 resize-none overflow-y-hidden max-h-40 px-3 sm:px-4 py-2 sm:py-2.5 rounded-3xl border border-stone-200 dark:border-night-600 bg-white/80 dark:bg-white/10 backdrop-blur-xl text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500 leading-snug"
                    ></textarea>
                    <button
                        type="submit"
                        :disabled="body.trim() === '' || sending"
                        title="Senden"
                        class="shrink-0 inline-flex items-center justify-center w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 text-white transition disabled:opacity-40 disabled:cursor-not-allowed"
                    >
                        <svg x-show="!sending" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0121.485 12 59.768 59.768 0 013.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                        <svg x-show="sending" style="display: none;" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </button>
                </form>
                @error('body')
                    <p class="text-sm text-red-600 dark:text-red-400 mt-1 ml-1">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</x-layout>
