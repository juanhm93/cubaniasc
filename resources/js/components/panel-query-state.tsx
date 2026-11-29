import { AlertCircleIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import type { PanelQuery } from '@/hooks/use-panel-query';
import { useTranslation } from '@/i18n/use-translation';

type PanelQueryStateProps<T> = {
    query: PanelQuery<T>;
    /** Whether the loaded data has nothing to show (e.g. `(data) => data.data.length === 0`). */
    isEmpty?: (data: T) => boolean;
    /** Placeholder while the first response loads; defaults to skeleton rows. */
    skeleton?: ReactNode;
    skeletonRows?: number;
    empty?: ReactNode;
    children: (data: T) => ReactNode;
};

/**
 * Renders the loading, error and empty states of a `usePanelQuery` and hands the data
 * to `children` once it is there. Refetches keep showing the previous data.
 */
export default function PanelQueryState<T>({
    query,
    isEmpty,
    skeleton,
    skeletonRows = 5,
    empty,
    children,
}: PanelQueryStateProps<T>) {
    const { t } = useTranslation();

    if (query.isLoading) {
        return (
            skeleton ?? (
                <div
                    className="space-y-2"
                    aria-busy="true"
                    aria-label={t('common.loading')}
                >
                    {Array.from({ length: skeletonRows }, (_, index) => (
                        <Skeleton key={index} className="h-10 w-full" />
                    ))}
                </div>
            )
        );
    }

    if (query.error !== null) {
        return (
            <Alert variant="destructive">
                <AlertCircleIcon />
                <AlertTitle>{t('common.loadError')}</AlertTitle>
                <AlertDescription className="flex flex-wrap items-center gap-3">
                    {query.error.message !== null && (
                        <span>{query.error.message}</span>
                    )}
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={query.refetch}
                    >
                        {t('common.retry')}
                    </Button>
                </AlertDescription>
            </Alert>
        );
    }

    if (query.data === null) {
        return null;
    }

    if (isEmpty?.(query.data)) {
        return (
            empty ?? (
                <p className="py-6 text-center text-sm text-muted-foreground">
                    {t('common.noResults')}
                </p>
            )
        );
    }

    return <>{children(query.data)}</>;
}
