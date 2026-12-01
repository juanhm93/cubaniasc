<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\CourseScheduleSlot;
use Illuminate\Support\Collection;

/**
 * How a course's weekly slots read on the panel: "Lun 18:00–19:30 · Mié 18:00–19:30".
 */
final class CourseSchedule
{
    /**
     * @param  Collection<int, CourseScheduleSlot>  $slots
     * @return list<array{weekday: int, weekday_label: string, starts_at: string, ends_at: string}>
     */
    public static function slots(Collection $slots): array
    {
        return self::sorted($slots)
            ->map(fn (CourseScheduleSlot $slot): array => [
                'weekday' => (int) $slot->weekday,
                'weekday_label' => self::weekdayShort((int) $slot->weekday),
                'starts_at' => self::time($slot->starts_at),
                'ends_at' => self::time($slot->ends_at),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, CourseScheduleSlot>  $slots
     */
    public static function summary(Collection $slots): string
    {
        return collect(self::slots($slots))
            ->map(fn (array $slot): string => "{$slot['weekday_label']} {$slot['starts_at']}–{$slot['ends_at']}")
            ->implode(' · ');
    }

    public static function weekdayShort(int $weekday): string
    {
        return match ($weekday) {
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mié',
            4 => 'Jue',
            5 => 'Vie',
            6 => 'Sáb',
            7 => 'Dom',
            default => '?',
        };
    }

    /**
     * "18:00:00" → "18:00"; empty values stay empty.
     */
    public static function time(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $time = (string) $value;

        if (preg_match('/^\d{2}:\d{2}/', $time, $matches) === 1) {
            return $matches[0];
        }

        return $time;
    }

    /**
     * @param  Collection<int, CourseScheduleSlot>  $slots
     * @return Collection<int, CourseScheduleSlot>
     */
    private static function sorted(Collection $slots): Collection
    {
        return $slots->sortBy(fn (CourseScheduleSlot $slot): array => [$slot->sort_order, $slot->weekday]);
    }
}
