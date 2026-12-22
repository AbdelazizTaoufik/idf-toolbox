<x-layout title="Passwort vergessen">
    <div class="relative flex-1 flex items-center justify-center py-8 sm:py-16 px-4 bg-stone-50 dark:bg-night-950 overflow-hidden isolate">
        {{-- Same hero band as login/register (components/auth-flip-card.blade.php)
             - part of the same auth page family, so it shouldn't look like a
             different development stage of the app. --}}
        <div class="pointer-events-none absolute inset-x-0 top-0 h-64 sm:h-72 bg-red-500 rounded-b-[72px] sm:rounded-br-[170px] sm:rounded-bl-[56px] -z-10"></div>
        <div class="pointer-events-none absolute -right-24 top-10 w-72 h-72 bg-white/20 dark:bg-white/10 rounded-full blur-3xl -z-10"></div>
        <div class="pointer-events-none absolute -left-16 bottom-0 w-64 h-64 bg-red-300/30 dark:bg-red-500/10 rounded-full blur-3xl -z-10"></div>
        <div class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-[32rem] h-[32rem] bg-red-200/40 dark:bg-red-500/20 rounded-full blur-3xl -z-10"></div>

        <div class="w-full max-w-md relative z-10">
            <section class="bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 p-5 sm:p-8 space-y-4 sm:space-y-6">
                <div class="text-center">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white">
                        Passwort vergessen
                    </h2>
                </div>

                <div class="text-sm text-stone-600 dark:text-stone-300">
                    Passwort vergessen? Kein Problem. Geben Sie Ihre E-Mail-Adresse an und wir senden Ihnen einen Link, mit dem Sie ein neues Passwort wählen können.
                </div>

                <!-- Session Status -->
                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                    @csrf

                    <!-- Email Address -->
                    <div>
                        <x-input-label for="email" value="E-Mail-Adresse" />
                        <x-text-input id="email" class="block mt-2 w-full" type="email" name="email" :value="old('email')" required autofocus />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full inline-flex items-center justify-center px-6 py-3 rounded-full bg-green-600 hover:bg-green-700 text-white font-semibold shadow-warm transition">
                            Link zum Zurücksetzen senden
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-layout>
