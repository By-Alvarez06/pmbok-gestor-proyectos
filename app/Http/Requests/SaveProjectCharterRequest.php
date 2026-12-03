<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

final class SaveProjectCharterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editCharter', $project) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'confirm_void_approval' => $this->boolean('confirm_void_approval'),
        ]);
    }

    /**
     * Todos los campos de contenido son opcionales: el acta puede guardarse como borrador (FR-003).
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $longText = ['nullable', 'string', 'max:2000'];

        return [
            'version' => ['nullable', 'integer', 'min:1'],
            'objective' => $longText,
            'success_criteria' => $longText,
            'business_case' => $longText,
            'high_level_scope' => $longText,
            'milestones' => $longText,
            'high_level_risks' => $longText,
            'assumptions' => $longText,
            'constraints' => $longText,
            'preliminary_budget' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'preliminary_start_date' => ['nullable', 'date'],
            'preliminary_end_date' => ['nullable', 'date', 'after_or_equal:preliminary_start_date'],
            'sponsor_name' => ['nullable', 'string', 'max:160'],
            'sponsor_title' => ['nullable', 'string', 'max:160'],
            'confirm_void_approval' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.max' => 'El texto supera la longitud máxima permitida (:max caracteres).',
            'preliminary_budget.numeric' => 'El presupuesto preliminar debe ser un número.',
            'preliminary_budget.min' => 'El presupuesto preliminar no puede ser negativo.',
            'preliminary_budget.decimal' => 'El presupuesto preliminar admite como máximo 2 decimales.',
            'preliminary_start_date.date' => 'Ingresa una fecha de inicio válida.',
            'preliminary_end_date.date' => 'Ingresa una fecha de fin válida.',
            'preliminary_end_date.after_or_equal' => 'La fecha de fin preliminar no puede ser anterior a la de inicio.',
        ];
    }
}
