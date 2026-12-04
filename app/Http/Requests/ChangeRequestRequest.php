<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ChangeRequestType;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos básicos de una solicitud de cambio (spec 008, FR-004 y FR-005).
 */
final class ChangeRequestRequest extends FormRequest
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
            'type' => [$this->isMethod('PUT') ? 'nullable' : 'required', Rule::enum(ChangeRequestType::class)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'justification' => ['required', 'string', 'max:2000'],
            'impact_scope' => ['nullable', 'string', 'max:1000'],
            'impact_schedule' => ['nullable', 'string', 'max:1000'],
            'impact_cost' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Selecciona el tipo de solicitud.',
            'type.enum' => 'El tipo de solicitud no es válido.',
            'title.required' => 'Indica el título de la solicitud.',
            'description.required' => 'Describe el cambio solicitado.',
            'justification.required' => 'Indica la justificación del cambio.',
        ];
    }
}
