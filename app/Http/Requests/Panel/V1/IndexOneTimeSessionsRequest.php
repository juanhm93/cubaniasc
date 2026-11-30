<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use Illuminate\Validation\Rule;

class IndexOneTimeSessionsRequest extends PanelIndexRequest
{
    public const TYPES = ['workshop', 'private_class', 'event'];

    protected function filterRules(): array
    {
        return [
            'type' => ['nullable', 'string', Rule::in(self::TYPES)],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array{type: string|null, is_active: bool|null, search: string|null}
     */
    public function filters(): array
    {
        $type = $this->validated('type');

        return [
            'type' => is_string($type) ? $type : null,
            'is_active' => $this->validated('is_active') === null ? null : $this->boolean('is_active'),
            'search' => $this->search(),
        ];
    }
}
