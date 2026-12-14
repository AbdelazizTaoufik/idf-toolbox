@props(['user'])

<x-modal name="profile-edit" max-width="lg" transition-id="profile-card" :show="$errors->profileUpdate->isNotEmpty()" panel-class="bg-white dark:bg-night-900" focusable>
    <div class="p-6 sm:p-8">
        @include('profile.partials.update-profile-information-form', ['closable' => true])

        <div class="mt-6 pt-6 border-t border-stone-200 dark:border-night-700 flex items-center justify-between gap-2">
            <x-primary-button form="profile-information-form">Speichern</x-primary-button>

            <x-secondary-button type="button" data-modal-close x-data="" x-on:click="$dispatch('close')">
                Schließen
            </x-secondary-button>
        </div>
    </div>
</x-modal>
