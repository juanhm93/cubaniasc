<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSession;

/**
 * Attendance of one class: every student of the roster with the status marked, or null.
 * Without a class (nobody marked that day yet) every status is null.
 */
final class ListSessionAttendance
{
    public function __construct(private readonly ListCourseRoster $roster) {}

    /**
     * @return list<array{student_id: int, status: string|null}>
     */
    public function execute(Course $course, ?CourseSession $session): array
    {
        $studentIds = $this->roster->execute($course)->pluck('student_id')->map(fn ($id): int => (int) $id);

        if ($session === null) {
            return $studentIds
                ->map(fn (int $studentId): array => ['student_id' => $studentId, 'status' => null])
                ->values()
                ->all();
        }

        $statuses = Attendance::query()
            ->where('course_session_id', $session->id)
            ->whereIn('student_id', $studentIds->all())
            ->get(['student_id', 'status'])
            ->mapWithKeys(fn (Attendance $attendance): array => [
                (int) $attendance->student_id => $attendance->status instanceof AttendanceStatus
                    ? $attendance->status->value
                    : (string) $attendance->status,
            ]);

        return $studentIds
            ->map(fn (int $studentId): array => [
                'student_id' => $studentId,
                'status' => $statuses->get($studentId),
            ])
            ->values()
            ->all();
    }
}
