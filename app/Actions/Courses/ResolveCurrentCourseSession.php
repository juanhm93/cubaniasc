<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Models\Course;
use App\Models\CourseSession;

/**
 * The class to show first when opening a course: the latest one held up to today,
 * or the latest one overall when every class is still ahead.
 */
final class ResolveCurrentCourseSession
{
    public function execute(Course $course): ?CourseSession
    {
        $latestHeld = $course->courseSessions()
            ->whereDate('session_date', '<=', now()->toDateString())
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->first();

        return $latestHeld ?? $course->courseSessions()
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->first();
    }
}
