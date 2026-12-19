@php
    $isEdit = isset($project);
    $formAction = $isEdit ? route('projects.update', $project) : route('projects.store');
@endphp

<form action="{{ $formAction }}" method="POST" class="space-y-6" data-disable-on-submit>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <label for="project-name" class="block text-sm font-semibold text-text-primary">Project name</label>
        <input
            id="project-name"
            name="name"
            type="text"
            value="{{ old('name', $project->name ?? '') }}"
            maxlength="255"
            required
            @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
            class="mt-2 block min-h-11 w-full rounded-input border border-border bg-surface px-3 py-2.5 text-sm text-text-primary shadow-xs outline-none transition placeholder:text-text-secondary/70 focus:border-primary focus:ring-2 focus:ring-primary/20"
            placeholder="e.g. Website Redesign"
        >
        <p class="mt-2 text-sm text-text-secondary">Use a unique name up to 255 characters.</p>
        <x-form-error field="name" />
    </div>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a
            href="{{ route('projects.index') }}"
            class="inline-flex min-h-11 items-center justify-center rounded-input border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
        >
            Cancel
        </a>
        <button
            type="submit"
            class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
        >
            {{ $isEdit ? 'Save changes' : 'Create project' }}
        </button>
    </div>
</form>
