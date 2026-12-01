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
import { index as coursesIndex } from '@/routes/panel/v1/courses';
import type { CourseRow, PanelPaginated } from '@/types/panel';

type ActiveFilter = '' | '1' | '0';

type CoursesIndexProps = {
    filters: {
        is_active?: string | null;
        search?: string | null;
    };
    canDeleteCourses?: boolean;
};

type Filters = {
    is_active: ActiveFilter;
    search: string;
};

function toActiveFilter(value: string | null | undefined): ActiveFilter {
    return value === '1' || value === '0' ? value : '';
}

function withoutEmpty(
    query: Record<string, string | number>,
): Record<string, string | number> {
    return Object.fromEntries(
        Object.entries(query).filter((entry) => entry[1] !== ''),
    );
}

export default function AdminCoursesIndex({
    filters: initialFilters,
    canDeleteCourses = false,
}: CoursesIndexProps) {
    const { t } = useTranslation();
    const [filters, setFilters] = useState<Filters>({
        is_active: toActiveFilter(initialFilters.is_active),
        search: initialFilters.search ?? '',
    });
    const [page, setPage] = useState(1);
    const [courseToDelete, setCourseToDelete] = useState<CourseRow | null>(
        null,
    );
    const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
    const [deletingCourse, setDeletingCourse] = useState(false);

    const debouncedSearch = useDebouncedValue(filters.search.trim());

    const coursesQuery = usePanelQuery<PanelPaginated<CourseRow>>(
        coursesIndex.url({
            query: withoutEmpty({
                is_active: filters.is_active,
                search: debouncedSearch,
                page,
            }),
        }),
    );

    const hasFilters = filters.is_active !== '' || filters.search.trim() !== '';

    /** Keep the filters in the address bar so a reload or a shared link opens the same list. */
    function syncUrl(next: Filters): void {
        router.replace({
            url: admin.courses.index.url({
                query: withoutEmpty({
                    is_active: next.is_active,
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

    const confirmDeleteCourse = (): void => {
        if (courseToDelete === null) {
            return;
        }

        router.delete(admin.courses.destroy.url(courseToDelete.id), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setDeletingCourse(true),
            onSuccess: () => {
                setDeleteDialogOpen(false);
                coursesQuery.refetch();
            },
            onFinish: () => setDeletingCourse(false),
        });
    };

    return (
        <>
            <Head title={t('admin.courses.title')} />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="relative flex min-h-[100vh] flex-1 flex-col gap-4 overflow-hidden rounded-xl border border-sidebar-border/70 p-4 md:min-h-min dark:border-sidebar-border">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-2xl font-semibold">
                                {t('admin.courses.title')}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {t('admin.courses.description')}
                            </p>
                        </div>
                        <Button asChild>
                            <Link href={admin.courses.create.url()}>
                                {t('admin.courses.createCourse')}
                            </Link>
                        </Button>
                    </div>

                    <form
                        onSubmit={(event) => event.preventDefault()}
                        className="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-3 dark:border-sidebar-border"
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-search">
                                {t('common.search')}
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
                                placeholder={t(
                                    'admin.courses.searchPlaceholder',
                                )}
                                className="h-9"
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-status">
                                {t('common.status')}
                            </Label>
                            <select
                                id="filter-status"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={filters.is_active}
                                onChange={(event) =>
                                    updateFilters({
                                        is_active: toActiveFilter(
                                            event.target.value,
                                        ),
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                <option value="1">{t('common.active')}</option>
                                <option value="0">
                                    {t('common.inactive')}
                                </option>
                            </select>
                        </div>
                        <div className="flex items-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="h-9"
                                onClick={() =>
                                    updateFilters({ is_active: '', search: '' })
                                }
                                disabled={!hasFilters}
                            >
                                {t('admin.courses.clearFilters')}
                            </Button>
                        </div>
                    </form>

                    <PanelQueryState
                        query={coursesQuery}
                        skeletonRows={8}
                        isEmpty={(result) => result.data.length === 0}
                        empty={
                            <p className="px-3 py-8 text-center text-sm text-muted-foreground">
                                {hasFilters
                                    ? t('admin.courses.noCoursesWithFilters')
                                    : t('admin.courses.noCourses')}
                            </p>
                        }
                    >
                        {(result) => (
                            <>
                                <div
                                    className={cn(
                                        '-mx-4 overflow-x-auto px-4 transition-opacity md:mx-0 md:px-0',
                                        coursesQuery.isFetching && 'opacity-60',
                                    )}
                                    aria-busy={coursesQuery.isFetching}
                                >
                                    <table className="w-full min-w-[720px] caption-bottom border-collapse text-sm">
                                        <thead>
                                            <tr className="border-b border-sidebar-border/70">
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t(
                                                        'admin.courses.currentLevel',
                                                    )}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.place')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.teacher')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.schedule')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.price')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.status')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-right align-middle font-medium text-muted-foreground">
                                                    {t('common.action')}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {result.data.map((c) => (
                                                <tr
                                                    key={c.id}
                                                    className="border-b border-sidebar-border/70 last:border-0"
                                                >
                                                    <td className="px-3 py-3 align-middle font-medium">
                                                        {c.level_name ??
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {c.place_name ??
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {c.teacher_name ??
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="max-w-[220px] px-3 py-3 align-middle text-xs leading-snug text-muted-foreground">
                                                        {c.schedule_summary ||
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle whitespace-nowrap">
                                                        {c.price}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {c.is_active ? (
                                                            <Badge>
                                                                {t(
                                                                    'common.active',
                                                                )}
                                                            </Badge>
                                                        ) : (
                                                            <Badge variant="secondary">
                                                                {t(
                                                                    'common.inactive',
                                                                )}
                                                            </Badge>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3 text-right align-middle">
                                                        <div className="flex items-center justify-end gap-3">
                                                            <Link
                                                                href={admin.courses.show.url(
                                                                    c.id,
                                                                )}
                                                                className="text-sm text-primary underline-offset-4 hover:underline"
                                                            >
                                                                {t(
                                                                    'admin.courses.viewCourse',
                                                                )}
                                                            </Link>
                                                            {canDeleteCourses ? (
                                                                <button
                                                                    type="button"
                                                                    className="text-sm text-destructive underline-offset-4 hover:underline"
                                                                    onClick={() => {
                                                                        setCourseToDelete(
                                                                            c,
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
                                    disabled={coursesQuery.isFetching}
                                />
                            </>
                        )}
                    </PanelQueryState>
                </div>
            </div>

            <ConfirmDeleteDialog
                open={deleteDialogOpen}
                title={t('admin.courses.deleteCourse')}
                description={t('admin.courses.deleteConfirm', {
                    name:
                        courseToDelete?.level_name ??
                        t('admin.courses.courseLabel'),
                })}
                confirming={deletingCourse}
                onOpenChange={(open) => {
                    if (!open && !deletingCourse) {
                        setDeleteDialogOpen(false);
                    }
                }}
                onConfirm={confirmDeleteCourse}
            />
        </>
    );
}

AdminCoursesIndex.layout = {
    breadcrumbs: [
        {
            title: 'navigation.courses',
            href: admin.courses.index.url(),
        },
    ],
};
