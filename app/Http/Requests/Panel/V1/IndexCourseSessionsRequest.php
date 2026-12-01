<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use App\Http\Requests\Panel\V1\Concerns\AuthorizesRouteCourse;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexCourseSessionsRequest extends FormRequest
{
    use AuthorizesRouteCourse;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.PanelIndexRequest::MAX_PER_PAGE],
        ];
    }

    public function perPage(): int
    {
        return (int) $this->validated('per_page', PanelIndexRequest::DEFAULT_PER_PAGE);
    }
}
