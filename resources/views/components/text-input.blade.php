@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'border-stone-300 dark:border-night-600 dark:bg-night-900 dark:text-stone-200 focus:border-brand-500 dark:focus:border-wine-500 focus:ring-brand-400 dark:focus:ring-wine-400 rounded-xl shadow-sm']) !!}>
