
<button data-modal-target="delete-item-{{ $id }}" data-modal-toggle="delete-item-{{ $id }}" title="Löschen" class="inline-flex items-center justify-center p-2.5 rounded-full text-stone-400 dark:text-stone-500 hover:text-red-600 dark:hover:text-red-400 hover:bg-stone-100 dark:hover:bg-night-800 transition duration-200 ease-in-out hover:scale-110 active:scale-90" type="button">
    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
    </svg>
</button>

<div id="delete-item-{{ $id }}" tabindex="-1" class="modal-fade hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative p-4 w-full max-w-md max-h-full">
        <div class="relative bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-2xl shadow-warm-lg border border-stone-100 dark:border-white/20">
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
                window.removeSubmissionCard(submitButton);
                window.showToast("Der Beitrag wurde erfolgreich gelöscht.");
            } else if (response.status === 404) {
                alert("Dieser Beitrag wurde bereits entfernt.");
                submitButton.disabled = false;
                submitButton.querySelector('.delete-submit-spinner')?.classList.add('hidden');
            } else {
                alert("Fehler beim Löschen!");
                submitButton.disabled = false;
                submitButton.querySelector('.delete-submit-spinner')?.classList.add('hidden');
            }
        }).catch(error => console.error("Error:", error));
    });
</script>
