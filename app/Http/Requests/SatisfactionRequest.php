<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida un registro de captura manual del CMI (spec 010, FR-014).
 */
final class SatisfactionRequest extends FormRequest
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
        return ['score' => ['required', 'integer', 'between:1,5'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'comment' => ['nullable', 'string', 'max:500']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['score.required' => 'Indica la puntuación de 1 a 5.', 'score.between' => 'La puntuación debe estar entre 1 y 5.', 'score.integer' => 'La puntuación debe ser un número entero.', 'date.required' => 'Indica la fecha.', 'date.date_format' => 'La fecha no es válida.', 'date.before_or_equal' => 'La fecha no puede ser futura.', 'comment.max' => 'El comentario no puede superar 500 caracteres.'];
    }
}
