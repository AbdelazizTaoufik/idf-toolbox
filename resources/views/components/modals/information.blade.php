<!-- Modal toggle -->
<button data-modal-target="{{ $id }}" data-modal-toggle="{{ $id }}" class="text-white inline-flex items-center dark:bg-green-800 bg-green-600 dark:hover:bg-green-700 hover:bg-green-500 focus:ring-4 focus:outline-none focus:ring-green-300 dark:focus:ring-green-700 font-medium rounded-full text-sm px-5 py-2.5 text-center transition duration-300 ease-in-out hover:scale-110 active:scale-90" type="button">
    <svg class="w-6 h-6 text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
        <path fill-rule="evenodd" d="M11 4.717c-2.286-.58-4.16-.756-7.045-.71A1.99 1.99 0 0 0 2 6v11c0 1.133.934 2.022 2.044 2.007 2.759-.038 4.5.16 6.956.791V4.717Zm2 15.081c2.456-.631 4.198-.829 6.956-.791A2.013 2.013 0 0 0 22 16.999V6a1.99 1.99 0 0 0-1.955-1.993c-2.885-.046-4.76.13-7.045.71v15.081Z" clip-rule="evenodd"/>
    </svg>
</button>

<!-- Main modal -->
<div id="{{ $id }}" tabindex="-1" aria-hidden="true" class="modal-fade hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative p-4 w-full max-w-2xl max-h-full">
        <!-- Modal content -->
        <div class="relative bg-white dark:bg-night-900 rounded-2xl shadow-warm-lg border border-stone-100 dark:border-night-700">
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
