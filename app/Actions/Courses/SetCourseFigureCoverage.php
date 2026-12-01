<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Models\Course;
use App\Models\CourseLevelContentProgress;
use App\Models\LevelContent;

/**
 * Mark a figure of the course's level as seen by the group, or unmark it. Repeating the same
 * call changes nothing, so the panel can retry it safely.
 */
final class SetCourseFigureCoverage
{
    public function execute(Course $course, LevelContent $figure, bool $covered): LevelContent
    {
        if ($covered) {
            CourseLevelContentProgress::query()->firstOrCreate(
                [
                    'course_id' => $course->id,
                    'level_content_id' => $figure->id,
                ],
                ['completed_at' => now()],
            );
        } else {
            CourseLevelContentProgress::query()
                ->where('course_id', $course->id)
                ->where('level_content_id', $figure->id)
                ->delete();
        }

        return $figure->setAttribute('covered', $covered);
    }
}
