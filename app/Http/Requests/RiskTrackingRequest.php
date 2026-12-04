<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Riesgo nuevo surgido durante el proyecto (spec 008, FR-010).
 */
final class RiskTrackingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editControl', $project) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:500'],
            'probability' => ['required', 'integer', 'between:1,5'],
            'impact' => ['required', 'integer', 'between:1,5'],
            'response' => ['nullable', 'string', 'max:500'],
            'owner' => ['nullable', 'string', 'max:100'],
            'trigger' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'Describe el riesgo.',
            'probability.required' => 'Indica la probabilidad (1 a 5).',
            'probability.integer' => 'La probabilidad debe ser un número entero.',
            'probability.between' => 'La probabilidad debe estar entre 1 y 5.',
            'impact.required' => 'Indica el impacto (1 a 5).',
            'impact.integer' => 'El impacto debe ser un número entero.',
            'impact.between' => 'El impacto debe estar entre 1 y 5.',
        ];
    }
}
