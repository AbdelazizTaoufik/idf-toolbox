@props(['user'])

<x-modal name="profile-edit" max-width="lg" :show="$errors->profileUpdate->isNotEmpty() || session('status') === 'profile-updated'" focusable>
    <div class="p-6 sm:p-8">
        @include('profile.partials.update-profile-information-form', ['closable' => true])
    </div>
</x-modal>
