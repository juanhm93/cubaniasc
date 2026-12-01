<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A student's attendance history in a course for one month: each class of the month,
 * oldest first, with the status marked for the student, or null.
 */
final class ListStudentCourseAttendance
{
    /**
     * @return Collection<int, array{session: CourseSession, status: string|null}>
     */
    public function execute(Course $course, Student $student, CarbonImmutable $month): Collection
    {
        $sessions = $course->courseSessions()
            ->whereBetween('session_date', [
                $month->startOfMonth()->toDateString(),
                $month->endOfMonth()->toDateString(),
            ])
            ->orderBy('session_date')
            ->orderBy('id')
            ->get(['id', 'course_id', 'session_date', 'starts_at', 'ends_at']);

        $statuses = Attendance::query()
            ->where('student_id', $student->id)
            ->whereIn('course_session_id', $sessions->modelKeys())
            ->get(['course_session_id', 'status'])
            ->mapWithKeys(fn (Attendance $attendance): array => [
                (int) $attendance->course_session_id => $attendance->status instanceof AttendanceStatus
                    ? $attendance->status->value
                    : (string) $attendance->status,
            ]);

        return $sessions->map(fn (CourseSession $session): array => [
            'session' => $session,
            'status' => $statuses->get($session->id),
        ])->toBase();
    }
}
