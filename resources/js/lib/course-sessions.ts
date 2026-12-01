/** "2026-11-18" → "mié, 18 nov", the way course classes are listed. */
export function formatSessionDate(isoDate: string): string {
    try {
        return new Date(isoDate + 'T12:00:00').toLocaleDateString('es', {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
        });
    } catch {
        return isoDate;
    }
}

/** ISO weekday of a date: 1 = Monday … 7 = Sunday, like `course_schedule_slots.weekday`. */
export function isoWeekday(date: Date): number {
    return ((date.getDay() + 6) % 7) + 1;
}

/** A date as `YYYY-MM-DD` in the browser's local time. */
export function toIsoDate(date: Date): string {
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

/**
 * The latest day up to `today` (`YYYY-MM-DD`) that falls on one of the course's
 * weekdays; `today` itself when the course has no schedule.
 */
export function latestClassDate(
    today: string,
    classWeekdays: readonly number[],
): string {
    if (classWeekdays.length === 0) {
        return today;
    }

    const day = new Date(today + 'T12:00:00');

    while (!classWeekdays.includes(isoWeekday(day))) {
        day.setDate(day.getDate() - 1);
    }

    return toIsoDate(day);
}
