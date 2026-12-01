import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTranslation } from '@/i18n/use-translation';

type ReviewQuizPromptDialogProps = {
    open: boolean;
    loading: boolean;
    onAccept: () => void;
    onDecline: () => void;
};

/**
 * The quiz opens the review and is optional: every time the session reaches it, the
 * student chooses between the quiz and going straight to the figures. The answer is not
 * stored. Closing the dialog (button or Escape) counts as "no"; a click outside does
 * nothing, so the quiz is not skipped by accident.
 */
export function ReviewQuizPromptDialog({
    open,
    loading,
    onAccept,
    onDecline,
}: ReviewQuizPromptDialogProps) {
    const { t } = useTranslation();

    return (
        <Dialog
            open={open}
            onOpenChange={(nextOpen) => {
                if (!nextOpen && !loading) {
                    onDecline();
                }
            }}
        >
            <DialogContent
                className="cubania-landing cubania-review-welcome"
                onInteractOutside={(event) => event.preventDefault()}
            >
                <div className="cubania-review-welcome__content">
                    <DialogHeader>
                        <DialogTitle className="cubania-review-welcome__title">
                            {t('review.quizPrompt.title')}
                        </DialogTitle>
                        <DialogDescription className="cubania-review-welcome__body">
                            {t('review.quizPrompt.body')}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="cubania-review__actions">
                        <button
                            type="button"
                            className="cubania-btn cubania-btn--primary cubania-review-welcome__confirm"
                            disabled={loading}
                            onClick={onAccept}
                            data-cubania-cursor="interactive"
                        >
                            {t('review.quizPrompt.accept')}
                        </button>
                        <button
                            type="button"
                            className="cubania-btn cubania-btn--secondary cubania-review-welcome__confirm"
                            disabled={loading}
                            onClick={onDecline}
                            data-cubania-cursor="interactive"
                        >
                            {loading
                                ? t('review.loading')
                                : t('review.quizPrompt.decline')}
                        </button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
