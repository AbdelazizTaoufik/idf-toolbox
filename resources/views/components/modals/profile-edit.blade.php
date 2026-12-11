@props(['user'])

<x-modal name="profile-edit" max-width="lg" transition-id="profile-card" :show="$errors->profileUpdate->isNotEmpty() || session('status') === 'profile-updated'" focusable>
    <div class="p-6 sm:p-8">
        @include('profile.partials.update-profile-information-form', ['closable' => true])

        <div class="mt-6 pt-6 border-t border-stone-200 dark:border-night-700">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-stone-600 dark:text-stone-300 bg-stone-100 dark:bg-night-800 rounded-full hover:bg-stone-200 dark:hover:bg-night-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Logout
                </button>
            </form>
        </div>
    </div>
</x-modal>
