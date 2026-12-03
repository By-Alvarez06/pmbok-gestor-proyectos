<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RecordSponsorDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('recordSponsorDecision', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['aprobar', 'devolver'])],
            'version' => ['required', 'integer', 'min:1'],
            'sponsor_name' => ['required', 'string', 'max:160'],
            'decided_on' => ['required', 'date', 'before_or_equal:today'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decided_on.before_or_equal' => 'La fecha de la decisión no puede ser futura.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision' => 'decisión',
            'sponsor_name' => 'nombre del sponsor',
            'decided_on' => 'fecha de la decisión',
            'comment' => $this->input('decision') === 'devolver' ? 'motivo de la devolución' : 'comentario',
        ];
    }
}
