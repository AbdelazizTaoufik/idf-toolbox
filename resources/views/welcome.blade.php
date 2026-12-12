<x-layout title="Startseite">
    {{-- "Hyper-Saturated Fluid" showcase: a vivid red liquid hero bleeding
         into a void section with glassmorphic cards. Deliberately fixed to
         red (ignores the per-user brand theme) but still respects the
         light/dark toggle like the rest of the app - the void turns from a
         bright page-background in light mode into a near-black night-950
         in dark mode, same as every other card/surface in the app. --}}
    <section class="relative overflow-hidden bg-red-500 pb-28 pt-16 sm:pb-36 sm:pt-24 rounded-b-[72px] sm:rounded-br-[180px] sm:rounded-bl-[56px]">
        <div class="pointer-events-none absolute -right-24 -top-20 w-80 h-80 sm:w-[28rem] sm:h-[28rem] bg-white/10 rounded-full blur-3xl"></div>
        <div class="pointer-events-none absolute -left-16 bottom-0 w-64 h-64 bg-black/10 rounded-full blur-3xl"></div>

        <div class="relative z-10 max-w-5xl mx-auto px-6 sm:px-10">
            <span class="animate-liquid-in inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-black/90 text-white text-[11px] font-bold uppercase tracking-widest">
                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                Im Aufbau &ndash; neue Funktionen folgen laufend
            </span>

            <h1 class="animate-liquid-in mt-8 text-5xl sm:text-7xl md:text-8xl font-extrabold tracking-tight text-black leading-[0.95]" style="--stagger-delay: 1">
                Islamische<br>
                Denkfabrik<br>
                Toolbox
            </h1>
            <p class="animate-liquid-in mt-6 max-w-xl text-lg font-medium text-black/70" style="--stagger-delay: 2">
                Deine zentrale Anlaufstelle für Verwaltungs- und Organisationswerkzeuge der Islamischen Denkfabrik e.V.
            </p>
        </div>
    </section>

    <section class="relative bg-stone-50 dark:bg-night-950 pt-16 pb-20 -mt-1 overflow-hidden">
        {{-- Purely decorative: gives the glass cards' backdrop-blur something
             to actually blur, instead of a flat void that would make the
             blur invisible. --}}
        <div class="pointer-events-none absolute left-1/4 top-10 w-80 h-80 bg-red-200/50 dark:bg-red-500/30 rounded-full blur-3xl"></div>
        <div class="pointer-events-none absolute right-1/4 top-64 w-72 h-72 bg-red-300/30 dark:bg-red-700/20 rounded-full blur-3xl"></div>

        <div class="relative max-w-5xl mx-auto px-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                {{-- Kummerkasten --}}
                <a href="{{ route('create.submission.view') }}"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 3; --float-delay: 0;">
                    <div class="w-12 h-12 rounded-2xl bg-red-50 dark:bg-red-500/20 flex items-center justify-center text-red-500 dark:text-red-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    <h3 class="mt-5 text-lg font-bold text-stone-900 dark:text-white">Kummerkasten</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Anonym Anliegen einreichen.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-red-500 text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>

                {{-- Wochenplan --}}
                <a href="{{ route('schedule.index') }}"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 4; --float-delay: 0.6;">
                    <div class="w-12 h-12 rounded-2xl bg-red-50 dark:bg-red-500/20 flex items-center justify-center text-red-500 dark:text-red-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <h3 class="mt-5 text-lg font-bold text-stone-900 dark:text-white">Wochenplan</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Sitzungsgruppen der Woche im Überblick.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-red-500 text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>

                {{-- Bücher-Ausleihe --}}
                @if(Auth::check() && Auth::user()->hasVerifiedEmail())
                <a href="{{ route('book-loans.index') }}"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 5; --float-delay: 1.2;">
                    <div class="w-12 h-12 rounded-2xl bg-red-50 dark:bg-red-500/20 flex items-center justify-center text-red-500 dark:text-red-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
                    </div>
                    <h3 class="mt-5 text-lg font-bold text-stone-900 dark:text-white">Bücher-Ausleihe</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Bücher ausleihen und zurückgeben.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-red-500 text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>
                @else
                <div title="Bitte zuerst registrieren und die E-Mail-Adresse bestätigen."
                     class="animate-liquid-in relative bg-stone-100/60 dark:bg-white/5 rounded-[32px] p-7 border border-dashed border-stone-200 dark:border-white/10 cursor-not-allowed select-none"
                     style="--stagger-delay: 5;">
                    <div class="w-12 h-12 rounded-2xl bg-stone-200/60 dark:bg-white/5 flex items-center justify-center text-stone-400 dark:text-white/20">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
                    </div>
                    <h3 class="mt-5 text-lg font-bold text-stone-400 dark:text-white/30">Bücher-Ausleihe</h3>
                    <p class="mt-1 text-sm text-stone-400 dark:text-white/20">Registrierung & E-Mail-Bestätigung nötig.</p>
                </div>
                @endif

                {{-- Admin-Bereich --}}
                @auth
                @if(Auth::user()->is_admin)
                <a href="/admin"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 6; --float-delay: 1.8;">
                    <div class="w-12 h-12 rounded-2xl bg-stone-100 dark:bg-white/10 flex items-center justify-center text-stone-600 dark:text-white/70">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h3 class="mt-5 text-lg font-bold text-stone-900 dark:text-white">Admin-Bereich</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Verwaltung & Einstellungen.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-stone-900 dark:bg-white text-white dark:text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>
                @endif
                @endauth
            </div>

            <p class="mt-16 text-center text-xs uppercase tracking-widest text-stone-400 dark:text-white/30">
                <span class="inline-block w-1.5 h-1.5 rounded-full bg-red-500 align-middle mr-1.5 animate-pulse"></span>
                Status: In Arbeit
            </p>
        </div>
    </section>
</x-layout>
