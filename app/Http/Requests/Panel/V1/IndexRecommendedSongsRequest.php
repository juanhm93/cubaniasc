<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use Illuminate\Validation\Rule;

class IndexRecommendedSongsRequest extends PanelIndexRequest
{
    protected function filterRules(): array
    {
        return [
            'level_id' => ['nullable', 'integer', Rule::exists('levels', 'id')->withoutTrashed()],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array{level_id: int|null, is_active: bool|null, search: string|null}
     */
    public function filters(): array
    {
        $levelId = $this->validated('level_id');

        return [
            'level_id' => $levelId === null ? null : (int) $levelId,
            'is_active' => $this->validated('is_active') === null ? null : $this->boolean('is_active'),
            'search' => $this->search(),
        ];
    }
}
