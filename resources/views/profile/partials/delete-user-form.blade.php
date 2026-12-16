<section class="space-y-6">
    <header>
        <h2 class="text-xl font-bold text-stone-900 dark:text-white">
            Konto löschen
        </h2>

        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
            Sobald Ihr Konto gelöscht ist, werden alle zugehörigen Daten unwiderruflich entfernt. Laden Sie vor der Löschung alle Daten herunter, die Sie behalten möchten.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Konto löschen</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-5 sm:p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-stone-900 dark:text-white">
                Möchten Sie Ihr Konto wirklich löschen?
            </h2>

            <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                Sobald Ihr Konto gelöscht ist, werden alle zugehörigen Daten unwiderruflich entfernt. Bitte geben Sie Ihr Passwort ein, um die Löschung zu bestätigen.
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="Passwort" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="Passwort"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Abbrechen
                </x-secondary-button>

                <p id="hold-to-delete-hint" class="sr-only">
                    5 Sekunden gedrückt halten, um die Löschung zu bestätigen.
                </p>

                <div
                    x-data="{
                        holding: false,
                        completed: false,
                        showHint: false,
                        timeoutId: null,
                        hintTimeoutId: null,
                        start() {
                            if (this.completed) return;
                            this.showHint = false;
                            clearTimeout(this.hintTimeoutId);
                            this.holding = true;
                            this.timeoutId = setTimeout(() => {
                                this.completed = true;
                                this.$el.closest('form').requestSubmit();
                            }, 5000);
                        },
                        cancel() {
                            if (this.completed) return;
                            if (this.holding) {
                                this.showHint = true;
                                clearTimeout(this.hintTimeoutId);
                                this.hintTimeoutId = setTimeout(() => this.showHint = false, 4000);
                            }
                            clearTimeout(this.timeoutId);
                            this.holding = false;
                        },
                    }"
                    x-init="$watch('show', value => { if (! value) cancel() })"
                    class="ml-3 flex flex-col items-end"
                >
                    <button
                        type="button"
                        aria-describedby="hold-to-delete-hint"
                        x-on:pointerdown.prevent="start()"
                        x-on:pointerup="cancel()"
                        x-on:pointerleave="cancel()"
                        x-on:pointercancel="cancel()"
                        x-on:contextmenu.prevent=""
                        x-on:keydown.enter.prevent="start()"
                        x-on:keydown.space.prevent="start()"
                        x-on:keyup.enter="cancel()"
                        x-on:keyup.space="cancel()"
                        class="relative inline-flex select-none items-center justify-center overflow-hidden rounded-full bg-red-600 px-5 py-2.5 text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2 dark:focus:ring-offset-night-900"
                    >
                        <span
                            class="absolute inset-0 origin-left"
                            x-bind:style="`transform: scaleX(${holding ? 1 : 0}); transition: transform ${holding ? '5000ms' : '0ms'} linear, background-color ${holding ? '5000ms' : '0ms'} linear; background-color: ${holding ? '#7f1d1d' : '#f87171'};`"
                        ></span>
                        <span class="relative">Konto löschen</span>
                    </button>

                    <p
                        x-show="showHint"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        aria-hidden="true"
                        class="mt-2 max-w-xs text-right text-sm text-red-600 dark:text-red-400"
                        style="display: none;"
                    >
                        Bitte halte den Button 5 Sekunden lang gedrückt, um dein Konto zu löschen.
                    </p>
                </div>
            </div>
        </form>
    </x-modal>
</section>
