<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\PhaseDeliverableTemplate;

final class UpdateDeliverableTemplateRequest extends DeliverableTemplateFormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        return $template instanceof PhaseDeliverableTemplate
            && ($this->user()?->can('update', $template) ?? false);
    }

    protected function ignoredTemplateId(): ?string
    {
        $template = $this->route('template');

        return $template instanceof PhaseDeliverableTemplate ? (string) $template->getKey() : null;
    }
}
