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
                cropping: false,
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
                    if (!file) return;
                    // Every picked file is routed through the crop dialog first (see
                    // the x-teleport block below) - the preview/file input are only
                    // ever updated from confirmCrop(), never directly from here.
                    this.cropping = true;
                    this.$nextTick(() => window.AvatarCropper.open(this.$refs.cropperImage, file));
                },
                async confirmCrop() {
                    const blob = await window.AvatarCropper.getCroppedBlob();
                    window.AvatarCropper.close();
                    this.cropping = false;
                    if (!blob) return;

                    const file = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
                    const transfer = new DataTransfer();
                    transfer.items.add(file);
                    this.$refs.avatarFileInput.files = transfer.files;

                    this.preview = URL.createObjectURL(blob);
                    this.selectedPreset = null;
                    this.removeAvatar = false;
                },
                cancelCrop() {
                    window.AvatarCropper.close();
                    this.cropping = false;
                    this.$refs.avatarFileInput.value = '';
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

                <!--
                    Profilbild vergrößert - nur für eigene Bilder/Standard-Profilbilder, nicht für "kein Profilbild".
                    Teleported to the body element: this lives inside the shared modal component's panel (see
                    components/modal.blade.php), which carries Tailwind's `transform` utility for the shared-element
                    morph - even with no translate/scale/rotate actually applied, that alone makes the panel a
                    containing block for `position: fixed` descendants (same gotcha documented in
                    docs/design-system.md), so this overlay's `fixed inset-0` would only cover the modal panel's box
                    instead of the full viewport without x-teleport.
                -->
                <template x-teleport="body">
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
                        <button
                            type="button"
                            x-on:click.stop="zoomed = false"
                            aria-label="Schließen"
                            class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 text-white transition"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                        <img :src="currentImage()" alt="Profilbild (groß)" class="max-w-full max-h-full rounded-xl">
                    </div>
                </template>

                <!--
                    Mandatory crop dialog (issue #34) - gates every picked avatar
                    file before it reaches the preview/form input. Deliberately a
                    dedicated full-screen overlay rather than the shared modal
                    component (components/modal.blade.php): that component is
                    closable/dismissable by design, while this dialog always runs
                    to a Confirm/Cancel decision for whatever file was just picked.
                    Teleported to body for the same containing-block reason as the
                    zoom overlay above.
                -->
                <template x-teleport="body">
                    <div
                        x-show="cropping"
                        style="display: none;"
                        class="fixed inset-0 z-[70] bg-black/90 flex flex-col items-center justify-center p-4"
                        x-transition:enter="ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                    >
                        <div class="w-full max-w-md">
                            <p class="mb-3 text-center text-sm font-medium text-stone-200">Bildausschnitt wählen</p>
                            <div class="aspect-square w-full overflow-hidden rounded-xl bg-night-900">
                                <img x-ref="cropperImage" class="block max-w-full" alt="Bildausschnitt wählen">
                            </div>
                            <div class="mt-4 flex items-center justify-end gap-3">
                                <button type="button" x-on:click="cancelCrop()"
                                        class="px-4 py-2 rounded-full text-sm font-medium text-stone-200 hover:bg-white/10 transition">
                                    Abbrechen
                                </button>
                                <button type="button" x-on:click="confirmCrop()"
                                        class="px-4 py-2 rounded-full text-sm font-medium bg-brand-600 hover:bg-brand-500 text-white transition">
                                    Übernehmen
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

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

        @unless ($closable ?? false)
            <div class="flex items-center gap-4">
                <x-primary-button>Speichern</x-primary-button>
            </div>
        @endunless
    </form>
</section>
