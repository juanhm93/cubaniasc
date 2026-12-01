<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Requests\Panel\V1\Concerns\AuthorizesRouteCourse;
use App\Http\Requests\Panel\V1\Concerns\ValidatesAttendanceDate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateCourseAttendanceRequest extends FormRequest
{
    use AuthorizesRouteCourse;
    use ValidatesAttendanceDate;

    /**
     * Only students actively enrolled in the course, and not deleted, can be marked, on a
     * class day up to today.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => $this->attendanceDateRules(),
            'student_id' => [
                'required',
                'integer',
                Rule::exists('students', 'id')->withoutTrashed(),
                Rule::exists('enrollments', 'student_id')
                    ->where('course_id', $this->routeCourse()->id)
                    ->where('status', EnrollmentStatus::Active->value)
                    ->withoutTrashed(),
            ],
            'status' => ['required', new Enum(AttendanceStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.before_or_equal' => 'No se puede marcar asistencia en una fecha futura.',
            'student_id.exists' => 'El alumno no está inscrito en este curso.',
        ];
    }

    public function studentId(): int
    {
        return (int) $this->validated('student_id');
    }

    public function status(): AttendanceStatus
    {
        return AttendanceStatus::from((string) $this->validated('status'));
    }
}
