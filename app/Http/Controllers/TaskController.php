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
        $status = TaskStatus::from($validated['status'] ?? TaskStatus::INCOMPLETE->value);

        $priorityService->createTask($project, $validated['name'], $status);

        return redirect()
            ->route('workspace', $this->workspaceRouteParameters(
                $project->getKey(),
                $request->input('view'),
                $request->input('filter_status')
            ))
            ->with('success', 'Task created successfully.');
    }

    public function edit(Request $request, Task $task): View
    {
        $view = $this->allowedWorkspaceView($request->query('view'));
        $statusFilter = $this->allowedTaskStatusFilter($request->query('status'));

        return view('tasks.edit', compact('task', 'view', 'statusFilter'));
    }

    public function update(
        UpdateTaskRequest $request,
        Task $task,
        TaskPriorityService $priorityService
    ): RedirectResponse {
        $validated = $request->validated();
        $view = $this->allowedWorkspaceView($request->input('view'));
        $statusFilter = $this->allowedTaskStatusFilter($request->input('filter_status'));
        $status = array_key_exists('status', $validated)
            ? TaskStatus::from($validated['status'])
            : null;

        try {
            $task = $priorityService->updateTask($task, $validated['name'], $status);
        } catch (ModelNotFoundException) {
            abort(404);
        }

        return redirect()
            ->route('workspace', $this->workspaceRouteParameters($task->project_id, $view, $statusFilter))
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(Request $request, Task $task, TaskPriorityService $priorityService): RedirectResponse
    {
        $view = $this->allowedWorkspaceView($request->input('view'));
        $statusFilter = $this->allowedTaskStatusFilter($request->input('filter_status'));

        try {
            $projectId = $task->project_id;
            $priorityService->deleteTask($task);
        } catch (ModelNotFoundException) {
            abort(404);
        }

        return redirect()
            ->route('workspace', $this->workspaceRouteParameters($projectId, $view, $statusFilter))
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
