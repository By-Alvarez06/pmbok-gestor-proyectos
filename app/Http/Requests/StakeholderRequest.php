<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\InfluenceLevel;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Services\StakeholderService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StakeholderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('manage', $project) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['confirm_duplicate' => $this->boolean('confirm_duplicate')]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'role' => ['required', 'string', 'max:160'],
            'organization' => ['nullable', 'string', 'max:160'],
            'contact' => ['nullable', 'string', 'max:160'],
            'power' => ['required', Rule::enum(InfluenceLevel::class)],
            'interest' => ['required', Rule::enum(InfluenceLevel::class)],
            'engagement_strategy' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'confirm_duplicate' => ['boolean'],
        ];
    }

    /**
     * Aviso de posible duplicado: advierte sin impedir (research R11).
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->boolean('confirm_duplicate')) {
                    return;
                }

                /** @var Project $project */
                $project = $this->route('project');
                $current = $this->route('stakeholder');
                $duplicate = app(StakeholderService::class)->findDuplicate(
                    $project,
                    (string) $this->input('name'),
                    $this->filled('organization') ? (string) $this->input('organization') : null,
                    $current instanceof Stakeholder ? (string) $current->getKey() : null,
                );

                if ($duplicate instanceof Stakeholder) {
                    $validator->errors()->add('name', 'Ya existe un interesado con este nombre y organización. Revisa la lista o marca "Registrar de todos modos".');
                    $validator->errors()->add('confirm_duplicate', 'posible_duplicado');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'role' => 'rol',
            'organization' => 'organización',
            'contact' => 'contacto',
            'power' => 'poder',
            'interest' => 'interés',
            'engagement_strategy' => 'estrategia de involucramiento',
            'notes' => 'notas',
        ];
    }
}
