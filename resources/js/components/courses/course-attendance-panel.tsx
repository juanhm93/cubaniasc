import { CalendarDays } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ClassDatePicker } from '@/components/courses/class-date-picker';
import { CourseAttendanceHistoryDialog } from '@/components/courses/course-attendance-history-dialog';
import PanelQueryState from '@/components/panel-query-state';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { PanelQuery } from '@/hooks/use-panel-query';
import { usePanelQuery } from '@/hooks/use-panel-query';
import { useTranslation } from '@/i18n/use-translation';
import { latestClassDate, toIsoDate } from '@/lib/course-sessions';
import { cn } from '@/lib/utils';
import {
    show as attendanceShow,
    update as attendanceUpdate,
} from '@/routes/panel/v1/courses/attendance';
import apiClient from '@/services/apiClient';
import type {
    AttendanceStatus,
    CourseAttendanceOfDay,
    CourseRosterStudent,
    PanelCollection,
    PanelResource,
} from '@/types/panel';

/** The two marks the panel offers: the student came to class or not. */
const ATTENDANCE_CHOICES = [
    {
        status: 'present',
        labelKey: 'admin.courses.attendedYes',
        onClass:
            'data-[state=on]:border-emerald-500 data-[state=on]:bg-emerald-500/15 data-[state=on]:text-emerald-700 dark:data-[state=on]:text-emerald-300',
    },
    {
        status: 'absent',
        labelKey: 'admin.courses.attendedNo',
        onClass:
            'data-[state=on]:border-rose-500 data-[state=on]:bg-rose-500/15 data-[state=on]:text-rose-700 dark:data-[state=on]:text-rose-300',
    },
] as const satisfies readonly {
    status: AttendanceStatus;
    labelKey: string;
    onClass: string;
}[];

type AttendanceChoice = (typeof ATTENDANCE_CHOICES)[number]['status'];

function isAttendanceChoice(value: string): value is AttendanceChoice {
    return ATTENDANCE_CHOICES.some((choice) => choice.status === value);
}

type AttendanceQueryData = PanelResource<CourseAttendanceOfDay>;

/** Replace one student's status in the cached attendance of a day. */
function withStatus(
    current: AttendanceQueryData | null,
    date: string,
    studentId: number,
    status: AttendanceStatus | null,
): AttendanceQueryData | null {
    if (current === null || current.data.date !== date) {
        return current;
    }

    return {
        data: {
            ...current.data,
            students: current.data.students.map((row) =>
                row.student_id === studentId ? { ...row, status } : row,
            ),
        },
    };
}

type CourseAttendancePanelProps = {
    courseId: number;
    rosterQuery: PanelQuery<PanelCollection<CourseRosterStudent>>;
    /** ISO weekdays (1 = Monday … 7 = Sunday) the course meets. */
    classWeekdays: readonly number[];
};

/**
 * Roster of the course with whether each student came to class on the chosen day
 * (the latest class day up to today by default). Marking a student updates the row right away and rolls it back
 * if the server rejects it; the class of that day is created on the first mark.
 */
export function CourseAttendancePanel({
    courseId,
    rosterQuery,
    classWeekdays,
}: CourseAttendancePanelProps) {
    const { t } = useTranslation();
    const today = toIsoDate(new Date());
    const [date, setDate] = useState(() =>
        latestClassDate(today, classWeekdays),
    );
    const [historyStudent, setHistoryStudent] =
        useState<CourseRosterStudent | null>(null);

    const attendanceQuery = usePanelQuery<AttendanceQueryData>(
        date === '' ? null : attendanceShow.url(courseId, { query: { date } }),
    );

    /** Statuses of the chosen day; null while that day is still loading. */
    const attendance =
        attendanceQuery.data !== null && attendanceQuery.data.data.date === date
            ? attendanceQuery.data.data
            : null;

    function statusOf(studentId: number): AttendanceStatus | null {
        return (
            attendance?.students.find((row) => row.student_id === studentId)
                ?.status ?? null
        );
    }

    function markAttendance(studentId: number, status: AttendanceChoice): void {
        const markedDate = date;
        const previous = statusOf(studentId);

        attendanceQuery.setData((current) =>
            withStatus(current, markedDate, studentId, status),
        );

        apiClient
            .put(attendanceUpdate.url(courseId), {
                date: markedDate,
                student_id: studentId,
                status,
            })
            .catch(() => {
                attendanceQuery.setData((current) => {
                    const currentStatus = current?.data.students.find(
                        (row) => row.student_id === studentId,
                    )?.status;

                    // A later click already changed this student; keep it.
                    return currentStatus === status
                        ? withStatus(current, markedDate, studentId, previous)
                        : current;
                });
                toast.error(t('admin.courses.attendanceSaveFailed'));
            });
    }

    return (
        <section className="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 className="mb-3 text-lg font-medium">
                {t('admin.courses.studentsAndAttendance')}
            </h2>

            <div className="mb-2 grid gap-2">
                <Label htmlFor="attendance-date">
                    {t('admin.courses.sessionDate')}
                </Label>
                <ClassDatePicker
                    id="attendance-date"
                    value={date}
                    max={today}
                    classWeekdays={classWeekdays}
                    onChange={setDate}
                />
            </div>

            <PanelQueryState
                query={rosterQuery}
                isEmpty={(result) => result.data.length === 0}
                empty={
                    <p className="py-6 text-center text-sm text-muted-foreground">
                        {t('admin.courses.noEnrolledStudents')}
                    </p>
                }
            >
                {(roster) => (
                    <>
                        {date === '' ? (
                            <p className="py-2 text-sm text-muted-foreground">
                                {t('admin.courses.selectDateToMark')}
                            </p>
                        ) : null}
                        {attendanceQuery.error !== null ? (
                            <PanelQueryState query={attendanceQuery}>
                                {() => null}
                            </PanelQueryState>
                        ) : null}
                        <ul className="divide-y divide-sidebar-border/70">
                            {roster.data.map((row) => {
                                const currentStatus = statusOf(row.student_id);

                                return (
                                    <li
                                        key={row.enrollment_id}
                                        className="grid gap-3 py-3 md:grid-cols-[minmax(0,1fr)_minmax(0,16rem)_auto] md:items-center"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {row.student_name}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {row.student_email}
                                            </p>
                                        </div>

                                        {date === '' ? (
                                            <span />
                                        ) : attendance === null ? (
                                            <Skeleton className="h-10 w-full" />
                                        ) : (
                                            <ToggleGroup
                                                type="single"
                                                value={currentStatus ?? ''}
                                                onValueChange={(value) => {
                                                    if (
                                                        isAttendanceChoice(
                                                            value,
                                                        ) &&
                                                        value !== currentStatus
                                                    ) {
                                                        markAttendance(
                                                            row.student_id,
                                                            value,
                                                        );
                                                    }
                                                }}
                                                className="grid grid-cols-2 gap-1.5"
                                                aria-label={t(
                                                    'admin.courses.attendanceStatusAria',
                                                    { name: row.student_name },
                                                )}
                                            >
                                                {ATTENDANCE_CHOICES.map(
                                                    (choice) => (
                                                        <ToggleGroupItem
                                                            key={choice.status}
                                                            value={
                                                                choice.status
                                                            }
                                                            className={cn(
                                                                'h-10 rounded-md border border-input px-1 text-xs first:rounded-md last:rounded-md sm:text-sm',
                                                                choice.onClass,
                                                            )}
                                                        >
                                                            {t(choice.labelKey)}
                                                        </ToggleGroupItem>
                                                    ),
                                                )}
                                            </ToggleGroup>
                                        )}

                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-10 justify-self-start text-muted-foreground md:justify-self-end"
                                            aria-label={t(
                                                'admin.courses.viewAttendanceAria',
                                                { name: row.student_name },
                                            )}
                                            onClick={() =>
                                                setHistoryStudent(row)
                                            }
                                        >
                                            <CalendarDays
                                                className="size-4"
                                                aria-hidden
                                            />
                                            {t('admin.courses.history')}
                                        </Button>
                                    </li>
                                );
                            })}
                        </ul>
                    </>
                )}
            </PanelQueryState>

            <CourseAttendanceHistoryDialog
                key={historyStudent?.student_id ?? 'closed'}
                courseId={courseId}
                student={historyStudent}
                onClose={() => setHistoryStudent(null)}
            />
        </section>
    );
}
