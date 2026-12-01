import { useState } from 'react';
import PanelQueryState from '@/components/panel-query-state';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Skeleton } from '@/components/ui/skeleton';
import { usePanelQuery } from '@/hooks/use-panel-query';
import { useTranslation } from '@/i18n/use-translation';
import { formatSessionDate } from '@/lib/course-sessions';
import { attendance as studentAttendance } from '@/routes/panel/v1/courses/students';
import type {
    AttendanceStatus,
    CourseRosterStudent,
    PanelCollection,
    StudentSessionAttendance,
} from '@/types/panel';

const WEEKDAY_SHORT_KEYS = [
    'monday',
    'tuesday',
    'wednesday',
    'thursday',
    'friday',
    'saturday',
    'sunday',
] as const;

const MONTH_SELECT_CLASS =
    'h-9 rounded-md border border-input bg-background px-2 text-sm';

function attendanceDotClass(status: AttendanceStatus | null): string {
    switch (status) {
        case 'present':
            return 'bg-emerald-500';
        case 'late':
            return 'bg-amber-500';
        case 'absent':
            return 'bg-rose-500';
        case 'excused':
            return 'bg-sky-500';
        default:
            return 'bg-muted-foreground/40';
    }
}

/** Day cells of a month grid starting on Monday; null cells pad the first and last week. */
function monthCells(year: number, month: number): ({ day: number } | null)[] {
    const daysInMonth = new Date(year, month, 0).getDate();
    const mondayOffset = (new Date(year, month - 1, 1).getDay() + 6) % 7;
    const cells: ({ day: number } | null)[] = Array.from(
        { length: mondayOffset },
        () => null,
    );

    for (let day = 1; day <= daysInMonth; day++) {
        cells.push({ day });
    }

    while (cells.length % 7 !== 0) {
        cells.push(null);
    }

    return cells;
}

type CourseAttendanceHistoryDialogProps = {
    courseId: number;
    /** Student whose history is open; null keeps the dialog closed. */
    student: CourseRosterStudent | null;
    onClose: () => void;
};

/**
 * A student's attendance in the course, one month at a time, loaded when the dialog opens.
 * Give it a `key` per student so another student's history never shows while loading.
 */
export function CourseAttendanceHistoryDialog({
    courseId,
    student,
    onClose,
}: CourseAttendanceHistoryDialogProps) {
    const { t } = useTranslation();
    const today = new Date();
    const [year, setYear] = useState(today.getFullYear());
    const [month, setMonth] = useState(today.getMonth() + 1);
    const monthParam = `${year}-${String(month).padStart(2, '0')}`;

    const historyQuery = usePanelQuery<
        PanelCollection<StudentSessionAttendance>
    >(
        student === null
            ? null
            : studentAttendance.url(
                  { course: courseId, student: student.student_id },
                  { query: { month: monthParam } },
              ),
    );

    function attendanceLabel(status: AttendanceStatus | null): string {
        return status === null
            ? t('admin.attendance.unmarked')
            : t(`admin.attendance.${status}`);
    }

    return (
        <Dialog
            open={student !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {t('admin.courses.attendanceModalTitle', {
                            name: student?.student_name ?? '',
                        })}
                    </DialogTitle>
                </DialogHeader>

                <div className="grid gap-4 py-2">
                    <div className="flex flex-wrap gap-2">
                        <select
                            className={MONTH_SELECT_CLASS}
                            aria-label={t('common.month')}
                            value={month}
                            onChange={(event) =>
                                setMonth(Number(event.target.value))
                            }
                        >
                            {Array.from({ length: 12 }, (_, i) => i + 1).map(
                                (value) => (
                                    <option key={value} value={value}>
                                        {new Date(
                                            2000,
                                            value - 1,
                                            1,
                                        ).toLocaleDateString('es', {
                                            month: 'long',
                                        })}
                                    </option>
                                ),
                            )}
                        </select>
                        <select
                            className={MONTH_SELECT_CLASS}
                            aria-label={t('common.year')}
                            value={year}
                            onChange={(event) =>
                                setYear(Number(event.target.value))
                            }
                        >
                            {[
                                today.getFullYear() - 1,
                                today.getFullYear(),
                                today.getFullYear() + 1,
                            ].map((value) => (
                                <option key={value} value={value}>
                                    {value}
                                </option>
                            ))}
                        </select>
                    </div>

                    <PanelQueryState
                        query={historyQuery}
                        skeleton={<Skeleton className="h-64 w-full" />}
                    >
                        {(result) => {
                            const sessionsByDate = new Map(
                                result.data.map((session) => [
                                    session.session_date,
                                    session,
                                ]),
                            );

                            return (
                                <>
                                    <div className="grid grid-cols-7 gap-1 text-center text-xs">
                                        {WEEKDAY_SHORT_KEYS.map((key) => (
                                            <div
                                                key={key}
                                                className="font-medium text-muted-foreground"
                                            >
                                                {t(
                                                    `admin.weekdaysShort.${key}`,
                                                )}
                                            </div>
                                        ))}
                                        {monthCells(year, month).map(
                                            (cell, index) => {
                                                if (cell === null) {
                                                    return (
                                                        <div
                                                            key={`e-${index}`}
                                                        />
                                                    );
                                                }

                                                const session =
                                                    sessionsByDate.get(
                                                        `${monthParam}-${String(cell.day).padStart(2, '0')}`,
                                                    );

                                                return (
                                                    <div
                                                        key={`d-${cell.day}`}
                                                        className="flex min-h-[2.5rem] flex-col items-center justify-start gap-0.5 rounded-md border border-transparent py-1"
                                                    >
                                                        <span className="text-[11px] text-muted-foreground">
                                                            {cell.day}
                                                        </span>
                                                        {session ? (
                                                            <span
                                                                title={attendanceLabel(
                                                                    session.status,
                                                                )}
                                                                className={`inline-block size-2 rounded-full ${attendanceDotClass(session.status)}`}
                                                            />
                                                        ) : null}
                                                    </div>
                                                );
                                            },
                                        )}
                                    </div>

                                    <div>
                                        <p className="mb-2 text-xs font-medium text-muted-foreground">
                                            {t(
                                                'admin.courses.sessionsThisMonth',
                                            )}
                                        </p>
                                        <ul className="max-h-48 space-y-2 overflow-y-auto text-sm">
                                            {result.data.length === 0 ? (
                                                <li className="text-muted-foreground">
                                                    {t(
                                                        'admin.courses.noSessionsThisMonth',
                                                    )}
                                                </li>
                                            ) : (
                                                result.data.map((session) => (
                                                    <li
                                                        key={session.id}
                                                        className="flex justify-between gap-2 border-b border-sidebar-border/40 pb-1"
                                                    >
                                                        <span>
                                                            {formatSessionDate(
                                                                session.session_date,
                                                            )}
                                                        </span>
                                                        <span
                                                            className={
                                                                session.status
                                                                    ? 'text-foreground'
                                                                    : 'text-muted-foreground'
                                                            }
                                                        >
                                                            {attendanceLabel(
                                                                session.status,
                                                            )}
                                                        </span>
                                                    </li>
                                                ))
                                            )}
                                        </ul>
                                    </div>
                                </>
                            );
                        }}
                    </PanelQueryState>
                </div>
            </DialogContent>
        </Dialog>
    );
}
