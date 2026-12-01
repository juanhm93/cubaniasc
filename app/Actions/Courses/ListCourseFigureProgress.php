<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Models\Course;
use App\Models\CourseLevelContentProgress;
use App\Models\LevelContent;
use Illuminate\Database\Eloquent\Collection;

/**
 * Figures of the course's current level in catalog order, each with `covered` set when
 * the group already saw it in class.
 */
final class ListCourseFigureProgress
{
    /**
     * @return Collection<int, LevelContent>
     */
    public function execute(Course $course): Collection
    {
        if ($course->level_id === null) {
            return new Collection;
        }

        $figures = LevelContent::query()
            ->where('level_id', $course->level_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'level_id', 'name', 'sort_order', 'video_url']);

        $coveredIds = CourseLevelContentProgress::query()
            ->where('course_id', $course->id)
            ->whereIn('level_content_id', $figures->modelKeys())
            ->pluck('level_content_id')
            ->map(fn ($id): int => (int) $id)
            ->flip();

        return $figures->each(function (LevelContent $figure) use ($coveredIds): void {
            $figure->setAttribute('covered', $coveredIds->has($figure->id));
        });
    }
}
