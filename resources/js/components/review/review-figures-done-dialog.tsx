import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTranslation } from '@/i18n/use-translation';

type ReviewFiguresDoneDialogProps = {
    open: boolean;
    onConfirm: () => void;
    onCancel: () => void;
};

/**
 * Asked on the last figure before moving on to the music: once there, the student cannot
 * come back to today's figures. Closing the dialog (button, Escape or a click outside)
 * keeps the student on the videos.
 */
export function ReviewFiguresDoneDialog({
    open,
    onConfirm,
    onCancel,
}: ReviewFiguresDoneDialogProps) {
    const { t } = useTranslation();

    return (
        <Dialog
            open={open}
            onOpenChange={(nextOpen) => {
                if (!nextOpen) {
                    onCancel();
                }
            }}
        >
            <DialogContent className="cubania-landing cubania-review-welcome">
                <div className="cubania-review-welcome__content">
                    <DialogHeader>
                        <DialogTitle className="cubania-review-welcome__title">
                            {t('review.figureReview.confirm.title')}
                        </DialogTitle>
                        <DialogDescription className="cubania-review-welcome__body">
                            {t('review.figureReview.confirm.body')}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="cubania-review__actions">
                        <button
                            type="button"
                            className="cubania-btn cubania-btn--primary cubania-review-welcome__confirm"
                            onClick={onConfirm}
                            data-cubania-cursor="interactive"
                        >
                            {t('review.figureReview.confirm.accept')}
                        </button>
                        <button
                            type="button"
                            className="cubania-btn cubania-btn--secondary cubania-review-welcome__confirm"
                            onClick={onCancel}
                            data-cubania-cursor="interactive"
                        >
                            {t('review.figureReview.confirm.back')}
                        </button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
