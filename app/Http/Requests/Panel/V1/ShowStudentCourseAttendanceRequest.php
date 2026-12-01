<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use App\Http\Requests\Panel\V1\Concerns\AuthorizesRouteCourse;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ShowStudentCourseAttendanceRequest extends FormRequest
{
    use AuthorizesRouteCourse;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
        ];
    }

    /**
     * First day of the requested month (`YYYY-MM`); the current month by default.
     */
    public function month(): CarbonImmutable
    {
        $month = $this->validated('month');

        return is_string($month)
            ? CarbonImmutable::createFromFormat('!Y-m', $month)->startOfMonth()
            : CarbonImmutable::now()->startOfMonth();
    }
}
