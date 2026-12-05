<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida la decisión del cliente sobre un entregable presentado (spec 007, FR-007).
 */
final class AcceptanceDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editDeliverables', $project) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:aceptado,rechazado'],
            'decided_by' => ['required', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:500', 'required_if:decision,rechazado'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Indica si el cliente acepta o rechaza el entregable.',
            'decision.in' => 'La decisión del cliente debe ser aceptado o rechazado.',
            'decided_by.required' => 'Indica quién decidió en nombre del cliente.',
            'note.required_if' => 'Indica el motivo del rechazo.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['decision' => 'decisión', 'decided_by' => 'persona que decide', 'note' => 'nota'];
    }
}
