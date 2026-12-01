<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\Courses\ListSessionAttendance;
use App\Actions\Courses\ListStudentCourseAttendance;
use App\Actions\Courses\RecordCourseAttendance;
use App\Actions\Courses\ResolveCourseSessionForDate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\ShowCourseAttendanceRequest;
use App\Http\Requests\Panel\V1\ShowStudentCourseAttendanceRequest;
use App\Http\Requests\Panel\V1\UpdateCourseAttendanceRequest;
use App\Http\Resources\Panel\V1\CourseSessionResource;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

final class CourseAttendanceController extends Controller
{
    /**
     * Attendance of one class day: the class held that day (null when nobody was marked
     * yet) and the status of every student of the roster.
     */
    public function show(
        ShowCourseAttendanceRequest $request,
        Course $course,
        ResolveCourseSessionForDate $sessions,
        ListSessionAttendance $attendance,
    ): JsonResource {
        $date = $request->attendanceDate();
        $session = $sessions->find($course, $date);

        return new JsonResource([
            'date' => $date->toDateString(),
            'session' => $session === null ? null : new CourseSessionResource($session),
            'students' => $attendance->execute($course, $session),
        ]);
    }

    /**
     * Mark whether one student came to the class of a day; the class is created the
     * first time someone is marked that day.
     */
    public function update(
        UpdateCourseAttendanceRequest $request,
        Course $course,
        ResolveCourseSessionForDate $sessions,
        RecordCourseAttendance $recordAttendance,
    ): JsonResource {
        $attendance = DB::transaction(function () use ($request, $course, $sessions, $recordAttendance): Attendance {
            $session = $sessions->findOrCreate($course, $request->attendanceDate());

            return $recordAttendance->execute($session, $request->studentId(), $request->status());
        });

        return new JsonResource([
            'student_id' => (int) $attendance->student_id,
            'status' => $attendance->status->value,
            'session_id' => (int) $attendance->course_session_id,
        ]);
    }

    /**
     * A student's attendance in the course's classes of one month.
     */
    public function student(
        ShowStudentCourseAttendanceRequest $request,
        Course $course,
        Student $student,
        ListStudentCourseAttendance $history,
    ): JsonResource {
        abort_unless($course->enrollments()->where('student_id', $student->id)->exists(), 404);

        $rows = $history->execute($course, $student, $request->month())
            ->map(fn (array $row): array => [
                ...(new CourseSessionResource($row['session']))->toArray($request),
                'status' => $row['status'],
            ])
            ->values()
            ->all();

        return new JsonResource($rows);
    }
}
