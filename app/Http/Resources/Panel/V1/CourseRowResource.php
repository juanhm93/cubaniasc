<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Course;
use App\Support\CourseSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of the courses table, built by `ListCourses`.
 *
 * @mixin Course
 */
class CourseRowResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     is_active: bool,
     *     price: string,
     *     level_name: string|null,
     *     place_name: string|null,
     *     teacher_name: string|null,
     *     schedule_summary: string
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'is_active' => (bool) $this->is_active,
            'price' => (string) $this->price,
            'level_name' => $this->level?->name,
            'place_name' => $this->place?->name,
            'teacher_name' => $this->teacher?->name,
            'schedule_summary' => CourseSchedule::summary($this->scheduleSlots),
        ];
    }
}
