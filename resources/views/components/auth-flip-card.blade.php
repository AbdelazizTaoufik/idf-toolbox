@props(['initial' => 'login'])

<div
    x-data="{
        flipped: {{ $initial === 'register' ? 'true' : 'false' }},
        height: {{ $initial === 'register' ? 600 : 440 }},
        updateHeight() {
            this.height = this.flipped ? this.$refs.registerFace.offsetHeight : this.$refs.loginFace.offsetHeight;
        },
        toggle(target) {
            const goingToRegister = target === 'register';
            if (this.flipped === goingToRegister) return;
            this.flipped = goingToRegister;
            this.$nextTick(() => {
                this.updateHeight();
                (goingToRegister ? this.$refs.registerFirstInput : this.$refs.loginFirstInput)?.focus();
            });
            window.history.pushState({}, '', goingToRegister ? @js(route('register', [], false)) : @js(route('login', [], false)));
        },
    }"
    x-init="
        $nextTick(() => updateHeight());
        window.addEventListener('popstate', () => {
            flipped = window.location.pathname === @js(route('register', [], false));
            $nextTick(() => updateHeight());
        });
    "
    data-initial-face="{{ $initial }}"
    class="flex-1 flex items-center justify-center py-16 px-4"
>
    <div class="w-full max-w-md perspective-1000">
        <div
            class="relative preserve-3d"
            :class="flipped ? 'rotate-y-180' : ''"
            :style="'height: ' + height + 'px; transition: transform 500ms ease-in-out, height 500ms ease-in-out;'"
        >
            {{-- Vorderseite: Anmelden --}}
            <section x-ref="loginFace" class="absolute inset-x-0 top-0 backface-hidden bg-white dark:bg-night-900 rounded-3xl shadow-warm border border-stone-100 dark:border-night-700 p-8 space-y-6">
                <div class="text-center">
                    <h2 class="text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white">
                        Anmelden
                    </h2>
                    <p class="mt-2 text-sm text-stone-600 dark:text-stone-300">
                        Melden Sie sich in Ihrem Konto an
                    </p>
                </div>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">
                            E-Mail-Adresse
                        </label>
                        <x-text-input x-ref="loginFirstInput" id="email" class="block mt-2 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">
                            Passwort
                        </label>
                        <x-text-input id="password" class="block mt-2 w-full"
                                        type="password"
                                        name="password"
                                        required autocomplete="current-password" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <div class="flex items-center">
                        <input id="remember_me" type="checkbox" class="h-4 w-4 rounded text-brand-600 dark:text-wine-500 dark:bg-night-900 border-stone-300 dark:border-night-600 focus:ring-brand-400 dark:focus:ring-wine-400 dark:focus:ring-wine-400 dark:focus:ring-offset-night-900" name="remember">
                        <label for="remember_me" class="ml-2 block text-sm text-stone-700 dark:text-stone-300">
                            Anmeldedaten merken
                        </label>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full inline-flex items-center justify-center px-6 py-3 rounded-full bg-brand-600 dark:bg-wine-600 hover:bg-brand-500 dark:hover:bg-wine-500 text-white font-semibold shadow-warm transition">
                            Anmelden
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="text-sm text-stone-600 dark:text-stone-300">
                            Noch kein Konto?
                            <a href="{{ route('register') }}" @click.prevent="toggle('register')" class="text-brand-600 dark:text-wine-300 hover:underline font-medium">
                                Jetzt registrieren
                            </a>
                        </p>
                    </div>
                </form>
            </section>

            {{-- Rückseite: Registrieren --}}
            <section x-ref="registerFace" class="absolute inset-x-0 top-0 rotate-y-180 backface-hidden bg-white dark:bg-night-900 rounded-3xl shadow-warm border border-stone-100 dark:border-night-700 p-8 space-y-6">
                <div class="text-center">
                    <h2 class="text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white">
                        Registrieren
                    </h2>
                    <p class="mt-2 text-sm text-stone-600 dark:text-stone-300">
                        Erstellen Sie einen neuen Account
                    </p>
                </div>

                <form method="POST" action="{{ route('register') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="name" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">
                            Name
                        </label>
                        <x-text-input x-ref="registerFirstInput" id="name" class="block mt-2 w-full" type="text" name="name" :value="old('name')" required autocomplete="name" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <label for="register_email" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">
                            E-Mail-Adresse
                        </label>
                        <x-text-input id="register_email" class="block mt-2 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <label for="register_password" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">
                            Passwort
                        </label>
                        <x-text-input id="register_password" class="block mt-2 w-full"
                                        type="password"
                                        name="password"
                                        required autocomplete="new-password" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        <p class="mt-2 text-xs text-stone-500 dark:text-stone-400">
                            Mindestens 8 Zeichen, ein Großbuchstabe und eine Zahl erforderlich
                        </p>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">
                            Passwort bestätigen
                        </label>
                        <x-text-input id="password_confirmation" class="block mt-2 w-full"
                                        type="password"
                                        name="password_confirmation" required autocomplete="new-password" />
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full inline-flex items-center justify-center px-6 py-3 rounded-full bg-brand-600 dark:bg-wine-600 hover:bg-brand-500 dark:hover:bg-wine-500 text-white font-semibold shadow-warm transition">
                            Registrieren
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="text-sm text-stone-600 dark:text-stone-300">
                            Bereits registriert?
                            <a href="{{ route('login') }}" @click.prevent="toggle('login')" class="text-brand-600 dark:text-wine-300 hover:underline font-medium">
                                Hier anmelden
                            </a>
                        </p>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>
