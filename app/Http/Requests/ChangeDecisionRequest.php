<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Decisión del Superadmin sobre una solicitud de cambio (spec 008, FR-006).
 */
final class ChangeDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('decideChange', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['aprobada', 'rechazada'])],
            'note' => [Rule::requiredIf($this->input('decision') === 'rechazada'), 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Selecciona aprobar o rechazar.',
            'decision.in' => 'La decisión no es válida.',
            'note.required' => 'Indica el motivo del rechazo.',
        ];
    }
}
