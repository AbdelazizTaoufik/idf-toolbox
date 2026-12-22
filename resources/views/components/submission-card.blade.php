@props(['submission', 'lastViewed' => null, 'index' => 0])

@php
    $isMarked = $submission->activeMarks->contains('user_id', auth()->id());
    $commentsCount = $submission->comments_count ?? 0;
    $hasUnreadComments = $commentsCount > 0 && (
        $lastViewed === null
        || ($submission->comments_max_created_at && \Illuminate\Support\Carbon::parse($submission->comments_max_created_at)->gt($lastViewed))
    );
@endphp

{{-- No backdrop-blur-xl here: this card contains <x-modals.information>/
     <x-modals.delete-item>, whose fixed inset-0 overlays would otherwise be
     trapped inside this card's bounds instead of covering the viewport
     (see docs/design-system.md). --}}
<div
    data-submission-id="{{ $submission->id }}"
    class="animate-fade-slide-in bg-white/80 dark:bg-white/10 rounded-3xl shadow-warm border border-stone-100 dark:border-white/20 p-5"
    style="--stagger-delay: {{ min($index, 10) }}"
>
    <h3 class="font-semibold text-stone-900 dark:text-white break-words">
        {{ $submission->title }}
    </h3>

    <div class="mt-2">
        @if($submission->meetingGroup)
            <span class="bg-brand-100 dark:bg-wine-900/50 text-brand-800 dark:text-wine-200 px-2 py-1 rounded-full text-xs font-medium">
                {{ $submission->meetingGroup->name }}
            </span>
        @else
            <span class="text-stone-500 dark:text-stone-400 italic text-xs">Keine Gruppe</span>
        @endif
    </div>

    <div class="mt-1.5 text-xs text-stone-400 dark:text-stone-500">
        Eingereicht am: {{ $submission->created_at->format('d.m.Y H:i') }} Uhr
    </div>

    @if($submission->activeMarks->isNotEmpty())
        <div class="mt-3">
            <p class="text-xs text-stone-400 dark:text-stone-500 mb-1">Markiert von:</p>
            <x-marker-stack :marks="$submission->activeMarks" />
        </div>
    @endif

    <div class="mt-4 flex items-center gap-2 border-t border-stone-100 dark:border-white/20 pt-4">
        <!-- Lesen -->
        <x-modals.information
            :id="$submission->id"
            :title="$submission->title"
            :text="$submission->text"
        >
            <x-marker-stack :marks="$submission->activeMarks" />
        </x-modals.information>

        <!-- Markieren -->
        <form method="POST" action="{{ route('admin.submission.mark', $submission) }}">
            @csrf
            <button
                type="submit"
                title="{{ $isMarked ? 'Markierung entfernen' : 'Markieren' }}"
                class="inline-flex items-center justify-center p-2.5 rounded-full transition duration-200 ease-in-out hover:scale-110 active:scale-90 {{ $isMarked ? 'text-brand-600 dark:text-wine-400 bg-brand-50 dark:bg-wine-900/40' : 'text-stone-400 dark:text-stone-500 hover:text-brand-600 dark:hover:text-wine-400 hover:bg-stone-100 dark:hover:bg-night-800' }}"
            >
                <svg class="w-6 h-6" fill="{{ $isMarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v18M5 4h11l-2.5 4L16 12H5" />
                </svg>
            </button>
        </form>

        <!-- Kommentare -->
        <a
            href="{{ route('admin.submission.comments.index', $submission) }}"
            title="Kommentare"
            class="relative inline-flex items-center justify-center p-2.5 rounded-full text-stone-400 dark:text-stone-500 hover:text-brand-600 dark:hover:text-wine-400 hover:bg-stone-100 dark:hover:bg-night-800 transition duration-200 ease-in-out hover:scale-110 active:scale-90"
        >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
            <span class="ml-1 text-xs font-semibold">{{ $commentsCount }}</span>
            @if($hasUnreadComments)
                <span class="absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-red-500 ring-2 ring-white dark:ring-night-900"></span>
            @endif
        </a>

        <!-- Löschen -->
        <x-modals.delete-item
            :id="$submission->id"
        />
    </div>
</div>
