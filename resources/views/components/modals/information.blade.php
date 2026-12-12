<!-- Modal toggle -->
<button data-modal-target="{{ $id }}" data-modal-toggle="{{ $id }}" title="Lesen" class="inline-flex items-center justify-center p-2.5 rounded-full text-stone-400 dark:text-stone-500 hover:text-brand-600 dark:hover:text-wine-400 hover:bg-stone-100 dark:hover:bg-night-800 transition duration-200 ease-in-out hover:scale-110 active:scale-90" type="button">
    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
    </svg>
</button>

<!-- Main modal -->
<div id="{{ $id }}" tabindex="-1" aria-hidden="true" class="modal-fade hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative p-4 w-full max-w-2xl max-h-full">
        <!-- Modal content -->
        <div class="relative bg-white/80 dark:bg-night-900/60 backdrop-blur-xl rounded-2xl shadow-warm-lg border border-stone-100 dark:border-night-700">
            <!-- Modal header -->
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
            <!-- Modal body -->
            <div class="p-4 md:p-5 space-y-4">
                <p class="text-base leading-relaxed text-stone-600 dark:text-stone-300">
                    {{ $text }}
                </p>
                @if(isset($slot) && trim((string) $slot) !== '')<div class="mt-4">{{ $slot }}</div>@endif
            </div>
            <!-- Modal footer -->
            <div class="flex items-center p-4 md:p-5 border-t border-stone-200 dark:border-night-700 rounded-b">
                <button data-modal-hide="{{ $id }}" type="button" class="py-2.5 px-5 ms-3 text-sm font-medium text-stone-900 focus:outline-none bg-white rounded-full border border-stone-200 hover:bg-stone-100 hover:text-brand-700 focus:z-10 focus:ring-4 focus:ring-stone-100 dark:focus:ring-night-700 dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:text-white dark:hover:bg-night-800 transition duration-150">Schließen</button>
            </div>
        </div>
    </div>
</div>
