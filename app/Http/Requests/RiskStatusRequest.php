<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\RiskTrackingStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio de estado de un riesgo con disparador, nota y vínculos opcionales (spec 008, FR-010).
 */
final class RiskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editControl', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(RiskTrackingStatus::class)],
            'trigger' => ['nullable', 'string', 'max:300'],
            'note' => ['nullable', 'string', 'max:500'],
            'incident_id' => ['nullable', 'string', 'max:40'],
            'change_request_id' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Selecciona el nuevo estado.',
            'status.enum' => 'El estado no es válido.',
        ];
    }
}
