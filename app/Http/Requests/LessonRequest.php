<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lección aprendida (spec 008, FR-009). Se escribe con `editLessons`: Ejecución, Seguimiento y control y Cierre.
 */
final class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('editLessons', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', Rule::enum(LessonCategory::class)],
            'domain' => ['nullable', Rule::enum(PerformanceDomain::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Indica el título de la lección.',
            'description.required' => 'Describe la lección aprendida.',
            'category.required' => 'Selecciona la categoría.',
            'category.enum' => 'La categoría no es válida.',
            'domain.enum' => 'El dominio no es válido.',
        ];
    }
}
