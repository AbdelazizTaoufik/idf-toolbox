@props([
    'user',
    'size' => 'md',
])

@php
$sizeClasses = [
    'sm' => 'h-7 w-7',
    'md' => 'h-9 w-9',
    'lg' => 'h-16 w-16',
    'xl' => 'h-28 w-28',
][$size];
@endphp

<span {{ $attributes->merge(['class' => $sizeClasses.' inline-flex items-center justify-center rounded-full bg-stone-200 dark:bg-night-700 overflow-hidden shrink-0']) }}>
    @if ($user->avatar_url)
        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
    @else
        <svg class="h-2/3 w-2/3 text-stone-400 dark:text-stone-500" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.866 0-11 1.944-11 5.8V22h22v-2.2c0-3.856-7.134-5.8-11-5.8z"/>
        </svg>
    @endif
</span>
