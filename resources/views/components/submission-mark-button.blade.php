@props(['submission'])

@php
    $isMarked = $submission->activeMarks->contains('user_id', auth()->id());
@endphp

{{--
    Single source of truth for the "Markieren" button, shared between
    submission-card.blade.php's initial render and SubmissionMarkController's
    AJAX response, so toggling a mark without a page reload can swap in
    exactly the same markup the page would have rendered on a fresh load.
--}}
<form method="POST" action="{{ route('admin.submission.mark', $submission) }}" data-submission-mark-form>
    @csrf
    <button
        type="submit"
        title="{{ $isMarked ? 'Markierung entfernen' : 'Markieren' }}"
        class="inline-flex items-center justify-center p-2.5 rounded-full transition duration-200 ease-in-out hover:scale-110 active:scale-90 {{ $isMarked ? 'text-brand-600 dark:text-wine-400 bg-brand-50 dark:bg-wine-900/40' : 'text-stone-400 dark:text-stone-400 hover:text-brand-600 dark:hover:text-wine-400 hover:bg-stone-100 dark:hover:bg-night-800' }}"
    >
        <svg class="w-6 h-6" fill="{{ $isMarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v18M5 4h11l-2.5 4L16 12H5" />
        </svg>
    </button>
</form>
