<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'task_ids' => ['bail', 'required', 'array', 'min:1'],
            'task_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],
            'order_version' => ['bail', 'required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'task_ids.required' => 'Submit the complete task order.',
            'task_ids.array' => 'Task order must be an array.',
            'task_ids.min' => 'Submit at least one task.',
            'task_ids.*.distinct' => 'A task may appear only once in an order.',
            'task_ids.*.integer' => 'Task identifiers must be integers.',
            'task_ids.*.min' => 'Task identifiers must be positive.',
            'order_version.required' => 'Submit the current task order version.',
            'order_version.integer' => 'The task order version must be an integer.',
            'order_version.min' => 'The task order version cannot be negative.',
        ];
    }
}
