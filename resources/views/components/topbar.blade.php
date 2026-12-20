@props([
    'avatarInitials' => 'TM',
    'avatarLabel' => 'Account menu',
])

<header
    {{ $attributes->class('flex h-16 w-full items-center gap-4 border-b border-slate-200 bg-white px-4 sm:px-6') }}
    aria-label="Workspace top bar"
>
    <button
        type="button"
        data-sidebar-toggle
        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-input text-slate-500 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
        aria-label="Toggle sidebar"
        aria-controls="application-sidebar"
        aria-expanded="true"
        title="Toggle sidebar"
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true">
            <path stroke-linecap="round" d="M4 6.5h16M4 12h16M4 17.5h16" />
        </svg>
    </button>

    <div class="min-w-0 flex-1">
        <label for="task-search" class="sr-only">Search tasks</label>
        <div class="relative max-w-xl" data-task-search>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" aria-hidden="true">
                <circle cx="10.75" cy="10.75" r="6.25" />
                <path stroke-linecap="round" d="m16 16 4.25 4.25" />
            </svg>
            <input
                id="task-search"
                data-task-search-input
                data-search-url="{{ route('tasks.search') }}"
                data-workspace-url="{{ route('workspace') }}"
                data-workspace-url-template="{{ url('/projects/__PROJECT__/tasks') }}"
                type="search"
                name="search"
                placeholder="Search tasks..."
                autocomplete="off"
                role="combobox"
                aria-autocomplete="list"
                aria-controls="task-search-results"
                aria-expanded="false"
                class="h-10 w-full rounded-input border border-slate-200 bg-slate-50 pl-10 pr-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:bg-white focus:ring-2 focus:ring-[#2563EB]/20"
            >

            <div
                id="task-search-results"
                data-task-search-results
                class="absolute left-0 right-0 top-full z-50 mt-2 hidden max-h-[min(28rem,calc(100vh-6rem))] overflow-y-auto rounded-card border border-slate-200 bg-white shadow-lg"
                role="listbox"
                aria-label="Task search results"
                aria-hidden="true"
            >
                <p data-task-search-status class="hidden px-4 py-3 text-sm text-slate-500" role="status" aria-live="polite"></p>
                <ul data-task-search-list class="divide-y divide-slate-100" role="presentation"></ul>
            </div>
        </div>
    </div>

    <div class="relative shrink-0" data-account-menu-container>
        <button
            type="button"
            data-account-menu-toggle
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#2563EB] text-xs font-semibold text-white transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
            aria-label="{{ $avatarLabel }}"
            aria-controls="account-menu"
            aria-expanded="false"
            aria-haspopup="menu"
            title="{{ $avatarLabel }}"
        >
            {{ $avatarInitials }}
        </button>

        <div
            id="account-menu"
            data-account-menu
            class="absolute right-0 top-full z-50 mt-2 hidden w-64 max-w-[calc(100vw-2rem)] overflow-hidden rounded-card border border-slate-200 bg-white p-2 shadow-lg"
            role="menu"
            aria-label="Account menu"
            aria-hidden="true"
        >
            <div class="flex items-center gap-3 rounded-input px-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#2563EB] text-xs font-semibold text-white" aria-hidden="true">
                    {{ $avatarInitials }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">Local Workspace</p>
                    <p class="text-xs text-slate-500">Personal task environment</p>
                </div>
            </div>

            <div class="my-1 border-t border-slate-100"></div>

            <button
                type="button"
                data-account-menu-item
                class="flex min-h-10 w-full items-center gap-3 rounded-input px-3 text-left text-sm font-medium text-slate-500 opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                role="menuitem"
                aria-disabled="true"
                tabindex="0"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true">
                    <circle cx="12" cy="8" r="3" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 19.5a6.5 6.5 0 0 1 13 0" />
                </svg>
                <span>My Profile</span>
            </button>

            <button
                type="button"
                data-account-menu-item
                class="flex min-h-10 w-full items-center gap-3 rounded-input px-3 text-left text-sm font-medium text-slate-500 opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                role="menuitem"
                aria-disabled="true"
                tabindex="0"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7.5h16M4 16.5h16" />
                    <circle cx="9" cy="7.5" r="2" fill="currentColor" stroke="none" />
                    <circle cx="15" cy="16.5" r="2" fill="currentColor" stroke="none" />
                </svg>
                <span>Preferences</span>
            </button>
        </div>
    </div>
</header>
