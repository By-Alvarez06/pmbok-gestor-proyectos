<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\PhaseDeliverableTemplate;

final class StoreDeliverableTemplateRequest extends DeliverableTemplateFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PhaseDeliverableTemplate::class) ?? false;
    }
}
