<?php

declare(strict_types=1);

namespace App\Services\Review;

use App\Enums\ReviewStep;
use App\Models\ReviewSession;

/**
 * Works out where a student should continue a session, so every client resumes it the
 * same way: quiz (optional) → figures → songs → done.
 */
final class ReviewProgressResolver
{
    public function __construct(
        private readonly ReviewSessionService $sessionService,
        private readonly FigureSelectionService $figureSelectionService,
        private readonly QuizGeneratorService $quizGeneratorService,
        private readonly SongRecommendationService $songRecommendationService,
    ) {}

    /**
     * Songs are picked when the student reaches the music step, and finishing is allowed
     * after the timer runs out, so a session with songs stays on that step even when it
     * expired. Chosen figures mean the quiz is behind; otherwise the quiz is offered first
     * while it has questions left. It is optional and declining it is not stored: the
     * client asks again on every resume and can go straight to the figures.
     */
    public function nextStep(ReviewSession $session): ReviewStep
    {
        if ($session->completed_at !== null) {
            return ReviewStep::Completed;
        }

        if ($this->songRecommendationService->hasReachedSongs($session)) {
            return ReviewStep::Songs;
        }

        if ($this->sessionService->hasExpired($session)) {
            return ReviewStep::Expired;
        }

        if ($this->figureSelectionService->hasSelectedFigures($session)) {
            return ReviewStep::ReviewFigures;
        }

        if (! $this->quizGeneratorService->isOver($session)) {
            return ReviewStep::Quiz;
        }

        return ReviewStep::SelectFigures;
    }
}
