<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida un registro de captura manual del CMI (spec 010, FR-014).
 */
final class MovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editScorecardData', $project) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['type' => ['required', 'in:alta,baja'], 'person' => ['required', 'string', 'max:120'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['type.required' => 'Indica si es una alta o una baja.', 'type.in' => 'El tipo debe ser alta o baja.', 'person.required' => 'Indica la persona.', 'person.max' => 'El nombre no puede superar 120 caracteres.', 'date.required' => 'Indica la fecha.', 'date.date_format' => 'La fecha no es válida.', 'date.before_or_equal' => 'La fecha no puede ser futura.'];
    }
}
