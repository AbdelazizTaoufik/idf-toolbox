@php
    // Cross-links between admin modules (issue #48) - previously the only
    // way to move between e.g. Benutzerverwaltung and Bücherverleih was to
    // go back to the admin hub first.
    $adminUser = auth()->user();
    $adminTabs = collect([
        ['module' => \App\Models\AdminModule::USERS, 'route' => 'admin.users.index', 'activeRoute' => 'admin.users.*', 'label' => 'Benutzerverwaltung'],
        ['module' => \App\Models\AdminModule::SUBMISSIONS, 'route' => 'admin.submission.view', 'activeRoute' => 'admin.submission.*', 'label' => 'Kummerkasteneinträge'],
        ['module' => \App\Models\AdminModule::MEETING_GROUPS, 'route' => 'meeting-groups.index', 'activeRoute' => 'meeting-groups.*', 'label' => 'Sitzungsgruppen'],
        ['module' => \App\Models\AdminModule::BOOK_LOANS, 'route' => 'admin.book-loans.index', 'activeRoute' => 'admin.book-loans.*', 'label' => 'Bücherverleih'],
    ])->filter(fn ($tab) => $adminUser->hasModuleAccess($tab['module']));
@endphp

@if($adminTabs->isNotEmpty())
    <div class="mb-6 flex flex-wrap items-center gap-2">
        @foreach($adminTabs as $tab)
            <a href="{{ route($tab['route']) }}"
               class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->routeIs($tab['activeRoute']) ? 'bg-red-500 text-black' : 'bg-white dark:bg-night-900 text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-night-600 hover:bg-stone-100 dark:hover:bg-night-800' }}">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
@endif
