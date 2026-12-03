<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

final class ReviewPhaseTransitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('reviewPhaseTransition', $project) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'Debes registrar un comentario o motivo para la decisión de fase.',
            'comment.min' => 'El comentario de decisión debe tener al menos 5 caracteres.',
            'comment.max' => 'El comentario de decisión no debe exceder 1000 caracteres.',
        ];
    }
}
