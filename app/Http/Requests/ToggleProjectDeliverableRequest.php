<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

final class ToggleProjectDeliverableRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('manage', $project) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'completed' => $this->boolean('completed'),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'completed' => ['required', 'boolean'],
            'evidence_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'evidence_note.max' => 'La nota de evidencia no debe exceder 500 caracteres.',
        ];
    }
}
