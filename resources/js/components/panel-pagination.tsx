import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/use-translation';
import type { PanelPaginated } from '@/types/panel';

type PanelPaginationProps = {
    meta: PanelPaginated<unknown>['meta'];
    onPageChange: (page: number) => void;
    disabled?: boolean;
};

/**
 * Previous / next controls and the "showing x–y of z" summary of a panel API list.
 * Renders nothing when everything fits in one page.
 */
export default function PanelPagination({
    meta,
    onPageChange,
    disabled = false,
}: PanelPaginationProps) {
    const { t } = useTranslation();

    if (meta.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={t('common.pagination')}
            className="flex flex-wrap items-center justify-between gap-3 pt-2 text-sm"
        >
            <span className="text-muted-foreground">
                {t('common.showingRange', {
                    from: meta.from ?? 0,
                    to: meta.to ?? 0,
                    total: meta.total,
                })}
            </span>
            <div className="flex gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={disabled || meta.current_page <= 1}
                    onClick={() => onPageChange(meta.current_page - 1)}
                >
                    {t('common.previous')}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={disabled || meta.current_page >= meta.last_page}
                    onClick={() => onPageChange(meta.current_page + 1)}
                >
                    {t('common.next')}
                </Button>
            </div>
        </nav>
    );
}
