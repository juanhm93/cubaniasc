<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Level;
use App\Repositories\LevelRepository;
use Illuminate\Support\Facades\DB;

/**
 * Move the course to the next level of its dance type and add it to the course's level path.
 * Returns null when the course has no level or there is no next one.
 */
final class AdvanceCourseLevel
{
    public function __construct(private readonly LevelRepository $levels) {}

    public function execute(Course $course): ?Level
    {
        $course->loadMissing('level');

        if ($course->level === null) {
            return null;
        }

        $next = $this->levels->nextLevelOf($course->level);

        if ($next === null) {
            return null;
        }

        DB::transaction(function () use ($course, $next): void {
            $maxSort = (int) CourseLevel::query()
                ->where('course_id', $course->id)
                ->max('sort_order');

            CourseLevel::query()->firstOrCreate(
                [
                    'course_id' => $course->id,
                    'level_id' => $next->id,
                ],
                ['sort_order' => $maxSort + 1],
            );

            $course->level_id = $next->id;
            $course->save();
        });

        return $next;
    }
}
