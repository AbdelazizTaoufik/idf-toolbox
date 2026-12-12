@props(['id', 'title', 'src', 'label' => null])

<!-- Modal toggle -->
@if($slot->isEmpty())
    <button data-modal-target="{{ $id }}" data-modal-toggle="{{ $id }}" type="button"
            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-full bg-brand-100 dark:bg-wine-900/50 text-brand-800 dark:text-wine-200 hover:bg-brand-200 dark:hover:bg-wine-800 transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        {{ $label }}
    </button>
@else
    <button data-modal-target="{{ $id }}" data-modal-toggle="{{ $id }}" type="button"
            class="block rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
        {{ $slot }}
    </button>
@endif

<!-- Photo modal -->
<div id="{{ $id }}" tabindex="-1" aria-hidden="true" class="modal-fade hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative p-4 w-full max-w-2xl max-h-full">
        <div class="relative bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-2xl shadow-warm-lg border border-stone-100 dark:border-night-700">
            <div class="flex items-center justify-between p-4 md:p-5 border-b border-stone-200 dark:border-night-700 rounded-t">
                <h3 class="text-xl font-semibold text-stone-900 dark:text-white">
                    {{ $title }}
                </h3>
                <button type="button" class="text-stone-400 bg-transparent hover:bg-stone-100 hover:text-stone-900 rounded-full text-sm w-8 h-8 ms-auto inline-flex justify-center items-center dark:hover:bg-night-800 dark:hover:text-white transition duration-150" data-modal-hide="{{ $id }}">
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                    </svg>
                    <span class="sr-only">Close modal</span>
                </button>
            </div>
            <div class="p-4 md:p-5">
                <img src="{{ $src }}" alt="{{ $title }}" class="w-full h-auto rounded-xl border border-stone-100 dark:border-night-700">
            </div>
            <div class="flex items-center p-4 md:p-5 border-t border-stone-200 dark:border-night-700 rounded-b">
                <button data-modal-hide="{{ $id }}" type="button" class="py-2.5 px-5 ms-3 text-sm font-medium text-stone-900 focus:outline-none bg-white rounded-full border border-stone-200 hover:bg-stone-100 hover:text-brand-700 focus:z-10 focus:ring-4 focus:ring-stone-100 dark:focus:ring-night-700 dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:text-white dark:hover:bg-night-800 transition duration-150">Schließen</button>
            </div>
        </div>
    </div>
</div>
