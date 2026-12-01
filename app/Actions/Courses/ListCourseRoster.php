<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Collection;

/**
 * Students actively enrolled in the course, in enrollment order. Deleted students are left out.
 */
final class ListCourseRoster
{
    /**
     * @return Collection<int, Enrollment>
     */
    public function execute(Course $course): Collection
    {
        return $course->enrollments()
            ->where('status', EnrollmentStatus::Active)
            ->whereHas('student')
            ->with('student:id,name,email')
            ->orderBy('id')
            ->get();
    }
}
