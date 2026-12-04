<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida la fecha de corte de una medición de valor ganado (spec 008, FR-001).
 */
final class MeasurementRequest extends FormRequest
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
        return ['cutoff_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cutoff_date.required' => 'Indica la fecha de corte.',
            'cutoff_date.date_format' => 'La fecha de corte no es válida.',
            'cutoff_date.before_or_equal' => 'La fecha de corte no puede ser futura.',
        ];
    }
}
