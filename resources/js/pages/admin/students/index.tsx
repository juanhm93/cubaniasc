import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmDeleteDialog from '@/components/content/confirm-delete-dialog';
import PanelPagination from '@/components/panel-pagination';
import PanelQueryState from '@/components/panel-query-state';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDebouncedValue } from '@/hooks/use-debounced-value';
import { usePanelQuery } from '@/hooks/use-panel-query';
import { useTranslation } from '@/i18n/use-translation';
import { cn } from '@/lib/utils';
import admin from '@/routes/admin';
import { index as enrollmentsIndex } from '@/routes/panel/v1/enrollments';
import {
    courses as courseOptionsRoute,
    levels as levelOptionsRoute,
} from '@/routes/panel/v1/options';
import type {
    EnrollmentStatus,
    PanelCollection,
    PanelCourseOption,
    PanelLevelOption,
    PanelPaginated,
    StudentEnrollmentRow,
} from '@/types/panel';

type StatusFilter = '' | 'active' | 'inactive';

type StudentsIndexProps = {
    filters: {
        course_id?: string | null;
        level_id?: string | null;
        status?: string | null;
        search?: string | null;
    };
    canDeleteStudents?: boolean;
};

type Filters = {
    course_id: string;
    level_id: string;
    status: StatusFilter;
    search: string;
};

function toStatusFilter(value: string | null | undefined): StatusFilter {
    return value === 'active' || value === 'inactive' ? value : '';
}

function withoutEmpty(
    query: Record<string, string | number>,
): Record<string, string | number> {
    return Object.fromEntries(
        Object.entries(query).filter((entry) => entry[1] !== ''),
    );
}

export default function AdminStudentsIndex({
    filters: initialFilters,
    canDeleteStudents = false,
}: StudentsIndexProps) {
    const { t } = useTranslation();
    const [filters, setFilters] = useState<Filters>({
        course_id: initialFilters.course_id ?? '',
        level_id: initialFilters.level_id ?? '',
        status: toStatusFilter(initialFilters.status),
        search: initialFilters.search ?? '',
    });
    const [page, setPage] = useState(1);
    const [studentToDelete, setStudentToDelete] =
        useState<StudentEnrollmentRow | null>(null);
    const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
    const [deletingStudent, setDeletingStudent] = useState(false);

    const debouncedSearch = useDebouncedValue(filters.search.trim());

    const listQuery = {
        course_id: filters.course_id,
        level_id: filters.level_id,
        status: filters.status,
        search: debouncedSearch,
    };

    const enrollmentsQuery = usePanelQuery<
        PanelPaginated<StudentEnrollmentRow>
    >(
        enrollmentsIndex.url({
            query: withoutEmpty({ ...listQuery, page }),
        }),
    );
    const courseOptionsQuery = usePanelQuery<
        PanelCollection<PanelCourseOption>
    >(courseOptionsRoute.url());
    const levelOptionsQuery = usePanelQuery<PanelCollection<PanelLevelOption>>(
        levelOptionsRoute.url(),
    );

    const courseOptions = courseOptionsQuery.data?.data ?? [];
    const levelOptions = levelOptionsQuery.data?.data ?? [];

    const statusLabels: Record<EnrollmentStatus, string> = {
        active: t('admin.students.statusActive'),
        completed: t('admin.students.statusCompleted'),
        withdrawn: t('admin.students.statusWithdrawn'),
    };

    /** Keep the filters in the address bar so a reload or a shared link opens the same list. */
    function syncUrl(next: Filters): void {
        router.replace({
            url: admin.students.index.url({
                query: withoutEmpty({
                    course_id: next.course_id,
                    level_id: next.level_id,
                    status: next.status,
                    search: next.search.trim(),
                }),
            }),
            preserveScroll: true,
            preserveState: true,
        });
    }

    function updateFilters(changes: Partial<Filters>): void {
        const next = { ...filters, ...changes };

        setFilters(next);
        setPage(1);
        syncUrl(next);
    }

    function clearFilters(): void {
        updateFilters({ course_id: '', level_id: '', status: '', search: '' });
    }

    function confirmDeleteStudent(): void {
        if (studentToDelete === null) {
            return;
        }

        router.delete(admin.students.destroy.url(studentToDelete.student_id), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setDeletingStudent(true),
            onSuccess: () => {
                setDeleteDialogOpen(false);
                enrollmentsQuery.refetch();
                syncUrl(filters);
            },
            onFinish: () => setDeletingStudent(false),
        });
    }

    return (
        <>
            <Head title={t('admin.students.title')} />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="relative flex min-h-[100vh] flex-1 flex-col gap-4 overflow-hidden rounded-xl border border-sidebar-border/70 p-4 md:min-h-min dark:border-sidebar-border">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-2xl font-semibold">
                                {t('admin.students.title')}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {t('admin.students.description')}
                            </p>
                        </div>
                        <Button asChild>
                            <Link href={admin.students.enroll.url()}>
                                {t('admin.students.enrollStudents')}
                            </Link>
                        </Button>
                    </div>

                    <form
                        onSubmit={(event) => event.preventDefault()}
                        className="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 dark:border-sidebar-border"
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-course">
                                {t('common.course')}
                            </Label>
                            <select
                                id="filter-course"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={filters.course_id}
                                disabled={courseOptionsQuery.isLoading}
                                onChange={(event) =>
                                    updateFilters({
                                        course_id: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                {courseOptions.map((course) => (
                                    <option key={course.id} value={course.id}>
                                        {course.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-level">
                                {t('common.level')}
                            </Label>
                            <select
                                id="filter-level"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={filters.level_id}
                                disabled={levelOptionsQuery.isLoading}
                                onChange={(event) =>
                                    updateFilters({
                                        level_id: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                {levelOptions.map((level) => (
                                    <option key={level.id} value={level.id}>
                                        {level.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-status">
                                {t('common.status')}
                            </Label>
                            <select
                                id="filter-status"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={filters.status}
                                onChange={(event) =>
                                    updateFilters({
                                        status: toStatusFilter(
                                            event.target.value,
                                        ),
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                <option value="active">
                                    {t('common.active')}
                                </option>
                                <option value="inactive">
                                    {t('common.inactive')}
                                </option>
                            </select>
                        </div>
                        <div className="grid gap-1.5 md:col-span-2 lg:col-span-1 xl:col-span-2">
                            <Label htmlFor="filter-search">
                                {t('admin.students.nameOrEmail')}
                            </Label>
                            <Input
                                id="filter-search"
                                type="search"
                                value={filters.search}
                                onChange={(event) =>
                                    updateFilters({
                                        search: event.target.value,
                                    })
                                }
                                placeholder={t('common.search')}
                                className="h-9"
                            />
                        </div>
                        <div className="flex items-end gap-2 md:col-span-2 lg:col-span-2 xl:col-span-1">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="h-9"
                                onClick={clearFilters}
                            >
                                {t('admin.students.clearFilters')}
                            </Button>
                        </div>
                    </form>

                    <PanelQueryState
                        query={enrollmentsQuery}
                        skeletonRows={8}
                        isEmpty={(result) => result.data.length === 0}
                        empty={
                            <p className="px-3 py-8 text-center text-sm text-muted-foreground">
                                {t('admin.students.noEnrollmentsWithFilters')}
                            </p>
                        }
                    >
                        {(result) => (
                            <>
                                <div
                                    className={cn(
                                        '-mx-4 overflow-x-auto px-4 transition-opacity md:mx-0 md:px-0',
                                        enrollmentsQuery.isFetching &&
                                            'opacity-60',
                                    )}
                                    aria-busy={enrollmentsQuery.isFetching}
                                >
                                    <table className="w-full min-w-[860px] caption-bottom border-collapse text-sm">
                                        <thead>
                                            <tr className="border-b border-sidebar-border/70">
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t(
                                                        'admin.students.studentLabel',
                                                    )}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.email')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.course')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.level')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.status')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-right align-middle font-medium text-muted-foreground">
                                                    {t('common.actions')}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {result.data.map((row) => (
                                                <tr
                                                    key={row.id}
                                                    className="border-b border-sidebar-border/70 last:border-0"
                                                >
                                                    <td className="px-3 py-3 align-middle font-medium">
                                                        {row.student_name ||
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="max-w-[220px] truncate px-3 py-3 align-middle text-muted-foreground">
                                                        {row.student_email ||
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {row.course_label}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {row.level_name ||
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        <Badge
                                                            variant={
                                                                row.status ===
                                                                'active'
                                                                    ? 'default'
                                                                    : 'secondary'
                                                            }
                                                        >
                                                            {
                                                                statusLabels[
                                                                    row.status
                                                                ]
                                                            }
                                                        </Badge>
                                                    </td>
                                                    <td className="px-3 py-3 text-right align-middle">
                                                        <div className="flex items-center justify-end gap-3">
                                                            <Link
                                                                href={admin.students.show.url(
                                                                    row.student_id,
                                                                )}
                                                                className="text-sm text-primary underline-offset-4 hover:underline"
                                                            >
                                                                {t(
                                                                    'admin.students.viewStudent',
                                                                )}
                                                            </Link>
                                                            {canDeleteStudents ? (
                                                                <button
                                                                    type="button"
                                                                    className="text-sm text-destructive underline-offset-4 hover:underline"
                                                                    onClick={() => {
                                                                        setStudentToDelete(
                                                                            row,
                                                                        );
                                                                        setDeleteDialogOpen(
                                                                            true,
                                                                        );
                                                                    }}
                                                                >
                                                                    {t(
                                                                        'common.delete',
                                                                    )}
                                                                </button>
                                                            ) : null}
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <PanelPagination
                                    meta={result.meta}
                                    onPageChange={setPage}
                                    disabled={enrollmentsQuery.isFetching}
                                />
                            </>
                        )}
                    </PanelQueryState>
                </div>
            </div>

            <ConfirmDeleteDialog
                open={deleteDialogOpen}
                title={t('admin.students.deleteStudent')}
                description={t('admin.students.deleteConfirm', {
                    name:
                        studentToDelete?.student_name ||
                        t('admin.students.studentLabel'),
                })}
                confirming={deletingStudent}
                onOpenChange={(open) => {
                    if (!open && !deletingStudent) {
                        setDeleteDialogOpen(false);
                    }
                }}
                onConfirm={confirmDeleteStudent}
            />
        </>
    );
}

AdminStudentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'navigation.students',
            href: admin.students.index.url(),
        },
    ],
};
