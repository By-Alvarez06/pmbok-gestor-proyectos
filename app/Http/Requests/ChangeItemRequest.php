<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PlanSection;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Un cambio propuesto dentro de una solicitud (spec 008, FR-004).
 */
final class ChangeItemRequest extends FormRequest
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
            'op' => ['required', Rule::in(['add', 'update', 'remove'])],
            'item_id' => ['nullable', 'string', 'max:40'],
            'code' => ['nullable', 'string', 'max:30'],
            'name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'priority' => ['nullable', Rule::in(array_keys(PlanSection::PRIORITIES))],
            'category' => ['nullable', Rule::in(array_keys(PlanSection::BUDGET_CATEGORIES))],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'op.required' => 'Selecciona la operación.',
            'op.in' => 'La operación no es válida.',
            'amount.numeric' => 'El monto debe ser un número.',
            'amount.min' => 'El monto no puede ser negativo.',
            'start_date.date_format' => 'La fecha de inicio no es válida.',
            'end_date.date_format' => 'La fecha de fin no es válida.',
            'priority.in' => 'La prioridad no es válida.',
            'category.in' => 'La categoría no es válida.',
        ];
    }
}
