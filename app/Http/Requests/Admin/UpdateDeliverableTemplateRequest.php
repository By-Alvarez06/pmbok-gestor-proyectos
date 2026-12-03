<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\PerformanceDomain;
use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateDeliverableTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        return $template instanceof PhaseDeliverableTemplate
            && ($this->user()?->can('update', $template) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        if (is_string($code)) {
            $this->merge(['code' => mb_strtolower(trim($code))]);
        }

        $this->merge([
            'is_required' => $this->boolean('is_required'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $template = $this->route('template');
        $templateId = $template instanceof PhaseDeliverableTemplate ? (string) $template->getKey() : null;

        return [
            'code' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9\-]+$/',
                Rule::unique('mongodb.phase_deliverable_templates', 'code')->ignore($templateId, '_id'),
            ],
            'phase' => ['required', 'string', Rule::in(ProjectPhase::values())],
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'performance_domains' => ['required', 'array', 'min:1'],
            'performance_domains.*' => ['required', 'string', Rule::in(PerformanceDomain::values())],
            'is_required' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código del entregable es obligatorio.',
            'code.regex' => 'El código solo puede contener letras minúsculas, números y guiones.',
            'code.unique' => 'Ya existe una plantilla registrada con ese código.',
            'phase.required' => 'Selecciona la fase a la que pertenece el entregable.',
            'phase.in' => 'La fase seleccionada no es válida.',
            'name.required' => 'El nombre del entregable es obligatorio.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'performance_domains.required' => 'Debes seleccionar al menos un dominio de desempeño PMBOK 7.',
            'performance_domains.min' => 'Debes seleccionar al menos un dominio de desempeño PMBOK 7.',
            'performance_domains.*.in' => 'Alguno de los dominios PMBOK 7 seleccionados no es válido.',
            'sort_order.required' => 'El orden de presentación es obligatorio.',
            'sort_order.min' => 'El orden de presentación debe ser al menos 1.',
        ];
    }
}
