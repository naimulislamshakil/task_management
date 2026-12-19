<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MoveKanbanTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_version' => ['bail', 'required', 'integer', 'min:0'],
            'columns' => ['bail', 'required', 'array', 'size:4'],
            'columns.incomplete' => ['present', 'array'],
            'columns.assigned' => ['present', 'array'],
            'columns.paused' => ['present', 'array'],
            'columns.completed' => ['present', 'array'],
            'columns.*.*' => ['bail', 'required', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $columns = $this->input('columns');

            if (! is_array($columns)) {
                return;
            }

            $allowedStatuses = array_map(
                static fn (TaskStatus $status): string => $status->value,
                TaskStatus::cases()
            );
            $unknownStatuses = array_diff(array_keys($columns), $allowedStatuses);

            if ($unknownStatuses !== []) {
                $validator->errors()->add(
                    'columns',
                    'The Kanban payload contains an unknown status column.'
                );
            }

            $taskIds = [];

            foreach ($columns as $columnTasks) {
                if (is_array($columnTasks)) {
                    $taskIds = [...$taskIds, ...$columnTasks];
                }
            }

            if (count($taskIds) !== count(array_unique($taskIds, SORT_REGULAR))) {
                $validator->errors()->add(
                    'columns',
                    'A task may appear only once across the Kanban columns.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'order_version.required' => 'Submit the current task order version.',
            'order_version.integer' => 'The task order version must be an integer.',
            'order_version.min' => 'The task order version cannot be negative.',
            'columns.required' => 'Submit all Kanban columns.',
            'columns.array' => 'Kanban columns must be an object of ordered task arrays.',
            'columns.size' => 'Submit exactly four Kanban columns.',
            'columns.*.present' => 'Every Kanban status column must be present.',
            'columns.*.array' => 'Each Kanban status column must be an ordered task array.',
            'columns.*.*.integer' => 'Task identifiers must be integers.',
            'columns.*.*.min' => 'Task identifiers must be positive.',
        ];
    }
}
