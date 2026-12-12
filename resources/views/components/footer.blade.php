<footer class="bg-stone-50 dark:bg-night-950 border-t border-stone-200 dark:border-white/10">
    <div class="w-full max-w-screen-xl mx-auto px-4 md:px-6 py-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <span class="text-stone-900 dark:text-white font-semibold tracking-wide">
                Islamische Denkfabrik e.V.
            </span>
            <ul class="flex flex-wrap items-center gap-x-6 text-sm font-medium text-stone-500 dark:text-white/50">
                <li>
                    <a href="{{ route('datenschutz') }}" class="hover:text-stone-900 dark:hover:text-white hover:underline transition">Datenschutz</a>
                </li>
                <li>
                    <a href="{{ route('impressum') }}" class="hover:text-stone-900 dark:hover:text-white hover:underline transition">Impressum</a>
                </li>
            </ul>
        </div>
        <hr class="my-6 border-stone-200 dark:border-white/10" />
        <p class="text-center text-xs text-stone-400 dark:text-white/30">
            &copy; {{ date('Y') }} Islamische Denkfabrik e.V. Alle Rechte vorbehalten.
        </p>
    </div>
</footer>
