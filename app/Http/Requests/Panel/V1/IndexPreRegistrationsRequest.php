<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

class IndexPreRegistrationsRequest extends PanelIndexRequest
{
    protected function filterRules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Only this pre-registration (the link of the new pre-registration notification).
     */
    public function preRegistrationId(): ?int
    {
        $id = $this->validated('id');

        return $id === null ? null : (int) $id;
    }
}
