<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

class IndexCoursesRequest extends PanelIndexRequest
{
    protected function filterRules(): array
    {
        return [
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array{is_active: bool|null, search: string|null}
     */
    public function filters(): array
    {
        return [
            'is_active' => $this->validated('is_active') === null ? null : $this->boolean('is_active'),
            'search' => $this->search(),
        ];
    }
}
