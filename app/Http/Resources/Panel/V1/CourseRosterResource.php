<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A student of the course roster, built by `ListCourseRoster`.
 *
 * @mixin Enrollment
 */
class CourseRosterResource extends JsonResource
{
    /**
     * @return array{enrollment_id: int, student_id: int, student_name: string, student_email: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'enrollment_id' => $this->id,
            'student_id' => (int) $this->student_id,
            'student_name' => $this->student?->name ?? '',
            'student_email' => $this->student?->email ?? '',
        ];
    }
}
