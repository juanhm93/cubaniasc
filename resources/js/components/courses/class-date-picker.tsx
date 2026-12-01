import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/use-translation';
import {
    formatSessionDate,
    isoWeekday,
    toIsoDate,
} from '@/lib/course-sessions';
import { cn } from '@/lib/utils';

/** Monday-first initials, matching ISO weekdays 1…7. */
const WEEKDAY_INITIALS = ['L', 'M', 'M', 'J', 'V', 'S', 'D'] as const;

type ClassDatePickerProps = {
    id?: string;
    /** Selected day as `YYYY-MM-DD`. */
    value: string;
    onChange: (date: string) => void;
    /** Latest selectable day as `YYYY-MM-DD`. */
    max: string;
    /** ISO weekdays (1 = Monday … 7 = Sunday) the course meets; empty enables every day. */
    classWeekdays: readonly number[];
};

function parseIsoDate(isoDate: string): Date {
    return new Date(isoDate + 'T12:00:00');
}

/** All the days shown for a month: whole weeks from Monday to Sunday. */
function monthGrid(year: number, month: number): Date[] {
    const first = new Date(year, month, 1, 12);
    const start = new Date(first);
    start.setDate(first.getDate() - (isoWeekday(first) - 1));

    const last = new Date(year, month + 1, 0, 12);
    const totalDays =
        Math.round((last.getTime() - start.getTime()) / 86_400_000) +
        1 +
        (7 - isoWeekday(last));

    return Array.from({ length: totalDays }, (_, offset) => {
        const day = new Date(start);
        day.setDate(start.getDate() + offset);

        return day;
    });
}

/**
 * Calendar to choose a class day: only the weekdays the course meets (up to `max`)
 * can be picked, so the team does not mark attendance on days without class.
 */
export function ClassDatePicker({
    id,
    value,
    onChange,
    max,
    classWeekdays,
}: ClassDatePickerProps) {
    const { t } = useTranslation();
    const fallbackId = useId();
    const triggerId = id ?? fallbackId;
    const containerRef = useRef<HTMLDivElement>(null);
    const [open, setOpen] = useState(false);
    const initialMonth = parseIsoDate(value === '' ? max : value);
    const [visibleMonth, setVisibleMonth] = useState({
        year: initialMonth.getFullYear(),
        month: initialMonth.getMonth(),
    });

    useEffect(() => {
        if (!open) {
            return;
        }

        function closeOnOutsideClick(event: PointerEvent): void {
            if (!containerRef.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        }

        function closeOnEscape(event: KeyboardEvent): void {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        }

        document.addEventListener('pointerdown', closeOnOutsideClick);
        document.addEventListener('keydown', closeOnEscape);

        return () => {
            document.removeEventListener('pointerdown', closeOnOutsideClick);
            document.removeEventListener('keydown', closeOnEscape);
        };
    }, [open]);

    function isClassDay(day: Date): boolean {
        return (
            classWeekdays.length === 0 ||
            classWeekdays.includes(isoWeekday(day))
        );
    }

    function toggle(): void {
        if (!open) {
            const shown = parseIsoDate(value === '' ? max : value);
            setVisibleMonth({
                year: shown.getFullYear(),
                month: shown.getMonth(),
            });
        }

        setOpen(!open);
    }

    function moveMonth(step: number): void {
        const moved = new Date(visibleMonth.year, visibleMonth.month + step, 1);
        setVisibleMonth({ year: moved.getFullYear(), month: moved.getMonth() });
    }

    const maxDate = parseIsoDate(max);
    const isLatestMonth =
        visibleMonth.year > maxDate.getFullYear() ||
        (visibleMonth.year === maxDate.getFullYear() &&
            visibleMonth.month >= maxDate.getMonth());
    const monthLabel = new Date(
        visibleMonth.year,
        visibleMonth.month,
        1,
    ).toLocaleDateString('es', { month: 'long', year: 'numeric' });

    return (
        <div ref={containerRef} className="relative sm:max-w-xs">
            <Button
                id={triggerId}
                type="button"
                variant="outline"
                className="w-full justify-between font-normal"
                aria-haspopup="dialog"
                aria-expanded={open}
                onClick={toggle}
            >
                <span className={cn(value === '' && 'text-muted-foreground')}>
                    {value === ''
                        ? t('admin.courses.pickClassDate')
                        : formatSessionDate(value)}
                </span>
                <CalendarDays className="size-4 opacity-70" aria-hidden />
            </Button>

            {open ? (
                <div
                    role="dialog"
                    aria-labelledby={triggerId}
                    className="absolute top-full left-0 z-50 mt-1 w-72 rounded-md border bg-popover p-3 text-popover-foreground shadow-md"
                >
                    <div className="mb-2 flex items-center justify-between">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-8"
                            aria-label={t('admin.courses.previousMonth')}
                            onClick={() => moveMonth(-1)}
                        >
                            <ChevronLeft className="size-4" aria-hidden />
                        </Button>
                        <p className="text-sm font-medium capitalize">
                            {monthLabel}
                        </p>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-8"
                            aria-label={t('admin.courses.nextMonth')}
                            disabled={isLatestMonth}
                            onClick={() => moveMonth(1)}
                        >
                            <ChevronRight className="size-4" aria-hidden />
                        </Button>
                    </div>

                    <div className="grid grid-cols-7 gap-1 text-center">
                        {WEEKDAY_INITIALS.map((initial, index) => (
                            <span
                                key={index}
                                className={cn(
                                    'py-1 text-xs text-muted-foreground',
                                    classWeekdays.includes(index + 1) &&
                                        'font-semibold text-foreground',
                                )}
                                aria-hidden
                            >
                                {initial}
                            </span>
                        ))}

                        {monthGrid(visibleMonth.year, visibleMonth.month).map(
                            (day) => {
                                const isoDate = toIsoDate(day);
                                const inMonth =
                                    day.getMonth() === visibleMonth.month;
                                const selectable =
                                    inMonth &&
                                    isoDate <= max &&
                                    isClassDay(day);
                                const selected = isoDate === value;

                                return (
                                    <button
                                        key={isoDate}
                                        type="button"
                                        disabled={!selectable}
                                        aria-pressed={selected}
                                        aria-label={formatSessionDate(isoDate)}
                                        onClick={() => {
                                            onChange(isoDate);
                                            setOpen(false);
                                        }}
                                        className={cn(
                                            'flex h-9 items-center justify-center rounded-md text-sm tabular-nums transition-colors',
                                            !inMonth && 'invisible',
                                            selectable
                                                ? 'font-medium hover:bg-accent hover:text-accent-foreground'
                                                : 'cursor-not-allowed text-muted-foreground/40',
                                            selectable &&
                                                !selected &&
                                                'bg-accent/40',
                                            selected &&
                                                'bg-primary text-primary-foreground hover:bg-primary hover:text-primary-foreground',
                                            isoDate === max &&
                                                !selected &&
                                                'ring-1 ring-ring',
                                        )}
                                    >
                                        {day.getDate()}
                                    </button>
                                );
                            },
                        )}
                    </div>
                </div>
            ) : null}
        </div>
    );
}
