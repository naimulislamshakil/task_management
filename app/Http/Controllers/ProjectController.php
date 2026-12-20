<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function workspace(Request $request, ?Project $project = null): View
    {
        $view = $this->allowedWorkspaceView($request->query('view'));
        $statusFilter = $this->validatedStatusFilter($request->query('status'));
        $dedicatedWorkspace = $project !== null;
        $projects = Project::query()
            ->withCount('tasks')
            ->orderBy('id')
            ->get();

        if ($project !== null) {
            $selectedProject = $projects->firstWhere('id', $project->getKey());
            abort_unless($selectedProject !== null, 404);
        } elseif ($request->has('project')) {
            $projectId = $request->query('project');

            abort_unless(
                is_string($projectId) && ctype_digit($projectId) && (int) $projectId > 0,
                404
            );

            $selectedProject = $projects->firstWhere('id', (int) $projectId);
            abort_unless($selectedProject !== null, 404);
        } else {
            $selectedProject = $projects->first();
        }

        $selectedProject?->load('tasks');
        $workspaceTasks = $selectedProject?->tasks ?? collect();

        if ($statusFilter !== 'all') {
            $workspaceTasks = $workspaceTasks
                ->filter(fn ($task): bool => $task->status->value === $statusFilter)
                ->values();
        }

        return view('welcome', compact(
            'projects',
            'selectedProject',
            'view',
            'statusFilter',
            'workspaceTasks',
            'dedicatedWorkspace'
        ));
    }

    public function index(): View
    {
        $projects = Project::query()
            ->withCount('tasks')
            ->orderBy('id')
            ->get();

        return view('projects.index', compact('projects'));
    }

    public function create(): View
    {
        return view('projects.create');
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        try {
            Project::query()->create($request->validated());
        } catch (QueryException $exception) {
            if (! $this->isDuplicateProjectNameException($exception)) {
                throw $exception;
            }

            return back()
                ->withInput()
                ->withErrors(['name' => 'A project with this name already exists.']);
        }

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project created successfully.');
    }

    public function edit(Project $project): View
    {
        return view('projects.edit', compact('project'));
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        try {
            $project->update($request->validated());
        } catch (QueryException $exception) {
            if (! $this->isDuplicateProjectNameException($exception)) {
                throw $exception;
            }

            return back()
                ->withInput()
                ->withErrors(['name' => 'A project with this name already exists.']);
        }

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project updated successfully.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        try {
            $deleted = DB::transaction(function () use ($project): bool {
                $lockedProject = Project::query()
                    ->whereKey($project->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedProject->tasks()->exists()) {
                    return false;
                }

                $lockedProject->delete();

                return true;
            }, 3);
        } catch (ModelNotFoundException) {
            abort(404);
        } catch (QueryException $exception) {
            if (! $this->isForeignKeyRestrictionException($exception)) {
                throw $exception;
            }

            $deleted = false;
        }

        if (! $deleted) {
            return back()->with('error', 'This project cannot be deleted while it contains tasks.');
        }

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project deleted successfully.');
    }

    private function isDuplicateProjectNameException(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23000'
            && (int) ($exception->errorInfo[1] ?? 0) === 1062
            && str_contains($exception->getMessage(), 'projects_name_unique');
    }

    private function isForeignKeyRestrictionException(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23000'
            && (int) ($exception->errorInfo[1] ?? 0) === 1451;
    }

    private function allowedWorkspaceView(mixed $view): string
    {
        return is_string($view) && in_array($view, ['board', 'list'], true)
            ? $view
            : 'board';
    }

    private function validatedStatusFilter(mixed $status): string
    {
        if ($status === null || $status === '') {
            return 'all';
        }

        abort_unless(
            is_string($status) && ($status === 'all' || TaskStatus::tryFrom($status) !== null),
            422
        );

        return $status;
    }
}
