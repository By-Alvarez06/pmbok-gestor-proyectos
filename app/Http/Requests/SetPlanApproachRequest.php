<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\DevelopmentApproach;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SetPlanApproachRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editPlan', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'approach' => ['required', Rule::enum(DevelopmentApproach::class)],
            'approach_rationale' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['approach' => 'enfoque', 'approach_rationale' => 'justificación del enfoque'];
    }
}
