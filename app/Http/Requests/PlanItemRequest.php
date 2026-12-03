<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PlanSection;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Services\ProjectPlanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Valida un elemento de cualquier sección del plan con las reglas que declara `PlanSection`.
 */
final class PlanItemRequest extends FormRequest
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
        return $this->section()->rules($this->plan());
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $item = $this->route('item');
                $errors = app(ProjectPlanService::class)->crossErrors($this->section(), $this->plan(), $this->all(), is_string($item) ? $item : null);
                foreach ($errors as $field => $message) {
                    $validator->errors()->add($field, $message);
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];
        foreach ($this->section()->fields($this->plan()) as $field) {
            $names[$field['name']] = mb_strtolower($field['label']);
        }

        return $names;
    }

    private function section(): PlanSection
    {
        $section = $this->route('section');

        return $section instanceof PlanSection ? $section : PlanSection::from((string) $section);
    }

    private function plan(): ProjectPlan
    {
        /** @var Project $project */
        $project = $this->route('project');

        return app(ProjectPlanService::class)->planOrEmpty($project);
    }
}
