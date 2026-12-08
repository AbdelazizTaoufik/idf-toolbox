<section>
    <header>
        <h2 class="text-xl font-bold text-stone-900 dark:text-white">
            Profilinformationen
        </h2>

        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
            Aktualisieren Sie Ihren Namen und Ihr Profilbild.
        </p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div x-data="{
                preview: null,
                selectedPreset: @js($user->avatar_preset),
                presetUrl(id) { return '{{ asset('images/avatars') }}/preset-' + id + '.svg'; },
                pickPreset(id) {
                    this.selectedPreset = id;
                    this.preview = null;
                    this.$refs.avatarFileInput.value = '';
                    if (this.$refs.removeAvatarCheckbox) this.$refs.removeAvatarCheckbox.checked = false;
                },
                pickFile(event) {
                    const file = event.target.files[0];
                    this.preview = file ? URL.createObjectURL(file) : null;
                    this.selectedPreset = null;
                    if (this.$refs.removeAvatarCheckbox) this.$refs.removeAvatarCheckbox.checked = false;
                },
            }" class="space-y-4">
            <input type="hidden" name="avatar_preset" :value="selectedPreset">

            <div class="flex items-center gap-4">
                <div class="h-28 w-28 shrink-0">
                    <img x-show="preview" :src="preview" class="h-28 w-28 rounded-full object-cover">
                    <img x-show="!preview && selectedPreset" :src="presetUrl(selectedPreset)" class="h-28 w-28 rounded-full object-cover">
                    <div x-show="!preview && !selectedPreset">
                        <x-avatar :user="$user" size="xl" />
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="inline-block px-4 py-2 bg-stone-100 dark:bg-night-800 text-stone-700 dark:text-stone-200 rounded-full text-sm font-medium cursor-pointer hover:bg-stone-200 dark:hover:bg-night-700 transition">
                        Bild auswählen
                        <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="hidden" x-ref="avatarFileInput" x-on:change="pickFile($event)">
                    </label>

                    @if ($user->avatar || $user->avatar_preset)
                        <label class="flex items-center gap-2 text-sm text-stone-600 dark:text-stone-400">
                            <input type="checkbox" name="remove_avatar" value="1" x-ref="removeAvatarCheckbox"
                                   x-on:change="if ($event.target.checked) { selectedPreset = null; preview = null; }"
                                   class="rounded border-stone-300 dark:border-night-600 text-brand-600 focus:ring-brand-500">
                            Profilbild entfernen
                        </label>
                    @endif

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
            <x-primary-button>Speichern</x-primary-button>

            @if ($closable ?? false)
                <x-secondary-button type="button" x-data="" x-on:click="$dispatch('close')">
                    Schließen
                </x-secondary-button>
            @endif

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
