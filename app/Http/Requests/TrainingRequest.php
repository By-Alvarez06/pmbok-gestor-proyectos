<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida un registro de captura manual del CMI (spec 010, FR-014).
 */
final class TrainingRequest extends FormRequest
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
        return ['hours' => ['required', 'numeric', 'gt:0', 'max:1000'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'description' => ['required', 'string', 'max:200']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['hours.required' => 'Indica las horas de capacitación.', 'hours.numeric' => 'Las horas deben ser un número.', 'hours.gt' => 'Las horas deben ser mayores que cero.', 'hours.max' => 'Las horas no pueden superar 1000.', 'date.required' => 'Indica la fecha.', 'date.date_format' => 'La fecha no es válida.', 'date.before_or_equal' => 'La fecha no puede ser futura.', 'description.required' => 'Describe la capacitación.', 'description.max' => 'La descripción no puede superar 200 caracteres.'];
    }
}
