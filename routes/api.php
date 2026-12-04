<?php

use App\Enums\PlatformAbility;
use App\Http\Controllers\Api\Panel\V1\CourseAttendanceController as PanelCourseAttendanceController;
use App\Http\Controllers\Api\Panel\V1\CourseController as PanelCourseController;
use App\Http\Controllers\Api\Panel\V1\CourseProgressController as PanelCourseProgressController;
use App\Http\Controllers\Api\Panel\V1\CourseSessionController as PanelCourseSessionController;
use App\Http\Controllers\Api\Panel\V1\DanceTypeController as PanelDanceTypeController;
use App\Http\Controllers\Api\Panel\V1\EnrollmentController as PanelEnrollmentController;
use App\Http\Controllers\Api\Panel\V1\LevelContentController as PanelLevelContentController;
use App\Http\Controllers\Api\Panel\V1\LevelContentVideoController as PanelLevelContentVideoController;
use App\Http\Controllers\Api\Panel\V1\LevelController as PanelLevelController;
use App\Http\Controllers\Api\Panel\V1\LevelVideoLibraryController as PanelLevelVideoLibraryController;
use App\Http\Controllers\Api\Panel\V1\MeController as PanelMeController;
use App\Http\Controllers\Api\Panel\V1\OneTimeSessionController as PanelOneTimeSessionController;
use App\Http\Controllers\Api\Panel\V1\OptionController as PanelOptionController;
use App\Http\Controllers\Api\Panel\V1\PaymentController as PanelPaymentController;
use App\Http\Controllers\Api\Panel\V1\PreRegistrationController as PanelPreRegistrationController;
use App\Http\Controllers\Api\Panel\V1\RecommendedSongController as PanelRecommendedSongController;
use App\Http\Controllers\Api\Panel\V1\StudentController as PanelStudentController;
use App\Http\Controllers\Api\Review\ReviewAuthController;
use App\Http\Controllers\Api\Review\ReviewQuizController;
use App\Http\Controllers\Api\Review\ReviewSessionController;
use App\Http\Controllers\Api\Review\ReviewStreakController;
use App\Http\Controllers\Api\Review\VerifyReviewLoginCodeController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\RequestLoginCodeController;
use App\Http\Controllers\Api\V1\Auth\VerifyLoginCodeController;
use App\Http\Controllers\Api\V1\LevelContentController as AppLevelContentController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\Review\ReviewQuizController as AppReviewQuizController;
use App\Http\Controllers\Api\V1\Review\ReviewSessionController as AppReviewSessionController;
use App\Http\Controllers\Api\V1\Review\ReviewTodayController;
use App\Http\Controllers\Api\V1\SongController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/*
| API v1 for the mobile app. Students sign in with a one-time code emailed to them
| and receive a Sanctum token with the `app` ability. Contract: docs/api/v1/openapi.yaml
*/
Route::prefix('v1')->name('v1.')->group(function (): void {
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('request-code', RequestLoginCodeController::class)
            ->middleware('throttle:app-login-request')
            ->name('request-code');

        Route::post('verify-code', VerifyLoginCodeController::class)
            ->middleware('throttle:app-login-verify')
            ->name('verify-code');
    });

    Route::middleware(['auth:sanctum', 'app.student'])->group(function (): void {
        Route::get('me', MeController::class)->name('me');
        Route::post('auth/logout', LogoutController::class)->name('auth.logout');

        // The student's figures (their level and the earlier ones) and the MP4 of each one.
        Route::get('level-contents', [AppLevelContentController::class, 'index'])->name('level-contents.index');
        Route::post('level-contents/{content}/download-url', [AppLevelContentController::class, 'downloadUrl'])
            ->middleware('throttle:60,1')
            ->name('level-contents.download-url');

        // The student's music library: songs of their level and the earlier ones.
        Route::get('songs', [SongController::class, 'index'])->name('songs.index');
        Route::post('songs/{song}/audio-url', [SongController::class, 'audioUrl'])
            ->middleware('throttle:60,1')
            ->name('songs.audio-url');

        // Daily review ("repaso"). Shares services and repositories with the web panel below.
        Route::prefix('review')->name('review.')->group(function (): void {
            Route::get('today', ReviewTodayController::class)->name('today');

            Route::post('sessions', [AppReviewSessionController::class, 'store'])->name('sessions.store');
            Route::get('sessions/{session}', [AppReviewSessionController::class, 'show'])->name('sessions.show');
            Route::get('sessions/{session}/figure-options', [AppReviewSessionController::class, 'figureOptions'])
                ->name('sessions.figure-options');
            Route::post('sessions/{session}/figures', [AppReviewSessionController::class, 'storeFigures'])
                ->name('sessions.figures.store');
            Route::post('sessions/{session}/figures/{figure}/view', [AppReviewSessionController::class, 'recordFigureView'])
                ->name('sessions.figures.view');
            Route::get('sessions/{session}/songs', [AppReviewSessionController::class, 'songs'])
                ->name('sessions.songs');
            Route::get('sessions/{session}/quiz/next', [AppReviewQuizController::class, 'next'])
                ->name('sessions.quiz.next');
            Route::post('sessions/{session}/quiz/{item}/answer', [AppReviewQuizController::class, 'answer'])
                ->name('sessions.quiz.answer');
            Route::post('sessions/{session}/complete', [AppReviewSessionController::class, 'complete'])
                ->name('sessions.complete');
        });
    });
});

/*
| Web review panel (/repaso). Students sign in with the same emailed one-time code as the
| app (shared rate limits) and receive a Sanctum token with the `review` ability.
*/
Route::prefix('review')->name('review.')->group(function (): void {
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('request-code', RequestLoginCodeController::class)
            ->middleware('throttle:app-login-request')
            ->name('request-code');

        Route::post('verify-code', VerifyReviewLoginCodeController::class)
            ->middleware('throttle:app-login-verify')
            ->name('verify-code');
    });

    Route::middleware(['auth:sanctum', 'review.student'])->group(function (): void {
        Route::get('me', [ReviewAuthController::class, 'me'])->name('me');
        Route::delete('logout', [ReviewAuthController::class, 'logout'])->name('logout');
        Route::get('streak', ReviewStreakController::class)->name('streak');

        Route::post('sessions', [ReviewSessionController::class, 'store'])->name('sessions.store');
        Route::get('sessions/current', [ReviewSessionController::class, 'current'])->name('sessions.current');
        Route::get('sessions/{session}', [ReviewSessionController::class, 'show'])->name('sessions.show');
        Route::get('sessions/{session}/figure-options', [ReviewSessionController::class, 'figureOptions'])
            ->name('sessions.figure-options');
        Route::post('sessions/{session}/figures', [ReviewSessionController::class, 'storeFigures'])
            ->name('sessions.figures.store');
        Route::post('sessions/{session}/figures/{content}/view', [ReviewSessionController::class, 'recordFigureView'])
            ->name('sessions.figures.view');
        Route::post('sessions/{session}/figures/{content}/video-url', [ReviewSessionController::class, 'figureVideoUrl'])
            ->middleware('throttle:60,1')
            ->name('sessions.figures.video-url');
        Route::get('sessions/{session}/songs', [ReviewSessionController::class, 'songs'])
            ->name('sessions.songs');
        Route::post('sessions/{session}/songs/{song}/audio-url', [ReviewSessionController::class, 'songAudioUrl'])
            ->middleware('throttle:60,1')
            ->name('sessions.songs.audio-url');
        Route::get('sessions/{session}/quiz/next', [ReviewQuizController::class, 'next'])
            ->name('sessions.quiz.next');
        Route::post('sessions/{session}/quiz/{item}/answer', [ReviewQuizController::class, 'answer'])
            ->name('sessions.quiz.answer');
        Route::post('sessions/{session}/complete', [ReviewSessionController::class, 'complete'])
            ->name('sessions.complete');
    });
});

/*
| Internal panel API, consumed by the team's screens. The browser authenticates with the
| web session cookie (Sanctum's stateful middleware adds session + CSRF only for requests
| coming from our own domain); external clients send a Sanctum Bearer token issued to a
| User with the `panel` ability plus one ability per section. Contract: docs/api/panel/v1/openapi.yaml
*/
Route::prefix('panel/v1')
    ->name('panel.v1.')
    ->middleware([EnsureFrontendRequestsAreStateful::class, 'auth:web,sanctum', 'panel.user', 'throttle:panel-api'])
    ->group(function (): void {
        Route::get('me', PanelMeController::class)->name('me');

        Route::prefix('options')->name('options.')->group(function (): void {
            $scheduling = PlatformAbility::Courses->value.','.PlatformAbility::OneTimeSessions->value;

            Route::get('places', [PanelOptionController::class, 'places'])
                ->middleware('ability:'.$scheduling)
                ->name('places');
            Route::get('teachers', [PanelOptionController::class, 'teachers'])
                ->middleware('ability:'.$scheduling)
                ->name('teachers');
            Route::get('levels', [PanelOptionController::class, 'levels'])
                ->middleware('ability:'.implode(',', [
                    PlatformAbility::Courses->value,
                    PlatformAbility::Students->value,
                    PlatformAbility::Content->value,
                ]))
                ->name('levels');
            Route::get('courses', [PanelOptionController::class, 'courses'])
                ->middleware('ability:'.implode(',', [
                    PlatformAbility::Courses->value,
                    PlatformAbility::Students->value,
                    PlatformAbility::Payments->value,
                ]))
                ->name('courses');
        });

        // Content catalog (/contenido): dance types, their levels and the levels' figures.
        Route::middleware('ability:'.PlatformAbility::Content->value)->group(function (): void {
            Route::get('dance-types', [PanelDanceTypeController::class, 'index'])->name('dance-types.index');
            Route::post('dance-types', [PanelDanceTypeController::class, 'store'])->name('dance-types.store');
            Route::post('dance-types/reorder', [PanelDanceTypeController::class, 'reorder'])->name('dance-types.reorder');
            Route::get('dance-types/{danceType}', [PanelDanceTypeController::class, 'show'])->name('dance-types.show');
            Route::patch('dance-types/{danceType}', [PanelDanceTypeController::class, 'update'])->name('dance-types.update');
            Route::delete('dance-types/{danceType}', [PanelDanceTypeController::class, 'destroy'])->name('dance-types.destroy');
            Route::post('dance-types/{danceType}/levels/reorder', [PanelLevelController::class, 'reorder'])
                ->name('dance-types.levels.reorder');
            Route::get('dance-types/{danceType}/levels/{level}', [PanelLevelController::class, 'show'])
                ->scopeBindings()
                ->name('dance-types.levels.show');

            Route::post('levels', [PanelLevelController::class, 'store'])->name('levels.store');
            Route::patch('levels/{level}', [PanelLevelController::class, 'update'])->name('levels.update');
            Route::delete('levels/{level}', [PanelLevelController::class, 'destroy'])->name('levels.destroy');
            Route::get('levels/{level}/video-library', [PanelLevelVideoLibraryController::class, 'show'])
                ->name('levels.video-library');
            Route::post('levels/{level}/contents', [PanelLevelContentController::class, 'store'])
                ->name('levels.contents.store');
            Route::post('levels/{level}/contents/reorder', [PanelLevelContentController::class, 'reorder'])
                ->name('levels.contents.reorder');
            Route::patch('level-contents/{levelContent}', [PanelLevelContentController::class, 'update'])
                ->name('level-contents.update');
            Route::delete('level-contents/{levelContent}', [PanelLevelContentController::class, 'destroy'])
                ->name('level-contents.destroy');

            // The figure's own MP4 in the R2 bucket. Browsers upload and download with signed URLs.
            Route::prefix('level-contents/{levelContent}/video')
                ->name('level-contents.video.')
                ->group(function (): void {
                    Route::post('upload-url', [PanelLevelContentVideoController::class, 'uploadUrl'])->name('upload-url');
                    Route::post('/', [PanelLevelContentVideoController::class, 'store'])->name('store');
                    Route::delete('/', [PanelLevelContentVideoController::class, 'destroy'])->name('destroy');
                    Route::get('library', [PanelLevelContentVideoController::class, 'library'])->name('library');
                    Route::get('library/preview-url', [PanelLevelContentVideoController::class, 'previewUrl'])
                        ->name('preview-url');
                    Route::post('link', [PanelLevelContentVideoController::class, 'link'])->name('link');
                    Route::get('stream-url', [PanelLevelContentVideoController::class, 'streamUrl'])->name('stream-url');
                    Route::get('download', [PanelLevelContentVideoController::class, 'download'])->name('download');
                });

            // Review music (/admin/recommended-songs). Writes and the bucket's audio stay on the web routes.
            Route::get('recommended-songs', [PanelRecommendedSongController::class, 'index'])
                ->name('recommended-songs.index');
        });

        Route::middleware('ability:'.PlatformAbility::Payments->value)->group(function (): void {
            Route::get('payments/students', [PanelPaymentController::class, 'students'])
                ->name('payments.students');
            Route::post('payments', [PanelPaymentController::class, 'store'])
                ->name('payments.store');
            Route::get('pre-registrations', [PanelPreRegistrationController::class, 'index'])
                ->name('pre-registrations.index');
        });

        Route::get('one-time-sessions', [PanelOneTimeSessionController::class, 'index'])
            ->middleware('ability:'.PlatformAbility::OneTimeSessions->value)
            ->name('one-time-sessions.index');

        // Course workspace: each block (header, roster, classes, attendance, figures) loads on its own.
        Route::middleware('ability:'.PlatformAbility::Courses->value)
            ->prefix('courses')
            ->name('courses.')
            ->group(function (): void {
                Route::get('/', [PanelCourseController::class, 'index'])->name('index');
                Route::get('{course}', [PanelCourseController::class, 'show'])->name('show');
                Route::get('{course}/students', [PanelCourseController::class, 'students'])->name('students');
                Route::get('{course}/students/{student}/attendance', [PanelCourseAttendanceController::class, 'student'])
                    ->name('students.attendance');
                Route::get('{course}/sessions', [PanelCourseSessionController::class, 'index'])->name('sessions.index');
                Route::get('{course}/attendance', [PanelCourseAttendanceController::class, 'show'])->name('attendance.show');
                Route::put('{course}/attendance', [PanelCourseAttendanceController::class, 'update'])->name('attendance.update');
                Route::get('{course}/progress', [PanelCourseProgressController::class, 'show'])->name('progress.show');
                Route::put('{course}/progress', [PanelCourseProgressController::class, 'update'])->name('progress.update');
            });

        Route::middleware('ability:'.PlatformAbility::Students->value)->group(function (): void {
            Route::get('enrollments', [PanelEnrollmentController::class, 'index'])
                ->name('enrollments.index');
            Route::get('students/{student}', [PanelStudentController::class, 'show'])
                ->name('students.show');
        });
    });
