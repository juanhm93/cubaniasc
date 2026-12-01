import { useCallback, useEffect, useRef, useState } from 'react';
import { useTranslation } from '@/i18n/use-translation';
import {
    ReviewApiError,
    clearReviewAuth,
    completeReviewSession,
    fetchCurrentReviewSession,
    fetchFigureOptions,
    fetchNextQuizQuestion,
    fetchSessionSongs,
    fetchStreak,
    loadReviewAuth,
    logoutReview,
    recordFigureView,
    requestReviewCode,
    startReviewSession,
    storeSelectedFigures,
    submitQuizAnswer,
    verifyReviewCode,
} from '@/lib/review-service';
import type { ReviewIdentifier } from '@/lib/review-service';
import type {
    CurrentSessionResult,
    QuizFeedback,
    ReviewAuth,
    ReviewLevelContent,
    ReviewQuizItem,
    ReviewSession,
    ReviewSong,
    ReviewStep,
    ReviewStreak,
} from '@/types/review';

/**
 * Steps that run against the clock: when the timer reaches zero the panel moves to `expired`.
 */
export const TIMED_STEPS: ReviewStep[] = [
    'quiz-prompt',
    'quiz',
    'figures-select',
    'figures-review',
];

/**
 * Figures to choose when the session does not say it (a client loaded before the
 * per-course setting existed).
 */
const DEFAULT_FIGURE_SELECTION_COUNT = 2;

export function formatTimer(seconds: number): string {
    const safeSeconds = Math.max(0, seconds);
    const mins = Math.floor(safeSeconds / 60);
    const secs = safeSeconds % 60;

    return `${mins}:${secs.toString().padStart(2, '0')}`;
}

export function useReviewPanel() {
    const { t } = useTranslation();
    const [auth, setAuth] = useState<ReviewAuth | null>(() => loadReviewAuth());
    const [step, setStep] = useState<ReviewStep>(() =>
        loadReviewAuth() ? 'dashboard' : 'identify',
    );
    const [syncing, setSyncing] = useState(() => loadReviewAuth() !== null);
    const [session, setSession] = useState<ReviewSession | null>(null);
    const [figureOptions, setFigureOptions] = useState<ReviewLevelContent[]>(
        [],
    );
    const [selectedFigureIds, setSelectedFigureIds] = useState<number[]>([]);
    const [selectedFigures, setSelectedFigures] = useState<
        ReviewLevelContent[]
    >([]);
    const [reviewFigureIndex, setReviewFigureIndex] = useState(0);
    /** Figures whose view was already recorded in this session, so going back and forth does not duplicate it. */
    const recordedFigureIdsRef = useRef<Set<number>>(new Set());
    const [quizItem, setQuizItem] = useState<ReviewQuizItem | null>(null);
    const [quizFeedback, setQuizFeedback] = useState<QuizFeedback | null>(null);
    const [selectedOptionId, setSelectedOptionId] = useState<number | null>(
        null,
    );
    const [answeredCount, setAnsweredCount] = useState(0);
    const [songs, setSongs] = useState<ReviewSong[]>([]);
    const [streak, setStreak] = useState<ReviewStreak | null>(null);
    const [previousStreakCount, setPreviousStreakCount] = useState(0);
    const [remainingSeconds, setRemainingSeconds] = useState(0);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [pendingIdentifier, setPendingIdentifier] =
        useState<ReviewIdentifier | null>(null);

    const resetPanelState = useCallback(() => {
        setSession(null);
        setFigureOptions([]);
        setSelectedFigureIds([]);
        setSelectedFigures([]);
        setReviewFigureIndex(0);
        recordedFigureIdsRef.current = new Set();
        setQuizItem(null);
        setQuizFeedback(null);
        setSelectedOptionId(null);
        setAnsweredCount(0);
        setSongs([]);
        setRemainingSeconds(0);
    }, []);

    const handleApiError = useCallback(
        (err: unknown) => {
            if (!(err instanceof ReviewApiError)) {
                setError(t('review.errors.unexpected'));

                return;
            }

            switch (err.status) {
                case 401:
                    clearReviewAuth();
                    setAuth(null);
                    setStreak(null);
                    resetPanelState();
                    setStep('identify');
                    setError(t('review.errors.sessionEnded'));

                    return;
                case 409:
                    if (err.isDailyLock) {
                        resetPanelState();
                        setStep('locked');
                        setError(null);

                        return;
                    }

                    break;
                case 410:
                    setStep('expired');
                    setError(null);

                    return;
                case 422:
                    if (err.hasValidationErrors) {
                        setError(t('review.errors.invalidData'));

                        return;
                    }

                    break;
                case 429:
                    setError(t('review.errors.tooManyAttempts'));

                    return;
            }

            setError(err.message || t('review.errors.unexpected'));
        },
        [resetPanelState, t],
    );

    const applySession = useCallback((fresh: ReviewSession) => {
        setSession(fresh);
        setRemainingSeconds(fresh.remaining_seconds);
        setAnsweredCount(fresh.quiz_answered_count ?? 0);
        setSelectedFigures(fresh.selected_figures ?? []);
    }, []);

    const goToSongs = useCallback(async (sessionId: number) => {
        const sessionSongs = await fetchSessionSongs(sessionId);
        setSongs(sessionSongs);
        setStep('songs');
    }, []);

    const goToFigureSelection = useCallback(async (sessionId: number) => {
        const options = await fetchFigureOptions(sessionId);
        setSelectedFigureIds([]);
        setFigureOptions(options);
        setStep('figures-select');
    }, []);

    /**
     * The quiz opens the session: once it has no questions left the panel moves on to
     * choosing the figures.
     */
    const goToNextQuestion = useCallback(
        async (sessionId: number) => {
            const question = await fetchNextQuizQuestion(sessionId);

            setQuizFeedback(null);
            setSelectedOptionId(null);

            if (question === null) {
                setQuizItem(null);
                await goToFigureSelection(sessionId);

                return;
            }

            setQuizItem(question);
            setStep('quiz');
        },
        [goToFigureSelection],
    );

    /**
     * The quiz is optional: when it still has questions the panel asks whether to take it
     * (the next question is already loaded for the "yes"). The answer is not stored, so
     * a reload asks again.
     */
    const offerQuiz = useCallback(
        async (sessionId: number) => {
            const question = await fetchNextQuizQuestion(sessionId);

            setQuizFeedback(null);
            setSelectedOptionId(null);

            if (question === null) {
                setQuizItem(null);
                await goToFigureSelection(sessionId);

                return;
            }

            setQuizItem(question);
            setStep('quiz-prompt');
        },
        [goToFigureSelection],
    );

    /**
     * Puts the panel on the step that matches the server state, so a reload or a second
     * device resumes the same session instead of starting over. Order: quiz (optional) →
     * figures → songs.
     */
    const resumeSession = useCallback(
        async (active: ReviewSession) => {
            applySession(active);

            if (active.expired) {
                setStep('expired');

                return;
            }

            if ((active.selected_figures ?? []).length > 0) {
                setReviewFigureIndex(0);
                setStep('figures-review');

                return;
            }

            if ((active.quiz_answered_count ?? 0) < active.quiz_max) {
                await offerQuiz(active.id);

                return;
            }

            await goToFigureSelection(active.id);
        },
        [applySession, goToFigureSelection, offerQuiz],
    );

    /**
     * Applies the server state (current session + streak) to the panel.
     */
    const applyServerState = useCallback(
        async ([current, currentStreak]: [
            CurrentSessionResult,
            ReviewStreak,
        ]) => {
            setStreak(currentStreak);
            setError(null);

            if (current.status === 'locked') {
                resetPanelState();
                setStep('locked');

                return;
            }

            if (current.status === 'none') {
                resetPanelState();
                setStep('dashboard');

                return;
            }

            await resumeSession(current.session);
        },
        [resetPanelState, resumeSession],
    );

    const syncWithServer = useCallback(async () => {
        setSyncing(true);

        try {
            await applyServerState(
                await Promise.all([fetchCurrentReviewSession(), fetchStreak()]),
            );
        } catch (err) {
            handleApiError(err);
        } finally {
            setSyncing(false);
        }
    }, [applyServerState, handleApiError]);

    useEffect(() => {
        if (loadReviewAuth() === null) {
            return;
        }

        Promise.all([fetchCurrentReviewSession(), fetchStreak()])
            .then(applyServerState)
            .catch(handleApiError)
            .finally(() => setSyncing(false));
    }, [applyServerState, handleApiError]);

    const isTimedStep = TIMED_STEPS.includes(step);

    useEffect(() => {
        if (!session || !isTimedStep) {
            return;
        }

        const expiresAt = Date.parse(session.expires_at);
        const tick = (): void => {
            const seconds = Math.max(
                0,
                Math.round((expiresAt - Date.now()) / 1000),
            );

            setRemainingSeconds(seconds);

            if (seconds === 0) {
                setStep('expired');
            }
        };

        const interval = window.setInterval(tick, 1000);

        return () => window.clearInterval(interval);
    }, [session, isTimedStep]);

    const run = async (action: () => Promise<void>): Promise<void> => {
        setLoading(true);
        setError(null);

        try {
            await action();
        } catch (err) {
            handleApiError(err);
        } finally {
            setLoading(false);
        }
    };

    const requestCode = (identifier: ReviewIdentifier) =>
        run(async () => {
            await requestReviewCode(identifier);
            setPendingIdentifier(identifier);
        });

    const resendCode = () =>
        pendingIdentifier ? requestCode(pendingIdentifier) : Promise.resolve();

    const changeIdentifier = () => {
        setPendingIdentifier(null);
        setError(null);
    };

    const verifyCode = async (code: string) => {
        if (!pendingIdentifier) {
            return;
        }

        setLoading(true);
        setError(null);

        try {
            const nextAuth = await verifyReviewCode(pendingIdentifier, code);
            setPendingIdentifier(null);
            setAuth(nextAuth);
            await syncWithServer();
        } catch (err) {
            if (err instanceof ReviewApiError && err.status === 422) {
                setError(t('review.identify.invalidCode'));
            } else {
                handleApiError(err);
            }
        } finally {
            setLoading(false);
        }
    };

    const startReview = () =>
        run(async () => {
            const created = await startReviewSession();
            await resumeSession(created);
        });

    /** Figures the student must choose, set by the course of the session. */
    const figureSelectionCount =
        session?.figure_selection_count ?? DEFAULT_FIGURE_SELECTION_COUNT;

    const toggleFigure = (figureId: number) => {
        setSelectedFigureIds((current) => {
            if (current.includes(figureId)) {
                return current.filter((id) => id !== figureId);
            }

            if (current.length >= figureSelectionCount) {
                return current;
            }

            return [...current, figureId];
        });
    };

    const confirmFigureSelection = () =>
        run(async () => {
            if (!session) {
                return;
            }

            if (figureOptions.length === 0) {
                await goToSongs(session.id);

                return;
            }

            if (
                selectedFigureIds.length !==
                Math.min(figureSelectionCount, figureOptions.length)
            ) {
                return;
            }

            const figures = await storeSelectedFigures(
                session.id,
                selectedFigureIds,
            );
            setSelectedFigures(figures);
            setReviewFigureIndex(0);
            setStep('figures-review');
        });

    const continueFigureReview = () =>
        run(async () => {
            const currentFigure = selectedFigures[reviewFigureIndex];

            if (!session || !currentFigure) {
                return;
            }

            if (!recordedFigureIdsRef.current.has(currentFigure.id)) {
                await recordFigureView(session.id, currentFigure.id);
                recordedFigureIdsRef.current.add(currentFigure.id);
            }

            if (reviewFigureIndex < selectedFigures.length - 1) {
                setReviewFigureIndex((index) => index + 1);

                return;
            }

            await goToSongs(session.id);
        });

    /** Going back only moves the index: the previous figure's view is already recorded. */
    const previousFigureReview = () => {
        if (loading) {
            return;
        }

        setError(null);
        setReviewFigureIndex((index) => Math.max(0, index - 1));
    };

    const answerQuiz = (optionId: number) =>
        run(async () => {
            if (!session || !quizItem || quizFeedback) {
                return;
            }

            setSelectedOptionId(optionId);

            try {
                const feedback = await submitQuizAnswer(
                    session.id,
                    quizItem.id,
                    optionId,
                );
                setQuizFeedback(feedback);
                setAnsweredCount((count) => count + 1);
            } catch (err) {
                setSelectedOptionId(null);

                throw err;
            }
        });

    const continueQuiz = () =>
        run(async () => {
            if (!session) {
                return;
            }

            await goToNextQuestion(session.id);
        });

    /** "Yes" to the quiz prompt: the first question is already loaded. */
    const acceptQuiz = () => {
        setStep('quiz');
    };

    /** "No" to the quiz prompt: straight to the figures. Nothing is stored. */
    const declineQuiz = () =>
        run(async () => {
            if (!session) {
                return;
            }

            setQuizItem(null);
            await goToFigureSelection(session.id);
        });

    const showSongs = () =>
        run(async () => {
            if (!session) {
                return;
            }

            await goToSongs(session.id);
        });

    const finishSession = () =>
        run(async () => {
            if (!session) {
                return;
            }

            setPreviousStreakCount(streak?.current_streak ?? 0);

            const result = await completeReviewSession(session.id);
            setSession(result.session);
            setStreak(result.streak);
            setStep('complete');
        });

    const signOut = async () => {
        setLoading(true);

        try {
            await logoutReview();
        } catch {
            // The local token is cleared anyway.
        } finally {
            setAuth(null);
            setStreak(null);
            resetPanelState();
            setStep('identify');
            setLoading(false);
            setError(null);
        }
    };

    return {
        auth,
        step,
        syncing,
        session,
        figureOptions,
        selectedFigureIds,
        selectedFigures,
        reviewFigureIndex,
        quizItem,
        quizFeedback,
        selectedOptionId,
        answeredCount,
        songs,
        streak,
        previousStreakCount,
        remainingSeconds,
        loading,
        error,
        codeSent: pendingIdentifier !== null,
        requestCode,
        resendCode,
        changeIdentifier,
        verifyCode,
        startReview,
        toggleFigure,
        confirmFigureSelection,
        continueFigureReview,
        previousFigureReview,
        answerQuiz,
        continueQuiz,
        acceptQuiz,
        declineQuiz,
        figureSelectionCount,
        showSongs,
        finishSession,
        signOut,
        refresh: syncWithServer,
    };
}
