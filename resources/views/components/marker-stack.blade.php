@props(['marks'])

@if ($marks->isNotEmpty())
    @php
        $visible = $marks->take(3);
        $overflowCount = $marks->count() - 3;
        // x-avatar expects ->avatar_url / ->name; fall back to a stand-in for marks whose
        // user was deleted (user_id is nullable with nullOnDelete on submission_marks).
        $fallbackUser = (object) ['avatar_url' => null, 'name' => 'Ehemaliger Nutzer'];
    @endphp

    @if ($overflowCount > 0)
        <div x-data="{ expanded: false }" class="relative inline-block">
            <button
                type="button"
                x-on:click="expanded = !expanded"
                class="flex items-center -space-x-2"
                :aria-expanded="expanded"
            >
                @foreach ($visible as $mark)
                    <x-avatar :user="$mark->user ?? $fallbackUser" size="sm" class="ring-2 ring-white dark:ring-night-900" />
                @endforeach
                <span class="h-7 w-7 inline-flex items-center justify-center rounded-full bg-stone-300 dark:bg-night-600 text-stone-700 dark:text-stone-200 text-[11px] font-bold ring-2 ring-white dark:ring-night-900">
                    +{{ $overflowCount }}
                </span>
            </button>

            <div
                x-show="expanded"
                x-on:click.outside="expanded = false"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-1"
                style="display: none;"
                class="absolute z-10 mt-2 min-w-[12rem] bg-white/80 dark:bg-night-900/60 backdrop-blur-xl border border-stone-100 dark:border-night-700 rounded-xl shadow-warm-lg p-2 space-y-1"
            >
                @foreach ($marks as $mark)
                    <div class="flex items-center gap-2 px-1 py-1">
                        <x-avatar :user="$mark->user ?? $fallbackUser" size="sm" />
                        <div class="leading-tight">
                            <p class="text-sm font-semibold text-stone-900 dark:text-white">{{ $mark->user->name ?? 'Ehemaliger Nutzer' }}</p>
                            <p class="text-xs text-stone-500 dark:text-stone-400">seit {{ $mark->created_at->format('d.m.Y') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div x-data="{ expanded: false }" class="block max-w-full">
            <button
                type="button"
                x-on:click="expanded = !expanded"
                class="flex flex-wrap items-center gap-y-1.5 max-w-full rounded-2xl px-1.5 py-1 -mx-1.5 -my-1 transition-colors duration-150 hover:bg-stone-100 dark:hover:bg-night-800"
                :aria-expanded="expanded"
                aria-label="Markierungen anzeigen"
            >
                @foreach ($visible as $mark)
                    {{-- first:ml-0 must sit on this wrapper, not the avatar: each avatar is
                         the first (and only) child of its own inner markup, so putting the
                         overlap-cancelling class there would always match and never overlap.
                         These wrappers are true siblings, so first:ml-0 correctly targets
                         only the very first person. Wraps to its own line instead of
                         overflowing the card when 2-3 full names don't fit on one row. --}}
                    <div
                        class="flex items-center first:ml-0 max-w-full transition-[margin] duration-300 ease-out"
                        :class="expanded ? 'ml-2' : '-ml-2'"
                    >
                        <x-avatar :user="$mark->user ?? $fallbackUser" size="sm" class="ring-2 ring-white dark:ring-night-900 shrink-0" />
                        <span
                            class="overflow-hidden whitespace-nowrap transition-all duration-300 ease-out text-sm font-medium text-stone-700 dark:text-stone-200"
                            :class="expanded ? 'max-w-[8rem] opacity-100 ml-1.5' : 'max-w-0 opacity-0 ml-0'"
                        >{{ $mark->user->name ?? 'Ehemaliger Nutzer' }}</span>
                    </div>
                @endforeach
            </button>
        </div>
    @endif
@endif
