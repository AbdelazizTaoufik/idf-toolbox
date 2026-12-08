<section>
    <header>
        <h2 class="text-xl font-bold text-stone-900 dark:text-white">
            Profilinformationen
        </h2>

        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
            Aktualisieren Sie Ihre Profilinformationen, Ihr Profilbild und Ihre E-Mail-Adresse.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div class="flex items-center gap-4" x-data="{ preview: null }">
            <div class="h-28 w-28 shrink-0">
                <img x-show="preview" :src="preview" class="h-28 w-28 rounded-full object-cover">
                <div x-show="!preview">
                    <x-avatar :user="$user" size="xl" />
                </div>
            </div>

            <div class="space-y-2">
                <label class="inline-block px-4 py-2 bg-stone-100 dark:bg-night-800 text-stone-700 dark:text-stone-200 rounded-full text-sm font-medium cursor-pointer hover:bg-stone-200 dark:hover:bg-night-700 transition">
                    Bild auswählen
                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="hidden"
                           x-on:change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                </label>

                @if ($user->avatar)
                    <label class="flex items-center gap-2 text-sm text-stone-600 dark:text-stone-400">
                        <input type="checkbox" name="remove_avatar" value="1" class="rounded border-stone-300 dark:border-night-600 text-brand-600 focus:ring-brand-500">
                        Profilbild entfernen
                    </label>
                @endif

                <x-input-error class="mt-2" :messages="$errors->profileUpdate->get('avatar')" />
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <x-input-label for="first_name" value="Vorname" />
                <x-text-input id="first_name" name="first_name" type="text" class="mt-1 block w-full" :value="old('first_name', $user->first_name)" required autofocus autocomplete="given-name" />
                <x-input-error class="mt-2" :messages="$errors->profileUpdate->get('first_name')" />
            </div>

            <div class="flex-1">
                <x-input-label for="last_name" value="Nachname" />
                <x-text-input id="last_name" name="last_name" type="text" class="mt-1 block w-full" :value="old('last_name', $user->last_name)" autocomplete="family-name" />
                <x-input-error class="mt-2" :messages="$errors->profileUpdate->get('last_name')" />
            </div>
        </div>

        <div>
            <x-input-label for="email" value="E-Mail-Adresse" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->profileUpdate->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-stone-800 dark:text-stone-200">
                        Ihre E-Mail-Adresse ist nicht bestätigt.

                        <button form="send-verification" class="underline text-sm text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-stone-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 dark:focus:ring-offset-night-900">
                            Klicken Sie hier, um die Bestätigungs-E-Mail erneut zu senden.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600 dark:text-green-400">
                            Ein neuer Bestätigungslink wurde an Ihre E-Mail-Adresse gesendet.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Speichern</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-stone-600 dark:text-stone-400"
                >Gespeichert.</p>
            @endif
        </div>
    </form>
</section>
