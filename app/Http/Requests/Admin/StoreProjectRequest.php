<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Project;

final class StoreProjectRequest extends ProjectFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }
}
