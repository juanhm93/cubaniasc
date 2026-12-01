<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\CourseSession;

/**
 * Mark how a student attended a class, replacing an earlier mark (also a removed one).
 */
final class RecordCourseAttendance
{
    public function execute(CourseSession $session, int $studentId, AttendanceStatus $status): Attendance
    {
        $attendance = Attendance::withTrashed()->firstOrNew([
            'course_session_id' => $session->id,
            'student_id' => $studentId,
        ]);

        $attendance->status = $status;
        $attendance->deleted_at = null;
        $attendance->save();

        return $attendance;
    }
}
