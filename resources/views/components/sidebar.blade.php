@props([
    'projects' => null,
])

@php
    $sidebarProjects = $projects ?? \App\Models\Project::query()->orderBy('id')->get(['id', 'name']);
    $projectsActive = request()->routeIs('projects.index', 'projects.create', 'projects.edit');
    $allTasksActive = request()->routeIs('tasks.index');
    $currentRouteProject = request()->route('project');
    $currentProjectId = $currentRouteProject instanceof \App\Models\Project
        ? (int) $currentRouteProject->getKey()
        : (ctype_digit((string) request()->query('project')) ? (int) request()->query('project') : null);
    $projectsSectionOpen = $projectsActive || $currentProjectId !== null;
    $settingsActive = request()->is('settings*');

    $navLinkClasses = 'group flex min-h-11 items-center gap-3 rounded-input px-3 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2';
@endphp

<aside
    {{ $attributes->class('flex min-h-screen w-[240px] min-w-0 shrink-0 flex-col overflow-hidden border-r border-slate-200 bg-white transition-[width,transform] duration-200 ease-out max-lg:fixed max-lg:left-0 max-lg:top-16 max-lg:z-40 max-lg:h-[calc(100vh-4rem)] max-lg:shadow-xl max-lg:-translate-x-full') }}
    id="application-sidebar"
    data-sidebar
    aria-label="Application sidebar"
    aria-hidden="false"
    tabindex="-1"
>
    <div class="flex h-16 items-center border-b border-slate-200 px-5">
        <a
            href="{{ url('/') }}"
            class="inline-flex items-center gap-3 rounded-input text-base font-semibold tracking-tight text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
        >
            <span class="flex h-8 w-8 items-center justify-center rounded-input bg-[#2563EB] text-white" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 5h5v5H5zM14 5h5v5h-5zM5 14h5v5H5zM14 14h5v5h-5z" />
                </svg>
            </span>
            <span>Task Manager</span>
        </a>
    </div>

    <nav class="flex-1 px-3 py-6" aria-label="Workspace navigation">
        <p class="px-3 text-xs font-semibold uppercase tracking-[0.12em] text-slate-400">Workspace</p>

        <div class="mt-3 space-y-1">
            <details class="group" @if ($projectsSectionOpen) open @endif>
                <summary
                    class="{{ $navLinkClasses }} cursor-pointer list-none text-slate-600 hover:bg-slate-50 hover:text-[#2563EB] [&::-webkit-details-marker]:hidden"
                    @if ($projectsSectionOpen) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75A2.25 2.25 0 0 1 6 4.5h4.086a2.25 2.25 0 0 1 1.59.66l1.164 1.164a2.25 2.25 0 0 0 1.59.66H18A2.25 2.25 0 0 1 20.25 9.25v8A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25v-10.5Z" />
                    </svg>
                    <span>Projects</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="ml-auto h-4 w-4 shrink-0 transition-transform duration-200 group-open:rotate-180" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                    </svg>
                </summary>

                <div class="mt-1 space-y-1 border-l border-slate-200 pl-3">
                    <a
                        href="{{ route('projects.index') }}"
                        @class([
                            'flex min-h-9 items-center rounded-input px-3 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2',
                            'bg-[#EFF6FF] text-[#2563EB]' => $projectsActive,
                            'text-slate-500 hover:bg-slate-50 hover:text-[#2563EB]' => ! $projectsActive,
                        ])
                        @if ($projectsActive) aria-current="page" @endif
                    >
                        Manage projects
                    </a>
                    <a
                        href="{{ route('projects.create') }}"
                        class="flex min-h-9 items-center gap-2 rounded-input px-3 text-xs font-semibold text-[#2563EB] transition hover:bg-[#EFF6FF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                    >
                        <span class="text-base leading-none" aria-hidden="true">+</span>
                        <span>Create project</span>
                    </a>

                    @forelse ($sidebarProjects as $project)
                        <a
                            href="{{ route('projects.tasks.workspace', $project) }}"
                            class="block min-h-9 truncate rounded-input px-3 py-2 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 {{ $currentProjectId === (int) $project->id ? 'bg-[#EFF6FF] text-[#2563EB]' : 'text-slate-500 hover:bg-slate-50 hover:text-[#2563EB]' }}"
                            title="{{ $project->name }}"
                            @if ($currentProjectId === (int) $project->id) aria-current="page" @endif
                        >
                            {{ $project->name }}
                        </a>
                    @empty
                        <p class="px-3 py-2 text-xs text-slate-400">No projects yet.</p>
                    @endforelse
                </div>
            </details>

            <a
                href="{{ route('tasks.index') }}"
                @class([
                    $navLinkClasses,
                    'bg-[#EFF6FF] text-[#2563EB]' => $allTasksActive,
                    'text-slate-600 hover:bg-slate-50 hover:text-[#2563EB]' => ! $allTasksActive,
                ])
                @if ($allTasksActive) aria-current="page" @endif
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 4.5h9A2.25 2.25 0 0 1 18.75 6.75v10.5A2.25 2.25 0 0 1 16.5 19.5h-9a2.25 2.25 0 0 1-2.25-2.25V6.75A2.25 2.25 0 0 1 7.5 4.5Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9h7.5M8.25 12h7.5M8.25 15h4.5" />
                </svg>
                <span>All tasks</span>
            </a>
        </div>
    </nav>

    <div class="border-t border-slate-200 px-3 py-4">
        <button
            type="button"
            data-settings-toggle
            @class([
                "{$navLinkClasses} w-full justify-start",
                'bg-[#EFF6FF] text-[#2563EB]' => $settingsActive,
                'text-slate-600 hover:bg-slate-50 hover:text-[#2563EB]' => ! $settingsActive,
            ])
            aria-expanded="false"
            aria-controls="settings-menu"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.318c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.313.83 2.373 2.373a1.724 1.724 0 0 0 1.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.83 3.313-2.373 2.373a1.724 1.724 0 0 0-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.313-.83-2.373-2.373a1.724 1.724 0 0 0-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.83-3.313 2.373-2.373a1.724 1.724 0 0 0 2.573-1.066Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
            <span>Settings</span>
            <svg data-settings-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="ml-auto h-4 w-4 shrink-0 transition-transform duration-200" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
            </svg>
        </button>

        <div
            id="settings-menu"
            data-settings-menu
            class="hidden space-y-1 pt-1"
            aria-label="Settings options"
            aria-hidden="true"
        >
            <button
                type="button"
                data-settings-item
                class="flex min-h-10 w-full items-center gap-3 rounded-input px-3 pl-12 text-sm font-medium text-slate-600 transition hover:bg-[#EFF6FF] hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true">
                    <circle cx="12" cy="8" r="3" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 19.5a6.5 6.5 0 0 1 13 0" />
                </svg>
                <span>My Profile</span>
            </button>

            <button
                type="button"
                data-settings-item
                class="flex min-h-10 w-full items-center gap-3 rounded-input px-3 pl-12 text-sm font-medium text-slate-600 transition hover:bg-[#EFF6FF] hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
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
</aside>
