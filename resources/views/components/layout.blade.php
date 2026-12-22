@props(['title' => null, 'hideFooter' => false])
<!DOCTYPE html>
<html lang="de">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <script>
            (function () {
                var stored = localStorage.getItem('theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <title>{{ $title ? $title.' – Islamische Denkfabrik Toolbox' : 'Islamische Denkfabrik Toolbox' }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicons/favicon-16x16.png') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicons/favicon-32x32.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicons/apple-touch-icon.png') }}">
        <link rel="manifest" href="{{ asset('favicons/site.webmanifest') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=nunito:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css','resources/js/app.js'])
    </head>
    <body class="relative min-h-screen flex flex-col bg-stone-50 dark:bg-night-950 text-stone-800 dark:text-stone-200 font-sans antialiased">
        {{-- Ambient color for the design system (docs/design-system.md): fixed,
             low-opacity red blobs behind every page, mainly so glass/blurred
             panels (bg-white/NN backdrop-blur-xl) have something to actually
             blur - without this they're indistinguishable from a flat
             translucent box. Fixed (not absolute) so it stays put while the
             page scrolls; -z-10 keeps it behind all real content. --}}
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            <div class="absolute -top-32 -left-24 w-[32rem] h-[32rem] bg-red-300/25 dark:bg-red-500/10 sm:bg-red-300/50 sm:dark:bg-red-500/20 rounded-full blur-3xl"></div>
            <div class="absolute top-1/4 -right-32 w-[30rem] h-[30rem] bg-red-400/20 dark:bg-red-700/10 sm:bg-red-400/40 sm:dark:bg-red-700/20 rounded-full blur-3xl"></div>
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[34rem] h-[34rem] bg-red-200/25 dark:bg-red-600/8 sm:bg-red-200/50 sm:dark:bg-red-600/15 rounded-full blur-3xl"></div>
            <div class="absolute bottom-0 left-1/5 w-[28rem] h-[28rem] bg-red-300/20 dark:bg-red-900/10 sm:bg-red-300/40 sm:dark:bg-red-900/20 rounded-full blur-3xl"></div>
            <div class="absolute bottom-10 right-1/4 w-96 h-96 bg-red-400/15 dark:bg-red-800/8 sm:bg-red-400/30 sm:dark:bg-red-800/15 rounded-full blur-3xl"></div>
        </div>

        <x-navbar/>

        <main class="flex-1 flex flex-col">
            {{ $slot }}
        </main>

        @unless($hideFooter)
            <x-footer/>
        @endunless

        <x-confirm-dialog/>
        <x-toast/>
    </body>
</html>
