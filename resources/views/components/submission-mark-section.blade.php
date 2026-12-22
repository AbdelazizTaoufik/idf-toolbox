@props(['marks'])

{{--
    Single source of truth for the "Markiert von:" block, shared between
    submission-card.blade.php's initial render and SubmissionMarkController's
    AJAX response (see data-submission-mark-section), so toggling a mark
    without a page reload can swap in exactly the same markup the page
    would have rendered on a fresh load.
--}}
@if($marks->isNotEmpty())
    <div class="mt-3">
        <p class="text-xs text-stone-400 dark:text-stone-400 mb-1">Markiert von:</p>
        <x-marker-stack :marks="$marks" />
    </div>
@endif
