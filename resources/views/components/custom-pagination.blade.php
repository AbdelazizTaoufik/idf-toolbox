@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-center mt-4 space-x-2">
        {{-- Vorherige Seite --}}
        @if ($paginator->onFirstPage())
            <span class="px-3 py-1 text-stone-400 bg-stone-100 dark:bg-night-900 dark:text-stone-600 rounded-2xl cursor-not-allowed">←</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}"
               class="px-3 py-1 text-white bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 rounded-2xl transition duration-300">
                ←
            </a>
        @endif

        {{-- Seitenzahlen --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-3 py-1 text-stone-400 bg-stone-100 dark:bg-night-900 dark:text-stone-600 rounded-2xl">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        {{-- The active page must be the most prominent element, not
                             the links away from it (issue #60) - full brand color
                             plus a ring, with an explicit dark: variant so it isn't
                             nearly invisible against the dark background. --}}
                        <span class="px-3 py-1 text-white font-bold bg-brand-500 dark:bg-wine-500 rounded-2xl ring-2 ring-brand-300 dark:ring-wine-300 ring-offset-2 dark:ring-offset-night-900" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}"
                           class="px-3 py-1 text-stone-700 dark:text-stone-300 bg-stone-100 dark:bg-night-800 hover:bg-stone-200 dark:hover:bg-night-700 rounded-2xl transition duration-300">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Nächste Seite --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}"
               class="px-3 py-1 text-white bg-brand-500 dark:bg-wine-500 hover:bg-brand-600 dark:hover:bg-wine-600 rounded-2xl transition duration-300">
                →
            </a>
        @else
            <span class="px-3 py-1 text-stone-400 bg-stone-100 dark:bg-night-900 dark:text-stone-600 rounded-2xl cursor-not-allowed">→</span>
        @endif
    </nav>
@endif
