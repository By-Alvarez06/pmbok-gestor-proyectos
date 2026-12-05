<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Confirmación de la consolidación de lecciones (spec 009, FR-005).
 */
final class ConfirmConsolidationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editClosure', $project) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['summary' => ['required', 'string', 'max:2000']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'summary.required' => 'Indica el resumen general de lo aprendido.',
            'summary.max' => 'El resumen no puede superar los 2000 caracteres.',
        ];
    }
}
