<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use App\Services\BaselineService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Valida el alta y la edición de una tarea de ejecución (spec 007, FR-001).
 */
final class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editExecution', $project) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $source = $this->input('source');
        [$type, $id] = is_string($source) && str_contains($source, ':') ? explode(':', $source, 2) : [null, null];

        $this->merge(['source_type' => $type, 'source_id' => $id]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'source' => ['nullable', 'string', 'max:80'],
            'source_type' => ['nullable', 'string', 'in:activity,scope'],
            'source_id' => ['nullable', 'string', 'max:80'],
            'assignee_id' => ['nullable', 'string', 'max:80'],
            'assignee_name' => ['nullable', 'string', 'max:160'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'progress' => ['nullable', 'integer', 'between:0,99'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasId = trim((string) $this->input('assignee_id')) !== '';
                $hasName = trim((string) $this->input('assignee_name')) !== '';
                if ($hasId || $hasName || $validator->errors()->has('assignee_id')) {
                    return;
                }

                $project = $this->route('project');
                $hasTeam = $project instanceof Project && app(BaselineService::class)->team($project) !== [];
                $validator->errors()->add($hasTeam ? 'assignee_id' : 'assignee_name', 'Indica el responsable de la tarea.');
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
            'progress' => 'avance',
            'assignee_id' => 'responsable',
            'assignee_name' => 'responsable',
        ];
    }
}
