<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Exceptions\StaleTaskOrderException;
use App\Http\Requests\MoveKanbanTasksRequest;
use App\Http\Requests\ReorderTasksRequest;
use App\Http\Requests\SearchTasksRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskPriorityService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $projects = Project::query()
            ->withCount('tasks')
            ->orderBy('id')
            ->get();
        $projectFilter = $this->validatedProjectFilter($request->query('project'), $projects);
        $status = $request->query('status');

        abort_unless(
            $status === null
                || $status === ''
                || (is_string($status) && ($status === 'all' || TaskStatus::tryFrom($status) !== null)),
            422
        );

        $statusFilter = $this->allowedTaskStatusFilter($request->query('status'));

        $tasks = Task::query()
            ->with('project:id,name')
            ->when($projectFilter !== null, fn ($query) => $query->where('project_id', $projectFilter))
            ->when(
                $statusFilter !== 'all',
                fn ($query) => $query->where('status', $statusFilter)
            )
            ->orderBy('project_id')
            ->orderBy('priority')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('tasks.all', compact('projects', 'tasks', 'projectFilter', 'statusFilter'));
    }

    public function edit(Request $request, Task $task): View
    {
        $view = $this->allowedWorkspaceView($request->query('view'));
        $statusFilter = $this->allowedTaskStatusFilter($request->query('status'));
        $workspaceMode = $this->allowedWorkspaceMode($request->query('workspace'));

        return view('tasks.edit', compact('task', 'view', 'statusFilter', 'workspaceMode'));
    }

    private function validatedProjectFilter(mixed $projectId, iterable $projects): ?int
    {
        if ($projectId === null || $projectId === '') {
            return null;
        }

        abort_unless(
            is_string($projectId) && ctype_digit($projectId) && (int) $projectId > 0,
            422
        );

        $projectId = (int) $projectId;

        abort_unless(
            collect($projects)->contains(fn (Project $project): bool => (int) $project->getKey() === $projectId),
            404
        );

        return $projectId;
    }

    public function search(SearchTasksRequest $request): JsonResponse
    {
        $query = $request->validated('q') ?? '';

        if ($query === '') {
            return response()->json(['results' => []]);
        }

        $tasks = Task::query()
            ->with('project:id,name')
            ->where('name', 'like', "%{$query}%")
            ->orderBy('project_id')
            ->orderBy('priority')
            ->orderBy('id')
            ->limit(20)
            ->get();

        return response()->json([
            'results' => $tasks->map(static fn (Task $task): array => [
                'id' => $task->id,
                'name' => $task->name,
                'status' => $task->status->value,
                'priority' => $task->priority,
                'project_id' => $task->project_id,
                'project_name' => $task->project->name,
            ])->values(),
        ]);
    }

    public function store(StoreTaskRequest $request, TaskPriorityService $priorityService): RedirectResponse
    {
        $validated = $request->validated();
        $project = Project::query()->findOrFail((int) $validated['project_id']);

        return $this->storeTaskForProject($request, $priorityService, $project, $validated);
    }

    public function storeForProject(
        StoreTaskRequest $request,
        Project $project,
        TaskPriorityService $priorityService
    ): RedirectResponse {
        $validated = $request->validated();

        if ((int) $validated['project_id'] !== (int) $project->getKey()) {
            return back()
                ->withInput()
                ->withErrors(['project_id' => 'The selected project does not match this workspace.']);
        }

        return $this->storeTaskForProject($request, $priorityService, $project, $validated, true);
    }

    private function storeTaskForProject(
        StoreTaskRequest $request,
        TaskPriorityService $priorityService,
        Project $project,
        array $validated,
        bool $dedicatedWorkspace = false
    ): RedirectResponse {
        $status = TaskStatus::from($validated['status'] ?? TaskStatus::INCOMPLETE->value);

        $priorityService->createTask(
            $project,
            $validated['name'],
            $status,
            $validated['description'] ?? null
        );

        $workspaceMode = $dedicatedWorkspace
            ? 'project'
            : $this->allowedWorkspaceMode($request->input('workspace'));

        return $this->redirectToTaskWorkspace(
            $project->getKey(),
            $request->input('view'),
            $request->input('filter_status'),
            $workspaceMode,
            $request->input('filter_project')
        )
            ->with('success', 'Task created successfully.');
    }

    public function update(
        UpdateTaskRequest $request,
        Task $task,
        TaskPriorityService $priorityService
    ): RedirectResponse {
        $validated = $request->validated();
        $view = $this->allowedWorkspaceView($request->input('view'));
        $statusFilter = $this->allowedTaskStatusFilter($request->input('filter_status'));
        $workspaceMode = $this->allowedWorkspaceMode($request->input('workspace'));
        $status = array_key_exists('status', $validated)
            ? TaskStatus::from($validated['status'])
            : null;
        $descriptionProvided = array_key_exists('description', $validated);

        try {
            $task = $priorityService->updateTask(
                $task,
                $validated['name'],
                $status,
                $descriptionProvided ? $validated['description'] : null,
                $descriptionProvided
            );
        } catch (ModelNotFoundException) {
            abort(404);
        }

        return $this->redirectToTaskWorkspace(
            $task->project_id,
            $view,
            $statusFilter,
            $workspaceMode,
            $request->input('filter_project')
        )
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(Request $request, Task $task, TaskPriorityService $priorityService): RedirectResponse
    {
        $view = $this->allowedWorkspaceView($request->input('view'));
        $statusFilter = $this->allowedTaskStatusFilter($request->input('filter_status'));
        $workspaceMode = $this->allowedWorkspaceMode($request->input('workspace'));

        try {
            $projectId = $task->project_id;
            $priorityService->deleteTask($task);
        } catch (ModelNotFoundException) {
            abort(404);
        }

        return $this->redirectToTaskWorkspace(
            $projectId,
            $view,
            $statusFilter,
            $workspaceMode,
            $request->input('filter_project')
        )
            ->with('success', 'Task deleted successfully.');
    }

    public function reorder(
        ReorderTasksRequest $request,
        Project $project,
        TaskPriorityService $priorityService
    ): JsonResponse {
        try {
            $result = $priorityService->reorderTasks(
                $project,
                $request->validated('task_ids'),
                (int) $request->validated('order_version')
            );
        } catch (StaleTaskOrderException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'order_version' => $exception->currentOrderVersion,
            ], 409);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => [
                    'task_ids' => [$exception->getMessage()],
                ],
            ], 422);
        }

        return response()->json($result);
    }

    public function moveKanban(
        MoveKanbanTasksRequest $request,
        Project $project,
        TaskPriorityService $priorityService
    ): JsonResponse {
        try {
            $result = $priorityService->moveKanbanTasks(
                $project,
                $request->validated('columns'),
                (int) $request->validated('order_version')
            );
        } catch (StaleTaskOrderException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'order_version' => $exception->currentOrderVersion,
            ], 409);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => [
                    'columns' => [$exception->getMessage()],
                ],
            ], 422);
        }

        return response()->json($result);
    }

    private function allowedWorkspaceView(mixed $view): string
    {
        return is_string($view) && in_array($view, ['board', 'list'], true)
            ? $view
            : 'board';
    }

    private function allowedWorkspaceMode(mixed $workspace): string
    {
        return is_string($workspace) && in_array($workspace, ['project', 'all'], true)
            ? $workspace
            : 'legacy';
    }

    private function redirectToTaskWorkspace(
        int $projectId,
        mixed $view,
        mixed $statusFilter,
        mixed $workspaceMode,
        mixed $filterProject = null
    ): RedirectResponse {
        $workspaceMode = $this->allowedWorkspaceMode($workspaceMode);

        if ($workspaceMode === 'project') {
            return redirect()->route(
                'projects.tasks.workspace',
                $this->workspaceRouteParameters($projectId, $view, $statusFilter)
            );
        }

        if ($workspaceMode === 'all') {
            $parameters = [];

            if (is_string($filterProject) && ctype_digit($filterProject) && (int) $filterProject > 0) {
                $parameters['project'] = (int) $filterProject;
            }

            $statusFilter = $this->allowedTaskStatusFilter($statusFilter);

            if ($statusFilter !== 'all') {
                $parameters['status'] = $statusFilter;
            }

            return redirect()->route('tasks.index', $parameters);
        }

        return redirect()->route(
            'workspace',
            $this->workspaceRouteParameters($projectId, $view, $statusFilter)
        );
    }

    private function workspaceRouteParameters(int $projectId, mixed $view, mixed $statusFilter = 'all'): array
    {
        $parameters = ['project' => $projectId];

        if ($this->allowedWorkspaceView($view) === 'list') {
            $parameters['view'] = 'list';

            $statusFilter = $this->allowedTaskStatusFilter($statusFilter);

            if ($statusFilter !== 'all') {
                $parameters['status'] = $statusFilter;
            }
        }

        return $parameters;
    }

    private function allowedTaskStatusFilter(mixed $status): string
    {
        return is_string($status)
            && ($status === 'all' || TaskStatus::tryFrom($status) !== null)
            ? $status
            : 'all';
    }
}
