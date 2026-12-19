<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskPriorityService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function store(StoreTaskRequest $request, TaskPriorityService $priorityService): RedirectResponse
    {
        $validated = $request->validated();
        $project = Project::query()->findOrFail((int) $validated['project_id']);

        $priorityService->createTask($project, $validated['name']);

        return redirect()
            ->route('workspace', ['project' => $project->getKey()])
            ->with('success', 'Task created successfully.');
    }

    public function edit(Task $task): View
    {
        return view('tasks.edit', compact('task'));
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return redirect()
            ->route('workspace', ['project' => $task->project_id])
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(Task $task, TaskPriorityService $priorityService): RedirectResponse
    {
        try {
            $projectId = $task->project_id;
            $priorityService->deleteTask($task);
        } catch (ModelNotFoundException) {
            abort(404);
        }

        return redirect()
            ->route('workspace', ['project' => $projectId])
            ->with('success', 'Task deleted successfully.');
    }
}
