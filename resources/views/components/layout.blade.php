@props(['title' => null])
<!DOCTYPE html>
<html lang="de" data-theme="{{ auth()->user()->theme ?? 'red' }}">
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
    <body class="min-h-screen flex flex-col bg-stone-50 dark:bg-night-950 text-stone-800 dark:text-stone-200 font-sans antialiased">
        <x-navbar/>

        <main class="flex-1 flex flex-col">
            {{ $slot }}
        </main>

        <x-footer/>
    </body>
</html>
