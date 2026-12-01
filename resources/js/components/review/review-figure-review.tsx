import { useCallback, useState } from 'react';
import { youtubeVideoId } from '@/components/base/cubania/youtube-embed-url';
import { ReviewFiguresDoneDialog } from '@/components/review/review-figures-done-dialog';
import { ReviewVideoPlayer } from '@/components/review/review-video-player';
import { useTranslation } from '@/i18n/use-translation';
import { fetchFigureVideoUrl } from '@/lib/review-service';
import type { ReviewLevelContent } from '@/types/review';

type ReviewFigureReviewProps = {
    sessionId: number;
    figure: ReviewLevelContent;
    index: number;
    total: number;
    loading: boolean;
    onContinue: () => void;
    onPrevious: () => void;
};

export function ReviewFigureReview({
    sessionId,
    figure,
    index,
    total,
    loading,
    onContinue,
    onPrevious,
}: ReviewFigureReviewProps) {
    const { t } = useTranslation();
    const [confirmOpen, setConfirmOpen] = useState(false);
    const isFirst = index === 0;
    const isLast = index >= total - 1;
    const videoId = figure.video_url ? youtubeVideoId(figure.video_url) : null;
    const hasFile = figure.video.available;
    const loadFileUrl = useCallback(
        () => fetchFigureVideoUrl(sessionId, figure.id),
        [sessionId, figure.id],
    );

    return (
        <section className="cubania-review__panel">
            <p className="cubania-review__muted">
                {t('review.figureReview.counter', {
                    current: index + 1,
                    total,
                })}
                {figure.level_name ? ` · ${figure.level_name}` : ''}
            </p>
            <h2 className="cubania-review__panel-title">{figure.name}</h2>
            {figure.description ? (
                <p className="cubania-review__panel-lead">
                    {figure.description}
                </p>
            ) : null}

            {videoId || hasFile ? (
                <ReviewVideoPlayer
                    key={figure.id}
                    title={figure.name}
                    videoId={videoId}
                    loadFileUrl={hasFile ? loadFileUrl : null}
                />
            ) : null}

            <div className="cubania-review__actions cubania-review__actions--spread">
                {isFirst ? (
                    <span aria-hidden />
                ) : (
                    <button
                        type="button"
                        className="cubania-btn cubania-btn--secondary"
                        disabled={loading}
                        onClick={onPrevious}
                        data-cubania-cursor="interactive"
                    >
                        {t('review.figureReview.previous')}
                    </button>
                )}
                <button
                    type="button"
                    className="cubania-btn cubania-btn--primary"
                    disabled={loading}
                    onClick={isLast ? () => setConfirmOpen(true) : onContinue}
                    data-cubania-cursor="interactive"
                >
                    {loading
                        ? t('review.figureReview.saving')
                        : isLast
                          ? t('review.figureReview.toSongs')
                          : t('review.figureReview.next')}
                </button>
            </div>

            <ReviewFiguresDoneDialog
                open={confirmOpen}
                onConfirm={() => {
                    setConfirmOpen(false);
                    onContinue();
                }}
                onCancel={() => setConfirmOpen(false)}
            />
        </section>
    );
}
