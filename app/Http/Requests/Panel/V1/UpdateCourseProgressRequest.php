<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use App\Http\Requests\Panel\V1\Concerns\AuthorizesRouteCourse;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseProgressRequest extends FormRequest
{
    use AuthorizesRouteCourse;

    /**
     * Only figures of the course's current level can be marked.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'level_content_id' => [
                'required',
                'integer',
                Rule::exists('level_contents', 'id')
                    ->where('level_id', $this->routeCourse()->level_id)
                    ->withoutTrashed(),
            ],
            'covered' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'level_content_id.exists' => 'La figura no pertenece al nivel actual del curso.',
        ];
    }

    public function levelContentId(): int
    {
        return (int) $this->validated('level_content_id');
    }

    public function covered(): bool
    {
        return $this->boolean('covered');
    }
}
