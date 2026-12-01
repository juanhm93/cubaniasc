import { Eye } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { youtubeWatchUrlToEmbedUrl } from '@/components/base/cubania/youtube-embed-url';
import InputError from '@/components/input-error';
import PanelQueryState from '@/components/panel-query-state';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { PanelQuery } from '@/hooks/use-panel-query';
import { useTranslation } from '@/i18n/use-translation';
import { update as courseProgressUpdate } from '@/routes/panel/v1/courses/progress';
import apiClient from '@/services/apiClient';
import type { CourseFigure, PanelCollection, PanelCourse } from '@/types/panel';

/**
 * Resolves a stored video URL to an embeddable iframe src, a direct file for
 * <video>, or falls back to opening the link (unknown hosts).
 */
function videoPresentation(
    url: string,
):
    | { kind: 'iframe'; src: string }
    | { kind: 'video'; src: string }
    | { kind: 'external'; href: string } {
    const trimmed = url.trim();

    if (!trimmed) {
        return { kind: 'external', href: '#' };
    }

    try {
        const parsed = new URL(trimmed);

        if (
            parsed.hostname === 'youtu.be' ||
            parsed.hostname.includes('youtube.com') ||
            parsed.hostname.includes('youtube-nocookie.com')
        ) {
            const embed = youtubeWatchUrlToEmbedUrl(trimmed);

            return {
                kind: 'iframe',
                src: `${embed}${embed.includes('?') ? '&' : '?'}rel=0`,
            };
        }

        if (parsed.hostname.includes('vimeo.com')) {
            if (parsed.hostname.startsWith('player.')) {
                return { kind: 'iframe', src: trimmed };
            }

            const id = parsed.pathname.match(/\/(\d+)/)?.[1];

            if (id) {
                return {
                    kind: 'iframe',
                    src: `https://player.vimeo.com/video/${id}`,
                };
            }
        }
    } catch {
        // Treat as non-URL string below.
    }

    if (/\.(mp4|webm|ogg)(\?|$)/i.test(trimmed)) {
        return { kind: 'video', src: trimmed };
    }

    return { kind: 'external', href: trimmed };
}

function withCoverage(
    current: PanelCollection<CourseFigure> | null,
    figureId: number,
    covered: boolean,
): PanelCollection<CourseFigure> | null {
    if (current === null) {
        return current;
    }

    return {
        data: current.data.map((figure) =>
            figure.id === figureId ? { ...figure, covered } : figure,
        ),
    };
}

type CourseFiguresPanelProps = {
    course: PanelCourse;
    progressQuery: PanelQuery<PanelCollection<CourseFigure>>;
    advancing: boolean;
    advanceError?: string;
    onAdvanceLevel: () => void;
};

/**
 * Figures of the course's level. Checking one updates it right away and rolls it back
 * if the server rejects it.
 */
export function CourseFiguresPanel({
    course,
    progressQuery,
    advancing,
    advanceError,
    onAdvanceLevel,
}: CourseFiguresPanelProps) {
    const { t } = useTranslation();
    const [previewFigure, setPreviewFigure] = useState<CourseFigure | null>(
        null,
    );
    const figures = progressQuery.data?.data ?? [];
    const coveredCount = figures.filter((figure) => figure.covered).length;

    function toggleFigure(figure: CourseFigure): void {
        const covered = !figure.covered;

        progressQuery.setData((current) =>
            withCoverage(current, figure.id, covered),
        );

        apiClient
            .put(courseProgressUpdate.url(course.id), {
                level_content_id: figure.id,
                covered,
            })
            .catch(() => {
                progressQuery.setData((current) => {
                    const currentFigure = current?.data.find(
                        (row) => row.id === figure.id,
                    );

                    // A later click already flipped it back; keep that.
                    return currentFigure?.covered === covered
                        ? withCoverage(current, figure.id, !covered)
                        : current;
                });
                toast.error(t('admin.courses.figureSaveFailed'));
            });
    }

    function confirmAdvance(): void {
        if (
            course.next_level !== null &&
            confirm(
                t('admin.courses.advanceLevelConfirm', {
                    name: course.next_level.name,
                }),
            )
        ) {
            onAdvanceLevel();
        }
    }

    const preview =
        previewFigure?.video_url != null
            ? videoPresentation(previewFigure.video_url)
            : null;

    return (
        <section className="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <div className="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div className="min-w-0">
                    <h2 className="text-lg font-medium">
                        {t('admin.courses.figuresTitle', {
                            level: course.level?.name ?? t('common.level'),
                        })}
                    </h2>
                    <p className="text-xs text-muted-foreground">
                        {t('admin.courses.figuresDescription')}
                    </p>
                    {figures.length > 0 ? (
                        <p className="mt-1 text-xs font-medium tabular-nums">
                            {t('admin.courses.figuresProgress', {
                                covered: coveredCount,
                                total: figures.length,
                            })}
                        </p>
                    ) : null}
                </div>
                <div className="grid gap-1">
                    {course.next_level !== null ? (
                        <Button
                            type="button"
                            className="h-10 w-full sm:h-8 sm:w-auto"
                            size="sm"
                            disabled={advancing}
                            onClick={confirmAdvance}
                        >
                            {t('admin.courses.advanceToLevel', {
                                name: course.next_level.name,
                            })}
                        </Button>
                    ) : (
                        <span className="text-xs text-muted-foreground">
                            {t('admin.courses.noNextLevel')}
                        </span>
                    )}
                    <InputError message={advanceError} />
                </div>
            </div>

            <PanelQueryState
                query={progressQuery}
                isEmpty={(result) => result.data.length === 0}
                empty={
                    <p className="text-sm text-muted-foreground">
                        {t('admin.courses.noFiguresInCatalog')}
                    </p>
                }
            >
                {(result) => (
                    <ul className="divide-y divide-sidebar-border/70 rounded-lg border border-sidebar-border/70">
                        {result.data.map((figure) => (
                            <li
                                key={figure.id}
                                className="flex min-h-14 items-center gap-1 pr-1"
                            >
                                <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-3 self-stretch px-3 py-3">
                                    <Checkbox
                                        className="size-5"
                                        checked={figure.covered}
                                        onCheckedChange={() =>
                                            toggleFigure(figure)
                                        }
                                        aria-label={t(
                                            'admin.courses.figureViewedAria',
                                            { name: figure.name },
                                        )}
                                    />
                                    <span className="min-w-0 flex-1 text-sm break-words">
                                        {figure.name}
                                    </span>
                                </label>
                                {figure.video_url ? (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="size-10 shrink-0 text-muted-foreground"
                                        aria-label={t(
                                            'admin.courses.viewFigureAria',
                                            { name: figure.name },
                                        )}
                                        onClick={() => setPreviewFigure(figure)}
                                    >
                                        <Eye className="size-5" aria-hidden />
                                    </Button>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                )}
            </PanelQueryState>

            <Dialog
                open={previewFigure !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPreviewFigure(null);
                    }
                }}
            >
                <DialogContent className="sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {previewFigure?.name ?? t('common.figure')}
                        </DialogTitle>
                        <DialogDescription>
                            {t('admin.courses.figurePreviewDescription')}
                        </DialogDescription>
                    </DialogHeader>
                    {preview?.kind === 'iframe' ? (
                        <div className="aspect-video w-full overflow-hidden rounded-md border bg-black">
                            <iframe
                                title={previewFigure?.name ?? ''}
                                src={preview.src}
                                className="size-full"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowFullScreen
                            />
                        </div>
                    ) : preview?.kind === 'video' ? (
                        <video
                            src={preview.src}
                            controls
                            className="w-full rounded-md"
                        >
                            {t('admin.courses.videoFormatUnsupported')}
                        </video>
                    ) : preview?.kind === 'external' ? (
                        <p className="text-sm text-muted-foreground">
                            <a
                                href={preview.href}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-medium text-primary underline underline-offset-4"
                            >
                                {t('admin.courses.openVideoLink')}
                            </a>
                        </p>
                    ) : null}
                </DialogContent>
            </Dialog>
        </section>
    );
}
