<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
        ]);
    }

    public function rules(): array
    {
        return [
            'project_id' => ['bail', 'required', 'integer', 'min:1', 'exists:projects,id'],
            'name' => ['bail', 'required', 'string', 'max:255'],
            'status' => ['sometimes', 'bail', 'required', 'string', Rule::enum(TaskStatus::class)],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'project_id.required' => 'Choose a project for this task.',
            'project_id.exists' => 'Choose an existing project.',
            'name.required' => 'Enter a task name.',
            'name.max' => 'Task names may not exceed 255 characters.',
            'description.max' => 'Task descriptions may not exceed 5,000 characters.',
        ];
    }
}
