import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PanelQueryState from '@/components/panel-query-state';
import { Skeleton } from '@/components/ui/skeleton';
import type { PanelQuery } from '@/hooks/use-panel-query';
import { useTranslation } from '@/i18n/use-translation';

type ContentPageQueryProps<T> = {
    query: PanelQuery<T>;
    children: (data: T) => ReactNode;
};

/**
 * Loading and error states of a content screen, inside the page's padding. Once the
 * data arrives, the screen renders it with its own layout and local state.
 */
export default function ContentPageQuery<T>({
    query,
    children,
}: ContentPageQueryProps<T>) {
    const { t } = useTranslation();

    if (query.data !== null) {
        return <>{children(query.data)}</>;
    }

    return (
        <>
            <Head title={t('content.title')} />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <PanelQueryState query={query} skeleton={<ContentSkeleton />}>
                    {() => null}
                </PanelQueryState>
            </div>
        </>
    );
}

function ContentSkeleton() {
    const { t } = useTranslation();

    return (
        <div
            className="flex flex-col gap-4"
            aria-busy="true"
            aria-label={t('common.loading')}
        >
            <div className="space-y-2">
                <Skeleton className="h-7 w-48" />
                <Skeleton className="h-4 w-80 max-w-full" />
            </div>
            <div className="flex flex-col gap-2 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <Skeleton className="h-[72px] w-full" />
                {Array.from({ length: 4 }, (_, index) => (
                    <Skeleton key={index} className="h-16 w-full" />
                ))}
            </div>
        </div>
    );
}
