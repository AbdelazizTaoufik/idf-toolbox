<x-layout title="Profil">
    <div class="py-6 sm:py-12">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4 sm:space-y-6">
            <h2 class="font-extrabold tracking-tight text-xl text-stone-900 dark:text-white">
                Profil
            </h2>

            {{--
                The first and third cards each render their own position:fixed
                overlay further down (the avatar zoom-in, the delete-account
                confirm <x-modal>) - backdrop-blur-xl on an ancestor is a
                containing block for position:fixed descendants (like
                transform/filter/perspective/will-change), which traps those
                overlays inside this card's bounds instead of covering the
                viewport (see docs/design-system.md). Translucent background
                without the blur still reads as glass-ish, just not frosted.
            --}}
            <div class="p-4 sm:p-8 bg-white/80 dark:bg-white/10 rounded-3xl shadow-warm border border-stone-100 dark:border-white/20">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white/80 dark:bg-white/10 backdrop-blur-xl rounded-3xl shadow-warm border border-stone-100 dark:border-white/20">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white/80 dark:bg-white/10 rounded-3xl shadow-warm border border-stone-100 dark:border-white/20">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-layout>
