<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use App\Http\Requests\Panel\V1\Concerns\AuthorizesRouteCourse;
use App\Http\Requests\Panel\V1\Concerns\ValidatesAttendanceDate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ShowCourseAttendanceRequest extends FormRequest
{
    use AuthorizesRouteCourse;
    use ValidatesAttendanceDate;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => $this->attendanceDateRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.before_or_equal' => 'No se puede marcar asistencia en una fecha futura.',
        ];
    }
}
