<?php

namespace Tests\Feature\Review;

use App\Enums\EnrollmentStatus;
use App\Exceptions\Review\InvalidFigureSelectionException;
use App\Models\Course;
use App\Models\CourseLevelContentProgress;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\LevelContent;
use App\Models\ReviewSession;
use App\Models\Student;
use App\Models\StudentFigureView;
use App\Services\Review\FigureSelectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FigureSelectionServiceTest extends TestCase
{
    use RefreshDatabase;

    private FigureSelectionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(FigureSelectionService::class);
    }

    public function test_returns_recent_figure_views_first(): void
    {
        [$student, $level, $course] = $this->createEnrolledStudentContext();
        $figures = LevelContent::factory()->count(5)->for($level)->create();

        StudentFigureView::factory()->create([
            'student_id' => $student->id,
            'level_content_id' => $figures[0]->id,
            'viewed_at' => now()->subDays(3),
        ]);
        StudentFigureView::factory()->create([
            'student_id' => $student->id,
            'level_content_id' => $figures[1]->id,
            'viewed_at' => now()->subDay(),
        ]);
        StudentFigureView::factory()->create([
            'student_id' => $student->id,
            'level_content_id' => $figures[2]->id,
            'viewed_at' => now(),
        ]);

        $selectable = $this->service->getSelectableFigures($student, $level);

        $this->assertCount(4, $selectable);
        $this->assertSame(
            [$figures[2]->id, $figures[1]->id, $figures[0]->id],
            $selectable->take(3)->pluck('id')->all(),
        );
    }

    public function test_fills_missing_slots_with_course_progress(): void
    {
        [$student, $level, $course] = $this->createEnrolledStudentContext();
        $viewedFigure = LevelContent::factory()->for($level)->create(['name' => 'Viewed']);
        $progressFigure = LevelContent::factory()->for($level)->create(['name' => 'Progress']);

        StudentFigureView::factory()->create([
            'student_id' => $student->id,
            'level_content_id' => $viewedFigure->id,
            'viewed_at' => now(),
        ]);

        CourseLevelContentProgress::query()->create([
            'course_id' => $course->id,
            'level_content_id' => $progressFigure->id,
            'completed_at' => now()->subDay(),
        ]);

        $course->update(['review_custom_settings' => true, 'review_figure_options_count' => 2]);

        $selectable = $this->service->getSelectableFigures($student, $level);

        $this->assertCount(2, $selectable);
        $this->assertTrue($selectable->contains(fn ($figure) => $figure->is($viewedFigure)));
        $this->assertTrue($selectable->contains(fn ($figure) => $figure->is($progressFigure)));
    }

    public function test_fills_remaining_slots_with_random_level_figures(): void
    {
        [$student, $level] = $this->createEnrolledStudentContext();
        $figures = LevelContent::factory()->count(4)->for($level)->create();

        $selectable = $this->service->getSelectableFigures($student, $level);

        $this->assertCount(4, $selectable);
        $this->assertTrue($selectable->every(fn ($figure) => $figure->level_id === $level->id));
        $this->assertSame(4, $selectable->pluck('id')->unique()->count());
        $this->assertTrue($figures->pluck('id')->intersect($selectable->pluck('id'))->isNotEmpty());
    }

    public function test_figures_without_a_video_are_only_offered_when_there_are_not_enough_with_one(): void
    {
        [$student, $level] = $this->createEnrolledStudentContext();
        $withoutVideo = LevelContent::factory()->count(3)->withoutVideo()->for($level)->create();
        $youtube = LevelContent::factory()->count(2)->for($level)->create();
        $ownMp4 = LevelContent::factory()->withoutVideo()->withVideoFile()->for($level)->create();
        $recentWithoutVideo = $withoutVideo->first();

        StudentFigureView::factory()->create([
            'student_id' => $student->id,
            'level_content_id' => $recentWithoutVideo->id,
            'viewed_at' => now(),
        ]);

        $selectable = $this->service->getSelectableFigures($student, $level);

        $this->assertCount(4, $selectable);
        $this->assertEqualsCanonicalizing(
            [...$youtube->pluck('id')->all(), $ownMp4->id],
            $selectable->take(3)->pluck('id')->all(),
        );
        $this->assertFalse($selectable->last()->hasVideo());
    }

    public function test_figures_with_a_video_from_an_earlier_level_go_before_current_figures_without_one(): void
    {
        $earlier = Level::factory()->create(['sort_order' => 1]);
        [$student, $level] = $this->createEnrolledStudentContext(['dance_type_id' => $earlier->dance_type_id, 'sort_order' => 2]);
        $currentWithVideo = LevelContent::factory()->count(2)->for($level)->create();
        LevelContent::factory()->count(3)->withoutVideo()->for($level)->create();
        $earlierWithVideo = LevelContent::factory()->count(2)->for($earlier)->create();

        $selectable = $this->service->getSelectableFigures($student, $level);

        $this->assertEqualsCanonicalizing(
            [...$currentWithVideo->pluck('id')->all(), ...$earlierWithVideo->pluck('id')->all()],
            $selectable->pluck('id')->all(),
        );
    }

    public function test_figures_offered_by_level_put_the_ones_with_a_video_first(): void
    {
        $earlier = Level::factory()->create(['sort_order' => 1]);
        [$student, $level, $course] = $this->createEnrolledStudentContext(['dance_type_id' => $earlier->dance_type_id, 'sort_order' => 2]);
        $course->update([
            'review_custom_settings' => true,
            'review_previous_levels_count' => 1,
            'review_figure_options_count' => 2,
        ]);
        LevelContent::factory()->count(3)->withoutVideo()->for($level)->create();
        $currentWithVideo = LevelContent::factory()->for($level)->create();
        LevelContent::factory()->count(3)->withoutVideo()->for($earlier)->create();
        $earlierWithVideo = LevelContent::factory()->withoutVideo()->withVideoFile()->for($earlier)->create();

        $selectable = $this->service->getSelectableFigures($student, $level);

        $this->assertSame([$level->id, $level->id, $earlier->id, $earlier->id], $selectable->pluck('level_id')->all());
        $this->assertSame($currentWithVideo->id, $selectable[0]->id);
        $this->assertSame($earlierWithVideo->id, $selectable[2]->id);
    }

    public function test_stores_exactly_two_selected_figures(): void
    {
        [$student, $level] = $this->createEnrolledStudentContext();
        $figures = LevelContent::factory()->count(2)->for($level)->create();
        $session = ReviewSession::factory()->create([
            'student_id' => $student->id,
            'level_id' => $level->id,
        ]);

        $this->service->storeSelectedFigures(
            $session,
            $figures->pluck('id')->all(),
            $figures->pluck('id')->all(),
        );

        $this->assertDatabaseCount('review_session_figures', 2);
        $this->assertDatabaseHas('review_session_figures', [
            'review_session_id' => $session->id,
            'level_content_id' => $figures[0]->id,
            'selected_by_student' => true,
        ]);
    }

    public function test_rejects_invalid_figure_selection_count(): void
    {
        [$student, $level] = $this->createEnrolledStudentContext();
        $session = ReviewSession::factory()->create([
            'student_id' => $student->id,
            'level_id' => $level->id,
        ]);

        $this->expectException(InvalidFigureSelectionException::class);

        $this->service->storeSelectedFigures($session, [1]);
    }

    public function test_custom_course_offers_and_requires_its_own_figure_counts(): void
    {
        [$student, $level, $course] = $this->createEnrolledStudentContext();
        $course->update([
            'review_custom_settings' => true,
            'review_figure_options_count' => 6,
            'review_figure_selection_count' => 3,
        ]);
        LevelContent::factory()->count(8)->for($level)->create();
        $session = ReviewSession::factory()->create([
            'student_id' => $student->id,
            'level_id' => $level->id,
            'course_id' => $course->id,
        ]);

        $options = $this->service->optionsForSession($session, $student);

        $this->assertCount(6, $options);

        try {
            $this->service->storeSelectedFigures($session, $options->take(2)->pluck('id')->all());
            $this->fail('Choosing fewer figures than the course asks for must be rejected.');
        } catch (InvalidFigureSelectionException) {
            $this->assertFalse($this->service->hasSelectedFigures($session));
        }

        $this->service->storeSelectedFigures($session, $options->take(3)->pluck('id')->all());

        $this->assertCount(3, $this->service->selectedFigures($session));
    }

    public function test_session_without_course_uses_the_normal_figure_counts(): void
    {
        [$student, $level, $course] = $this->createEnrolledStudentContext();
        $course->update([
            'review_custom_settings' => true,
            'review_figure_options_count' => 6,
            'review_figure_selection_count' => 3,
        ]);
        LevelContent::factory()->count(8)->for($level)->create();
        $session = ReviewSession::factory()->create([
            'student_id' => $student->id,
            'level_id' => $level->id,
            'course_id' => null,
        ]);

        $options = $this->service->optionsForSession($session, $student);
        $this->service->storeSelectedFigures($session, $options->take(2)->pluck('id')->all());

        $this->assertCount(4, $options);
        $this->assertCount(2, $this->service->selectedFigures($session));
    }

    public function test_records_figure_view(): void
    {
        [$student, $level] = $this->createEnrolledStudentContext();
        $figure = LevelContent::factory()->for($level)->create();

        $view = $this->service->recordView($student, $figure);

        $this->assertDatabaseHas('student_figure_views', [
            'id' => $view->id,
            'student_id' => $student->id,
            'level_content_id' => $figure->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $levelAttributes
     * @return array{0: Student, 1: Level, 2: Course}
     */
    private function createEnrolledStudentContext(array $levelAttributes = []): array
    {
        $level = Level::factory()->create($levelAttributes);
        $course = Course::factory()->create([
            'level_id' => $level->id,
            'is_active' => true,
        ]);
        $student = Student::factory()->create();

        Enrollment::factory()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
        ]);

        return [$student, $level, $course];
    }
}
