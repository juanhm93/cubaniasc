<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use Illuminate\Validation\Rule;

class IndexEnrollmentsRequest extends PanelIndexRequest
{
    protected function filterRules(): array
    {
        return [
            'course_id' => ['nullable', 'integer', 'min:1'],
            'level_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
        ];
    }

    /**
     * @return array{course_id: int|null, level_id: int|null, status: string|null, search: string|null}
     */
    public function filters(): array
    {
        $courseId = $this->validated('course_id');
        $levelId = $this->validated('level_id');
        $status = $this->validated('status');

        return [
            'course_id' => $courseId === null ? null : (int) $courseId,
            'level_id' => $levelId === null ? null : (int) $levelId,
            'status' => is_string($status) ? $status : null,
            'search' => $this->search(),
        ];
    }
}
