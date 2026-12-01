<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\CourseSession;
use App\Support\CourseSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A class of a course: its date and, when set, its time.
 *
 * @mixin CourseSession
 */
class CourseSessionResource extends JsonResource
{
    /**
     * @return array{id: int, session_date: string, starts_at: string|null, ends_at: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'session_date' => $this->session_date->toDateString(),
            'starts_at' => self::nullableTime($this->starts_at),
            'ends_at' => self::nullableTime($this->ends_at),
        ];
    }

    private static function nullableTime(mixed $value): ?string
    {
        $time = CourseSchedule::time($value);

        return $time === '' ? null : $time;
    }
}
