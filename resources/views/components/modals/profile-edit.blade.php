@props(['user'])

<x-modal name="profile-edit" max-width="lg" transition-id="profile-card" :show="$errors->profileUpdate->isNotEmpty()" panel-class="bg-white dark:bg-night-900" focusable>
    <div class="p-5 sm:p-8">
        @include('profile.partials.update-profile-information-form', ['closable' => true])

        <div class="mt-6 flex items-center gap-4">
            <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-stone-600 dark:text-stone-300 bg-stone-100 dark:bg-night-800 rounded-full hover:bg-stone-200 dark:hover:bg-night-700 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Weitere Einstellungen
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-brand-700 dark:text-wine-300 bg-brand-50 dark:bg-wine-900/30 rounded-full hover:bg-brand-100 dark:hover:bg-wine-900/50 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Abmelden
                </button>
            </form>
        </div>

        <div class="mt-6 pt-6 border-t border-stone-200 dark:border-night-700 flex items-center justify-between gap-2">
            <x-primary-button form="profile-information-form">Speichern</x-primary-button>

            <x-secondary-button type="button" data-modal-close x-data="" x-on:click="$dispatch('close')">
                Schließen
            </x-secondary-button>
        </div>
    </div>
</x-modal>
