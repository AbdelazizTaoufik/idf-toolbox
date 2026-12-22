@props(['initial' => 'login'])

<div
    x-data="{
        flipped: {{ $initial === 'register' ? 'true' : 'false' }},
        height: {{ $initial === 'register' ? 550 : 400 }},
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
    class="relative flex-1 flex items-center justify-center py-8 sm:py-16 px-4 bg-stone-50 dark:bg-night-950 overflow-hidden isolate"
>
    {{-- Same "Hyper-Saturated Fluid" void/blob backdrop as the start page
         (resources/views/welcome.blade.php) - still respects the light/dark
         toggle. --}}
    <div class="pointer-events-none absolute inset-x-0 top-0 h-64 sm:h-72 bg-red-500 rounded-b-[72px] sm:rounded-br-[170px] sm:rounded-bl-[56px] -z-10"></div>
    <div class="pointer-events-none absolute -right-24 top-10 w-72 h-72 bg-white/20 dark:bg-white/10 rounded-full blur-3xl -z-10"></div>
    <div class="pointer-events-none absolute -left-16 bottom-0 w-64 h-64 bg-red-300/30 dark:bg-red-500/10 rounded-full blur-3xl -z-10"></div>
    {{-- Follows the card into the page's vertical center (viewport height
         varies with content) so its backdrop-blur has something to blur
         instead of sitting over a flat void. --}}
    <div class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-[32rem] h-[32rem] bg-red-200/40 dark:bg-red-500/20 rounded-full blur-3xl -z-10"></div>

    <div class="animate-liquid-in w-full max-w-md perspective-1000 relative z-10">
        <div
            class="relative preserve-3d"
            :class="flipped ? 'rotate-y-180' : ''"
            :style="'height: ' + height + 'px; transition: transform 500ms ease-in-out, height 500ms ease-in-out;'"
        >
            {{-- Vorderseite: Anmelden --}}
            <section x-ref="loginFace" class="absolute inset-x-0 top-0 backface-hidden bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 p-5 sm:p-8 space-y-4 sm:space-y-6">
                <div class="text-center">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white">
                        Anmelden
                    </h2>
                    <p class="mt-2 text-sm text-stone-500 dark:text-white/60">
                        Melden Sie sich in Ihrem Konto an
                    </p>
                </div>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-semibold text-stone-700 dark:text-white/80">
                            E-Mail-Adresse
                        </label>
                        <x-text-input x-ref="loginFirstInput" id="email" class="block mt-2 w-full bg-stone-50 dark:bg-night-700 text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 focus:ring-2 focus:ring-red-400" type="email" name="email" :value="old('email')" required autocomplete="username" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-stone-700 dark:text-white/80">
                            Passwort
                        </label>
                        <x-text-input id="password" class="block mt-2 w-full bg-stone-50 dark:bg-night-700 text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 focus:ring-2 focus:ring-red-400"
                                        type="password"
                                        name="password"
                                        required autocomplete="current-password" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <input id="remember_me" type="checkbox" class="h-4 w-4 rounded text-red-500 bg-stone-100 dark:bg-white/10 border-stone-300 dark:border-white/30 focus:ring-red-400 focus:ring-offset-0" name="remember">
                            <label for="remember_me" class="ml-2 block text-sm text-stone-600 dark:text-white/70">
                                Anmeldedaten merken
                            </label>
                        </div>

                        <a href="{{ route('password.request') }}" class="text-sm text-red-600 hover:text-red-700 dark:text-red-300 dark:hover:text-white font-medium transition duration-150">
                            Passwort vergessen?
                        </a>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full inline-flex items-center justify-center px-6 py-3 rounded-full bg-green-600 hover:bg-green-700 text-white font-semibold shadow-2xl transition duration-200 hover:scale-[1.02] active:scale-95">
                            Anmelden
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="text-sm text-stone-500 dark:text-white/60">
                            Noch kein Konto?
                            <a href="{{ route('register') }}" @click.prevent="toggle('register')" class="text-red-600 hover:text-red-700 dark:text-red-300 dark:hover:text-white font-medium transition duration-150">
                                Jetzt registrieren
                            </a>
                        </p>
                    </div>
                </form>
            </section>

            {{-- Rückseite: Registrieren --}}
            <section x-ref="registerFace" class="absolute inset-x-0 top-0 rotate-y-180 backface-hidden bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 p-5 sm:p-8 space-y-4 sm:space-y-6">
                <div class="text-center">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white">
                        Registrieren
                    </h2>
                    <p class="mt-2 text-sm text-stone-500 dark:text-white/60">
                        Erstellen Sie einen neuen Account
                    </p>
                </div>

                <form method="POST" action="{{ route('register') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="name" class="block text-sm font-semibold text-stone-700 dark:text-white/80">
                            Name
                        </label>
                        <x-text-input x-ref="registerFirstInput" id="name" class="block mt-2 w-full bg-stone-50 dark:bg-night-700 text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 focus:ring-2 focus:ring-red-400" type="text" name="name" :value="old('name')" required autocomplete="name" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <label for="register_email" class="block text-sm font-semibold text-stone-700 dark:text-white/80">
                            E-Mail-Adresse
                        </label>
                        <x-text-input id="register_email" class="block mt-2 w-full bg-stone-50 dark:bg-night-700 text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 focus:ring-2 focus:ring-red-400" type="email" name="email" :value="old('email')" required autocomplete="username" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <label for="register_password" class="block text-sm font-semibold text-stone-700 dark:text-white/80">
                            Passwort
                        </label>
                        <x-text-input id="register_password" class="block mt-2 w-full bg-stone-50 dark:bg-night-700 text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 focus:ring-2 focus:ring-red-400"
                                        type="password"
                                        name="password"
                                        required autocomplete="new-password" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        @unless($errors->has('password'))
                            <p class="mt-2 text-xs text-stone-400 dark:text-white/50">
                                Mindestens 8 Zeichen, ein Großbuchstabe und eine Zahl erforderlich
                            </p>
                        @endunless
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-stone-700 dark:text-white/80">
                            Passwort bestätigen
                        </label>
                        <x-text-input id="password_confirmation" class="block mt-2 w-full bg-stone-50 dark:bg-night-700 text-stone-900 dark:text-white placeholder:text-stone-400 dark:placeholder:text-stone-500 focus:ring-2 focus:ring-red-400"
                                        type="password"
                                        name="password_confirmation" required autocomplete="new-password" />
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full inline-flex items-center justify-center px-6 py-3 rounded-full bg-green-600 hover:bg-green-700 text-white font-semibold shadow-2xl transition duration-200 hover:scale-[1.02] active:scale-95">
                            Registrieren
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="text-sm text-stone-500 dark:text-white/60">
                            Bereits registriert?
                            <a href="{{ route('login') }}" @click.prevent="toggle('login')" class="text-red-600 hover:text-red-700 dark:text-red-300 dark:hover:text-white font-medium transition duration-150">
                                Hier anmelden
                            </a>
                        </p>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>
