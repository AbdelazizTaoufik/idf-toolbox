<section>
    <header>
        <h2 class="text-xl font-bold text-stone-900 dark:text-white">
            Profilinformationen
        </h2>

        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
            Aktualisieren Sie Ihren Namen und Ihr Profilbild.
        </p>
    </header>

    <form id="profile-information-form" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div x-data="{
                preview: null,
                selectedPreset: @js($user->avatar_preset),
                removeAvatar: false,
                zoomed: false,
                avatarUrl: @js($user->avatar_url),
                presetUrl(id) { return '{{ asset('images/avatars') }}/preset-' + id + '.svg'; },
                currentImage() {
                    if (this.preview) return this.preview;
                    if (this.selectedPreset) return this.presetUrl(this.selectedPreset);
                    return this.avatarUrl;
                },
                pickPreset(id) {
                    this.selectedPreset = id;
                    this.preview = null;
                    this.removeAvatar = false;
                    this.$refs.avatarFileInput.value = '';
                },
                pickFile(event) {
                    const file = event.target.files[0];
                    this.preview = file ? URL.createObjectURL(file) : null;
                    this.selectedPreset = null;
                    this.removeAvatar = false;
                },
            }" class="space-y-4">
            <input type="hidden" name="avatar_preset" :value="selectedPreset">
            <input type="hidden" name="remove_avatar" :value="removeAvatar ? 1 : 0">

            <div class="flex items-center gap-4">
                <button type="button"
                        data-transition-id="profile-avatar"
                        x-on:click="currentImage() && (zoomed = true)"
                        :class="currentImage() ? 'cursor-zoom-in' : 'cursor-default'"
                        :aria-label="currentImage() ? 'Profilbild vergrößern' : false"
                        class="h-28 w-28 shrink-0 rounded-full overflow-hidden block focus:outline-none">
                    <img x-show="preview" :src="preview" class="h-28 w-28 rounded-full object-cover">
                    <img x-show="!preview && selectedPreset" :src="presetUrl(selectedPreset)" class="h-28 w-28 rounded-full object-cover">
                    <div x-show="!preview && !selectedPreset">
                        <x-avatar :user="$user" size="xl" />
                    </div>
                </button>

                <!-- Profilbild vergrößert - nur für eigene Bilder/Standard-Profilbilder, nicht für "kein Profilbild" -->
                <div
                    x-show="zoomed"
                    x-on:click="zoomed = false"
                    style="display: none;"
                    class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                >
                    <img :src="currentImage()" alt="Profilbild (groß)" class="max-w-full max-h-full rounded-xl">
                </div>

                <div class="space-y-2">
                    <div class="flex flex-col items-stretch gap-2 sm:flex-row sm:items-center">
                        <label class="px-4 py-2 bg-stone-100 dark:bg-night-800 text-stone-700 dark:text-stone-200 rounded-full text-sm font-medium text-center cursor-pointer hover:bg-stone-200 dark:hover:bg-night-700 transition">
                            Bild auswählen
                            <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="hidden" x-ref="avatarFileInput" x-on:change="pickFile($event)">
                        </label>

                        @if ($user->avatar || $user->avatar_preset)
                            <button type="submit" x-on:click="removeAvatar = true; selectedPreset = null; preview = null"
                                    class="flex items-center justify-center gap-1.5 px-4 py-2 bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-full text-sm font-medium hover:bg-red-100 dark:hover:bg-red-900/50 transition">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                Bild entfernen
                            </button>
                        @endif
                    </div>

                    <x-input-error class="mt-2" :messages="$errors->profileUpdate->get('avatar')" />
                </div>
            </div>

            <div>
                <p class="text-sm font-medium text-stone-700 dark:text-stone-300 mb-2">Oder ein Standard-Profilbild wählen</p>
                <div class="grid grid-cols-4 gap-3 max-w-xs">
                    @foreach (\App\Models\User::AVATAR_PRESETS as $presetId => $label)
                        <button type="button" title="{{ $label }}" x-on:click="pickPreset({{ $presetId }})"
                                class="h-14 w-14 shrink-0 rounded-full overflow-hidden border-2 transition"
                                :class="selectedPreset === {{ $presetId }} ? 'border-brand-600 dark:border-wine-500 ring-2 ring-brand-300 dark:ring-wine-700' : 'border-transparent hover:border-stone-300 dark:hover:border-night-600'">
                            <img src="{{ asset("images/avatars/preset-{$presetId}.svg") }}" alt="{{ $label }}" class="h-full w-full object-cover">
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div>
            <x-input-label for="name" value="Name" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->profileUpdate->get('name')" />
        </div>

        <div class="flex items-center gap-4">
            @if ($closable ?? false)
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
                        Logout
                    </button>
                </form>
            @else
                <x-primary-button>Speichern</x-primary-button>
            @endif
        </div>
    </form>
</section>
