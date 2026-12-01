import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ChevronDown,
    ClipboardCheck,
    GraduationCap,
    ListChecks,
    Settings2,
} from 'lucide-react';
import { useState } from 'react';
import { CourseAttendancePanel } from '@/components/courses/course-attendance-panel';
import { CourseFiguresPanel } from '@/components/courses/course-figures-panel';
import { CourseReviewSettingsForm } from '@/components/courses/course-review-settings-form';
import InputError from '@/components/input-error';
import PanelQueryState from '@/components/panel-query-state';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { usePanelQuery } from '@/hooks/use-panel-query';
import { useTranslation } from '@/i18n/use-translation';
import { cn } from '@/lib/utils';
import admin from '@/routes/admin';
import {
    show as courseShow,
    students as courseStudents,
} from '@/routes/panel/v1/courses';
import { show as courseProgressShow } from '@/routes/panel/v1/courses/progress';
import {
    places as placeOptionsRoute,
    teachers as teacherOptionsRoute,
} from '@/routes/panel/v1/options';
import type { CourseReviewSettings } from '@/types/course';
import type {
    CourseFigure,
    CourseRosterStudent,
    PanelCollection,
    PanelCourse,
    PanelOption,
    PanelResource,
} from '@/types/panel';

type CourseShowProps = {
    courseId: number;
    /** Null when the course has no level yet. */
    reviewSettings: CourseReviewSettings | null;
};

const COURSE_TABS = ['attendance', 'figures', 'review'] as const;

type CourseTab = (typeof COURSE_TABS)[number];

function isCourseTab(value: unknown): value is CourseTab {
    return COURSE_TABS.includes(value as CourseTab);
}

const COURSE_TAB_STORAGE_KEY = 'cubania.course-show-tab';

/**
 * The active tab is kept in localStorage (not the URL) so it survives the redirects
 * of the course settings and review forms.
 */
function readStoredCourseTab(): CourseTab {
    try {
        const stored = window.localStorage.getItem(COURSE_TAB_STORAGE_KEY);

        return isCourseTab(stored) ? stored : 'attendance';
    } catch {
        return 'attendance';
    }
}

function storeCourseTab(tab: CourseTab): void {
    try {
        window.localStorage.setItem(COURSE_TAB_STORAGE_KEY, tab);
    } catch {
        // Storage unavailable (private mode); the tab just won't persist.
    }
}

const SELECT_CLASS =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm disabled:opacity-60';

/** The course's current teacher or place stays selectable even if it left the company list. */
function withCurrent(
    options: PanelOption[],
    current: PanelOption | null,
): PanelOption[] {
    if (
        current === null ||
        options.some((option) => option.id === current.id)
    ) {
        return options;
    }

    return [current, ...options];
}

function CourseHeaderSkeleton() {
    return (
        <div className="grid gap-2" aria-busy="true">
            <Skeleton className="h-8 w-64 max-w-full" />
            <Skeleton className="h-4 w-80 max-w-full" />
            <Skeleton className="h-4 w-56 max-w-full" />
        </div>
    );
}

export default function AdminCourseShow({
    courseId,
    reviewSettings,
}: CourseShowProps) {
    const { t } = useTranslation();
    const { props } = usePage<{ errors?: Record<string, string> }>();
    const formErrors = props.errors ?? {};
    const [activeTab, setActiveTab] = useState<CourseTab>(readStoredCourseTab);
    const [settingsOpen, setSettingsOpen] = useState(false);
    const [savingSettings, setSavingSettings] = useState(false);
    const [advancing, setAdvancing] = useState(false);

    const courseQuery = usePanelQuery<PanelResource<PanelCourse>>(
        courseShow.url(courseId),
    );
    const rosterQuery = usePanelQuery<PanelCollection<CourseRosterStudent>>(
        courseStudents.url(courseId),
    );
    const progressQuery = usePanelQuery<PanelCollection<CourseFigure>>(
        courseProgressShow.url(courseId),
    );
    const placesQuery = usePanelQuery<PanelCollection<PanelOption>>(
        placeOptionsRoute.url(),
    );
    const teachersQuery = usePanelQuery<PanelCollection<PanelOption>>(
        teacherOptionsRoute.url(),
    );

    const course = courseQuery.data?.data ?? null;
    const places = withCurrent(
        placesQuery.data?.data ?? [],
        course?.place ?? null,
    );
    const teachers = withCurrent(
        teachersQuery.data?.data ?? [],
        course?.teacher ?? null,
    );
    const figures = progressQuery.data?.data ?? null;

    function changeTab(tab: CourseTab): void {
        setActiveTab(tab);
        storeCourseTab(tab);
    }

    function patchCourse(
        current: PanelCourse,
        overrides: Partial<{
            user_id: number;
            place_id: number;
            is_active: boolean;
        }>,
    ): void {
        const userId = overrides.user_id ?? current.teacher?.id;
        const placeId = overrides.place_id ?? current.place?.id;

        if (userId == null || placeId == null) {
            return;
        }

        router.patch(
            admin.courses.update.url(current.id),
            {
                is_active: overrides.is_active ?? current.is_active,
                user_id: userId,
                place_id: placeId,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setSavingSettings(true),
                onSuccess: () => courseQuery.refetch(),
                onFinish: () => setSavingSettings(false),
            },
        );
    }

    function advanceLevel(): void {
        router.post(
            admin.courses.advanceLevel.url(courseId),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setAdvancing(true),
                onSuccess: () => {
                    courseQuery.refetch();
                    progressQuery.refetch();
                },
                onFinish: () => setAdvancing(false),
            },
        );
    }

    const emDash = t('common.emDash');

    return (
        <>
            <Head
                title={t('admin.courses.headTitleCourse', {
                    name: course?.level?.name ?? String(courseId),
                })}
            />

            <div className="flex h-full min-w-0 flex-1 flex-col gap-4 p-4">
                <PanelQueryState
                    query={courseQuery}
                    skeleton={<CourseHeaderSkeleton />}
                >
                    {({ data: header }) => (
                        <header className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-start">
                            <div className="min-w-0">
                                <h1 className="text-xl font-semibold break-words sm:text-2xl">
                                    {header.level?.name ?? t('common.course')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        · {header.place?.name ?? emDash}
                                    </span>
                                </h1>
                                <p className="text-sm text-muted-foreground">
                                    {t('admin.courses.professorPrice', {
                                        teacher: header.teacher?.name ?? emDash,
                                        price: header.price,
                                    })}
                                </p>
                                {header.schedule_slots.length > 0 ? (
                                    <ul className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                        {header.schedule_slots.map(
                                            (slot, index) => (
                                                <li
                                                    key={`${slot.weekday}-${slot.starts_at}-${index}`}
                                                >
                                                    <span className="font-medium text-foreground">
                                                        {slot.weekday_label}
                                                    </span>
                                                    : {slot.starts_at}–
                                                    {slot.ends_at}
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                ) : null}
                                {header.levels_path.length > 0 ? (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        {t('admin.courses.levelPath', {
                                            path: header.levels_path
                                                .map((level) => level.name)
                                                .join(' → '),
                                        })}
                                    </p>
                                ) : null}
                            </div>

                            <div className="grid gap-3 lg:w-[38rem]">
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-10 justify-between sm:hidden"
                                    aria-expanded={settingsOpen}
                                    aria-controls="course-settings"
                                    onClick={() =>
                                        setSettingsOpen((open) => !open)
                                    }
                                >
                                    <span className="flex items-center gap-2">
                                        <Settings2
                                            className="size-4"
                                            aria-hidden
                                        />
                                        {t('admin.courses.courseSettings')}
                                    </span>
                                    <ChevronDown
                                        className={cn(
                                            'size-4 transition-transform',
                                            settingsOpen && 'rotate-180',
                                        )}
                                        aria-hidden
                                    />
                                </Button>
                                <div
                                    id="course-settings"
                                    className={cn(
                                        'gap-3 sm:grid sm:grid-cols-3',
                                        settingsOpen ? 'grid' : 'hidden',
                                    )}
                                    aria-busy={
                                        savingSettings || courseQuery.isFetching
                                    }
                                >
                                    <div className="grid min-w-0 gap-1">
                                        <Label htmlFor="course-teacher">
                                            {t('common.teacher')}
                                        </Label>
                                        <select
                                            id="course-teacher"
                                            className={SELECT_CLASS}
                                            value={header.teacher?.id ?? ''}
                                            disabled={
                                                teachers.length === 0 ||
                                                savingSettings
                                            }
                                            onChange={(event) => {
                                                const value =
                                                    event.target.value;

                                                if (value) {
                                                    patchCourse(header, {
                                                        user_id: Number(value),
                                                    });
                                                }
                                            }}
                                        >
                                            {teachers.length === 0 ? (
                                                <option value="">
                                                    {teachersQuery.isLoading
                                                        ? t('common.loading')
                                                        : t(
                                                              'admin.courses.noUsersInAcademy',
                                                          )}
                                                </option>
                                            ) : (
                                                <>
                                                    <option value="" disabled>
                                                        {t(
                                                            'admin.courses.selectTeacher',
                                                        )}
                                                    </option>
                                                    {teachers.map((teacher) => (
                                                        <option
                                                            key={teacher.id}
                                                            value={teacher.id}
                                                        >
                                                            {teacher.name}
                                                        </option>
                                                    ))}
                                                </>
                                            )}
                                        </select>
                                        <InputError
                                            message={formErrors.user_id}
                                        />
                                    </div>
                                    <div className="grid min-w-0 gap-1">
                                        <Label htmlFor="course-place">
                                            {t('common.place')}
                                        </Label>
                                        <select
                                            id="course-place"
                                            className={SELECT_CLASS}
                                            value={header.place?.id ?? ''}
                                            disabled={
                                                places.length === 0 ||
                                                savingSettings
                                            }
                                            onChange={(event) => {
                                                const value =
                                                    event.target.value;

                                                if (value) {
                                                    patchCourse(header, {
                                                        place_id: Number(value),
                                                    });
                                                }
                                            }}
                                        >
                                            {places.length === 0 ? (
                                                <option value="">
                                                    {placesQuery.isLoading
                                                        ? t('common.loading')
                                                        : t(
                                                              'admin.courses.noPlaces',
                                                          )}
                                                </option>
                                            ) : (
                                                <>
                                                    <option value="" disabled>
                                                        {t(
                                                            'admin.courses.selectPlace',
                                                        )}
                                                    </option>
                                                    {places.map((place) => (
                                                        <option
                                                            key={place.id}
                                                            value={place.id}
                                                        >
                                                            {place.name}
                                                        </option>
                                                    ))}
                                                </>
                                            )}
                                        </select>
                                        <InputError
                                            message={formErrors.place_id}
                                        />
                                    </div>
                                    <div className="grid min-w-0 gap-1">
                                        <Label htmlFor="course-active">
                                            {t('admin.courses.courseStatus')}
                                        </Label>
                                        <select
                                            id="course-active"
                                            className={SELECT_CLASS}
                                            value={header.is_active ? '1' : '0'}
                                            disabled={savingSettings}
                                            onChange={(event) =>
                                                patchCourse(header, {
                                                    is_active:
                                                        event.target.value ===
                                                        '1',
                                                })
                                            }
                                        >
                                            <option value="1">
                                                {t('common.active')}
                                            </option>
                                            <option value="0">
                                                {t('common.inactive')}
                                            </option>
                                        </select>
                                        <InputError
                                            message={formErrors.is_active}
                                        />
                                    </div>
                                </div>
                                <div className="hidden sm:block">
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={admin.courses.index.url()}>
                                            {t('admin.courses.courseList')}
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        </header>
                    )}
                </PanelQueryState>

                <ToggleGroup
                    type="single"
                    value={activeTab}
                    onValueChange={(value) => {
                        if (isCourseTab(value)) {
                            changeTab(value);
                        }
                    }}
                    variant="outline"
                    className="w-full sm:max-w-xl"
                    aria-label={t('admin.courses.sectionsLabel')}
                >
                    <ToggleGroupItem
                        value="attendance"
                        className="h-11 flex-1 gap-2"
                    >
                        <ClipboardCheck className="size-4" aria-hidden />
                        {t('admin.courses.tabAttendance')}
                        {rosterQuery.data !== null ? (
                            <span className="text-xs text-muted-foreground tabular-nums">
                                {rosterQuery.data.data.length}
                            </span>
                        ) : null}
                    </ToggleGroupItem>
                    <ToggleGroupItem
                        value="figures"
                        className="h-11 flex-1 gap-2"
                    >
                        <ListChecks className="size-4" aria-hidden />
                        {t('admin.courses.tabFigures')}
                        {figures !== null ? (
                            <span className="text-xs text-muted-foreground tabular-nums">
                                {
                                    figures.filter((figure) => figure.covered)
                                        .length
                                }
                                /{figures.length}
                            </span>
                        ) : null}
                    </ToggleGroupItem>
                    <ToggleGroupItem
                        value="review"
                        className="h-11 flex-1 gap-2"
                    >
                        <GraduationCap className="size-4" aria-hidden />
                        {t('admin.courses.tabReview')}
                    </ToggleGroupItem>
                </ToggleGroup>

                {activeTab === 'attendance' ? (
                    course === null ? (
                        courseQuery.error === null ? (
                            <Skeleton className="h-64 w-full rounded-xl" />
                        ) : null
                    ) : (
                        <CourseAttendancePanel
                            courseId={courseId}
                            rosterQuery={rosterQuery}
                            classWeekdays={course.schedule_slots.map(
                                (slot) => slot.weekday,
                            )}
                        />
                    )
                ) : activeTab === 'review' ? (
                    <section className="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <div className="mb-4">
                            <h2 className="text-lg font-medium">
                                {t('admin.courses.review.title')}
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                {t('admin.courses.review.description')}
                            </p>
                        </div>
                        {reviewSettings ? (
                            <CourseReviewSettingsForm
                                key={course?.level?.id ?? 'no-level'}
                                courseId={courseId}
                                settings={reviewSettings}
                            />
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                {t('admin.courses.review.noLevel')}
                            </p>
                        )}
                    </section>
                ) : course === null ? (
                    courseQuery.error === null ? (
                        <Skeleton className="h-64 w-full rounded-xl" />
                    ) : null
                ) : (
                    <CourseFiguresPanel
                        course={course}
                        progressQuery={progressQuery}
                        advancing={advancing}
                        advanceError={formErrors.level}
                        onAdvanceLevel={advanceLevel}
                    />
                )}
            </div>
        </>
    );
}

AdminCourseShow.layout = {
    breadcrumbs: [
        {
            title: 'navigation.courses',
            href: admin.courses.index.url(),
        },
        {
            title: 'admin.breadcrumbs.course',
            href: '#',
        },
    ],
};
