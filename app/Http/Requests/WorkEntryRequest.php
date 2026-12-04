<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use App\Services\BaselineService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Valida el registro de horas y costo real de una tarea (spec 007, FR-004).
 */
final class WorkEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editExecution', $project) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'task_id' => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'max:80'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'hours' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'cost' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'member_id' => ['nullable', 'string', 'max:80'],
            'member_name' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasId = trim((string) $this->input('member_id')) !== '';
                $hasName = trim((string) $this->input('member_name')) !== '';
                if ($hasId || $hasName || $validator->errors()->has('member_id')) {
                    return;
                }

                $project = $this->route('project');
                $hasTeam = $project instanceof Project && app(BaselineService::class)->team($project) !== [];
                $validator->errors()->add($hasTeam ? 'member_id' : 'member_name', 'Indica la persona que realizó el trabajo.');
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.before_or_equal' => 'La fecha del trabajo no puede ser futura.',
            'hours.gt' => 'Las horas deben ser mayores que cero.',
            'cost.min' => 'El costo no puede ser negativo.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'task_id' => 'tarea',
            'date' => 'fecha',
            'hours' => 'horas',
            'cost' => 'costo',
            'member_id' => 'persona',
            'member_name' => 'persona',
            'note' => 'nota',
        ];
    }
}
