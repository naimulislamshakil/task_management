<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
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
        /** @var Project|string|null $project */
        $project = $this->route('project');
        $projectId = $project instanceof Project ? $project->getKey() : $project;

        return [
            'name' => [
                'bail',
                'required',
                'string',
                'max:255',
                Rule::unique('projects', 'name')->ignore($projectId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Enter a project name.',
            'name.max' => 'Project names may not exceed 255 characters.',
            'name.unique' => 'A project with this name already exists.',
        ];
    }
}
