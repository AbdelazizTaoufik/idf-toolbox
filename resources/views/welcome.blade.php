<x-layout title="Startseite">
    {{-- "Hyper-Saturated Fluid" showcase: a vivid red liquid hero bleeding
         into a void section with glassmorphic cards. Still respects the
         light/dark toggle like the rest of the app - the void turns from a
         bright page-background in light mode into a near-black night-950
         in dark mode, same as every other card/surface in the app. --}}
    <div class="relative">
        {{-- Backdrop matching the void section below: the hero's rounded
             bottom corners cut the red away, and without this the cutout
             revealed the page's flat body background instead of the same
             warm ambient glow as the section beneath it - a visible hard
             edge right on the curve. --}}
        <div class="absolute inset-0 bg-stone-50 dark:bg-night-950 overflow-hidden">
            <div class="pointer-events-none absolute left-1/4 bottom-0 w-96 h-96 bg-red-300/60 dark:bg-red-500/30 rounded-full blur-3xl"></div>
            <div class="pointer-events-none absolute right-10 bottom-0 w-64 h-64 bg-red-300/40 dark:bg-red-800/20 rounded-full blur-3xl"></div>
        </div>

        <section class="relative overflow-hidden bg-red-500 pb-16 pt-10 sm:pb-36 sm:pt-24 rounded-b-[72px] sm:rounded-br-[180px] sm:rounded-bl-[56px]">
            <div class="pointer-events-none absolute -right-24 -top-20 w-80 h-80 sm:w-[28rem] sm:h-[28rem] bg-white/10 rounded-full blur-3xl"></div>
            <div class="pointer-events-none absolute -left-16 bottom-0 w-64 h-64 bg-black/10 rounded-full blur-3xl"></div>

            <div class="relative z-10 max-w-5xl mx-auto px-5 sm:px-10">
                <h1
                    data-hero-heading
                    data-reveal-lines='["Islamische","Denkfabrik","Toolbox"]'
                    class="text-4xl sm:text-7xl md:text-8xl font-extrabold tracking-tight text-white leading-tight sm:leading-[0.95]"
                >
                    Islamische<br>
                    Denkfabrik<br>
                    Toolbox
                </h1>
                <p data-hero-subtitle class="mt-4 sm:mt-6 max-w-xl text-base sm:text-lg font-medium text-white/80">
                    Deine zentrale Anlaufstelle für Verwaltungs- und Organisationswerkzeuge der Islamischen Denkfabrik e.V.
                </p>
            </div>
        </section>
    </div>

    <section class="relative bg-stone-50 dark:bg-night-950 pt-10 pb-12 sm:pt-16 sm:pb-20 -mt-1 overflow-hidden">
        {{-- Purely decorative: gives the glass cards' backdrop-blur something
             to actually blur, instead of a flat void that would make the
             blur invisible. --}}
        <div class="pointer-events-none absolute left-1/4 top-10 w-96 h-96 bg-red-300/60 dark:bg-red-500/30 rounded-full blur-3xl"></div>
        <div class="pointer-events-none absolute right-1/4 top-64 w-80 h-80 bg-red-400/40 dark:bg-red-700/25 rounded-full blur-3xl"></div>
        <div class="pointer-events-none absolute left-10 bottom-10 w-72 h-72 bg-red-200/50 dark:bg-red-900/25 rounded-full blur-3xl"></div>
        <div class="pointer-events-none absolute right-10 bottom-0 w-64 h-64 bg-red-300/40 dark:bg-red-800/20 rounded-full blur-3xl"></div>

        <div class="relative max-w-5xl mx-auto px-4">
            {{-- lg:grid-cols-3 leaves an orphaned last card whenever a 4th
                 (role-dependent) card is visible - size the grid to the
                 actual card count instead of a fixed 3 columns. --}}
            @php $lgGridCols = Auth::check() && Auth::user()->is_admin ? 'lg:grid-cols-4' : 'lg:grid-cols-3'; @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 {{ $lgGridCols }} gap-4 sm:gap-6">
                {{-- Kummerkasten --}}
                <a href="{{ route('create.submission.view') }}"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-5 sm:p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 3; --float-delay: 0;">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-red-50 dark:bg-red-500/20 flex items-center justify-center text-red-500 dark:text-red-400">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    <h3 class="mt-3 sm:mt-5 text-base sm:text-lg font-bold text-stone-900 dark:text-white">Kummerkasten</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Anonym Anliegen einreichen.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-red-500 text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>

                {{-- Wochenplan --}}
                <a href="{{ route('schedule.index') }}"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-5 sm:p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 4; --float-delay: 0.6;">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-red-50 dark:bg-red-500/20 flex items-center justify-center text-red-500 dark:text-red-400">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <h3 class="mt-3 sm:mt-5 text-base sm:text-lg font-bold text-stone-900 dark:text-white">Wochenplan</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Sitzungsgruppen der Woche im Überblick.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-red-500 text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>

                {{-- Bücher-Ausleihe --}}
                @if(Auth::check() && Auth::user()->hasVerifiedEmail())
                <a href="{{ route('book-loans.index') }}"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-5 sm:p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 5; --float-delay: 1.2;">
                    @if($openBookLoansCount > 0)
                        {{-- Smaller offset on mobile keeps the badge inside the
                             card's own bounds instead of bleeding into the
                             clipped edge of the overflow-hidden section. --}}
                        <span class="absolute -top-1.5 -right-1.5 sm:-top-2 sm:-right-2 min-w-[1.5rem] h-6 px-1.5 flex items-center justify-center rounded-full bg-red-600 text-white text-xs font-bold ring-2 ring-white dark:ring-night-950">
                            {{ $openBookLoansCount }}
                        </span>
                    @endif
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-red-50 dark:bg-red-500/20 flex items-center justify-center text-red-500 dark:text-red-400">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
                    </div>
                    <h3 class="mt-3 sm:mt-5 text-base sm:text-lg font-bold text-stone-900 dark:text-white">Bücher-Ausleihe</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Bücher ausleihen und zurückgeben.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-red-500 text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>
                @elseif(Auth::check())
                <div title="Bitte zuerst die E-Mail-Adresse bestätigen."
                     class="animate-liquid-in relative bg-stone-100/60 dark:bg-white/5 rounded-[32px] p-5 sm:p-7 border border-dashed border-stone-200 dark:border-white/10 cursor-not-allowed select-none"
                     style="--stagger-delay: 5;">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-stone-200/60 dark:bg-white/5 flex items-center justify-center text-stone-400 dark:text-white/20">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
                    </div>
                    <h3 class="mt-3 sm:mt-5 text-base sm:text-lg font-bold text-stone-400 dark:text-white/30">Bücher-Ausleihe</h3>
                    <p class="mt-1 text-sm text-stone-400 dark:text-white/20">E-Mail-Bestätigung nötig.</p>
                </div>
                @else
                <a href="{{ route('book-loans.index') }}"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-5 sm:p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 5; --float-delay: 1.2;">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-red-50 dark:bg-red-500/20 flex items-center justify-center text-red-500 dark:text-red-400">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
                    </div>
                    <h3 class="mt-3 sm:mt-5 text-base sm:text-lg font-bold text-stone-900 dark:text-white">Bücher-Ausleihe</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Bücher ausleihen und zurückgeben.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-red-500 text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>
                @endif

                {{-- Admin-Bereich --}}
                @auth
                @if(Auth::user()->is_admin)
                <a href="/admin"
                   class="animate-liquid-in animate-float group relative bg-white dark:bg-white/10 backdrop-blur-2xl rounded-[32px] p-5 sm:p-7 shadow-warm dark:shadow-2xl border border-stone-100 dark:border-white/20 hover:shadow-warm-lg dark:hover:bg-white/15 hover:-translate-y-1 active:scale-[0.98] transition duration-300"
                   style="--stagger-delay: 6; --float-delay: 1.8;">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-stone-100 dark:bg-white/10 flex items-center justify-center text-stone-600 dark:text-white/70">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h3 class="mt-3 sm:mt-5 text-base sm:text-lg font-bold text-stone-900 dark:text-white">Admin-Bereich</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-white/50">Verwaltung & Einstellungen.</p>
                    <span class="mt-5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-stone-900 dark:bg-white text-white dark:text-black text-xs font-bold">
                        Öffnen
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                </a>
                @endif
                @endauth
            </div>
        </div>
    </section>
</x-layout>
