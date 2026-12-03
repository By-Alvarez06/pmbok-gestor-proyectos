<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Project;
use App\Rules\ActiveManagerRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('update', $project) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        if (is_string($code)) {
            $this->merge(['code' => mb_strtoupper(trim($code))]);
        }

        $budget = $this->input('planned_budget');
        if ($budget === '') {
            $this->merge(['planned_budget' => null]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $projectId = $project instanceof Project ? (string) $project->getKey() : null;

        return [
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('mongodb.projects', 'code')->ignore($projectId, '_id'),
            ],
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'manager_id' => ['required', 'string', new ActiveManagerRule],
            'summary' => ['nullable', 'string', 'max:500'],
            'planned_start_date' => ['nullable', 'date'],
            'planned_budget' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código del proyecto es obligatorio.',
            'code.max' => 'El código no debe exceder 32 caracteres.',
            'code.unique' => 'Ya existe un proyecto registrado con ese código.',
            'name.required' => 'El nombre del proyecto es obligatorio.',
            'name.min' => 'El nombre del proyecto debe tener al menos 3 caracteres.',
            'name.max' => 'El nombre del proyecto no debe exceder 160 caracteres.',
            'manager_id.required' => 'Debes seleccionar un gerente responsable.',
            'summary.max' => 'El resumen ejecutivo no debe exceder 500 caracteres.',
            'planned_start_date.date' => 'La fecha preliminar de inicio no es válida.',
            'planned_budget.numeric' => 'El presupuesto preliminar debe ser numérico.',
            'planned_budget.min' => 'El presupuesto preliminar no puede ser negativo.',
        ];
    }
}
