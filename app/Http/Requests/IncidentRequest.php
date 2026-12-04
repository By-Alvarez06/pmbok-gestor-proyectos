<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\IncidentPriority;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida el alta y la edición de un incidente (spec 007, FR-006).
 */
final class IncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editExecution', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:1000'],
            'priority' => ['required', Rule::enum(IncidentPriority::class)],
            'owner' => ['required', 'string', 'max:160'],
            'task_id' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['title' => 'título', 'description' => 'descripción', 'priority' => 'prioridad', 'owner' => 'responsable', 'task_id' => 'tarea'];
    }
}
