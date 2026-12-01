<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\CourseSession;
use App\Models\Level;
use App\Support\CourseSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Header of the course workspace. Load `level`, `place`, `teacher`, `scheduleSlots` and
 * `courseLevels.level` first, and pass the next level and the class to open first.
 *
 * @mixin Course
 */
class CourseResource extends JsonResource
{
    public function __construct(
        Course $course,
        private readonly ?Level $nextLevel,
        private readonly ?CourseSession $currentSession,
    ) {
        parent::__construct($course);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'is_active' => (bool) $this->is_active,
            'price' => (string) $this->price,
            'level' => $this->level === null ? null : [
                'id' => $this->level->id,
                'name' => $this->level->name,
                'slug' => $this->level->slug,
            ],
            'place' => $this->place === null ? null : [
                'id' => $this->place->id,
                'name' => $this->place->name,
            ],
            'teacher' => $this->teacher === null ? null : [
                'id' => $this->teacher->id,
                'name' => $this->teacher->name,
            ],
            'schedule_slots' => CourseSchedule::slots($this->scheduleSlots),
            'schedule_summary' => CourseSchedule::summary($this->scheduleSlots),
            'levels_path' => $this->courseLevels->map(fn (CourseLevel $courseLevel): array => [
                'level_id' => $courseLevel->level_id,
                'name' => $courseLevel->level?->name ?? '',
                'sort_order' => $courseLevel->sort_order,
            ])->values()->all(),
            'next_level' => $this->nextLevel === null ? null : [
                'id' => $this->nextLevel->id,
                'name' => $this->nextLevel->name,
            ],
            'current_session_id' => $this->currentSession?->id,
        ];
    }
}
