
<button data-modal-target="delete-item-{{ $id }}" data-modal-toggle="delete-item-{{ $id }}" class="text-white inline-flex items-center bg-red-600 hover:bg-red-700 dark:hover:bg-red-500 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-full text-sm px-5 py-2.5 text-center transition duration-300 ease-in-out hover:scale-110 active:scale-90" type="button">
    <svg class="w-6 h-6 text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
        <path fill-rule="evenodd" d="M8.586 2.586A2 2 0 0 1 10 2h4a2 2 0 0 1 2 2v2h3a1 1 0 1 1 0 2v12a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V8a1 1 0 0 1 0-2h3V4a2 2 0 0 1 .586-1.414ZM10 6h4V4h-4v2Zm1 4a1 1 0 1 0-2 0v8a1 1 0 1 0 2 0v-8Zm4 0a1 1 0 1 0-2 0v8a1 1 0 1 0 2 0v-8Z" clip-rule="evenodd"/>
    </svg>
</button>

<div id="delete-item-{{ $id }}" tabindex="-1" class="modal-fade hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative p-4 w-full max-w-md max-h-full">
        <div class="relative bg-white dark:bg-night-900 rounded-2xl shadow-warm-lg border border-stone-100 dark:border-night-700">
            <button type="button" class="absolute top-3 end-2.5 text-stone-400 bg-transparent hover:bg-stone-100 hover:text-stone-900 rounded-full text-sm w-8 h-8 ms-auto inline-flex justify-center items-center dark:hover:bg-night-800 dark:hover:text-white transition duration-150" data-modal-hide="delete-item-{{ $id }}">
                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                </svg>
                <span class="sr-only">Close modal</span>
            </button>
            <div class="p-4 md:p-5 text-center">
                <svg class="mx-auto mb-4 text-stone-400 w-12 h-12 dark:text-stone-500" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 11V6m0 8h.01M19 10a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
                <h3 class="mb-5 text-lg font-normal text-stone-600 dark:text-stone-300">Sind Sie sicher, dass Sie diesen Beitrag löschen möchten?</h3>
                <form id="delete-form-{{ $id }}" action="{{ route('destroy.submission', ['submission' => $id]) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button id="delete-submit-{{ $id }}" data-modal-hide="delete-item-{{ $id }}" type="submit" class="text-white bg-red-600 hover:bg-red-700 focus:ring-4 focus:outline-none focus:ring-red-300 dark:focus:ring-red-800 font-medium rounded-full text-sm inline-flex items-center px-5 py-2.5 text-center transition duration-150 disabled:opacity-60 disabled:cursor-not-allowed">
                        <svg class="delete-submit-spinner hidden w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Ja, ich bin sicher
                    </button>
                    <button data-modal-hide="delete-item-{{ $id }}" type="button" class="py-2.5 px-5 ms-3 text-sm font-medium text-stone-900 focus:outline-none bg-white rounded-full border border-stone-200 hover:bg-stone-100 hover:text-red-700 focus:z-10 focus:ring-4 focus:ring-stone-100 dark:focus:ring-night-700 dark:bg-night-900 dark:text-stone-300 dark:border-night-600 dark:hover:text-white dark:hover:bg-night-800 transition duration-150">
                        Nein, Abbruch
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById("delete-form-{{ $id }}").addEventListener("submit", function(event) {
        event.preventDefault(); // Verhindert das Standard-Formularverhalten

        const submitButton = document.getElementById("delete-submit-{{ $id }}");
        if (submitButton.disabled) return;
        submitButton.disabled = true;
        submitButton.querySelector('.delete-submit-spinner')?.classList.remove('hidden');

        fetch(this.action, {
            method: "POST",
            body: new FormData(this),
            headers: {
                "X-CSRF-TOKEN": document.querySelector('input[name="_token"]').value
            }
        }).then(response => {
            if (response.ok) {
            	location.reload();
        } else if (response.status === 404) {
            alert("Dieser Beitrag wurde bereits entfernt.");
            location.reload();
        } else {
            alert("Fehler beim Löschen!");
            location.reload();
        }
        }).catch(error => console.error("Error:", error));
    });
</script>
