import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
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
import { index as oneTimeSessionsIndex } from '@/routes/panel/v1/one-time-sessions';
import type {
    OneTimeSessionRow,
    OneTimeSessionType,
    PanelPaginated,
} from '@/types/panel';

type TypeFilter = '' | OneTimeSessionType;

type ActiveFilter = '' | '1' | '0';

type OneTimeSessionsIndexProps = {
    filters: {
        type?: string | null;
        is_active?: string | null;
        search?: string | null;
    };
};

type Filters = {
    type: TypeFilter;
    is_active: ActiveFilter;
    search: string;
};

const SESSION_TYPE_KEYS: Record<OneTimeSessionType, string> = {
    workshop: 'admin.sessionTypes.workshop',
    private_class: 'admin.sessionTypes.privateClass',
    event: 'admin.sessionTypes.event',
};

const SESSION_TYPES = Object.keys(SESSION_TYPE_KEYS) as OneTimeSessionType[];

function toTypeFilter(value: string | null | undefined): TypeFilter {
    return SESSION_TYPES.find((type) => type === value) ?? '';
}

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

function formatDateTime(value: string | null, emptyLabel: string): string {
    if (!value) {
        return emptyLabel;
    }

    return new Intl.DateTimeFormat('es-VE', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

export default function OneTimeSessionsIndex({
    filters: initialFilters,
}: OneTimeSessionsIndexProps) {
    const { t } = useTranslation();
    const [filters, setFilters] = useState<Filters>({
        type: toTypeFilter(initialFilters.type),
        is_active: toActiveFilter(initialFilters.is_active),
        search: initialFilters.search ?? '',
    });
    const [page, setPage] = useState(1);

    const debouncedSearch = useDebouncedValue(filters.search.trim());

    const sessionsQuery = usePanelQuery<PanelPaginated<OneTimeSessionRow>>(
        oneTimeSessionsIndex.url({
            query: withoutEmpty({
                type: filters.type,
                is_active: filters.is_active,
                search: debouncedSearch,
                page,
            }),
        }),
    );

    const hasFilters =
        filters.type !== '' ||
        filters.is_active !== '' ||
        filters.search.trim() !== '';

    /** Keep the filters in the address bar so a reload or a shared link opens the same list. */
    function syncUrl(next: Filters): void {
        router.replace({
            url: admin.oneTimeSessions.index.url({
                query: withoutEmpty({
                    type: next.type,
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

    function clearFilters(): void {
        updateFilters({ type: '', is_active: '', search: '' });
    }

    return (
        <>
            <Head title={t('admin.oneTimeSessions.title')} />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="relative flex min-h-[100vh] flex-1 flex-col gap-4 overflow-hidden rounded-xl border border-sidebar-border/70 p-4 md:min-h-min dark:border-sidebar-border">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-2xl font-semibold">
                                {t('admin.oneTimeSessions.title')}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {t('admin.oneTimeSessions.description')}
                            </p>
                        </div>
                        <Button asChild>
                            <Link href={admin.oneTimeSessions.create.url()}>
                                {t('admin.oneTimeSessions.createSession')}
                            </Link>
                        </Button>
                    </div>

                    <form
                        onSubmit={(event) => event.preventDefault()}
                        className="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-2 lg:grid-cols-4 dark:border-sidebar-border"
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-type">
                                {t('common.type')}
                            </Label>
                            <select
                                id="filter-type"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={filters.type}
                                onChange={(event) =>
                                    updateFilters({
                                        type: toTypeFilter(event.target.value),
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                {SESSION_TYPES.map((type) => (
                                    <option key={type} value={type}>
                                        {t(SESSION_TYPE_KEYS[type])}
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
                                <option value="1">
                                    {t('common.activeFemale')}
                                </option>
                                <option value="0">
                                    {t('common.inactiveFemale')}
                                </option>
                            </select>
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-search">
                                {t('common.name')}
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
                        <div className="flex items-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="h-9"
                                onClick={clearFilters}
                                disabled={!hasFilters}
                            >
                                {t('admin.oneTimeSessions.clearFilters')}
                            </Button>
                        </div>
                    </form>

                    <PanelQueryState
                        query={sessionsQuery}
                        skeletonRows={8}
                        isEmpty={(result) => result.data.length === 0}
                        empty={
                            <p className="px-3 py-8 text-center text-sm text-muted-foreground">
                                {hasFilters
                                    ? t(
                                          'admin.oneTimeSessions.noSessionsWithFilters',
                                      )
                                    : t('admin.oneTimeSessions.noSessions')}
                            </p>
                        }
                    >
                        {(result) => (
                            <>
                                <div
                                    className={cn(
                                        '-mx-4 overflow-x-auto px-4 transition-opacity md:mx-0 md:px-0',
                                        sessionsQuery.isFetching &&
                                            'opacity-60',
                                    )}
                                    aria-busy={sessionsQuery.isFetching}
                                >
                                    <table className="w-full min-w-[840px] caption-bottom border-collapse text-sm">
                                        <thead>
                                            <tr className="border-b border-sidebar-border/70">
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.name')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.type')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.start')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.end')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.place')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.teacher')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.participants')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.price')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.status')}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {result.data.map((session) => (
                                                <tr
                                                    key={session.id}
                                                    className="border-b border-sidebar-border/70 last:border-0"
                                                >
                                                    <td className="px-3 py-3 align-middle font-medium">
                                                        {session.name}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {SESSION_TYPE_KEYS[
                                                            session.type
                                                        ]
                                                            ? t(
                                                                  SESSION_TYPE_KEYS[
                                                                      session
                                                                          .type
                                                                  ],
                                                              )
                                                            : session.type}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle whitespace-nowrap">
                                                        {formatDateTime(
                                                            session.starts_at,
                                                            t('common.emDash'),
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle whitespace-nowrap">
                                                        {formatDateTime(
                                                            session.ends_at,
                                                            t('common.emDash'),
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {session.place_name ??
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {session.teacher_name ??
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {session.capacity !==
                                                        null
                                                            ? `${session.attendees_count} / ${session.capacity}`
                                                            : session.attendees_count}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle whitespace-nowrap">
                                                        {session.price ??
                                                            t('common.emDash')}
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        {session.is_active ? (
                                                            <Badge>
                                                                {t(
                                                                    'common.activeFemale',
                                                                )}
                                                            </Badge>
                                                        ) : (
                                                            <Badge variant="secondary">
                                                                {t(
                                                                    'common.inactiveFemale',
                                                                )}
                                                            </Badge>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <PanelPagination
                                    meta={result.meta}
                                    onPageChange={setPage}
                                    disabled={sessionsQuery.isFetching}
                                />
                            </>
                        )}
                    </PanelQueryState>
                </div>
            </div>
        </>
    );
}

OneTimeSessionsIndex.layout = {
    breadcrumbs: [
        {
            title: 'navigation.oneTimeSessions',
            href: admin.oneTimeSessions.index.url(),
        },
    ],
};
