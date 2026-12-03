<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

final class RollbackPhaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('rollbackPhase', $project) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'El retroceso excepcional exige registrar un motivo justificativo.',
            'comment.min' => 'El motivo de retroceso debe tener al menos 10 caracteres.',
            'comment.max' => 'El motivo de retroceso no debe exceder 1000 caracteres.',
        ];
    }
}
