<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-white/80 dark:bg-night-900/60 backdrop-blur-xl border border-stone-300 dark:border-night-600 rounded-full font-semibold text-sm text-stone-700 dark:text-stone-300 hover:bg-stone-50 dark:hover:bg-night-800 focus:outline-none focus:ring-2 focus:ring-brand-400 dark:focus:ring-wine-400 focus:ring-offset-2 dark:focus:ring-offset-night-900 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
