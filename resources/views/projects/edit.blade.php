@extends('layouts.app')

@section('title', 'Edit Project')

@section('content')
    <div class="w-full max-w-3xl space-y-8">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-2 text-sm">
                <li>
                    <a
                        href="{{ route('projects.index') }}"
                        class="inline-flex min-h-10 items-center rounded-input px-2 font-medium text-[#2563EB] transition hover:bg-[#EFF6FF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                    >
                        Projects
                    </a>
                </li>
                <li class="text-slate-400" aria-hidden="true">/</li>
                <li class="font-medium text-text-secondary" aria-current="page">Edit Project</li>
            </ol>
        </nav>

        <header>
            <p class="text-sm font-medium text-[#2563EB]">Project management</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight text-text-primary sm:text-4xl">Edit project</h1>
            <p class="mt-3 max-w-xl text-sm leading-6 text-text-secondary">Update the project name without changing its identity.</p>
        </header>

        <section class="rounded-card border border-slate-200 bg-white p-5 shadow-xs sm:p-8" aria-labelledby="edit-project-form-title">
            <h2 id="edit-project-form-title" class="sr-only">Edit project form</h2>
            @include('projects._form', ['project' => $project])
        </section>
    </div>
@endsection
