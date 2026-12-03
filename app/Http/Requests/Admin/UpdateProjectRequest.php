<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Project;

final class UpdateProjectRequest extends ProjectFormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('update', $project) ?? false);
    }

    protected function ignoredProjectId(): ?string
    {
        $project = $this->route('project');

        return $project instanceof Project ? (string) $project->getKey() : null;
    }
}
