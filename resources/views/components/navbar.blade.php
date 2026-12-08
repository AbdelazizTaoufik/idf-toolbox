<nav x-data="{ mobileMenuOpen: false }" class="bg-gradient-to-r from-brand-900 via-brand-800 to-brand-900 shadow-warm sticky top-0 z-40 border-b border-brand-700/40">
    <div class="flex items-center justify-between mx-auto max-w-screen-xl px-4 md:px-6 py-3">
        {{-- Logo --}}
        <a href="/" class="flex items-center gap-3 rtl:space-x-reverse group">
            <img src="{{ asset('images/idf-logo.png') }}"
                 class="h-10 md:h-12 rounded-md transition duration-300 ease-in-out group-hover:scale-105"
                 alt="Islamische Denkfabrik Logo" />
            <span class="hidden sm:block text-white font-extrabold tracking-tight text-lg leading-tight">
                Islamische Denkfabrik Toolbox
            </span>
        </a>

        <div class="flex items-center space-x-4">
            {{-- Dark Mode Toggle --}}
            <button id="theme-toggle" type="button"
                    class="inline-flex items-center justify-center p-2 rounded-full text-white hover:bg-white/10 focus:outline-none transition"
                    aria-label="Dark Mode umschalten">
                <!-- Moon Icon (sichtbar im Light Mode) -->
                <svg id="theme-icon-moon" class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21.752 15.002A9.72 9.72 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z"/>
                </svg>
                <!-- Sun Icon (sichtbar im Dark Mode) -->
                <svg id="theme-icon-sun" class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/>
                </svg>
            </button>

            {{-- Desktop: Auth-Bereich (ab md sichtbar) --}}
            <div class="hidden md:flex items-center space-x-3 text-white">
                @guest
                    <a href="{{ route('login') }}"
                       class="px-4 py-2 bg-white/10 hover:bg-white/20 rounded-full transition font-semibold">
                        Login
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-4 py-2 bg-brand-500 hover:bg-brand-400 rounded-full transition font-semibold shadow-warm">
                        Registrieren
                    </a>
                @endguest

                @auth
                    <button type="button"
                            x-data="{ open: @js($errors->profileUpdate->isNotEmpty() || session('status') === 'profile-updated') }"
                            x-show="!open"
                            x-on:click="openProfileModalMorph($el, 'profile-edit')"
                            x-on:open-modal.window="if ($event.detail === 'profile-edit') open = true"
                            x-on:close.window="if ($event.detail === 'profile-edit') open = false"
                            title="Profil bearbeiten"
                            class="flex items-center gap-2 px-4 py-2 bg-stone-950/70 hover:bg-stone-950 text-brand-100/90 hover:text-white font-medium rounded-full transition focus:outline-none focus:ring-2 focus:ring-white/50">
                        <x-avatar :user="Auth::user()" size="sm" data-vt="profile-avatar" />
                        <span data-vt="profile-name">{{ Auth::user()->name }}</span>
                        <svg class="w-4 h-4 text-brand-200/70" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                    </button>
                @endauth
            </div>

            {{-- Mobile: Hamburger (nur auf kleinen Bildschirmen) --}}
            <button id="mobile-menu-button"
                    x-on:click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-expanded="false"
                    class="md:hidden inline-flex items-center justify-center p-2 rounded-full text-white hover:bg-white/10 focus:outline-none transition"
                    aria-controls="mobile-menu">
                <span class="sr-only">Open main menu</span>
                <!-- Hamburger/X icon: 3 bars that morph into an X -->
                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path class="icon-morph-line origin-center transition duration-200"
                          :class="mobileMenuOpen ? 'translate-y-[6px] rotate-45' : ''"
                          stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16"/>
                    <path class="icon-morph-line origin-center transition duration-200"
                          :class="mobileMenuOpen ? 'opacity-0' : 'opacity-100'"
                          stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 12h16"/>
                    <path class="icon-morph-line origin-center transition duration-200"
                          :class="mobileMenuOpen ? '-translate-y-[6px] -rotate-45' : ''"
                          stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 18h16"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Mobile menu (hidden by default, sichtbar nach Toggle) --}}
    <div id="mobile-menu"
         x-show="mobileMenuOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="menu-fade md:hidden px-4 pb-4"
         style="display: none;">
        <div class="flex flex-col space-y-3 bg-brand-950/50 rounded-2xl p-4 text-white">
            @guest
                <a href="{{ route('login') }}"
                   class="w-full text-center px-4 py-2 bg-white/10 hover:bg-white/20 rounded-full transition font-semibold">
                    Login
                </a>
                <a href="{{ route('register') }}"
                   class="w-full text-center px-4 py-2 bg-brand-500 hover:bg-brand-400 rounded-full transition font-semibold">
                    Registrieren
                </a>
            @endguest

            @auth
                <button type="button"
                        x-data="{ open: @js($errors->profileUpdate->isNotEmpty() || session('status') === 'profile-updated') }"
                        x-show="!open"
                        x-on:click="openProfileModalMorph($el, 'profile-edit')"
                        x-on:open-modal.window="if ($event.detail === 'profile-edit') { open = true; mobileMenuOpen = false }"
                        x-on:close.window="if ($event.detail === 'profile-edit') open = false"
                        class="flex items-center justify-center gap-2 px-4 py-2 bg-stone-950/70 hover:bg-stone-950 font-medium rounded-full transition w-full">
                    <x-avatar :user="Auth::user()" size="sm" data-vt="profile-avatar" />
                    <span data-vt="profile-name">{{ Auth::user()->name }}</span>
                    <svg class="w-4 h-4 text-white/70" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                    </svg>
                </button>
            @endauth
        </div>
    </div>

    @auth
        <x-modals.profile-edit :user="Auth::user()" />
    @endauth
</nav>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const themeToggle = document.getElementById('theme-toggle');
    const iconMoon = document.getElementById('theme-icon-moon');
    const iconSun = document.getElementById('theme-icon-sun');

    function updateThemeIcons() {
        const isDark = document.documentElement.classList.contains('dark');
        iconMoon.classList.toggle('hidden', isDark);
        iconSun.classList.toggle('hidden', !isDark);
    }
    updateThemeIcons();

    themeToggle && themeToggle.addEventListener('click', function () {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        updateThemeIcons();
    });
});
</script>
