<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of the students table, built by `ListStudentEnrollments`.
 *
 * @mixin Enrollment
 */
class StudentEnrollmentRowResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     student_id: int,
     *     student_name: string,
     *     student_email: string,
     *     course_id: int,
     *     course_label: string,
     *     level_name: string|null,
     *     status: string
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'student_name' => $this->student?->name ?? '',
            'student_email' => $this->student?->email ?? '',
            'course_id' => $this->course_id,
            'course_label' => $this->course?->level?->name ?? 'Curso #'.$this->course_id,
            'level_name' => $this->course?->level?->name,
            'status' => $this->status->value,
        ];
    }
}
