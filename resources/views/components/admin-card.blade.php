<a href=" {{ $url }} " class="group bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm hover:shadow-warm-lg p-5 sm:p-8 flex flex-col items-center border border-stone-100 dark:border-white/20 hover:-translate-y-1 transition duration-300">
    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-brand-100 dark:bg-wine-900/50 flex items-center justify-center text-brand-600 dark:text-wine-300">
        <svg class="w-6 h-6 sm:w-7 sm:h-7" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
            <path stroke="currentColor" stroke-width="2" d="{{ $svg }}"/>
        </svg>
    </div>
    <h2 class="mt-3 sm:mt-4 text-lg sm:text-xl font-bold text-stone-900 dark:text-white mb-2 text-center">{{ $title }}</h2>
    <p class="text-stone-600 dark:text-stone-300 text-center">{{ $description }}</p>
</a>
