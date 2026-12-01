<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Models\Course;
use App\Models\CourseScheduleSlot;
use App\Models\CourseSession;
use Carbon\CarbonImmutable;

/**
 * The course's class on a given day. Attendance is marked by date, so the class is
 * created the first time someone is marked that day, with the course's hours for
 * that weekday when it has them.
 */
final class ResolveCourseSessionForDate
{
    public function find(Course $course, CarbonImmutable $date): ?CourseSession
    {
        return $course->courseSessions()
            ->whereDate('session_date', $date->toDateString())
            ->orderBy('id')
            ->first();
    }

    public function findOrCreate(Course $course, CarbonImmutable $date): CourseSession
    {
        $existing = $this->find($course, $date);

        if ($existing !== null) {
            return $existing;
        }

        /** @var CourseScheduleSlot|null $slot */
        $slot = $course->scheduleSlots()
            ->where('weekday', $date->isoWeekday())
            ->orderBy('sort_order')
            ->first();

        return $course->courseSessions()->create([
            'session_date' => $date->toDateString(),
            'starts_at' => $slot?->starts_at,
            'ends_at' => $slot?->ends_at,
        ]);
    }
}
